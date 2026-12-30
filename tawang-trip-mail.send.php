<?php
session_start();
date_default_timezone_set('Asia/Kolkata');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['submit']) || isset($_POST['name']))) {
    $safeCell = static function ($v): string {
        $v = str_replace(["\r", "\n"], ' ', trim((string) $v));
        return preg_match('/^[=+\-@\t]/', $v) ? "'" . $v : $v;
    };

    $normalizePhone = static function ($raw) use ($safeCell): string {
        $val = trim((string) $raw);
        if ($val === '') {
            return '';
        }
        $digits = preg_replace('/\D+/', '', $val);
        if (strlen($digits) === 10) {
            return $safeCell('+91 ' . $digits);
        }
        if (strlen($digits) === 12 && strpos($digits, '91') === 0) {
            return $safeCell('+91 ' . substr($digits, 2));
        }
        return $safeCell($val);
    };

    $phone = $normalizePhone($_POST['phone'] ?? '');

    // 1. Collect Data (updated Tawang fields + payment details + Google Sheet tab routing)
    $date = date('Y-m-d H:i:s');
    $post_data = [
        'sheet'              => trim($_POST['sheet'] ?? 'Tawang Trip'),
        'sheetName'          => trim($_POST['sheet'] ?? 'Tawang Trip'),
        'tab'                => trim($_POST['sheet'] ?? 'Tawang Trip'),
        'submitted_at'       => $date,
        'destination'        => $safeCell($_POST['destination'] ?? 'Tawang'),
        'name'               => $safeCell($_POST['name'] ?? ''),
        'email'              => $safeCell($_POST['email'] ?? ''),
        'phone'              => $phone,
        'gender'             => $safeCell($_POST['gender'] ?? ''),
        'address'            => $safeCell($_POST['address'] ?? ''),
        'emergency_name'     => $safeCell($_POST['emergency_name'] ?? ''),
        'emergency_relation' => $safeCell($_POST['emergency_relation'] ?? ''),
        'emergency_phone'    => $normalizePhone($_POST['emergency_phone'] ?? ''),
        'nationality'        => $safeCell($_POST['nationality'] ?? ''),
        'id_type'            => $safeCell($_POST['id_type'] ?? ''),
        'id_number'          => $safeCell(strtoupper(trim((string) ($_POST['id_number'] ?? '')))),
        'payment_method'     => $safeCell($_POST['payment_method'] ?? ''),
        'txn_id'             => $safeCell(strtoupper(trim((string) ($_POST['txn_id'] ?? '')))),
    ];

    // 2. Same Google Apps Script Webhook URL as andaman-enquiry-mail.send.php
    $google_webhook_url = 'https://script.google.com/macros/s/AKfycbyh4iGvw6-G3zoSZ1m5hnNG4iPOSY3jx0LeOfxjdFrgvms5Q3tWH8GU-XSKgkc-NqyWnw/exec';

    // 3. Store in Google Sheets (new tab via sheet/sheetName/tab parameter)
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $google_webhook_url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'RoamersWebsite/1.0');

    $result = curl_exec($ch);
    curl_close($ch);
    ?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Enquiry Received - Roamers | Tawang Trip</title>
        <link rel="shortcut icon" href="assets/img/icon/fav-icon.png" type="image/x-icon" sizes="192x192">
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;700;800&family=Plus+Jakarta+Sans:wght@400;600&display=swap"
            rel="stylesheet">
        <style>
            body {
                background-color: #f8fbff;
                font-family: 'Plus Jakarta Sans', sans-serif;
                display: flex;
                align-items: center;
                justify-content: center;
                height: 100vh;
                margin: 0;
                background-image: radial-gradient(at 0% 0%, rgba(78, 192, 219, 0.1) 0px, transparent 50%);
            }

            .thankyou-card {
                background: white;
                padding: 60px 40px;
                border-radius: 40px;
                box-shadow: 0 40px 80px rgba(9, 64, 103, 0.1);
                text-align: center;
                max-width: 500px;
                width: 90%;
            }

            .icon {
                width: 90px;
                height: 90px;
                background: #4ec0db;
                color: white;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 45px;
                margin: 0 auto 30px;
                background: linear-gradient(135deg, #4ec0db 0%, #094067 100%);
            }

            h1 {
                color: #094067;
                margin-bottom: 20px;
                font-size: 32px;
                font-weight: 800;
                font-family: 'Outfit', sans-serif;
            }

            p {
                color: #5f6c7b;
                margin-bottom: 40px;
                line-height: 1.8;
                font-size: 17px;
            }

            .btn {
                display: inline-block;
                background: #094067;
                color: white;
                padding: 18px 45px;
                border-radius: 50px;
                text-decoration: none;
                font-weight: 700;
                transition: all 0.3s;
                text-transform: uppercase;
                letter-spacing: 1px;
            }

            .btn:hover {
                background: #4ec0db;
                transform: translateY(-3px);
            }
        </style>
    </head>

    <body>
        <div class="thankyou-card">
            <div class="icon">✓</div>
            <h1>All Set!</h1>
            <p>Thanks <strong><?php echo htmlspecialchars($post_data['name'], ENT_QUOTES, 'UTF-8'); ?></strong>! Your Tawang trip details have been submitted and synced to our records. Our team will contact you shortly.</p>
            <a href="tawang.php" class="btn">Back to Tawang</a>
        </div>
    </body>

    </html>
    <?php
} else {
    header("Location: tawang-trip-form.php");
    exit();
}
?>
