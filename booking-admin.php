<?php
/**
 * Team page: create a booking after the customer has paid, send the private link, check what comes back.
 *   booking-admin.php                the list. ?status=submitted, ?q=search words, ?page=2
 *   booking-admin.php?new            a new booking
 *   booking-admin.php?id=12          one booking. &edit changes its details
 *   booking-admin.php?file=front&id= a photo or PDF: pay, front or back. Only for someone logged in
 */
require_once __DIR__ . '/includes/booking-lib.php';
bk_handle_errors();
bk_headers();
header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; script-src 'self'; style-src 'self' https://fonts.googleapis.com; "
    . "font-src https://fonts.gstatic.com; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

const BA_IDLE     = 2 * 3600; // logged out after this many seconds without a click
const BA_PER_PAGE = 50;
const BA_REASONS  = [
    'The payment screenshot is not clear. Please add it again.',
    'The transaction ID does not match the screenshot. Please check it.',
    'The ID photo is not clear. Please add a new photo.',
    'The name does not match the ID. Please type it exactly as on the ID.',
    'Please add the details of the other travellers too.',
];

ini_set('session.gc_maxlifetime', (string) BA_IDLE);
ini_set('session.use_strict_mode', '1');
session_name('roamers_admin');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
if (isset($_SESSION['seen']) && $_SESSION['seen'] < time() - BA_IDLE) {
    $_SESSION = [];
}
$_SESSION['seen'] = time();
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(32));

$id = (int) bk_str($_GET['id'] ?? '');
$do = $_SERVER['REQUEST_METHOD'] === 'POST' ? bk_str($_POST['do'] ?? '') : '';
$errors = [];

function ba_go(string $query = ''): void
{
    header('Location: booking-admin.php' . $query, true, 303);
    exit;
}

/** Opens a form that posts one action. */
function ba_form(string $do, string $attr = ''): string
{
    return '<form method="post" ' . $attr . '><input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '"><input type="hidden" name="do" value="' . $do . '">';
}

function ba_when(?string $at): string
{
    if (!$at) {
        return '';
    }
    $t = strtotime($at);
    $day = [date('Y-m-d') => 'today', date('Y-m-d', strtotime('-1 day')) => 'yesterday'][date('Y-m-d', $t)] ?? date('j M Y', $t);
    return $day . ', ' . date('g:i A', $t);
}

/** Since when the booking has been in its present state. */
function ba_since(array $b): string
{
    return ba_when($b[['pending' => 'created_at', 'submitted' => 'submitted_at'][$b['status']] ?? 'reviewed_at']);
}

function ba_tag(string $status): string
{
    return '<span class="tag ' . $status . '">' . BK_STATUS[$status] . '</span>';
}

function ba_facts(array $facts): void
{
    echo '<dl class="facts">';
    foreach ($facts as $label => $value) { // a long email breaks before the @, not in the middle of a word
        if ((string) $value !== '') echo '<div><dt>', $label, '</dt><dd>', str_replace('@', '<wbr>@', bk_h($value)), '</dd></div>';
    }
    echo '</dl>';
}

/** A photo to look at here, larger in a new tab. PDFs open in the browser. */
function ba_shot(string $kind, array $row, string $file, string $label): void
{
    if ($file === '') {
        return;
    }
    $url = '?file=' . $kind . '&amp;id=' . $row['id'];
    if (!bk_has_file($file)) {
        echo '<p class="shot none">', $label, ': file is missing</p>';
        return;
    }
    echo '<a class="shot" href="', $url, '" target="_blank" rel="noopener">',
        substr($file, -4) === '.pdf' ? '<span>PDF</span>' : '<img src="' . $url . '" alt="" loading="lazy">', $label, '</a>';
}

function ba_page(string $title): void
{
    bk_page_start($title); ?>
<div class="bar"><div>
  <a href="booking-admin.php"><img src="assets/img/Logo/roamers-logo-240.webp" alt="" width="46" height="58">Roamers bookings</a>
  <?php if (!empty($_SESSION['admin'])): echo ba_form('logout'); ?><button class="bk-link">Log out</button></form><?php endif; ?>
</div></div>
<?php
}

function ba_end(): void
{
    echo '<script src="', bk_asset('assets/js/booking-admin.js'), '" defer></script>';
    bk_page_end();
    exit;
}

function ba_message(int $code, string $title, string $text): void
{
    http_response_code($code);
    ba_page($title);
    echo '<main class="bk team one"><h1>', $title, '</h1><p>', $text, '</p><p class="acts"><a class="bk-btn" href="booking-admin.php">See all bookings</a></p></main>';
    ba_end();
}

// ---------------------------------------------------------------- login

if (empty($_SESSION['admin'])) {
    $back = $id ? '?id=' . $id : ''; // the link in the email alert opens that booking after login
    if ($do === 'login' && hash_equals($_SESSION['csrf'], bk_str($_POST['csrf'] ?? ''))) {
        $a = bk_query('SELECT *, (locked_until > NOW()) AS locked FROM booking_admins WHERE username = ?', [bk_str($_POST['username'] ?? '')])->fetch();
        $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        // Always verify something, so the time taken does not reveal which usernames exist
        $ok = password_verify($pass, $a ? $a['pass_hash'] : '$2y$10$abcdefghijklmnopqrstuuW3yMHZ1WmHwL7tHTPBRNfYm0qR3Xx0a');
        if ($a && $ok && !$a['locked']) {
            bk_query('UPDATE booking_admins SET failed_count = 0, locked_until = NULL WHERE id = ?', [$a['id']]);
            session_regenerate_id(true);
            $_SESSION['admin'] = $a['username'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            bk_delete_abandoned_files();
            ba_go($back);
        }
        if ($a && !$a['locked']) {
            // locked_until is set first: MySQL applies these left to right
            bk_query('UPDATE booking_admins SET locked_until = IF(failed_count >= 4, NOW() + INTERVAL 15 MINUTE, NULL),
                      failed_count = IF(failed_count >= 4, 0, failed_count + 1) WHERE id = ?', [$a['id']]);
        }
        $errors['login'] = 'Wrong username or password. After 5 wrong tries, login stops for 15 minutes.';
    } elseif ($do !== '') {
        $errors['login'] = 'You were logged out because the page was not used for a while. Log in again.';
    }
    ba_page('Team login'); ?>
<main class="bk team login">
  <h1>Team login</h1>
  <?= ba_form('login', 'action="booking-admin.php' . $back . '"') ?>
    <div class="f"><label for="username">Username</label><input id="username" name="username" autocomplete="username" autocapitalize="none" required autofocus></div>
    <div class="f"><label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required></div>
    <?php if ($errors): ?><p class="err" role="alert"><?= $errors['login'] ?></p><?php endif; ?>
    <p class="acts"><button class="bk-btn">Log in</button></p>
  </form>
</main>
<?php
    ba_end();
}

$me = $_SESSION['admin'];
if ($do !== '' && !hash_equals($_SESSION['csrf'], bk_str($_POST['csrf'] ?? ''))) {
    ba_message(400, 'This page was open too long', 'Nothing was changed. Open the booking again and repeat the last step.');
}
if ($do === 'logout') {
    $_SESSION = [];
    session_destroy();
    ba_go();
}

// ---------------------------------------------------------------- a private photo or PDF

if (isset($_GET['file'])) {
    $sql = ['pay'   => 'SELECT file FROM booking_payments WHERE id = ?',
            'front' => 'SELECT id_file FROM booking_participants WHERE id = ?',
            'back'  => 'SELECT id_file_back FROM booking_participants WHERE id = ?'][bk_str($_GET['file'])] ?? null;
    $name = $sql ? (string) bk_query($sql, [$id])->fetchColumn() : '';
    if (!bk_has_file($name)) {
        ba_message(404, 'File not found', 'It may have been deleted after the trip.');
    }
    session_write_close(); // so several photos can load at the same time
    $ext = pathinfo($name, PATHINFO_EXTENSION);
    $path = bk_upload_dir() . '/' . basename($name);
    header('Content-Type: ' . (['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'][$ext] ?? 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: inline; filename="' . bk_str($_GET['file']) . '-' . $id . '.' . $ext . '"');
    if ($ext === 'pdf') {
        header("Content-Security-Policy: frame-ancestors 'none'"); // the strict page rules stop the browser's PDF viewer
    }
    readfile($path);
    exit;
}

// ---------------------------------------------------------------- one booking

$b = $id ? bk_query('SELECT * FROM bookings WHERE id = ?', [$id])->fetch() : false;
if ($id && !$b) {
    ba_message(404, 'Booking not found', 'Check the booking ID, or search for the customer in the list.');
}
$pays   = $b ? bk_query('SELECT * FROM booking_payments WHERE booking_id = ? ORDER BY id', [$id])->fetchAll() : [];
$people = $b ? bk_query('SELECT * FROM booking_participants WHERE booking_id = ? ORDER BY position', [$id])->fetchAll() : [];

// Decision => the states it can be made from
$from = ['confirmed' => ['submitted', 'changes'], 'changes' => ['submitted', 'changes'], 'rejected' => ['pending', 'submitted', 'changes'],
         'reopen' => ['confirmed', 'rejected']];
if ($b && isset($from[$do])) {
    $note = bk_str($_POST['note'] ?? '');
    if ($do === 'changes' && ($note === '' || bk_len($note) > 500)) {
        $errors['note'] = $note === '' ? 'Write what the customer should correct' : 'Keep this under 500 letters';
    } else {
        $to = $do === 'reopen' ? ($people ? 'submitted' : 'pending') : $do;
        if (in_array($b['status'], $from[$do], true)) { // the second check is for two people deciding at the same moment
            bk_query('UPDATE bookings SET status = ?, admin_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ? AND status = ?',
                [$to, $do === 'changes' ? $note : '', $me, $id, $b['status']]);
        }
        ba_go('?id=' . $id);
    }
}
if ($b && $do === 'delete_ids' && in_array($b['status'], ['confirmed', 'rejected'], true)) {
    bk_query("UPDATE booking_participants SET id_file = '', id_file_back = '', id_number = '' WHERE booking_id = ?", [$id]);
    bk_query('UPDATE bookings SET ids_deleted_at = NOW() WHERE id = ?', [$id]);
    foreach ($people as $p) {
        bk_delete_file($p['id_file']);
        bk_delete_file($p['id_file_back']);
    }
    ba_go('?id=' . $id);
}

// ---------------------------------------------------------------- new booking, or change one

if (isset($_GET['new']) || ($b && isset($_GET['edit']))) {
    $v = $b ?: ['trip_name' => '', 'travel_date' => '', 'travellers' => '1', 'total_amount' => '', 'paid_amount' => '',
                'lead_name' => '', 'lead_phone' => '', 'lead_email' => ''];
    if ($b) {
        $v['lead_phone'] = bk_phone_show($b['lead_phone']);
        foreach (['total_amount', 'paid_amount'] as $k) $v[$k] = preg_replace('/\.00$/', '', (string) $b[$k]);
    }
    if ($do === 'save') {
        $row = [];
        foreach (['trip_name', 'travel_date', 'travellers', 'total_amount', 'paid_amount', 'lead_name', 'lead_phone', 'lead_email'] as $k) {
            $row[$k] = $v[$k] = bk_str($_POST[$k] ?? '');
        }
        $row['lead_phone'] = bk_phone($v['lead_phone']);
        $row['travellers'] = (int) $v['travellers'];
        foreach (['total_amount', 'paid_amount'] as $k) {
            $row[$k] = str_replace([',', '₹', ' '], '', $v[$k]);
            if ($row[$k] === '') $row[$k] = null;
            elseif (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $row[$k])) $errors[$k] = 'Enter an amount in numbers, such as 45000';
        }
        if (!$errors && $row['total_amount'] !== null && $row['paid_amount'] !== null && (float) $row['paid_amount'] > (float) $row['total_amount']) {
            $errors['paid_amount'] = 'This is more than the trip total';
        }
        if ($row['trip_name'] === '' || bk_len($row['trip_name']) > 150) $errors['trip_name'] = 'Enter the trip name';
        if (!bk_date($row['travel_date'])) $errors['travel_date'] = 'Choose the travel date';
        elseif (!$b && $row['travel_date'] < date('Y-m-d')) $errors['travel_date'] = 'This date has already passed';
        if ($row['travellers'] < 1 || $row['travellers'] > BK_MAX_TRAVELLERS) $errors['travellers'] = 'Enter 1 to ' . BK_MAX_TRAVELLERS;
        elseif ($row['travellers'] < count($people)) $errors['travellers'] = count($people) . ' travellers are already filled in';
        if ($row['lead_name'] === '' || bk_len($row['lead_name']) > 100) $errors['lead_name'] = 'Enter the customer\'s name';
        if (!$row['lead_phone']) $errors['lead_phone'] = 'Check this number. It needs 10 digits, or + and the country code';
        if ($row['lead_email'] !== '' && (!filter_var($row['lead_email'], FILTER_VALIDATE_EMAIL) || strlen($row['lead_email']) > 150)) {
            $errors['lead_email'] = 'Check this email address';
        }
        if (!$errors) {
            if ($b) {
                bk_query('UPDATE bookings SET ' . implode(' = ?, ', array_keys($row)) . ' = ? WHERE id = ?', [...array_values($row), $id]);
                ba_go('?id=' . $id);
            }
            bk_insert('bookings', $row + ['token' => bin2hex(random_bytes(16)), 'created_by' => $me]);
            ba_go('?id=' . bk_db()->lastInsertId());
        }
    }
    $field = function (string $k, string $label, string $attr = '', string $hint = '') use ($v, $errors): void {
        $bad = isset($errors[$k]); ?>
      <div class="f<?= $bad ? ' bad' : '' ?>"><label for="<?= $k ?>"><?= $label ?></label>
        <?php if ($hint): ?><p class="hint"><?= $hint ?></p><?php endif; ?>
        <input id="<?= $k ?>" name="<?= $k ?>" value="<?= bk_h($v[$k]) ?>" autocomplete="off" <?= $attr, $bad ? ' aria-invalid="true" aria-describedby="' . $k . '-e"' : '' ?>>
        <?php if ($bad): ?><p class="err" id="<?= $k ?>-e"><?= $errors[$k] ?></p><?php endif; ?></div>
<?php
    };
    ba_page($b ? 'Edit booking' : 'New booking'); ?>
<main class="bk team one">
  <p class="back"><a class="bk-btn line small" href="booking-admin.php<?= $b ? '?id=' . $id : '' ?>"><?= $b ? 'Back to the booking' : 'All bookings' ?></a></p>
  <h1><?= $b ? 'Edit booking' : 'New booking' ?></h1>
  <?php if (!$b): ?><p>Create this after the customer has paid. You get a private link to send them.</p><?php endif; ?>
  <?= ba_form('save', 'novalidate') ?>
    <h2>Trip</h2>
    <div class="fields"><?php
      $field('trip_name', 'Trip name', 'maxlength="150" list="trips"', 'The customer sees this name.'); ?>
      <div class="half"><?php $field('travel_date', 'Travel date', 'type="date"'); ?></div>
      <div class="half"><?php $field('travellers', 'Travellers', 'type="number" min="1" max="' . BK_MAX_TRAVELLERS . '" inputmode="numeric"'); ?></div>
      <div class="half"><?php $field('total_amount', 'Trip total in ₹ (optional)', 'inputmode="decimal"'); ?></div>
      <div class="half"><?php $field('paid_amount', 'Paid so far in ₹ (optional)', 'inputmode="decimal"'); ?></div>
    </div>
    <h2>Customer</h2>
    <div class="fields"><?php
      $field('lead_name', 'Name', 'maxlength="100" autocapitalize="words"'); ?>
      <div class="half"><?php $field('lead_phone', 'WhatsApp number', 'type="tel" maxlength="20"'); ?></div>
      <div class="half"><?php $field('lead_email', 'Email (optional)', 'type="email" maxlength="150" autocapitalize="none"'); ?></div>
    </div>
    <p class="acts"><button class="bk-btn"><?= $b ? 'Save changes' : 'Create booking' ?></button></p>
  </form>
  <datalist id="trips"><?php foreach (bk_query('SELECT trip_name FROM bookings GROUP BY trip_name ORDER BY MAX(id) DESC LIMIT 50') as $t): ?><option value="<?= bk_h($t['trip_name']) ?>"><?php endforeach; ?></datalist>
</main>
<?php
    ba_end();
}

if ($b) {
    $first = bk_h(strtok($b['lead_name'], ' '));
    $waiting = in_array($b['status'], ['pending', 'changes'], true);

    // The same transaction ID on two bookings is a mistake or a fake payment
    $txns = array_filter(array_column($pays, 'txn_id'));
    $twice = $txns ? bk_query('SELECT p.txn_id, b.id, b.lead_name FROM booking_payments p JOIN bookings b ON b.id = p.booking_id
        WHERE b.id <> ? AND p.txn_id IN (' . implode(',', array_fill(0, count($txns), '?')) . ')', [$id, ...array_values($txns)])->fetchAll() : [];

    $next = [
        'pending'   => "Send $first the link to fill in the details.",
        'submitted' => 'Check the payment and the IDs, then make your decision.',
        'changes'   => "Tell $first what to correct. The message has your note and the link.",
        'confirmed' => "Tell $first that the booking is confirmed.",
        'rejected'  => "$first sees that this booking is closed.",
    ][$b['status']];

    $did = ['pending' => 'created', 'submitted' => 'sent', 'changes' => 'asked', 'confirmed' => 'confirmed', 'rejected' => 'rejected'][$b['status']];

    ba_page(bk_ref($id) . ' ' . $b['lead_name']); ?>
<main class="bk team detail">
  <div class="col">
  <div class="head">
    <p class="back"><a class="bk-btn line small" href="booking-admin.php">All bookings</a></p>
    <h1><?= bk_h($b['lead_name']) ?></h1>
    <p><?= ba_tag($b['status']) ?> <?= bk_ref($id) ?>, <?= $did ?> <?= ba_since($b) ?><?= $b['reviewed_by'] && !in_array($b['status'], ['pending', 'submitted'], true) ? ' by ' . bk_h($b['reviewed_by']) : '' ?></p>
    <div class="next">
      <p><?= $next ?></p>
      <?php if ($b['status'] === 'changes'): ?><blockquote><?= nl2br(bk_h($b['admin_note'])) ?></blockquote><?php endif; ?>
      <?php if ($waiting || $b['status'] === 'confirmed'): ?>
      <p class="acts"><a class="bk-btn" target="_blank" rel="noopener noreferrer" href="<?= bk_h(bk_whatsapp($b)) ?>">Send on WhatsApp</a>
        <?php if ($waiting): ?><button type="button" class="bk-btn line" data-copy="<?= bk_h(bk_link($b)) ?>">Copy link</button><?php endif; ?></p>
      <?php endif; ?>
    </div>
  </div>

  <div class="sent">
    <?php if (!$people): ?>
    <h2>Payment and travellers</h2>
    <p><?= $first ?> has not filled in the form yet.</p>
    <?php else: ?>
    <h2>Payment</h2>
    <?php foreach ($pays as $p): ?>
    <div class="proof">
      <div class="shots"><?php ba_shot('pay', $p, $p['file'], 'Payment proof'); ?></div>
      <div><?php ba_facts(['Paid by' => BK_METHODS[$p['method']] ?? $p['method'], 'Transaction ID' => $p['txn_id'], 'Proof' => $p['file'] === '' ? 'None added' : '']);
        foreach ($twice as $t): if (strcasecmp($t['txn_id'], $p['txn_id']) === 0): ?>
        <p class="err">The same transaction ID is on <a href="?id=<?= $t['id'] ?>"><?= bk_ref($t['id']), ', ', bk_h($t['lead_name']) ?></a>. Check that one payment is not used twice.</p>
        <?php endif; endforeach; ?></div>
    </div>
    <?php endforeach; ?>

    <h2>Travellers</h2>
    <?php foreach ($people as $p): ?>
    <div class="proof">
      <h3><?= bk_h($p['name']) ?></h3>
      <div class="shots"><?php
        ba_shot('front', $p, $p['id_file'], 'Front of the ID');
        ba_shot('back', $p, $p['id_file_back'], 'Back of the ID'); ?></div>
      <?php ba_facts(['ID' => BK_ID_TYPES[$p['id_type']] ?? $p['id_type'], 'ID number' => $p['id_number'] === '' ? 'Deleted' : $p['id_number'],
          'Date of birth' => bk_day($p['dob'], 'j M Y') . ', age ' . date_diff(date_create($p['dob']), date_create($b['travel_date']))->y . ' on the trip',
          'Gender' => BK_GENDERS[$p['gender']] ?? $p['gender'], 'Nationality' => $p['nationality'],
          'Phone' => bk_phone_show($p['phone']), 'WhatsApp' => $p['whatsapp'] === $p['phone'] ? 'Same as phone' : bk_phone_show($p['whatsapp']),
          'Email' => $p['email'], 'Coming from' => $p['coming_from'], 'Address' => $p['address'],
          'Emergency contact' => $p['emergency_name'] . ' (' . (BK_RELATIONS[$p['emergency_relation']] ?? $p['emergency_relation']) . ')',
          'Emergency phone' => bk_phone_show($p['emergency_phone'])]); ?>
    </div>
    <?php endforeach; endif; ?>
  </div>
  </div>

  <div class="col">
  <aside class="trip">
    <h2><?= bk_h($b['trip_name']) ?></h2>
    <?php ba_facts(['Travel date' => bk_day($b['travel_date']), 'Travellers' => $b['travellers'] . ($people && count($people) < $b['travellers'] ? ' (' . count($people) . ' filled in)' : ''),
        'Trip total' => $b['total_amount'] === null ? '' : bk_money($b['total_amount']),
        'Paid so far' => $b['paid_amount'] === null ? '' : bk_money($b['paid_amount']),
        'Balance' => $b['total_amount'] !== null && $b['paid_amount'] !== null && $b['total_amount'] > $b['paid_amount'] ? bk_money($b['total_amount'] - $b['paid_amount']) : '',
        'WhatsApp' => bk_phone_show($b['lead_phone']), 'Email' => $b['lead_email']]); ?>
    <p class="acts"><a class="bk-btn line small" href="?id=<?= $id ?>&amp;edit">Edit details</a> <a class="bk-btn line small" href="https://wa.me/<?= bk_h($b['lead_phone']) ?>" target="_blank" rel="noopener noreferrer">WhatsApp chat</a></p>
  </aside>

  <div class="decide">
    <?php if (in_array($b['status'], ['submitted', 'changes'], true)): ?>
    <h2>Your decision</h2>
    <?= ba_form('confirmed') ?><button class="bk-btn">Confirm booking</button></form>
    <?= ba_form('changes') ?>
      <div class="f<?= isset($errors['note']) ? ' bad' : '' ?>"><label for="note">Or ask for a correction</label>
        <select data-into="note" aria-label="Ready-made reasons"><option value="">Pick a reason, or type below</option><?php foreach (BA_REASONS as $r): ?><option><?= $r ?></option><?php endforeach; ?></select>
        <textarea id="note" name="note" maxlength="500" placeholder="What should <?= $first ?> correct?"><?= bk_h($_POST['note'] ?? '') ?></textarea>
        <?php if (isset($errors['note'])): ?><p class="err" role="alert"><?= $errors['note'] ?></p><?php endif; ?></div>
      <button class="bk-btn line">Ask for correction</button>
    </form>
    <?php endif; ?>
    <?php if (in_array($b['status'], $from['rejected'], true)): ?>
    <?= ba_form('rejected', 'data-confirm="Reject this booking? The customer will see that it is closed. You can reopen it later."') ?><button class="bk-btn line danger">Reject this booking</button></form>
    <?php else: ?>
    <h2>After the decision</h2>
    <?= ba_form('reopen') ?><button class="bk-btn line">Reopen this booking</button></form>
    <?php if ($people && !$b['ids_deleted_at']): ?>
    <p>When the trip is over, delete the ID photos and numbers. You should not keep them longer than you need.</p>
    <?= ba_form('delete_ids', 'data-confirm="Delete all ID photos and ID numbers of this booking? This cannot be undone."') ?><button class="bk-btn line danger">Delete ID photos and numbers</button></form>
    <?php elseif ($b['ids_deleted_at']): ?>
    <p>ID photos and numbers were deleted <?= ba_when($b['ids_deleted_at']) ?>.</p>
    <?php endif; endif; ?>
  </div>
  </div>
</main>
<?php
    ba_end();
}

// ---------------------------------------------------------------- the list

$counts = bk_query('SELECT status, COUNT(*) FROM bookings GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$q = bk_str($_GET['q'] ?? '');
$tab = bk_str($_GET['status'] ?? '');
if (!isset(BK_STATUS[$tab]) && $tab !== 'all') {
    $tab = empty($counts['submitted']) ? 'all' : 'submitted'; // open on the work that is waiting
}
$where = '1';
$args = [];
$also = ''; // extra columns
$order = $tab === 'submitted' ? 'b.submitted_at' : 'b.id DESC';
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $digits = preg_match('/[a-z]/i', $q) ? '' : preg_replace('/\D/', '', $q); // a booking ID is not part of a phone number
    $where = '(b.lead_name LIKE ? OR b.lead_email LIKE ? OR b.trip_name LIKE ? OR b.lead_phone LIKE ? OR b.id = ?
        OR EXISTS (SELECT 1 FROM booking_participants p WHERE p.booking_id = b.id AND p.name LIKE ?)
        OR EXISTS (SELECT 1 FROM booking_payments p WHERE p.booking_id = b.id AND p.txn_id LIKE ?))';
    $args = [$like, $like, $like, strlen($digits) >= 4 ? "%$digits%" : '-', preg_match('/^(?:RMR-?)?0*(\d{1,9})$/i', $q, $m) ? (int) $m[1] : 0, $like, $like];
    // The person who booked comes first, best when a name starts with the search. For a match on another traveller, the list says who.
    $also = ', (SELECT p.name FROM booking_participants p WHERE p.booking_id = b.id AND p.name LIKE ? ORDER BY p.position LIMIT 1) AS found,
        b.lead_name LIKE ? AS lead_found';
    $order = "CONCAT(' ', b.lead_name) LIKE ? DESC, lead_found DESC, b.id DESC";
    $args = array_merge([$like, $like], $args, ['% ' . substr($like, 1)]);
} elseif ($tab !== 'all') {
    $where = 'b.status = ?';
    $args = [$tab];
}
$page = max(1, (int) bk_str($_GET['page'] ?? ''));
$rows = bk_query("SELECT b.*$also FROM bookings b WHERE $where ORDER BY $order"
    . ' LIMIT ' . (BA_PER_PAGE + 1) . ' OFFSET ' . ($page - 1) * BA_PER_PAGE, $args)->fetchAll();
$more = count($rows) > BA_PER_PAGE;
$rows = array_slice($rows, 0, BA_PER_PAGE);
$link = fn(int $p): string => bk_h('?' . http_build_query(($q !== '' ? ['q' => $q] : ['status' => $tab]) + ['page' => $p]));

ba_page('Bookings'); ?>
<main class="bk team">
  <div class="title"><h1>Bookings</h1><a class="bk-btn" href="?new">New booking</a></div>
  <?php if (!$counts): ?>
  <p>No bookings yet. After a customer pays, create the booking here and send them the link.</p>
  <?php else: ?>
  <form class="find" role="search"><input type="search" name="q" value="<?= bk_h($q) ?>" aria-label="Search bookings" placeholder="Name, phone, trip, booking ID or transaction ID"><button class="bk-btn line">Search</button></form>
  <?php if ($q !== ''): ?>
  <p class="found"><?= $rows ? 'Results' : 'Nothing found' ?> for “<?= bk_h($q) ?>” <a class="bk-btn line small" href="booking-admin.php">Show all bookings</a></p>
  <?php else: ?>
  <ul class="tabs"><?php foreach (BK_STATUS + ['all' => 'All'] as $k => $label): ?>
    <li><a class="<?= $k ?>" href="?status=<?= $k ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?>><?= $label ?> <b><?= $k === 'all' ? array_sum($counts) : (int) ($counts[$k] ?? 0) ?></b></a></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <?php if (!$rows && $q === ''): ?><p class="found">Nothing here right now.</p><?php endif; ?>
  <ul class="rows"><?php foreach ($rows as $r): ?>
    <li><a href="?id=<?= $r['id'] ?>">
      <span><b><?= bk_h($r['lead_name']) ?></b><?= bk_phone_show($r['lead_phone']) ?><?php if (!empty($r['found']) && !$r['lead_found']): ?><br>Traveller: <?= bk_h($r['found']) ?><?php endif; ?></span>
      <span><b><?= bk_h($r['trip_name']) ?></b><?= bk_day($r['travel_date']) ?>, <?= $r['travellers'] == 1 ? '1 traveller' : (int) $r['travellers'] . ' travellers' ?></span>
      <span><?= ba_tag($r['status']) ?><?= ucfirst(ba_since($r)) ?></span></a></li><?php endforeach; ?></ul>
  <?php if ($page > 1 || $more): ?>
  <p class="acts"><?php if ($page > 1): ?><a class="bk-btn line small" href="<?= $link($page - 1) ?>">Newer bookings</a><?php endif; ?> <?php if ($more): ?><a class="bk-btn line small" href="<?= $link($page + 1) ?>">Older bookings</a><?php endif; ?></p>
  <?php endif; endif; ?>
</main>
<?php
ba_end();
