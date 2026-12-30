<?php
/**
 * Shared enquiry storage, used by every *-enquiry-mail.send.php handler.
 *
 *  1. Posts the enquiry to the Google Sheet.
 *  2. Emails it to the team, and says if the sheet step failed.
 *  No copy is kept on the web server.
 *
 * Secrets live in config.local.php (not in git). See config.local.example.php.
 * Nothing here ever stops the visitor from seeing the thank-you page.
 */

function enquiry_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = dirname(__DIR__) . '/config.local.php';
        $cfg = is_file($file) ? (array) include $file : [];
    }
    return $cfg;
}

/** Stop spreadsheet apps running a cell that starts with = + - @ */
function enquiry_safe_cell($v): string
{
    $v = str_replace(["\r", "\n"], ' ', (string) $v);
    return preg_match('/^[=+\-@\t]/', $v) ? "'" . $v : $v;
}

function save_enquiry(string $date, array $data, ?array $cfg = null): array
{
    $cfg = $cfg ?? enquiry_config();
    $status = ['sheet' => false, 'mail' => false];

    // 1. Google Sheet
    if (!empty($cfg['sheet_webhook_url'])) {
        $payload = $data;
        if (!empty($cfg['sheet_webhook_secret'])) {
            $payload['secret'] = $cfg['sheet_webhook_secret'];
        }
        $ch = curl_init($cfg['sheet_webhook_url']);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_USERAGENT      => 'RoamersWebsite/1.0',
        ]);
        $res  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $status['sheet'] = ($res !== false && $code >= 200 && $code < 400);
    }

    // 2. Email alert to the team
    $status['mail'] = enquiry_send_alert($date, $data, $status, $cfg);

    if (!$status['sheet'] || !$status['mail']) {
        error_log('[roamers enquiry] ' . json_encode($status) . ' for ' . ($data['destination'] ?? ''));
    }
    if (!$status['sheet'] && !$status['mail']) {
        // Last resort so the enquiry is not lost
        error_log('[roamers enquiry lost-copy] ' . $date . ' ' . json_encode($data));
    }
    return $status;
}

function enquiry_send_alert(string $date, array $data, array $status, array $cfg, ?string $subject = null): bool
{
    if (empty($cfg['mail_user']) || empty($cfg['mail_pass']) || empty($cfg['alert_to'])) {
        return false;
    }
    $root = dirname(__DIR__) . '/PHPMailer/src/';
    if (!is_file($root . 'PHPMailer.php')) {
        return false;
    }
    require_once $root . 'Exception.php';
    require_once $root . 'PHPMailer.php';
    require_once $root . 'SMTP.php';

    try {
        $m = new PHPMailer\PHPMailer\PHPMailer(true);
        $m->CharSet    = 'UTF-8';
        $m->isSMTP();
        $m->Host       = $cfg['mail_host'] ?? 'smtp.gmail.com';
        $m->SMTPAuth   = true;
        $m->Username   = $cfg['mail_user'];
        $m->Password   = $cfg['mail_pass'];
        $m->SMTPSecure = 'tls';
        $m->Port       = (int) ($cfg['mail_port'] ?? 587);
        $m->Timeout    = 10;
        $m->setFrom($cfg['mail_user'], 'Roamers Enquiries');
        $m->addAddress($cfg['alert_to']);
        if (filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            $m->addReplyTo($data['email'], $data['name'] ?? '');
        }
        $m->Subject = $subject ?? 'New enquiry: ' . preg_replace('/[\r\n]+/', ' ', $data['destination'] ?? 'Roamers')
                    . ' - ' . preg_replace('/[\r\n]+/', ' ', $data['name'] ?? '');

        $lines = ['Received: ' . $date];
        foreach ($data as $k => $v) {
            $lines[] = ucfirst(str_replace('_', ' ', $k)) . ': ' . $v;
        }
        if (!$status['sheet']) {
            $lines[] = '';
            $lines[] = 'WARNING: this enquiry did NOT reach the Google Sheet. Add it by hand.';
        }
        $m->Body = implode("\n", $lines);
        $m->send();
        return true;
    } catch (Throwable $e) {
        return false;
    }
}
