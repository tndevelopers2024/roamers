<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tawang Trip Form - Roamers | Plan Your Adventure</title>
    <meta name="description" content="Complete your Tawang trip traveller registration and payment details with Roamers.">
    <link rel="shortcut icon" href="assets/img/icon/fav-icon.png" type="image/x-icon" sizes="192x192">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --primary: #4ec0db;
            --secondary: #4ec0db;
            --accent: #ef4565;
            --text: #5f6c7b;
            --bg: #fffffe;
            --white: #ffffff;
            --glass: rgba(255, 255, 255, 0.92);
            --border: rgba(78, 192, 219, 0.2);
            --shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08);
            --glow: 0 0 15px rgba(78, 192, 219, 0.3);
        }

        * {
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f7f7f7;
            margin: 0;
            padding: 0;
            color: var(--text);
            overflow-x: hidden;
        }

        .page-wrapper {
            padding: 30px;
            min-height: auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .enquiry-container {
            width: 100%;
            max-width: 550px;
            background: var(--glass);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border-radius: 40px;
            overflow: hidden;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            display: flex;
            flex-direction: row;
            animation: containerReveal 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes containerReveal {
            from {
                opacity: 0;
                transform: translateY(40px) scale(0.98);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .form-section {
            flex: 1.6;
            padding: 50px 45px;
            background: var(--white);
            position: relative;
        }

        .section-header {
            margin-bottom: 32px;
            text-align: center;
        }

        .section-header h1 {
            font-size: 28px;
            margin: 0 0 8px 0;
            font-weight: 800;
            font-family: 'Outfit', sans-serif;
            color: #1f2327;
        }

        .section-header p {
            margin: 0;
            font-size: 15px;
            color: var(--text);
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 700;
            color: #4ec0db;
            letter-spacing: 0.3px;
        }

        .form-group label .req-star {
            color: var(--accent);
            margin-left: 2px;
        }

        .field-hint {
            display: block;
            margin-top: 6px;
            font-size: 12px;
            color: #64748b;
            padding-left: 4px;
            line-height: 1.4;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
            height: 52px;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
        }

        .input-wrapper i.field-icon {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #4ec0db;
            transition: all 0.3s;
            font-size: 16px;
            pointer-events: none;
            z-index: 2;
        }

        .input-wrapper input,
        .input-wrapper select {
            width: 100% !important;
            height: 100% !important;
            padding: 0 42px 0 52px;
            border: none !important;
            border-radius: 0 !important;
            font-size: 15px;
            font-weight: 500;
            background: transparent !important;
            outline: none !important;
            color: #1f2327;
            position: relative;
            z-index: 1;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
        }

        .input-wrapper select option[value=""] {
            color: #94a3b8;
        }

        .input-wrapper .dropdown-icon {
            position: absolute;
            right: 20px;
            left: auto;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 14px;
            pointer-events: none;
            z-index: 2;
            transition: all 0.3s;
        }

        .input-wrapper:focus-within .dropdown-icon {
            color: var(--secondary);
            transform: translateY(-50%) rotate(180deg);
        }

        .input-wrapper:focus-within {
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(78, 192, 219, 0.1), var(--glow);
        }

        .input-wrapper:focus-within i.field-icon {
            color: var(--secondary);
            transform: translateY(-50%) scale(1.1);
        }

        .whatsapp-wrapper {
            display: flex;
            align-items: center;
            border: 1.5px solid #cbd5e1;
            border-radius: 16px;
            overflow: hidden;
            background: #ffffff;
            transition: all 0.3s;
            height: 52px;
        }

        .whatsapp-wrapper:focus-within {
            border-color: var(--secondary);
            box-shadow: 0 0 0 4px rgba(78, 192, 219, 0.1), var(--glow);
        }

        .country-code {
            display: flex;
            align-items: center;
            padding: 0 16px;
            height: 52px;
            background: #fdfdfd;
            border-right: 1.5px solid #cbd5e1;
            font-weight: 700;
            font-size: 14px;
            color: #1f2327;
            flex-shrink: 0;
        }

        .country-code img {
            width: 22px;
            margin-right: 8px;
            border-radius: 2px;
        }

        .whatsapp-wrapper input {
            flex: 1;
            width: 100%;
            border: none !important;
            padding: 0 18px;
            background: transparent !important;
            font-size: 15px;
            font-weight: 500;
            color: #1f2327;
            outline: none;
            height: 52px;
        }

        .whatsapp-wrapper input:focus {
            box-shadow: none !important;
        }

        /* Validation states */
        .form-group.has-error label {
            color: var(--accent);
        }

        .form-group.has-error .input-wrapper,
        .form-group.has-error .whatsapp-wrapper {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(239, 69, 101, 0.1);
        }

        .form-group.has-error .input-wrapper i.field-icon {
            color: var(--accent);
        }

        .error-msg {
            display: none;
            margin-top: 6px;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--accent);
            padding-left: 4px;
        }

        .form-group.has-error .error-msg {
            display: block;
        }

        .submit-btn {
            position: relative;
            overflow: hidden;
            width: 100%;
            padding: 20px;
            background: #4ec0db;
            color: var(--white);
            border: none;
            border-radius: 20px;
            font-size: 18px;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            margin-top: 10px;
            box-shadow: 0 12px 30px rgba(9, 64, 103, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            font-family: 'Outfit', sans-serif;
        }

        .submit-btn:active {
            transform: translateY(-1px) scale(1);
        }

        @media (max-width: 950px) {
            .enquiry-container {
                flex-direction: column;
                max-width: 550px;
            }

            .form-section {
                padding: 45px 35px;
            }
        }

        @media (max-width: 600px) {
            .page-wrapper {
                padding: 16px 10px 20px;
            }

            .form-section {
                padding: 35px 20px;
            }
        }

        /* .head class (mirrors style.css) */
        .head {
            position: relative;
            font-weight: 700;
            font-size: 32px;
            text-transform: capitalize;
            margin: 0 0 2rem;
            color: #1f2327;
            line-height: 1.4;
            text-align: center;
            font-family: 'Outfit', sans-serif;
        }

        /* Rewind Section */
        .rewind-section {
            padding: 60px 20px 100px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .rewind-title-area {
            text-align: center;
            width: 100%;
        }

        .rewind-title-area h2 {
            font-size: 32px;
            font-weight: 800;
            color: #1a1a1a;
            margin: 0 0 8px 0;
            font-family: 'Outfit', sans-serif;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .journey-nav-container {
            display: flex !important;
            justify-content: center !important;
            gap: 20px !important;
            margin-top: 40px !important;
            width: 100% !important;
            position: relative !important;
            z-index: 1000 !important;
            padding-bottom: 20px !important;
        }

        .journey-nav-btn {
            width: 50px !important;
            height: 50px !important;
            border-radius: 50% !important;
            background: #4ec0db !important;
            color: #fff !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            transition: all 0.3s ease !important;
            box-shadow: 0 4px 15px rgba(78, 192, 219, 0.3) !important;
            border: none !important;
            position: relative !important;
            transform: none !important;
        }

        .rewind-swiper .swiper-wrapper {
            height: 520px;
        }

        .rewind-swiper {
            overflow: visible !important;
            padding: 20px 0;
            width: 100%;
        }

        .rewind-card {
            position: relative;
            height: 500px;
            border-radius: 25px;
            overflow: hidden;
            transition: all 0.4s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            background: #fff;
        }

        .rewind-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .rewind-swiper .swiper-slide {
            cursor: pointer;
        }

        @keyframes bannerReveal {
            from {
                opacity: 0;
                transform: scale(1.04);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes pulseGlow {

            0%,
            100% {
                box-shadow: 0 12px 30px rgba(78, 192, 219, 0.25);
            }

            50% {
                box-shadow: 0 12px 40px rgba(78, 192, 219, 0.5);
            }
        }

        @keyframes shimmer {
            0% {
                background-position: -200% center;
            }

            100% {
                background-position: 200% center;
            }
        }

        .banner-img {
            animation: bannerReveal 1.2s ease-out both;
        }

        .reveal {
            opacity: 0;
            transform: translateY(22px);
            transition: opacity 0.75s ease-out, transform 0.75s ease-out;
            will-change: opacity, transform;
        }

        .reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .input-wrapper:focus-within,
        .whatsapp-wrapper:focus-within {
            transform: translateY(-2px);
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            animation: pulseGlow 1.5s infinite;
        }

        .submit-btn::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 20px;
            background: linear-gradient(90deg, transparent 0%, rgba(255, 255, 255, 0.15) 50%, transparent 100%);
            background-size: 200% auto;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .submit-btn:hover::after {
            opacity: 1;
            animation: shimmer 1.2s linear infinite;
        }

        /* WhatsApp FAB */
        .whatapp {
            background: rgba(180, 193, 180, 0.15);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 6px;
            border-radius: 10px;
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 2147483646;
            display: block;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            animation: fadeInUp1 0.5s ease-in-out forwards;
        }

        .whatapp img {
            width: 30px;
            height: auto;
            animation: zoomPulse 2s infinite ease-in-out;
            transition: transform 0.3s;
            display: block;
        }

        .whatapp:hover {
            background: rgba(255, 255, 255, 0.25);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        }

        @keyframes zoomPulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
            }
        }

        @keyframes fadeInUp1 {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @media (max-width: 768px) {
            .journey-nav-container {
                display: none !important;
            }

            .journey-nav-btn {
                width: 40px !important;
                height: 40px !important;
            }

            .rewind-card {
                height: 380px;
            }

            .rewind-swiper .swiper-wrapper {
                height: 400px !important;
            }

            .rewind-header {
                flex-direction: column;
                align-items: center;
            }

            .rewind-title-area h2 {
                font-size: 28px;
            }
        }
    </style>
</head>

<body>
    <?php include('includes/header.php'); ?>
    <section>
        <!-- Desktop View -->
        <div>
            <img src="assets/img/tawang/banner/tawang-image-13.avif" alt="Tawang Banner"
                class="banner-img d-none d-md-block"
                style="width: 100%; height: 50vh; object-fit: cover; object-position: center; z-index: 0; opacity: 1; margin-top: 68px;">
        </div>

        <!-- Mobile View -->
        <div>
            <img src="assets/img/tawang/banner/tawang-image-13.avif" alt="Tawang Banner Mobile"
                class="banner-img d-block d-md-none"
                style="width: 100%; height: 50vh; object-fit: cover; object-position: center; z-index: 0; opacity: 1; margin-top: 68px;">
        </div>
    </section>

    <div class="page-wrapper">
        <div class="enquiry-container reveal">
            <div class="form-section">
                <div class="section-header reveal">
                    <h1>Tawang</h1>
                    <p class="text-center">Plan Your Trip</p>
                </div>

                <form id="tawangTripForm" action="tawang-trip-mail.send.php" method="POST" novalidate>
                    <input type="hidden" name="destination" value="Tawang">
                    <input type="hidden" name="sheet" value="Tawang Trip">

                    <div class="form-group reveal" data-validate="required" data-error="Full Name is required">
                        <label for="fullName">Full Name <span class="req-star">*</span></label>
                        <div class="input-wrapper">
                            <i class="fa-regular fa-user field-icon"></i>
                            <input type="text" id="fullName" name="name" placeholder="Enter Full Name" autocomplete="name" required>
                        </div>
                        <span class="error-msg">Full Name is required</span>
                    </div>

                    <div class="form-group reveal" data-validate="email" data-error="Valid Email is required">
                        <label for="emailInput">Email <span class="req-star">*</span></label>
                        <div class="input-wrapper">
                            <i class="fa-regular fa-envelope field-icon"></i>
                            <input type="email" id="emailInput" name="email" placeholder="Enter Email Address" autocomplete="email" required>
                        </div>
                        <span class="error-msg">Valid Email is required</span>
                    </div>

                    <div class="form-group reveal" data-validate="phone" data-error="Valid 10-digit Phone number is required">
                        <label for="phoneInput">Phone <span class="req-star">*</span></label>
                        <div class="whatsapp-wrapper">
                            <div class="country-code">
                                <img src="https://flagcdn.com/w40/in.png" alt="India Flag">
                                <span>+91</span>
                            </div>
                            <input type="tel" id="phoneInput" name="phone" placeholder="Enter Phone Number" inputmode="numeric" maxlength="15" autocomplete="tel-national" required>
                        </div>
                        <span class="error-msg">Valid 10-digit Phone number is required</span>
                    </div>

                    <div class="form-group reveal" data-validate="required" data-error="Gender is required">
                        <label for="genderInput">Gender <span class="req-star">*</span></label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-venus-mars field-icon"></i>
                            <select id="genderInput" name="gender" required>
                                <option value="" disabled selected>Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                            <i class="fa-solid fa-chevron-down dropdown-icon"></i>
                        </div>
                        <span class="error-msg">Gender is required</span>
                    </div>

                    <div class="form-group reveal" data-validate="required" data-error="Address is required">
                        <label for="addressInput">Address <span class="req-star">*</span></label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-house field-icon"></i>
                            <input type="text" id="addressInput" name="address" placeholder="Enter Full Address" autocomplete="street-address" required>
                        </div>
                        <span class="error-msg">Address is required</span>
                    </div>

                    <div class="form-group reveal" data-validate="required" data-error="Emergency Contact Name is required">
                        <label for="emergencyNameInput">Emergency Contact Name <span class="req-star">*</span></label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-user-shield field-icon"></i>
                            <input type="text" id="emergencyNameInput" name="emergency_name" placeholder="Enter Emergency Contact Name" required>
                        </div>
                        <span class="error-msg">Emergency Contact Name is required</span>
                    </div>

                    <div class="form-group reveal" data-validate="required" data-error="Relation is required">
                        <label for="relationInput">Relation <span class="req-star">*</span></label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-people-arrows field-icon"></i>
                            <select id="relationInput" name="emergency_relation" required>
                                <option value="" disabled selected>Select Relation</option>
                                <option value="Parent">Parent</option>
                                <option value="Spouse">Spouse</option>
                                <option value="Sibling">Sibling</option>
                                <option value="Friend">Friend</option>
                                <option value="Others">Others</option>
                            </select>
                            <i class="fa-solid fa-chevron-down dropdown-icon"></i>
                        </div>
                        <span class="error-msg">Relation is required</span>
                    </div>

                    <div class="form-group reveal" data-validate="phone" data-error="Emergency Contact Phone is required">
                        <label for="emergencyPhoneInput">Emergency Phone <span class="req-star">*</span></label>
                        <div class="whatsapp-wrapper">
                            <div class="country-code">
                                <img src="https://flagcdn.com/w40/in.png" alt="India Flag">
                                <span>+91</span>
                            </div>
                            <input type="tel" id="emergencyPhoneInput" name="emergency_phone" placeholder="Enter Emergency Phone Number" inputmode="numeric" maxlength="15" required>
                        </div>
                        <span class="error-msg">Emergency Contact Phone is required</span>
                    </div>

                    <div class="form-group reveal" data-validate="required" data-error="Nationality is required">
                        <label for="nationalityInput">Nationality <span class="req-star">*</span></label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-globe field-icon"></i>
                            <select id="nationalityInput" name="nationality" required>
                                <option value="" disabled selected>Select Nationality</option>
                                <option value="Indian">Indian</option>
                                <option value="NRI / OCI">NRI / OCI</option>
                                <option value="Foreign National">Foreign National</option>
                            </select>
                            <i class="fa-solid fa-chevron-down dropdown-icon"></i>
                        </div>
                        <span class="error-msg">Nationality is required</span>
                    </div>

                    <div class="form-group reveal" data-validate="required" data-error="ID proof type is required">
                        <label for="idTypeInput">ID Proof Type <span class="req-star">*</span></label>
                        <div class="input-wrapper">
                            <i class="fa-regular fa-id-card field-icon"></i>
                            <select id="idTypeInput" name="id_type" required>
                                <option value="" disabled selected>Select ID Proof Type</option>
                                <option value="Aadhaar Card">Aadhaar Card</option>
                                <option value="Passport">Passport</option>
                                <option value="Driving Licence">Driving Licence</option>
                                <option value="Voter ID">Voter ID</option>
                                <option value="PAN Card">PAN Card</option>
                            </select>
                            <i class="fa-solid fa-chevron-down dropdown-icon"></i>
                        </div>
                        <span class="error-msg">ID proof type is required</span>
                    </div>

                    <div class="form-group reveal" id="idNumberGroup" data-validate="id_number" data-error="ID number is required">
                        <label for="idNumberInput">ID Proof Number <span class="req-star">*</span></label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-hashtag field-icon"></i>
                            <input type="text" id="idNumberInput" name="id_number" placeholder="Select ID Proof Type first" autocapitalize="characters" required>
                        </div>
                        <small class="field-hint" id="idNumberHint">Choose an ID Proof Type above to enter its matching number.</small>
                        <span class="error-msg" id="idNumberError">ID number is required</span>
                    </div>

                    <div class="form-group reveal" data-validate="required" data-error="Payment type is required">
                        <label for="paymentMethodInput">Payment Type <span class="req-star">*</span></label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-wallet field-icon"></i>
                            <select id="paymentMethodInput" name="payment_method" required>
                                <option value="" disabled selected>Select Payment Type</option>
                                <option value="UPI">UPI</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Card">Card</option>
                                <option value="Cash">Cash</option>
                                <option value="Others">Others</option>
                            </select>
                            <i class="fa-solid fa-chevron-down dropdown-icon"></i>
                        </div>
                        <span class="error-msg">Payment type is required</span>
                    </div>

                    <div class="form-group reveal" id="txnIdGroup" data-validate="txn_id" data-error="Transaction ID is required">
                        <label for="txnIdInput" id="txnIdLabel">Transaction ID <span class="req-star" id="txnReqStar">*</span></label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-receipt field-icon"></i>
                            <input type="text" id="txnIdInput" name="txn_id" placeholder="Select Payment Type first" maxlength="100" autocomplete="off" autocapitalize="characters" spellcheck="false" required>
                        </div>
                        <small class="field-hint" id="txnIdHint">Select a Payment Type above to enter your transaction or reference number.</small>
                        <span class="error-msg" id="txnIdError">Transaction ID is required</span>
                    </div>

                    <button type="submit" class="submit-btn reveal" name="submit">
                        <span>Send My Enquiry</span>
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <section class="rewind-section reveal" style="position: relative; overflow: hidden; padding: 0px 0px 0px 0px;">
        <div class="rewind-header reveal" style="margin-bottom: 50px;">
            <div class="rewind-title-area">
                <h3 class="head" style="text-align: center; margin-bottom: 20px;">
                    <img src="assets/img/valley-of-flowers/fast-backward.png" alt="rewind icon" style="width: 25px;" class="align-start me-2">
                    Roamers Rewind
                    <img src="assets/img/valley-of-flowers/fast-backward.png" alt="rewind icon" style="width: 25px;" class="align-start">
                </h3>
            </div>
        </div>

        <div style="position: relative;">
            <div class="swiper rewind-swiper" style="overflow: visible !important;">
                <div class="swiper-wrapper">
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/tawang-image-1.avif" alt="Tawang Adventure">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/tawang-image-2.avif" alt="Tawang Trip">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/tawang-image-3.avif" alt="Tawang Scenic">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/tawang-image-4.avif" alt="Tawang Journey">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/tawang-image-5.avif" alt="Tawang Beauty">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/tawang-image-6.avif" alt="Tawang Vibes">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/tawang-image-7.avif" alt="Tawang Memories">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/tawang-image-8.avif" alt="Tawang Group">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/tawang-image-9.avif" alt="Tawang Monastery">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/banner/tawang-image-10.avif" alt="Sela Pass">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/banner/tawang-image-11.avif" alt="Tawang Mountains">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/banner/tawang-image-12.avif" alt="Tawang Snow">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/banner/tawang-image-13.avif" alt="Tawang Landscape">
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="rewind-card">
                            <img src="assets/img/tawang/tawang-image-14.avif" alt="Sangti Valley">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="journey-nav-container">
            <div class="journey-nav-btn journey-prev"><i class="fa-solid fa-chevron-left"></i></div>
            <div class="journey-nav-btn journey-next"><i class="fa-solid fa-chevron-right"></i></div>
        </div>
    </section>

    <!-- WhatsApp FAB -->
    <a class="whatapp" href="https://wa.me/message/QYDBK5TO42TGH1" target="_blank" rel="noopener">
        <img src="assets/img/icon/whatsapp.svg" alt="Chat on WhatsApp">
    </a>

    <?php include('includes/footer.php'); ?>

    <script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Scroll reveal animations
            const reveals = document.querySelectorAll('.reveal');
            reveals.forEach((el, idx) => {
                el.style.transitionDelay = Math.min(idx * 0.04, 0.4) + 's';
            });

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.08,
                rootMargin: '0px 0px -20px 0px'
            });

            reveals.forEach(el => observer.observe(el));

            // Dynamic ID Proof Type rules & dummy placeholders
            const ID_PROOF_RULES = {
                'Aadhaar Card': {
                    placeholder: 'e.g. 1234 5678 9012',
                    hint: 'Enter 12-digit Aadhaar number (numbers only, e.g. 1234 5678 9012).',
                    error: 'Enter a valid 12-digit Aadhaar number (e.g. 1234 5678 9012)',
                    inputMode: 'numeric',
                    maxLength: 14,
                    sanitize(v) {
                        const digits = v.replace(/\D/g, '').slice(0, 12);
                        return digits.replace(/(\d{4})(?=\d)/g, '$1 ');
                    },
                    validate(v) {
                        return /^\d{12}$/.test(v.replace(/\s+/g, ''));
                    }
                },
                'Passport': {
                    placeholder: 'e.g. A1234567',
                    hint: 'Enter Passport number (e.g. A1234567).',
                    error: 'Enter a valid Passport number (e.g. A1234567)',
                    inputMode: 'text',
                    maxLength: 12,
                    sanitize(v) {
                        return v.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 12);
                    },
                    validate(v) {
                        const nat = document.getElementById('nationalityInput').value;
                        if (nat === 'Indian') {
                            return /^[A-Z][0-9]{7}$/.test(v);
                        }
                        return /^[A-Z0-9]{6,12}$/.test(v);
                    }
                },
                'Driving Licence': {
                    placeholder: 'e.g. TN01 20200012345',
                    hint: 'Enter Driving Licence number (e.g. TN01 20200012345).',
                    error: 'Enter a valid Driving Licence number (e.g. TN01 20200012345)',
                    inputMode: 'text',
                    maxLength: 18,
                    sanitize(v) {
                        return v.toUpperCase().replace(/[^A-Z0-9\s-]/g, '').slice(0, 18);
                    },
                    validate(v) {
                        const compact = v.replace(/[\s-]/g, '');
                        return /^[A-Z]{2}[0-9]{2}[A-Z0-9]{7,13}$/.test(compact);
                    }
                },
                'Voter ID': {
                    placeholder: 'e.g. ABC1234567',
                    hint: 'Enter 10-character Voter ID (3 letters + 7 digits, e.g. ABC1234567).',
                    error: 'Enter a valid Voter ID number (e.g. ABC1234567)',
                    inputMode: 'text',
                    maxLength: 10,
                    sanitize(v) {
                        return v.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 10);
                    },
                    validate(v) {
                        return /^[A-Z]{3}[0-9]{7}$/.test(v);
                    }
                },
                'PAN Card': {
                    placeholder: 'e.g. ABCDE1234F',
                    hint: 'Enter 10-character PAN number (5 letters + 4 digits + 1 letter, e.g. ABCDE1234F).',
                    error: 'Enter a valid PAN Card number (e.g. ABCDE1234F)',
                    inputMode: 'text',
                    maxLength: 10,
                    sanitize(v) {
                        return v.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 10);
                    },
                    validate(v) {
                        return /^[A-Z]{5}[0-9]{4}[A-Z]$/.test(v);
                    }
                }
            };

            const idTypeInput = document.getElementById('idTypeInput');
            const idNumberInput = document.getElementById('idNumberInput');
            const idNumberHint = document.getElementById('idNumberHint');
            const idNumberError = document.getElementById('idNumberError');
            const idNumberGroup = document.getElementById('idNumberGroup');

            function applyIdTypeConfig(clearOnMismatch = false) {
                const rule = ID_PROOF_RULES[idTypeInput.value];
                if (!rule) {
                    idNumberInput.placeholder = 'Select ID Proof Type first';
                    idNumberInput.inputMode = 'text';
                    idNumberInput.maxLength = 30;
                    idNumberHint.textContent = 'Choose an ID Proof Type above to enter its matching number.';
                    idNumberError.textContent = 'Please select an ID Proof Type and enter the ID number';
                    return;
                }
                idNumberInput.placeholder = rule.placeholder;
                idNumberInput.inputMode = rule.inputMode;
                idNumberInput.maxLength = rule.maxLength;
                idNumberHint.textContent = rule.hint;
                idNumberError.textContent = rule.error;

                if (clearOnMismatch && idNumberInput.value.trim() !== '') {
                    const sanitized = rule.sanitize(idNumberInput.value);
                    idNumberInput.value = rule.validate(sanitized) ? sanitized : '';
                } else if (idNumberInput.value !== '') {
                    idNumberInput.value = rule.sanitize(idNumberInput.value);
                }
            }

            idTypeInput.addEventListener('change', () => {
                applyIdTypeConfig(true);
                idNumberGroup.classList.remove('has-error');
                if (attemptedSubmit) validateGroup(idNumberGroup, true);
            });

            idNumberInput.addEventListener('input', () => {
                const rule = ID_PROOF_RULES[idTypeInput.value];
                if (rule) {
                    idNumberInput.value = rule.sanitize(idNumberInput.value);
                }
            });

            // Dynamic Payment Type & Transaction ID rules + dummy placeholders
            const PAYMENT_RULES = {
                'UPI': {
                    label: 'UPI Transaction ID / UTR',
                    placeholder: 'e.g. 412345678901',
                    hint: 'In GPay, PhonePe, or Paytm, open the payment and copy the 12-digit UPI Ref / UTR number.',
                    error: 'Enter a valid UPI Transaction ID / UTR (min 6 characters)',
                    required: true,
                    sanitize(v) {
                        return v.toUpperCase().replace(/[^A-Z0-9-]/g, '').slice(0, 50);
                    },
                    validate(v) {
                        return /^[A-Z0-9-]{6,50}$/.test(v);
                    }
                },
                'Bank Transfer': {
                    label: 'Bank UTR / Reference Number',
                    placeholder: 'e.g. SBIN00123456789',
                    hint: 'Enter the NEFT / IMPS / RTGS UTR or bank reference number.',
                    error: 'Enter a valid Bank UTR / Reference number (min 6 characters)',
                    required: true,
                    sanitize(v) {
                        return v.toUpperCase().replace(/[^A-Z0-9-]/g, '').slice(0, 50);
                    },
                    validate(v) {
                        return /^[A-Z0-9-]{6,50}$/.test(v);
                    }
                },
                'Card': {
                    label: 'Card Transaction / Reference ID',
                    placeholder: 'e.g. TXN987654321',
                    hint: 'Enter the payment or authorization reference number from your card receipt or SMS.',
                    error: 'Enter a valid Card Transaction / Reference ID (min 4 characters)',
                    required: true,
                    sanitize(v) {
                        return v.toUpperCase().replace(/[^A-Z0-9-]/g, '').slice(0, 50);
                    },
                    validate(v) {
                        return /^[A-Z0-9-]{4,50}$/.test(v);
                    }
                },
                'Cash': {
                    label: 'Cash Receipt / Reference Number',
                    placeholder: 'e.g. CASH-1024 (Optional)',
                    hint: 'Optional for Cash payments. Enter receipt number if available.',
                    error: '',
                    required: false,
                    sanitize(v) {
                        return v.toUpperCase().replace(/[^A-Z0-9-\s]/g, '').slice(0, 50);
                    },
                    validate() {
                        return true;
                    }
                },
                'Others': {
                    label: 'Payment Reference Number',
                    placeholder: 'e.g. REF12345678',
                    hint: 'Enter any transaction or reference number shown on your payment receipt.',
                    error: 'Enter a valid Payment Reference number (min 4 characters)',
                    required: true,
                    sanitize(v) {
                        return v.toUpperCase().replace(/[^A-Z0-9-\s]/g, '').slice(0, 50);
                    },
                    validate(v) {
                        return v.trim().length >= 4;
                    }
                }
            };

            const paymentMethodInput = document.getElementById('paymentMethodInput');
            const txnIdInput = document.getElementById('txnIdInput');
            const txnIdLabel = document.getElementById('txnIdLabel');
            const txnIdHint = document.getElementById('txnIdHint');
            const txnIdError = document.getElementById('txnIdError');
            const txnIdGroup = document.getElementById('txnIdGroup');

            function applyPaymentConfig() {
                const rule = PAYMENT_RULES[paymentMethodInput.value];
                if (!rule) {
                    txnIdLabel.innerHTML = 'Transaction ID <span class="req-star">*</span>';
                    txnIdInput.placeholder = 'Select Payment Type first';
                    txnIdInput.required = true;
                    txnIdHint.textContent = 'Select a Payment Type above to enter your transaction or reference number.';
                    txnIdError.textContent = 'Transaction ID is required';
                    return;
                }
                txnIdLabel.innerHTML = rule.label + (rule.required ? ' <span class="req-star">*</span>' : ' <span style="font-weight:500;color:#64748b;">(Optional)</span>');
                txnIdInput.placeholder = rule.placeholder;
                txnIdInput.required = rule.required;
                txnIdHint.textContent = rule.hint;
                txnIdError.textContent = rule.error;
                if (txnIdInput.value !== '') {
                    txnIdInput.value = rule.sanitize(txnIdInput.value);
                }
            }

            paymentMethodInput.addEventListener('change', () => {
                applyPaymentConfig();
                txnIdGroup.classList.remove('has-error');
                if (attemptedSubmit) validateGroup(txnIdGroup, true);
            });

            txnIdInput.addEventListener('input', () => {
                const rule = PAYMENT_RULES[paymentMethodInput.value];
                if (rule) {
                    txnIdInput.value = rule.sanitize(txnIdInput.value);
                }
            });

            // Field validation
            const form = document.getElementById('tawangTripForm');
            const groups = form.querySelectorAll('.form-group[data-validate]');
            let attemptedSubmit = false;

            function cleanDigits(val) {
                const digits = val.replace(/\D/g, '');
                return digits.length > 10 && digits.startsWith('91') ? digits.slice(-10) : digits;
            }

            function isGroupValid(group) {
                const rule = group.dataset.validate;
                const field = group.querySelector('input:not([type="checkbox"]), select');
                if (!field) return true;
                const val = field.value.trim();

                if (rule === 'email') {
                    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
                }
                if (rule === 'phone') {
                    return cleanDigits(val).length === 10;
                }
                if (rule === 'id_number') {
                    const idRule = ID_PROOF_RULES[idTypeInput.value];
                    if (!idRule) return false;
                    return idRule.validate(val);
                }
                if (rule === 'txn_id') {
                    const payRule = PAYMENT_RULES[paymentMethodInput.value];
                    if (!payRule) return val !== '';
                    return payRule.validate(val);
                }
                return val !== '';
            }

            function validateGroup(group, forceShow = false) {
                if (!group) return true;
                const valid = isGroupValid(group);
                if (valid) {
                    group.classList.remove('has-error');
                } else if (forceShow || attemptedSubmit) {
                    group.classList.add('has-error');
                }
                return valid;
            }

            groups.forEach(group => {
                const field = group.querySelector('input:not([type="checkbox"]), select');
                if (!field) return;
                field.addEventListener('input', () => validateGroup(group));
                field.addEventListener('change', () => validateGroup(group));
                field.addEventListener('blur', () => {
                    if (attemptedSubmit) validateGroup(group, true);
                });
            });

            form.addEventListener('submit', function(e) {
                attemptedSubmit = true;
                let firstInvalid = null;

                groups.forEach(group => {
                    if (!validateGroup(group, true) && !firstInvalid) {
                        firstInvalid = group;
                    }
                });

                if (firstInvalid) {
                    e.preventDefault();
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    const focusEl = firstInvalid.querySelector('input:not([type="checkbox"]), select');
                    if (focusEl) focusEl.focus({ preventScroll: true });
                }
            });

            // Initialize placeholders
            applyIdTypeConfig(false);
            applyPaymentConfig();

            // Rewind Swiper Initialization
            new Swiper('.rewind-swiper', {
                effect: 'coverflow',
                grabCursor: true,
                centeredSlides: true,
                slideToClickedSlide: true,
                loop: true,
                speed: 1000,
                autoplay: {
                    delay: 3500,
                    disableOnInteraction: false,
                },
                coverflowEffect: {
                    rotate: 20,
                    stretch: 0,
                    depth: 100,
                    modifier: 1,
                    slideShadows: false,
                },
                navigation: {
                    nextEl: '.journey-next',
                    prevEl: '.journey-prev',
                },
                breakpoints: {
                    320: {
                        slidesPerView: 1.4,
                        spaceBetween: 30,
                        coverflowEffect: {
                            rotate: 15,
                            depth: 150,
                            modifier: 1,
                        }
                    },
                    640: {
                        slidesPerView: 2.5,
                        spaceBetween: 30,
                        coverflowEffect: {
                            rotate: 20,
                            depth: 100,
                            modifier: 1,
                        }
                    },
                    1024: {
                        slidesPerView: 3,
                        spaceBetween: 50,
                        coverflowEffect: {
                            rotate: 20,
                            depth: 100,
                            modifier: 1,
                        }
                    }
                }
            });
        });
    </script>

</body>

</html>
