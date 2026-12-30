<?php
/**
 * Shared code for the "Complete your booking" flow.
 *   complete-booking.php - the customer's private form
 *   booking-admin.php    - the team's page
 * Settings (db_*, booking_upload_dir, site_url) live in config.local.php.
 */
require_once __DIR__ . '/enquiry-store.php';

// Hosting servers usually run on UTC. The team and the customers read Indian time.
date_default_timezone_set('Asia/Kolkata');

const BK_MAX_TRAVELLERS = 20;
const BK_MAX_PAYMENTS   = 5;
const BK_MAX_FILE       = 5 * 1024 * 1024;
const BK_MAX_FILES      = 80; // per booking, so one link cannot fill the disk
const BK_TOO_LARGE      = 'This file is too large. Add a photo or screenshot of it instead.';

// Saved value => what people see
const BK_METHODS   = ['UPI' => 'UPI', 'Bank Transfer' => 'Bank transfer', 'Card' => 'Card', 'Cash' => 'Cash', 'Others' => 'Other'];
const BK_GENDERS   = ['Male' => 'Male', 'Female' => 'Female', 'Others' => 'Other'];
const BK_RELATIONS = ['Parent' => 'Parent', 'Spouse' => 'Husband or wife', 'Sibling' => 'Brother or sister', 'Friend' => 'Friend', 'Others' => 'Other'];
const BK_ID_TYPES  = ['Aadhaar Card' => 'Aadhaar', 'Passport' => 'Passport', 'Driving Licence' => 'Driving licence', 'Voter ID' => 'Voter ID'];
// In the order the team needs to act on them
const BK_STATUS    = ['submitted' => 'To review', 'changes' => 'Correction asked', 'pending' => 'Waiting for customer',
                      'confirmed' => 'Confirmed', 'rejected' => 'Rejected'];
const BK_WHATSAPP  = '918122121066';
const BK_PHONE     = '+91 81221 21066';

// ---------------------------------------------------------------- database

function bk_db(): PDO
{
    static $db = null;
    if ($db === null) {
        $c = enquiry_config();
        $db = new PDO(
            'mysql:host=' . ($c['db_host'] ?? 'localhost') . ';port=' . (int) ($c['db_port'] ?? 3306)
                . ';dbname=' . ($c['db_name'] ?? 'roamers') . ';charset=utf8mb4',
            $c['db_user'] ?? '',
            $c['db_pass'] ?? '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
             PDO::ATTR_EMULATE_PREPARES => false]
        );
        $db->exec("SET time_zone = '+05:30'");
    }
    return $db;
}

function bk_query(string $sql, array $args = []): PDOStatement
{
    $st = bk_db()->prepare($sql);
    $st->execute($args);
    return $st;
}

function bk_insert(string $table, array $row): void
{
    bk_query("INSERT INTO $table (" . implode(', ', array_keys($row)) . ') VALUES ('
        . implode(', ', array_fill(0, count($row), '?')) . ')', array_values($row));
}

// ---------------------------------------------------------------- responses

function bk_headers(): void
{
    header('Cache-Control: no-store, private');
    header('X-Robots-Tag: noindex, nofollow');
}

function bk_wants_json(): bool
{
    return strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
}

function bk_json(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    $body = (string) json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    if (!ini_get('zlib.output_compression')) {
        header('Content-Length: ' . strlen($body)); // so the browser knows the answer is complete, see below
    }
    echo $body;
}

/** Lets the customer's page move on before slow work such as sending an email. */
function bk_finish_response(): void
{
    ignore_user_abort(true);
    foreach (['fastcgi_finish_request', 'litespeed_finish_request'] as $finish) {
        if (function_exists($finish)) {
            $finish();
            return;
        }
    }
    while (ob_get_level()) {
        ob_end_flush();
    }
    flush();
}

/** A plain message instead of a stack trace. The details go to the PHP error log. */
function bk_handle_errors(bool $site = false): void
{
    ini_set('display_errors', '0');
    set_exception_handler(function (Throwable $e) use ($site) {
        error_log('[roamers booking] ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
        $text = 'This is a problem on our side, not yours. Try again in a few minutes, or message us on WhatsApp at ' . BK_PHONE . '.';
        if (headers_sent()) {
            exit($text);
        }
        if (bk_wants_json()) {
            bk_json(['error' => $text], 500);
            exit;
        }
        http_response_code(500);
        bk_page_start('Something went wrong', $site);
        echo '<main class="bk one"><h1>Something went wrong</h1><p>', bk_h($text), '</p></main>';
        bk_page_end();
    });
}

// ---------------------------------------------------------------- reading and showing values

function bk_h($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** One trimmed value from user input. Anything that is not text becomes ''. */
function bk_str($v): string
{
    return is_string($v) ? trim($v) : '';
}

function bk_len(string $v): int
{
    return function_exists('mb_strlen') ? mb_strlen($v, 'UTF-8') : strlen($v);
}

function bk_ref($id): string
{
    return 'RMR-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

/** Digits with country code. A 10 digit number without one is treated as Indian. Null if it cannot be a number. */
function bk_phone(string $raw): ?string
{
    $d = preg_replace('/\D/', '', $raw);
    if (preg_match('/^\s*(\+|00)/', $raw)) {
        $d = ltrim($d, '0');
    } else {
        if (strlen($d) === 11 && $d[0] === '0') {
            $d = substr($d, 1);
        }
        if (strlen($d) < 10) {
            return null;
        }
        $d = strlen($d) === 10 ? '91' . $d : $d;
    }
    if (strpos($d, '91') === 0 && strlen($d) !== 12) { // Indian number with a digit missing or extra
        return null;
    }
    return preg_match('/^[1-9]\d{7,14}$/', $d) ? $d : null;
}

/** 919876543210 => +91 98765 43210 */
function bk_phone_show(string $d): string
{
    return preg_match('/^91(\d{5})(\d{5})$/', $d, $m) ? "+91 $m[1] $m[2]" : ($d === '' ? '' : '+' . $d);
}

/** 120000.00 => ₹1,20,000 */
function bk_money($v): string
{
    [$n, $paise] = explode('.', number_format((float) $v, 2, '.', ''));
    return '₹' . preg_replace('/(\d)(?=(\d\d)+\d$)/', '$1,', $n) . ($paise === '00' ? '' : '.' . $paise);
}

/** 2027-01-10 => Sun, 10 Jan 2027 */
function bk_day(string $date, string $format = 'D, j M Y'): string
{
    return date($format, strtotime($date));
}

function bk_date(string $raw): ?string
{
    $d = DateTime::createFromFormat('!Y-m-d', $raw);
    return $d && $d->format('Y-m-d') === $raw ? $raw : null;
}

/** Aadhaar numbers end in a check digit (Verhoeff), so a mistyped number can be caught. */
function bk_aadhaar_ok(string $digits): bool
{
    if (!preg_match('/^[2-9]\d{11}$/', $digits)) {
        return false;
    }
    $d = ['0123456789', '1234067895', '2340178956', '3401289567', '4012395678',
          '5987604321', '6598710432', '7659821043', '8765932104', '9876543210'];
    $p = ['0123456789', '1576283094', '5803796142', '8916043527', '9453126870', '4286573901', '2793806415', '7046913258'];
    $c = 0;
    foreach (str_split(strrev($digits)) as $i => $n) {
        $c = (int) $d[$c][(int) $p[$i % 8][(int) $n]];
    }
    return $c === 0;
}

// ---------------------------------------------------------------- photos and PDFs (kept outside the public folder)

function bk_upload_dir(): string
{
    static $dir = null;
    if ($dir === null) {
        $d = rtrim((string) (enquiry_config()['booking_upload_dir'] ?? ''), '/');
        if ($d === '' || !is_dir($d) || !is_writable($d)) {
            throw new RuntimeException('booking_upload_dir is missing or not writable');
        }
        $root = empty($_SERVER['DOCUMENT_ROOT']) ? false : realpath($_SERVER['DOCUMENT_ROOT']); // empty in a terminal
        if ($root && strpos(realpath($d) . '/', $root . '/') === 0) {
            throw new RuntimeException('booking_upload_dir must be outside the public website folder');
        }
        $dir = $d;
    }
    return $dir;
}

/** Returns [extension, ''] for a usable file, or ['', what to tell the customer]. */
function bk_check_upload($f): array
{
    $err = is_array($f) && is_int($f['error'] ?? null) ? $f['error'] : UPLOAD_ERR_NO_FILE;
    if (in_array($err, [UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION], true)) {
        throw new RuntimeException("Server could not receive an upload (error $err)");
    }
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || ($err === UPLOAD_ERR_OK && $f['size'] > BK_MAX_FILE)) {
        return ['', BK_TOO_LARGE];
    }
    if ($err !== UPLOAD_ERR_OK || $f['size'] < 1 || !is_uploaded_file($f['tmp_name'])) {
        return ['', 'The file did not arrive fully. Please add it again.'];
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    $ext = $types[(string) (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'])] ?? '';
    if ($ext === '') {
        return ['', 'We cannot open this type of file. Add a photo (JPG or PNG) or a PDF.'];
    }
    // e-Aadhaar PDFs come locked with a password
    if ($ext === 'pdf' && strpos((string) file_get_contents($f['tmp_name']), '/Encrypt') !== false) {
        return ['', 'This PDF has a password, so our team cannot open it. Add a photo or screenshot of it instead.'];
    }
    return [$ext, ''];
}

/** Names carry the booking they belong to, such as b12-<32 hex>.jpg, so one booking cannot claim another's files. */
function bk_store_upload($bookingId, array $f, string $ext): string
{
    $name = 'b' . (int) $bookingId . '-' . bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], bk_upload_dir() . '/' . $name)) {
        throw new RuntimeException('Could not store an upload');
    }
    chmod(bk_upload_dir() . '/' . $name, 0600);
    return $name;
}

function bk_own_file($bookingId, string $name): bool
{
    return preg_match('/^b' . (int) $bookingId . '-[a-f0-9]{32}\.(jpg|png|webp|pdf)$/', $name) === 1 && bk_has_file($name);
}

function bk_booking_files($bookingId): array
{
    return array_map('basename', glob(bk_upload_dir() . '/b' . (int) $bookingId . '-*') ?: []);
}

function bk_has_file(string $name): bool
{
    return $name !== '' && is_file(bk_upload_dir() . '/' . basename($name));
}

function bk_delete_file(string $name): void
{
    if (bk_has_file($name)) {
        unlink(bk_upload_dir() . '/' . basename($name));
    }
}

/** Removes photos that were added to a form but never submitted, once they are 14 days old. */
function bk_delete_abandoned_files(): void
{
    $used = bk_query("SELECT file FROM booking_payments UNION SELECT id_file FROM booking_participants
                      UNION SELECT id_file_back FROM booking_participants")->fetchAll(PDO::FETCH_COLUMN);
    foreach (glob(bk_upload_dir() . '/b*-*') ?: [] as $path) {
        if (preg_match('/^b\d+-[a-f0-9]{32}\.\w+$/', basename($path)) && !in_array(basename($path), $used, true)
            && filemtime($path) < time() - 14 * 86400) {
            unlink($path);
        }
    }
}

// ---------------------------------------------------------------- links and messages

function bk_base_url(): string
{
    $base = rtrim((string) (enquiry_config()['site_url'] ?? ''), '/');
    if ($base === '') {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $base = ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    }
    return $base;
}

function bk_link(array $b): string
{
    return bk_base_url() . '/complete-booking?t=' . $b['token'];
}

/** WhatsApp chat with the customer, with the message that suits where the booking stands. */
function bk_whatsapp(array $b): string
{
    $trip = $b['trip_name'] . ', ' . bk_day($b['travel_date']);
    $msg = 'Hi ' . strtok($b['lead_name'], ' ') . ",\n\n";
    if ($b['status'] === 'confirmed') {
        $msg .= "Your booking with *Roamers* is *confirmed*!\n\nTrip: $trip\nBooking ID: " . bk_ref($b['id'])
            . "\n\nLooking forward to hosting you!";
    } elseif ($b['status'] === 'changes') {
        $msg .= "We need a small correction before we can confirm your *Roamers* booking for $trip.\n\n{$b['admin_note']}\n\n"
            . "Please correct it here. Everything else you sent is still filled in:\n" . bk_link($b);
    } else {
        $msg .= "You're now one step closer to *confirming your booking* with *Roamers*.\n\n$trip\n\n"
            . "To proceed further, we'll need a few additional details from your end.\n\n"
            . "Note: Please keep your payment screenshot and Aadhaar Card or any valid Government ID handy while filling the details.\n\n"
            . "Complete your booking:\n" . bk_link($b)
            . "\n\nOnce done, our team will take it forward and confirm your booking shortly.\n\nLooking forward to hosting you!";
    }
    return 'https://wa.me/' . $b['lead_phone'] . '?text=' . rawurlencode($msg);
}

// ---------------------------------------------------------------- page shell

/** The site's own header or footer, with the 200 to 550 KB logo files swapped for light copies. */
function bk_site_part(string $file): string
{
    ob_start();
    include __DIR__ . '/' . $file;
    return strtr(ob_get_clean(), [
        'assets/img/Logo/Roamers%20Logo-01.png' => 'assets/img/Logo/roamers-logo-240.webp',
        'assets/img/Logo/Roamers.png'           => 'assets/img/Logo/roamers-wide-390.webp',
    ]);
}

function bk_asset(string $path): string
{
    return $path . '?v=' . filemtime(dirname(__DIR__) . '/' . $path);
}

/** $site = true: a customer page with the site's header and footer. false: the team's page. */
function bk_page_start(string $title, bool $site = false): void
{
    $GLOBALS['bk_site'] = $site; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="same-origin">
<meta name="theme-color" content="#4ec0db">
<title><?= bk_h($title) ?> | Roamers</title>
<link rel="icon" href="assets/img/icon/fav-icon-180.png">
<link rel="apple-touch-icon" href="assets/img/icon/fav-icon-180.png">
<link rel="stylesheet" href="<?= bk_asset('assets/css/booking.css') ?>">
<?php if ($site): // the preview WhatsApp shows under the link; no personal details in it ?>
<meta property="og:type" content="website">
<meta property="og:title" content="Complete your Roamers booking">
<meta property="og:description" content="Add your payment proof and traveller details to confirm your trip.">
<meta property="og:image" content="<?= bk_h(bk_base_url()) ?>/assets/img/Logo/roamers-share.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" media="print" onload="this.media='all'">
<?php endif; ?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Heebo:wght@400;500;700&display=swap"<?= $site ? ' media="print" onload="this.media=\'all\'"' : '' ?>>
</head>
<body class="bk-page<?= $site ? ' bk-site' : '' ?>">
<?php
    echo $site ? bk_site_part('header.php') : '';
}

function bk_page_end(): void
{
    if (!empty($GLOBALS['bk_site'])) {
        // Customers type ID details here, so the footer's outside widgets and sliders are left out.
        // Only Bootstrap's script stays, for the phone menu.
        $html = preg_replace('#<script\b[^>]*\bsrc="(?!https://cdn\.jsdelivr\.net/npm/bootstrap@)[^>]*>\s*</script>#i', '', bk_site_part('footer.php'));
        echo preg_replace('#<!DOCTYPE[^>]*>|</?(?:html|head|body)\b[^>]*>|<title>.*?</title>|<meta\b[^>]*>|<link\b[^>]*>#is', '', $html);
    }
    echo "\n</body>\n</html>";
}
