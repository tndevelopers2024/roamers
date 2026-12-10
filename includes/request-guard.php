<?php
/**
 * Shared protection for form handlers.
 *
 *  request_guard()   - blocks bots (hidden "hp_website" field) and floods (rate limit per visitor).
 *  html_escape_post() - escapes every posted value so it is safe inside an HTML email.
 *  save_upload()     - accepts only pdf/jpg/png up to 5 MB, stores it under a random name.
 */

function guard_client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $first = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) {
            $ip = $first;
        }
    }
    return $ip;
}

function request_guard(int $max = 10, int $windowSeconds = 600): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    // Honeypot: real visitors never see or fill this field
    if (!empty($_POST["hp_website"])) {
        http_response_code(400);
        exit('Request rejected.');
    }
    $dir = sys_get_temp_dir() . '/roamers-rate';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $file = $dir . '/' . hash('sha256', guard_client_ip());
    $now = time();
    $hits = [];
    if (is_file($file)) {
        $hits = array_filter(array_map('intval', (array) file($file, FILE_IGNORE_NEW_LINES)),
            fn($t) => $t > $now - $windowSeconds);
    }
    if (count($hits) >= $max) {
        http_response_code(429);
        header('Retry-After: ' . $windowSeconds);
        exit('Too many submissions. Please wait a few minutes, or WhatsApp us on +91 81221 21066.');
    }
    $hits[] = $now;
    @file_put_contents($file, implode("\n", $hits), LOCK_EX);
}

function html_escape_post(): void
{
    $esc = function ($v) use (&$esc) {
        return is_array($v) ? array_map($esc, $v) : htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    };
    $_POST = array_map($esc, $_POST);
}

/** Returns the public file name, or null if the file is not allowed. */
function save_upload(string $field, string $folder = 'Document'): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['size'] <= 0 || $f['size'] > 5 * 1024 * 1024 || !is_uploaded_file($f['tmp_name'])) {
        return null;
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($types[$mime])) {
        return null;
    }
    $dir = dirname(__DIR__) . '/' . $folder;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $name = bin2hex(random_bytes(12)) . '-' . time() . '.' . $types[$mime];
    return move_uploaded_file($f['tmp_name'], $dir . '/' . $name) ? $name : null;
}
