<!DOCTYPE html>
<html class="no-js" lang="en">

<head>
  <meta charset="UTF-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="Roamers cancellation fees, based on how close you are to the trip start date." />
  <meta property="og:image" content="https://roamers.in/assets/img/Logo/Roamers%20Logo-01.png" />
  <meta property="og:image:secure_url" content="https://roamers.in/assets/img/Logo/Roamers%20Logo-01.png" />
  <meta property="og:image:width" content="700" />
  <meta property="og:image:height" content="500" />

  <title>Cancellation Policy | Roamers</title>
  <link rel="shortcut icon" href="assets/img/icon/fav-icon.png" type="image/x-icon" sizes="192x192" />

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw=="
    crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" href="assets/css/style.css" />
  <link rel="stylesheet" href="assets/css/responsive.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
  <link rel="stylesheet"
    href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Heebo:wght@400;500;700&display=swap">

  <style>
    .whatapp {
      position: fixed;
      bottom: 20px;
      right: 20px;
      z-index: 999;
      display: block !important;
    }

    .cp {
      --ink: #094067;
      --sky: #4ec0db;
      --lake: #1b7595;
      --slate: #4c5967;
      --display: 'Bricolage Grotesque', 'Heebo', sans-serif;
      max-width: 1040px;
      margin: 0 auto;
      padding: 200px 24px 80px;
      font-family: 'Heebo', sans-serif;
      color: var(--slate);
    }

    .cp h1,
    .cp h2 {
      font-family: var(--display);
      color: var(--ink);
      letter-spacing: -0.02em;
    }

    .cp h1 {
      font-size: clamp(40px, 6vw, 68px);
      font-weight: 800;
      line-height: 1.02;
      margin-bottom: 24px;
      text-align: left;
    }

    .cp-lead {
      max-width: 34em;
      font-size: clamp(19px, 2.2vw, 24px);
      line-height: 1.45;
      font-weight: 500;
      color: var(--ink);
      margin-bottom: 8px;
    }

    .cp-note {
      font-size: 17px;
      line-height: 1.6;
      margin: 0;
    }

    /* The climb: step height follows the fee percentage */
    .cp-climb {
      display: grid;
      grid-template-columns: repeat(3, 1fr) 96px;
      align-items: end;
      column-gap: 4px;
      list-style: none;
      margin: 56px 0 0;
      padding: 0;
    }

    .cp-step {
      display: flex;
      flex-direction: column;
    }

    .cp-fee {
      height: calc(var(--fee) * 3.2px);
      padding: 20px 22px;
      border-radius: 14px 14px 0 0;
      background: var(--tone);
      color: var(--on);
    }

    .cp-fee strong {
      display: block;
      font-family: var(--display);
      font-size: clamp(40px, 5.4vw, 64px);
      font-weight: 800;
      line-height: 1;
      font-variant-numeric: tabular-nums;
    }

    .cp-fee span {
      display: block;
      margin-top: 8px;
      font-size: 15px;
      line-height: 1.4;
      font-weight: 500;
    }

    .cp-when {
      margin: 0;
      padding: 14px 4px 0;
      border-top: 3px solid var(--ink);
      font-size: 16px;
      line-height: 1.4;
      font-weight: 700;
      color: var(--ink);
    }

    .cp-step:nth-child(1) { --fee: 50; --tone: var(--sky); --on: #062c46; }
    .cp-step:nth-child(2) { --fee: 75; --tone: var(--lake); --on: #fff; }
    .cp-step:nth-child(3) { --fee: 100; --tone: var(--ink); --on: #fff; }

    .cp-flag {
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      color: var(--ink);
    }

    .cp-flag svg {
      height: 320px;
      width: 48px;
      margin-bottom: -1px;
    }

    .cp-flag .cp-when {
      align-self: stretch;
    }

    .cp-flag i {
      display: none;
    }

    .cp-weather {
      display: grid;
      grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
      gap: 40px;
      margin-top: 72px;
    }

    .cp h2 {
      font-size: clamp(24px, 2.6vw, 30px);
      font-weight: 600;
      line-height: 1.2;
      margin: 0;
    }

    .cp-weather p {
      font-size: 17px;
      line-height: 1.75;
      margin: 0;
    }

    .cp-help {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 24px;
      margin-top: 72px;
      padding: 32px 36px;
      background: #e3f4f9;
      border-radius: 20px;
    }

    .cp-help p {
      margin: 8px 0 0;
      font-size: 16px;
    }

    .cp-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
    }

    .cp-actions a {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      padding: 13px 22px;
      border: 2px solid var(--ink);
      border-radius: 40px;
      font-size: 16px;
      font-weight: 700;
      color: var(--ink);
      text-decoration: none;
    }

    .cp-actions a:first-child {
      background: var(--ink);
      color: #fff;
    }

    .cp-actions a:hover {
      text-decoration: underline;
    }

    .cp-actions a:focus-visible {
      outline: 3px solid var(--sky);
      outline-offset: 3px;
    }

    @media (max-width: 767px) {
      .cp {
        padding: 130px 20px 56px;
      }

      /* Stacked on phones: bar width follows the fee percentage */
      .cp-climb {
        grid-template-columns: 1fr;
        row-gap: 24px;
        margin-top: 40px;
      }

      .cp-step {
        flex-direction: column-reverse;
      }

      .cp-when {
        border: 0;
        padding: 0 0 8px;
      }

      .cp-fee {
        width: calc(var(--fee) * 1%);
        min-width: 170px;
        height: auto;
        padding: 16px 18px;
        border-radius: 0 14px 14px 0;
      }

      .cp-flag {
        flex-direction: row;
        align-items: center;
        gap: 10px;
      }

      .cp-flag svg {
        display: none;
      }

      .cp-flag i {
        display: inline-block;
      }

      .cp-flag .cp-when {
        padding: 0;
      }

      .cp-weather {
        grid-template-columns: 1fr;
        gap: 12px;
        margin-top: 48px;
      }

      .cp-help {
        margin-top: 48px;
        padding: 24px 20px;
      }
    }
  </style>
</head>

<body>
  <a class="whatapp" href="https://wa.me/message/QYDBK5TO42TGH1"><img src="assets/img/icon/whatsapp.svg" alt="Chat on WhatsApp"></a>

  <!-- ***** Header Start ***** -->
  <?php include('includes/header.php'); ?>
  <!-- ***** Header End ***** -->

  <main class="cp">
    <h1>Cancellation policy</h1>
    <p class="cp-lead">Refunds will not be issued for the original booking amount if you cancel.</p>
    <p class="cp-note">The cancellation fee rises as your trip gets closer.</p>

    <ol class="cp-climb" aria-label="Cancellation fee by time before the trip starts">
      <li class="cp-step">
        <div class="cp-fee"><strong>50%</strong><span>of the trip cost is charged</span></div>
        <p class="cp-when">30 days before the trip</p>
      </li>
      <li class="cp-step">
        <div class="cp-fee"><strong>75%</strong><span>of the trip cost is charged</span></div>
        <p class="cp-when">15&ndash;30 days before</p>
      </li>
      <li class="cp-step">
        <div class="cp-fee"><strong>100%</strong><span>of the trip cost is charged</span></div>
        <p class="cp-when">0&ndash;15 days before</p>
      </li>
      <li class="cp-flag">
        <svg viewBox="0 0 48 320" preserveAspectRatio="xMinYMax meet" aria-hidden="true" focusable="false">
          <path d="M4 320V222" stroke="currentColor" stroke-width="3" fill="none" />
          <path d="M5 222h38l-10 14 10 14H5z" fill="currentColor" />
        </svg>
        <i class="fa-solid fa-flag" aria-hidden="true"></i>
        <p class="cp-when">Trip starts</p>
      </li>
    </ol>

    <section class="cp-weather">
      <h2>Bad weather or government restrictions</h2>
      <p>If unforeseen weather or government restrictions cancel certain activities, the operator will try their best
        to provide a feasible alternative activity. No refund will be provided for this.</p>
    </section>

    <section class="cp-help">
      <div>
        <h2>Need to cancel a booking?</h2>
        <p>Talk to us and tell us your trip and start date.</p>
      </div>
      <div class="cp-actions">
        <a href="https://wa.me/918122121066"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Message on WhatsApp</a>
        <a href="tel:+918122121066"><i class="fa-solid fa-phone" aria-hidden="true"></i> +91 81221 21066</a>
      </div>
    </section>
  </main>

  <!--====== FOOTER (includes the site scripts and closes the page) ======-->
  <?php include('includes/footer.php'); ?>
