<?php
/**
 * The customer's private page, opened from the link the team sends on WhatsApp.
 *   GET             the form, or where the booking stands once the form is sent
 *   POST do=upload  one photo or PDF, sent as soon as it is chosen. Answers {"file": name} or {"error": text}
 *   POST do=submit  the whole form. Answers {"ok": true} or {"errors": {"p.0.email": text}}
 * All checking happens here. assets/js/booking.js only shows the answers next to the right field.
 */
require_once __DIR__ . '/includes/request-guard.php';
require_once __DIR__ . '/includes/booking-lib.php';
bk_handle_errors(true);
bk_headers();

// Traveller answers that are plain text: field => [longest allowed, message when empty]
const CB_TEXT = [
    'name'           => [100, 'Enter the full name'],
    'nationality'    => [60, 'Enter the nationality'],
    'email'          => [150, 'Enter an email address'],
    'coming_from'    => [100, 'Enter the city'],
    'address'        => [300, 'Enter the address'],
    'emergency_name' => [100, 'Enter the name of the person to call'],
];

$token = bk_str($_GET['t'] ?? '');
$b = preg_match('/^[a-f0-9]{32,48}$/', $token)
    ? bk_query('SELECT * FROM bookings WHERE token = ?', [$token])->fetch() : false;
$open = $b && in_array($b['status'], ['pending', 'changes'], true);

// What was sent before, when the team has asked for a correction
$payments = $travellers = $sentFiles = [];
if ($open) {
    $payments = bk_query('SELECT * FROM booking_payments WHERE booking_id = ? ORDER BY id', [$b['id']])->fetchAll();
    $travellers = bk_query('SELECT * FROM booking_participants WHERE booking_id = ? ORDER BY position', [$b['id']])->fetchAll();
    $sentFiles = array_filter(array_merge(array_column($payments, 'file'), array_column($travellers, 'id_file'),
        array_column($travellers, 'id_file_back')));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!bk_wants_json()) {
        header('Location: complete-booking.php?t=' . $token, true, 303);
    } elseif (!$open) {
        bk_json(['closed' => true]); // already sent, perhaps from another tab: the page reloads and shows the status
    } elseif (!$_POST) {             // PHP drops the whole request when it is over post_max_size
        bk_json(['error' => BK_TOO_LARGE], 413);
    } elseif (bk_str($_POST['do'] ?? '') === 'upload') {
        cb_upload($b, $sentFiles);
    } else {
        request_guard(40);
        cb_submit($b, $sentFiles, $travellers);
    }
    exit;
}

function cb_upload(array $b, array $sentFiles): void
{
    [$ext, $error] = bk_check_upload($_FILES['file'] ?? null);
    if ($error === '' && count(bk_booking_files($b['id'])) >= BK_MAX_FILES) {
        $error = 'Too many files were added to this booking. Message us on WhatsApp and we will help.';
    }
    if ($error !== '') {
        bk_json(['error' => $error], 422);
        return;
    }
    $name = bk_store_upload($b['id'], $_FILES['file'], $ext);
    $old = bk_str($_POST['replace'] ?? '');
    if (bk_own_file($b['id'], $old) && !in_array($old, $sentFiles, true)) {
        bk_delete_file($old); // the customer picked a different photo
    }
    bk_json(['file' => $name]);
}

function cb_submit(array $b, array $sentFiles, array $before): void
{
    [$payments, $travellers, $errors] = cb_read($_POST, $b, $sentFiles, $before);
    if ($errors) {
        bk_json(['errors' => $errors], 422);
        return;
    }
    if (!cb_save($b, $payments, $travellers)) {
        bk_json(['closed' => true]);
        return;
    }
    $used = array_merge(array_column($payments, 'file'), array_column($travellers, 'id_file'), array_column($travellers, 'id_file_back'));
    foreach (array_diff(array_merge($sentFiles, bk_booking_files($b['id'])), $used) as $unused) {
        bk_delete_file($unused);
    }
    bk_json(['ok' => true]);
    bk_finish_response();

    // Only the booking goes by email. ID details stay in the team page.
    enquiry_send_alert(date('j M Y, g:i A'), [
        'name'       => $b['lead_name'],
        'trip'       => $b['trip_name'] . ', ' . bk_day($b['travel_date']),
        'travellers' => count($travellers) . ' of ' . $b['travellers'] . ' filled in',
        'open_it'    => bk_base_url() . '/booking-admin.php?id=' . $b['id'],
    ], ['sheet' => true], enquiry_config(), 'Booking ' . bk_ref($b['id']) . ' is ready to review: ' . $b['lead_name']);
}

/** Rows of a posted list such as p[0], p[7], in page order. Always at least one, so an empty form gets its messages. */
function cb_rows($list, int $max): array
{
    return array_slice(array_values(array_filter(is_array($list) ? $list : [], 'is_array')), 0, $max) ?: [[]];
}

/** Reads and checks the form. Returns [payments, travellers, errors]. */
function cb_read(array $post, array $b, array $sentFiles, array $before): array
{
    $errors = [];
    $file = function ($name) use ($b, $sentFiles): string { // only files that belong to this booking count
        $name = bk_str($name);
        return (in_array($name, $sentFiles, true) && bk_has_file($name)) || bk_own_file($b['id'], $name) ? $name : '';
    };

    $payments = $txns = [];
    foreach (cb_rows($post['pay'] ?? null, BK_MAX_PAYMENTS) as $i => $row) {
        $p = ['method' => bk_str($row['method'] ?? ''), 'txn_id' => bk_str($row['txn_id'] ?? ''), 'file' => $file($row['file'] ?? '')];
        $cash = $p['method'] === 'Cash'; // cash has no transaction ID, and often no receipt
        if (!isset(BK_METHODS[$p['method']])) {
            $errors["pay.$i.method"] = 'Choose how you paid';
        }
        if ($p['txn_id'] === '') {
            if (!$cash) $errors["pay.$i.txn_id"] = 'Enter the transaction ID';
        } elseif (bk_len($p['txn_id']) > 100) {
            $errors["pay.$i.txn_id"] = 'This is too long. Copy only the transaction ID';
        } elseif (in_array(strtolower($p['txn_id']), $txns, true)) {
            $errors["pay.$i.txn_id"] = 'This transaction ID is already added above';
        }
        $txns[] = strtolower($p['txn_id']);
        if ($p['file'] === '' && !$cash) {
            $errors["pay.$i.file"] = 'Add the payment screenshot';
        }
        $payments[] = $p;
    }

    $before = array_column($before, null, 'id');
    $travellers = $idNumbers = [];
    foreach (cb_rows($post['p'] ?? null, (int) $b['travellers']) as $i => $row) {
        $v = fn(string $k): string => bk_str($row[$k] ?? '');
        $t = [];
        $bad = function (string $k, string $text) use (&$errors, $i): void {
            $errors["p.$i.$k"] = $errors["p.$i.$k"] ?? $text;
        };
        foreach (CB_TEXT as $k => [$max, $empty]) {
            $t[$k] = (string) preg_replace('/\s+/u', ' ', $v($k));
            if ($t[$k] === '') $bad($k, $empty);
            elseif (bk_len($t[$k]) > $max) $bad($k, "Keep this under $max letters");
        }
        if ($t['email'] !== '' && !filter_var($t['email'], FILTER_VALIDATE_EMAIL)) {
            $bad('email', 'Check this email address. It should look like name@example.com');
        }

        $t['phone'] = (string) bk_phone($v('phone'));
        $t['whatsapp'] = $v('wa_same') !== '' ? $t['phone'] : (string) bk_phone($v('whatsapp'));
        $t['emergency_phone'] = (string) bk_phone($v('emergency_phone'));
        foreach (['phone', 'whatsapp', 'emergency_phone'] as $k) {
            if ($t[$k] !== '' || ($k === 'whatsapp' && $v('wa_same') !== '')) continue;
            $bad($k, $v($k) === '' ? 'Enter a phone number' : 'Check this number. It needs 10 digits, or + and the country code if it is not Indian');
        }
        if ($t['emergency_phone'] !== '' && $t['emergency_phone'] === $t['phone']) {
            $bad('emergency_phone', "Use a different number from the traveller's own");
        }

        [$d, $m, $y] = [$v('dob_d'), $v('dob_m'), $v('dob_y')];
        $t['dob'] = sprintf('%04d-%02d-%02d', (int) $y, (int) $m, (int) $d);
        if ($d === '' && $m === '' && $y === '') $bad('dob', 'Enter the date of birth');
        elseif ($d === '' || $m === '' || $y === '') $bad('dob', 'Enter the day, month and year');
        elseif (!preg_match('/^\d{4}$/', $y)) $bad('dob', 'Enter the year in 4 digits, such as 1995');
        elseif (!checkdate((int) $m, (int) $d, (int) $y)) $bad('dob', 'This date does not exist. Check the day and month');
        elseif ($t['dob'] > date('Y-m-d') || (int) $y < 1900) $bad('dob', 'Check the year of birth');

        foreach (['gender' => BK_GENDERS, 'emergency_relation' => BK_RELATIONS, 'id_type' => BK_ID_TYPES] as $k => $allowed) {
            $t[$k] = $v($k);
            if (!isset($allowed[$t[$k]])) $bad($k, 'Choose one');
        }

        $was = $before[(int) $v('was')] ?? null; // this traveller as sent before a correction
        $t['id_number'] = strtoupper((string) preg_replace('/\s+/', ' ', $v('id_number')));
        if ($t['id_number'] === '' && $was && $was['id_number'] !== '' && $was['id_type'] === $t['id_type']) {
            $t['id_number'] = $was['id_number'];
        } elseif ($t['id_number'] === '') {
            $bad('id_number', 'Enter the number on the ID');
        } elseif ($t['id_type'] === 'Aadhaar Card') {
            $digits = preg_replace('/\D/', '', $t['id_number']);
            $t['id_number'] = trim(chunk_split($digits, 4, ' '));
            if (strlen($digits) !== 12) $bad('id_number', 'An Aadhaar number has 12 digits');
            elseif (!bk_aadhaar_ok($digits)) $bad('id_number', 'One of these digits is wrong. Check it against the card');
        } elseif (!preg_match('~^[A-Z0-9][A-Z0-9 /-]{4,29}$~', $t['id_number'])) {
            $bad('id_number', 'Check this number against the ID');
        }
        if ($t['id_number'] !== '' && in_array($t['id_number'], $idNumbers, true)) {
            $bad('id_number', 'This ID number is already used for another traveller above');
        }
        $idNumbers[] = $t['id_number'];

        $t['id_file'] = $file($row['id_file'] ?? '');
        $t['id_file_back'] = $file($row['id_file_back'] ?? '');
        if ($t['id_file'] === '') $bad('id_file', 'Add a photo of the ID');
        $travellers[] = $t;
    }
    if (bk_str($post['accept'] ?? '') === '') {
        $errors['accept'] = 'Tick this box to continue';
    }
    return [$payments, $travellers, $errors];
}

/** Saves everything or nothing. Returns false if the form was already sent from another tab. */
function cb_save(array $b, array $payments, array $travellers): bool
{
    $db = bk_db();
    $db->beginTransaction();
    try {
        $status = bk_query('SELECT status FROM bookings WHERE id = ? FOR UPDATE', [$b['id']])->fetchColumn();
        if (!in_array($status, ['pending', 'changes'], true)) {
            $db->rollBack();
            return false;
        }
        bk_query('DELETE FROM booking_payments WHERE booking_id = ?', [$b['id']]);
        bk_query('DELETE FROM booking_participants WHERE booking_id = ?', [$b['id']]);
        foreach ($payments as $p) {
            bk_insert('booking_payments', ['booking_id' => $b['id']] + $p);
        }
        foreach ($travellers as $i => $t) {
            bk_insert('booking_participants', ['booking_id' => $b['id'], 'position' => $i] + $t);
        }
        bk_query("UPDATE bookings SET status = 'submitted', submitted_at = NOW(), admin_note = '', ids_deleted_at = NULL WHERE id = ?", [$b['id']]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
    return true;
}

// ---------------------------------------------------------------- page parts

/** Where the booking stands, as stops on the way to the trip. Each stop is [label, '' | 'done' | 'now']. */
function cb_route(array $b, array $stops): void
{
    echo '<ol class="route" aria-label="Where your booking stands">';
    foreach ($stops as [$label, $state]) {
        echo '<li class="', $state, '"', $state === 'now' ? ' aria-current="step"' : '', '>', $label, '</li>';
    }
    echo '<li class="end"><svg viewBox="0 0 26 40" aria-hidden="true"><path d="M2 40V2" stroke="currentColor" stroke-width="3"/><path d="M3 2h22l-6 8 6 8H3z" fill="currentColor"/></svg>',
        'Trip starts<br>', bk_day($b['travel_date'], 'j M'), '</li></ol>';
}

function cb_help(array $b): string
{
    return 'https://wa.me/' . BK_WHATSAPP . '?text=' . rawurlencode('Hi Roamers, I need help with my booking ' . bk_ref($b['id']) . '.');
}

/** Trip facts and a way to reach us, beside the form on a computer and above it on a phone. */
function cb_trip(array $b): void
{
    [$total, $paid] = [$b['total_amount'], $b['paid_amount']]; // both are optional
    $facts = array_filter([
        'Travel date' => bk_day($b['travel_date']),
        'Travellers'  => $b['travellers'],
        'Trip total'  => $total === null ? '' : bk_money($total),
        'Paid'        => $paid === null ? '' : bk_money($paid),
        'Balance'     => $total !== null && $paid !== null && $total > $paid ? bk_money($total - $paid) : '',
        'Booking ID'  => bk_ref($b['id']),
    ]); ?>
  <aside class="trip">
    <h2><?= bk_h($b['trip_name']) ?></h2>
    <dl><?php foreach ($facts as $k => $v): ?><div><dt><?= $k ?></dt><dd><?= bk_h($v) ?></dd></div><?php endforeach; ?></dl>
    <p>Something wrong here, or need help? <a href="<?= bk_h(cb_help($b)) ?>" target="_blank" rel="noopener">Message us on WhatsApp</a>
      or call <a href="tel:+<?= BK_WHATSAPP ?>"><?= BK_PHONE ?></a>.</p>
  </aside>
<?php
}

function cb_err(string $id): string
{
    return '<p class="err" id="' . $id . '-e" hidden></p>';
}

/** A labelled text box. $i is the row's number, or __i__ inside a <template>. */
function cb_text(string $list, $i, string $k, string $label, string $value, string $attr = '', string $class = '', string $hint = ''): void
{
    $id = "$list-$i-$k";
    echo '<div class="f ', $class, '" data-f="', $k, '"><label for="', $id, '">', $label, '</label>',
        $hint === '' ? '' : '<p class="hint" id="' . $id . '-h">' . $hint . '</p>',
        '<input id="', $id, '" name="', $list, '[', $i, '][', $k, ']" value="', bk_h($value), '" enterkeyhint="next" aria-describedby="',
        $hint === '' ? '' : $id . '-h ', $id, '-e" ', $attr, '>', cb_err($id), '</div>';
}

function cb_select(string $list, $i, string $k, string $label, array $options, string $value, string $class = ''): void
{
    $id = "$list-$i-$k";
    echo '<div class="f ', $class, '" data-f="', $k, '"><label for="', $id, '">', $label, '</label><select id="', $id, '" name="', $list, '[', $i, '][', $k,
        ']" aria-describedby="', $id, '-e">', cb_options($options, $value), '</select>', cb_err($id), '</div>';
}

function cb_options(array $options, string $value, string $blank = 'Choose'): string
{
    $h = '<option value="">' . $blank . '</option>';
    foreach ($options as $v => $text) {
        $h .= '<option value="' . bk_h($v) . '"' . ((string) $v === $value ? ' selected' : '') . '>' . bk_h($text) . '</option>';
    }
    return $h;
}

/** A short list of choices shown as buttons, one tap each. */
function cb_choices(string $list, $i, string $k, string $label, array $options, string $value): void
{
    $id = "$list-$i-$k";
    echo '<fieldset class="f" data-f="', $k, '" aria-describedby="', $id, '-e"><legend>', $label, '</legend><div class="choices">';
    foreach ($options as $v => $text) {
        echo '<label><input type="radio" name="', $list, '[', $i, '][', $k, ']" value="', bk_h($v), '"', $v === $value ? ' checked' : '', '><span>', $text, '</span></label>';
    }
    echo '</div>', cb_err($id), '</fieldset>';
}

/** A photo or PDF. The script uploads it when it is chosen and keeps its stored name in the hidden input. */
function cb_file(string $list, $i, string $k, string $label, string $saved, string $class = '', bool $optional = false): void
{
    $id = "$list-$i-$k"; ?>
        <div class="f file <?= $class ?>" data-f="<?= $k ?>" data-state="<?= $saved === '' ? 'empty' : 'done' ?>"<?= $optional ? ' data-optional' : '' ?>>
          <span class="lbl" id="<?= $id ?>-l"><?= $label ?></span>
          <input type="hidden" name="<?= "{$list}[$i][$k]" ?>" value="<?= bk_h($saved) ?>">
          <label class="pick"><input type="file" id="<?= $id ?>" accept="image/*,application/pdf" aria-labelledby="<?= $id ?>-l <?= $id ?>-t" aria-describedby="<?= $id ?>-e">
            <span class="thumb" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26"><path d="M4 8h3l2-3h6l2 3h3v11H4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="12" cy="13" r="3.4" fill="none" stroke="currentColor" stroke-width="2"/></svg></span>
            <span class="about" id="<?= $id ?>-t"><b><?= $saved === '' ? 'Add photo or PDF' : 'Sent earlier' ?></b><small><?= $saved === '' ? '' : 'Tap to replace it' ?></small></span></label>
          <?= cb_err($id) ?>
        </div>
<?php
}

function cb_payment($i, array $p): void
{ ?>
      <div class="payment">
        <?php
        cb_choices('pay', $i, 'method', 'How did you pay?', BK_METHODS, $p['method'] ?? 'UPI');
        cb_text('pay', $i, 'txn_id', 'Transaction ID', $p['txn_id'] ?? '', 'maxlength="100" autocomplete="off" autocapitalize="characters" spellcheck="false"', '', '&nbsp;');
        cb_file('pay', $i, 'file', 'Payment screenshot', $p['file'] ?? '');
        ?>
        <button type="button" class="bk-link remove">Remove this payment</button>
      </div>
<?php
}

function cb_traveller($i, array $t): void
{
    $dob = isset($t['dob']) ? array_map('intval', explode('-', $t['dob'])) : ['', '', ''];
    $months = [];
    for ($m = 1; $m <= 12; $m++) $months[$m] = date('F', mktime(0, 0, 0, $m, 1));
    $waSame = ($t['whatsapp'] ?? '') === ($t['phone'] ?? '');
    $auto = fn(string $what): string => ' autocomplete="' . ($i === 0 ? $what : 'off') . '"'; // autofill is for the person holding the phone
    $kept = ($t['id_number'] ?? '') !== ''; // sent before: never shown again on the page, only its ending
    $dobId = "p-$i-dob"; ?>
      <details class="person" open>
        <summary><h3 class="who"><?= bk_h($t['name'] ?? '') ?></h3><span class="left"></span></summary>
        <input type="hidden" name="p[<?= $i ?>][was]" value="<?= bk_h($t['id'] ?? '') ?>">
        <button type="button" class="bk-link copy">Copy contact and emergency details from <span></span></button>
        <div class="fields">
          <?php cb_text('p', $i, 'name', 'Full name, as on the ID', $t['name'] ?? '', 'maxlength="100" autocapitalize="words"' . $auto('name')); ?>
          <fieldset class="f dob" data-f="dob" aria-describedby="<?= $dobId ?>-e"><legend>Date of birth</legend>
            <div><label><span>Day</span><input name="p[<?= $i ?>][dob_d]" value="<?= $dob[2] ?>" inputmode="numeric" maxlength="2" placeholder="DD" enterkeyhint="next"<?= $auto('bday-day') ?>></label>
              <label><span>Month</span><select name="p[<?= $i ?>][dob_m]"<?= $auto('bday-month') ?>><?= cb_options($months, (string) $dob[1], 'Month') ?></select></label>
              <label><span>Year</span><input name="p[<?= $i ?>][dob_y]" value="<?= $dob[0] ?>" inputmode="numeric" maxlength="4" placeholder="YYYY" enterkeyhint="next"<?= $auto('bday-year') ?>></label></div>
            <?= cb_err($dobId) ?></fieldset>
          <?php cb_choices('p', $i, 'gender', 'Gender', BK_GENDERS, $t['gender'] ?? '');
          cb_text('p', $i, 'nationality', 'Nationality', $t['nationality'] ?? 'Indian', 'maxlength="60" autocomplete="off"', 'half'); ?>
        </div>
        <h4>Contact</h4>
        <div class="fields">
          <div class="half">
            <?php cb_text('p', $i, 'phone', 'Phone', bk_phone_show($t['phone'] ?? ''), 'type="tel" maxlength="20"' . $auto('tel')); ?>
            <label class="tick"><input type="checkbox" name="p[<?= $i ?>][wa_same]" value="1"<?= $waSame ? ' checked' : '' ?>><span>This number is on WhatsApp</span></label>
          </div>
          <?php cb_text('p', $i, 'whatsapp', 'WhatsApp number', $waSame ? '' : bk_phone_show($t['whatsapp']), 'type="tel" maxlength="20" autocomplete="off"', 'half');
          cb_text('p', $i, 'email', 'Email', $t['email'] ?? '', 'type="email" maxlength="150" autocapitalize="none" spellcheck="false"' . $auto('email'), 'half');
          cb_text('p', $i, 'coming_from', 'Coming from (city)', $t['coming_from'] ?? '', 'maxlength="100" autocapitalize="words"' . $auto('address-level2'), 'half');
          cb_text('p', $i, 'address', 'Home address', $t['address'] ?? '', 'maxlength="300"' . $auto('street-address')); ?>
        </div>
        <h4>Emergency contact</h4>
        <p class="hint">Someone we can call who is not on this trip.</p>
        <div class="fields">
          <?php cb_text('p', $i, 'emergency_name', 'Their name', $t['emergency_name'] ?? '', 'maxlength="100" autocomplete="off" autocapitalize="words"');
          cb_select('p', $i, 'emergency_relation', 'Relation to the traveller', BK_RELATIONS, $t['emergency_relation'] ?? '', 'half');
          cb_text('p', $i, 'emergency_phone', 'Their phone', bk_phone_show($t['emergency_phone'] ?? ''), 'type="tel" maxlength="20" autocomplete="off"', 'half'); ?>
        </div>
        <h4>ID proof</h4>
        <p class="hint">Only the Roamers booking team can open these photos.</p>
        <div class="fields">
          <?php cb_select('p', $i, 'id_type', 'Which ID?', BK_ID_TYPES, $t['id_type'] ?? '', 'half');
          cb_text('p', $i, 'id_number', 'ID number', '', 'maxlength="30" autocomplete="off" autocapitalize="characters" spellcheck="false"'
              . ($kept ? ' data-kept="' . bk_h($t['id_type']) . '" data-ending="Saved, ends in ' . bk_h(substr($t['id_number'], -4)) . '"' : ''), 'half');
          cb_file('p', $i, 'id_file', 'Front of the ID', $t['id_file'] ?? '', 'half');
          cb_file('p', $i, 'id_file_back', 'Back of the ID (optional)', $t['id_file_back'] ?? '', 'half', true); ?>
        </div>
        <button type="button" class="bk-link remove">Remove this traveller</button>
      </details>
<?php
}

// ---------------------------------------------------------------- pages

if (!$b) {
    http_response_code(404);
    bk_page_start('Link not found', true); ?>
<main class="bk one">
  <h1>This link does not work</h1>
  <p>Part of it may be missing. Open the link again from our WhatsApp message, or ask us to send a new one.</p>
  <p class="acts"><a class="bk-btn" href="https://wa.me/<?= BK_WHATSAPP ?>">Message us on WhatsApp</a></p>
</main>
<?php
    bk_page_end();
    exit;
}

$first = bk_h(strtok($b['lead_name'], ' '));

if (!$open) {
    $done = $b['status'] === 'confirmed';
    $added = (int) bk_query('SELECT COUNT(*) FROM booking_participants WHERE booking_id = ?', [$b['id']])->fetchColumn();
    bk_page_start('Booking ' . bk_ref($b['id']), true); ?>
<main class="bk one" data-sent="<?= bk_ref($b['id']) ?>">
  <?php if ($b['status'] === 'rejected'): ?>
  <h1>This booking is closed</h1>
  <p>Message us if you think this is a mistake, and mention <?= bk_ref($b['id']) ?>.</p>
  <p class="acts"><a class="bk-btn" href="<?= bk_h(cb_help($b)) ?>">Message us on WhatsApp</a></p>
  <?php else:
    cb_route($b, $done ? [['Paid', 'done'], ['Details sent', 'done'], ['Confirmed', 'done']]
        : [['Paid', 'done'], ['Details sent', 'done'], ['Verifying', 'now']]); ?>
  <section class="status">
    <h1>Status</h1>
    <?php if ($done): ?>
    <p>Your payment is verified and your booking is confirmed.</p>
    <p>We look forward to hosting you, <?= $first ?>!</p>
    <?php else: ?>
    <p>Your payment verification request has been submitted successfully and is under verification.</p>
    <p>Once the verification is complete, our team will send your booking confirmation on WhatsApp.</p>
    <?php endif; ?>
    <?php if ($added < $b['travellers']): ?>
    <p>You added <?= $added ?> of <?= (int) $b['travellers'] ?> travellers. When you have the details of the others,
      <a href="<?= bk_h(cb_help($b)) ?>" target="_blank" rel="noopener">tell us on WhatsApp</a> and we will open the form for you again.</p>
    <?php endif; ?>
    <p class="now">Current status: <strong><?= $done ? 'Confirmed' : 'Under verification' ?></strong></p>
  </section>
  <?php cb_trip($b); endif; ?>
</main>
<script>
// Sent, so the draft on this phone is no longer needed
try { localStorage.removeItem('roamers-booking-' + document.querySelector('main').dataset.sent); } catch (e) {}
</script>
<?php
    bk_page_end();
    exit;
}

$fix = $b['status'] === 'changes';
$n = (int) $b['travellers'];
bk_page_start('Complete your booking', true); ?>
<main class="bk form-page">
  <div class="intro">
    <?php if ($fix): ?>
    <h1>Correction needed</h1>
    <p>Hi <?= $first ?>, our team checked your booking and asked for this:</p>
    <p class="ask"><?= nl2br(bk_h($b['admin_note'])) ?></p>
    <p>Everything else you sent is still filled in below.</p>
    <?php else: ?>
    <h1>Complete your booking</h1>
    <p>Hi <?= $first ?>, add your payment proof and the traveller details. We check them and confirm your trip on WhatsApp.</p>
    <p>Keep your payment screenshot and a photo of each traveller's ID ready.</p>
    <?php endif;
    cb_route($b, [['Paid', 'done'], ['Your details', 'now'], ['Verified', '']]); ?>
  </div>
  <?php cb_trip($b); ?>

  <form id="booking" novalidate autocomplete="on" data-ref="<?= bk_ref($b['id']) ?>" data-version="<?= bk_h($b['status'] . $b['submitted_at'] . $b['reviewed_at']) ?>"
        data-people="<?= $n ?>" data-payments="<?= BK_MAX_PAYMENTS ?>" data-max-file="<?= BK_MAX_FILE ?>" data-too-large="<?= BK_TOO_LARGE ?>">
    <noscript><p class="ask">This form needs JavaScript. Turn it on in your browser, or send your details to us on WhatsApp.</p></noscript>
    <p class="ask" id="draft" hidden>We kept what you typed earlier on this phone. Please type the ID numbers again, they are never saved here.
      <button type="button" class="bk-link">Start again</button></p>

    <section>
      <h2>Payment</h2>
      <div id="payments"><?php foreach ($payments ?: [[]] as $i => $p) cb_payment($i, $p); ?></div>
      <p class="more"><button type="button" class="bk-btn line" id="add-payment">Add another payment</button> <span class="hint">Only if you paid in parts.</span></p>
    </section>

    <section>
      <h2>Travellers</h2>
      <?php if ($n > 1): ?><p>Your booking is for <?= $n ?> people. Fill in the first one, then add the others.</p><?php endif; ?>
      <div id="people"><?php
        foreach ($travellers ?: [['name' => $b['lead_name'], 'email' => $b['lead_email'], 'phone' => $b['lead_phone'], 'whatsapp' => $b['lead_phone']]] as $i => $t) {
            cb_traveller($i, $t);
        } ?></div>
      <p class="more"><button type="button" class="bk-btn line" id="add-person">Add another traveller</button> <span class="hint" id="count"></span></p>
    </section>

    <section class="send">
      <div class="f" data-f="accept">
        <label class="tick"><input type="checkbox" name="accept" value="1" aria-describedby="accept-e"><span>These details are correct, and I accept the
          <a href="cancellation-policy" target="_blank" rel="noopener">cancellation policy</a>.</span></label>
        <?= cb_err('accept') ?>
      </div>
      <p id="say" role="status"></p>
      <button class="bk-btn big" id="send">Submit for verification</button>
    </section>
  </form>
</main>
<template id="tpl-payment"><?php cb_payment('__i__', []); ?></template>
<template id="tpl-person"><?php cb_traveller('__i__', []); ?></template>
<script src="<?= bk_asset('assets/js/booking.js') ?>" defer
  onerror="document.getElementById('say').textContent='The page did not load fully. Check your internet and open the link again.'"></script>
<?php bk_page_end();
