<?php
// ==============================================================
// FILE: eventhub_signup.php
// Sign-up page: shows the form (GET) and creates the account (POST).
// Creates a Users row plus a Customers or EventOrganizers row in one transaction.
// Search tags used below: SECTION:, PHP:, CSS:, HTML:
// ==============================================================
$EH_MODE = 'Guest';   // ADDED by Moses: sign-in / sign-up / reset always use the not-signed-in session, so the form shows even if another role is signed in
require_once __DIR__ . '/config.php';

// --- PHP: already signed in? Skip this page and go home ---
if (current_user()) redirect(role_home($_SESSION['user_type'] ?? ''));   // CHANGED by Moses: signed-in users go to their own zone

// ==============================================================
// SECTION: PAGE STATE
// $errors = per-field error messages (and a general "form" error)
// $old    = values re-filled after a failed attempt
// ==============================================================
$errors = ['form' => '', 'email' => '', 'username' => '', 'password' => ''];
$old    = ['email' => '', 'username' => '', 'role' => 'customer'];

// ==============================================================
// SECTION: HANDLE SIGN-UP FORM (POST)
// Order: read input -> CSRF -> validate -> duplicate check -> create account
// ==============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- PHP: read and clean the submitted values ---
    $old['email']    = trim((string)($_POST['email'] ?? ''));
    $old['username'] = trim((string)($_POST['username'] ?? ''));
    $old['role']     = ($_POST['role'] ?? '') === 'organiser' ? 'organiser' : 'customer';
    $password        = (string)($_POST['password'] ?? '');

    // --- PHP: security check - reject forged / expired forms ---
    if (!csrf_ok()) {
        $errors['form'] = 'Your session expired. Please try again.';
    } else {
        // --- PHP: format validation (helpers live in config.php) ---
        if (!valid_email($old['email']))           $errors['email']    = 'Enter a valid email address.';
        if ($m = valid_username($old['username'])) $errors['username'] = $m;
        if ($m = valid_password($password))        $errors['password'] = $m;

        // --- PHP: duplicate check - is the email or username already taken? ---
        if (!$errors['email'] || !$errors['username']) {
            $st = db()->prepare('SELECT email AS Email, username AS Username FROM users WHERE email = ? OR username = ?');
            $st->execute([$old['email'], $old['username']]);
            foreach ($st->fetchAll() as $row) {
                if (strcasecmp($row['Email'], $old['email']) === 0)
                    $errors['email'] = 'An account with this email already exists. Try signing in instead.';
                if (strcasecmp($row['Username'], $old['username']) === 0)
                    $errors['username'] = 'That username is taken. Pick another.';
            }
        }

        // ==============================================================
        // SECTION: CREATE THE ACCOUNT
        // Only runs when there are no errors at all
        // ==============================================================
        if (!array_filter($errors)) {
            $pdo  = db();
            $role = $old['role'] === 'organiser' ? 'Organizer' : 'Customer';
            try {
                // --- PHP: transaction - either every row is saved or none are ---
                $pdo->beginTransaction();
                // --- PHP: ids in eventhub are text (C007 for a customer, O004 for an organiser): next free number for the prefix ---
                $prefix = ($role === 'Customer') ? 'C' : 'O';
                $st = $pdo->prepare('SELECT MAX(CAST(SUBSTRING(user_id, 2) AS UNSIGNED)) FROM users WHERE user_id LIKE ?');
                $st->execute([$prefix . '%']);
                $uid = sprintf('%s%03d', $prefix, ((int)$st->fetchColumn()) + 1);
                $pdo->prepare('INSERT INTO users (user_id, name, email, password_hash, username, user_type, record_datetime, created_by) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)')
                    ->execute([$uid, $old['username'], $old['email'], password_hash($password, PASSWORD_DEFAULT), $old['username'], ($role === 'Customer') ? 'Customer' : 'Organiser', $uid]);

                // --- PHP: create the role-specific row (Customers or EventOrganizers) ---
                if ($role === 'Customer') {
                    $pdo->prepare('INSERT INTO customers (user_id, record_datetime, created_by) VALUES (?, NOW(), ?)')->execute([$uid, $uid]);
                } else {
                    $pdo->prepare('INSERT INTO event_organizers (user_id, record_datetime, created_by) VALUES (?, NOW(), ?)')->execute([$uid, $uid]);
                }
                $pdo->commit();

                // --- PHP: success - sign the new user in and go home ---
                log_in(['UserID' => $uid]);
            } catch (PDOException $ex) {
            // --- PHP: database error (code 23000 = duplicate; someone else grabbed the email/username first) ---
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($ex->getCode() === '23000') {   // lost a race with another signup
                    $errors['form'] = 'An account with that email or username already exists.';
                } else {
                    throw $ex;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<!-- ==============================================================
     HTML: PAGE
     Everything below is the browser-side page (head, styles, markup)
     ============================================================== -->
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>EventHub — Sign Up</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Gloock&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>

    /* --- CSS: BASE / RESET --- */
    * { box-sizing: border-box; }

    /* --- CSS: DESIGN TOKENS (same values as the landing page) --- */
    :root {
      --ink: #171615;
      --muted: #77736f;
      --line: #e7e4e1;
      --soft: #f7f6f5;
      --coral: #ed626b;
      --field-h: 52px;      /* every input and button is this tall */
      --field-r: 12px;      /* input corner radius; buttons are pills (99px) like the landing page */
    }

    /* --- CSS: PAGE BACKGROUND & FONT (Inter for text, Gloock for headlines, like the landing page) --- */
    body {
      margin: 0;
      min-height: 100vh;
      display: grid;
      place-items: center;          /* content sits dead centre of the page */
      background: #fff;
      color: var(--ink);
      font-family: Inter, Arial, sans-serif;
    }

    /* ==============================================================
       CSS: PAGE LAYOUT
       Two columns (form and artwork) centred in the middle of the page
       ============================================================== */
    .page {
      width: min(100% - 48px, 1020px);
      margin: 0 auto;
      padding: 40px 0;
      display: grid;
      grid-template-columns: minmax(0, 420px) minmax(0, 1fr);
      column-gap: 72px;
      align-items: center;
    }

    /* --- CSS: FORM COLUMN (brand, heading, subtitle) --- */
    .left-panel { width: 100%; }

    .brand {
      display: block;
      font-family: Gloock, Georgia, serif;
      font-size: 26px;
      letter-spacing: -.4px;
      color: var(--ink);
      text-decoration: none;
      margin-bottom: 34px;
    }

    h1 {
      font-family: Gloock, Georgia, serif;
      font-size: 42px;
      line-height: 1.08;
      letter-spacing: -1px;
      font-weight: 400;
      margin: 0 0 10px;
    }

    .subtitle {
      font-size: 16px;
      font-weight: 500;
      line-height: 1.5;
      color: var(--muted);
      margin: 0 0 28px;
    }

    /* --- CSS: FORM FIELDS --- */
    .field { margin-bottom: 16px; }

    .field label {
      display: block;
      font-size: 13px;
      font-weight: 700;
      line-height: 18px;
      margin-bottom: 6px;
    }

    .field input {
      width: 100%;
      height: var(--field-h);
      border: 1px solid var(--line);
      border-radius: var(--field-r);
      background: #fff;
      padding: 0 16px;
      font: 500 15px Inter, Arial, sans-serif;
      color: var(--ink);
      outline: none;
      transition: border-color .15s, box-shadow .15s;
    }

    .field input:focus {
      border-color: var(--ink);
      box-shadow: 0 0 0 3px rgba(23,22,21,.08);
    }

    /* --- CSS: ROLE PICKER (Customer / Event Organiser toggle buttons) --- */
    .role-picker {
      min-width: 0;
      border: 1px solid var(--line);
      border-radius: var(--field-r);
      padding: 12px 14px 14px;
      margin: 22px 0 22px;
    }

    .role-title {
      padding: 0 6px;
      font-size: 13px;
      font-weight: 700;
    }

    .role-options {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin-top: 6px;
    }

    .role-options input {
      position: absolute;
      opacity: 0;
      pointer-events: none;
    }

    .role-options label {
      display: flex;
      align-items: center;
      justify-content: center;
      height: 44px;
      border-radius: 99px;
      background: var(--soft);
      border: 1px solid var(--line);
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      user-select: none;
      transition: background .15s, color .15s, border-color .15s;
    }

    .role-options label:hover { border-color: var(--ink); }

    .role-options input:checked + label {
      background: var(--ink);
      border-color: var(--ink);
      color: #fff;
    }

    .role-options input:focus-visible + label {
      outline: 2px solid var(--coral);
      outline-offset: 2px;
    }

    /* --- CSS: BUTTONS (primary = Sign Up, google = Continue with Google) --- */
    .action {
      width: 100%;
      height: var(--field-h);
      border-radius: 99px;
      font: 800 16px Inter, Arial, sans-serif;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background .2s, border-color .2s, transform .2s;
    }

    .primary {
      color: #fff;
      background: var(--coral);
      border: 1px solid var(--coral);
      margin-bottom: 12px;
    }
    .primary:hover { background: #dc505a; border-color: #dc505a; }

    .google {
      color: var(--ink);
      background: #fff;
      border: 1.5px solid var(--ink);
      gap: 14px;                    /* space between the Google logo and the text */
    }
    .google:hover { background: var(--soft); }
    .google svg { width: 22px; height: 22px; flex: none; }

    /* --- CSS: "Already have an account?" link --- */
    .account-link {
      display: block;
      width: fit-content;
      margin: 20px auto 0;
      color: var(--ink);
      font-size: 14px;
      font-weight: 600;
      text-decoration: underline;
      text-underline-offset: 3px;
    }
    .account-link:hover { color: var(--coral); }

    /* --- CSS: ARTWORK PANEL (right column) - three posters that fade into each other on their own ---
       Images live in Images/auth/ (signup-art-1.jpg, -2.jpg, -3.jpg). No dots, no buttons. */
    .visual-panel {
      position: relative;
      justify-self: center;
      aspect-ratio: 3 / 4;
      height: min(80vh, 720px);
      max-width: 100%;
      border-radius: 28px;
      overflow: hidden;
      background: #1a0d07;
      box-shadow: 0 18px 44px rgba(31,24,20,.18);
    }
    .visual-panel .slide {
      position: absolute;
      inset: 0;
      background: center / cover no-repeat;
      opacity: 0;
      transition: opacity 1s ease;
    }
    .visual-panel .slide.on { opacity: 1; }

    /* --- CSS: VALIDATION MESSAGES --- */
    .field .fe { margin: 5px 0 0; font-size: 12px; font-weight: 600; line-height: 16px; color: #b3261e; }
    .fe:empty { display: none; }
    .form-error { margin: 0 0 14px; font-size: 14px; font-weight: 600; color: #b3261e; }
    .field input[aria-invalid="true"] { border-color: #b3261e; }

    /* --- CSS: RESPONSIVE - tablet / phone layouts --- */
    @media (max-width: 900px) {
      .page {
        width: min(100% - 40px, 480px);
        grid-template-columns: 1fr;
        row-gap: 32px;
        padding: 28px 0;
      }
      .visual-panel { grid-row: 1; aspect-ratio: auto; width: 100%; height: 200px; border-radius: 22px; }
      h1 { font-size: 36px; }
    }

    @media (max-width: 420px) {
      .page { width: min(100% - 32px, 480px); }
      h1 { font-size: 32px; }
      .visual-panel { height: 150px; }
    }
  </style>
<link rel="icon" type="image/svg+xml" href="../Images/brand/logo-mark.svg">
</head>
<body>

  <!-- ==============================================================
       HTML: PAGE CONTENT
       Left: sign-up form. Right: decorative panel.
       ============================================================== -->
  <main class="page">
    <section class="left-panel" aria-label="Create an EventHub account">
      <a class="brand" href="eventhub_landing.php" style="display:block;color:inherit;text-decoration:none"><img src="../Images/brand/logo-full.svg" alt="EventHub" style="height:34px;width:auto;display:block"></a>
      <h1>Welcome to EventHub</h1>
      <p class="subtitle">Tickets, Orders, and Events in One Place</p>

      <!-- --- HTML: SIGN-UP FORM — Posts to this same file. The hidden csrf field is required. --- -->
      <form id="signup-form" method="post" action="eventhub_signup.php" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <?php if ($errors['form']): ?><p class="form-error" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>

        <div class="field">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" autocomplete="email" value="<?= e($old['email']) ?>"<?= $errors['email'] ? ' aria-invalid="true"' : '' ?> />
          <p class="fe" role="alert"><?= e($errors['email']) ?></p>
        </div>

        <div class="field">
          <label for="username">Username</label>
          <input id="username" name="username" type="text" autocomplete="username" maxlength="50" value="<?= e($old['username']) ?>"<?= $errors['username'] ? ' aria-invalid="true"' : '' ?> />
          <p class="fe" role="alert"><?= e($errors['username']) ?></p>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <input id="password" name="password" type="password" autocomplete="new-password"<?= $errors['password'] ? ' aria-invalid="true"' : '' ?> />
          <p class="fe" role="alert"><?= e($errors['password']) ?></p>
        </div>

        <!-- --- HTML: role choice (customer or organiser) - decides which extra table gets a row --- -->
        <fieldset class="role-picker">
          <legend class="role-title">I am signing up as ....</legend>
          <div class="role-options">
            <input type="radio" id="customer" name="role" value="customer"<?= $old['role'] === 'customer' ? ' checked' : '' ?> />
            <label for="customer">Customer</label>
            <input type="radio" id="organiser" name="role" value="organiser"<?= $old['role'] === 'organiser' ? ' checked' : '' ?> />
            <label for="organiser">Event Organiser</label>
          </div>
        </fieldset>

        <!-- --- HTML: submit + alternative actions --- -->
        <button class="action primary" type="submit">Sign Up</button>
        <button class="action google" type="button" id="google-signin" title="Google sign-in isn't connected yet">
          <!-- ADDED by Moses: the coloured Google logo -->
          <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.800 2.400 30.300 0 24 0 14.600 0 6.500 5.400 2.600 13.200l7.900 6.100C12.400 13.600 17.700 9.500 24 9.500z"/><path fill="#4285F4" d="M46.500 24.500c0-1.600-.1-3.100-.4-4.500H24v9h12.700c-.6 3-2.300 5.500-4.800 7.200l7.500 5.800c4.400-4.100 7.100-10.100 7.100-17.500z"/><path fill="#FBBC05" d="M10.500 28.700c-.5-1.400-.8-3-.8-4.700s.3-3.200.8-4.700l-7.900-6.100C.900 16.400 0 20.100 0 24s.9 7.600 2.600 10.800l7.900-6.100z"/><path fill="#34A853" d="M24 48c6.500 0 11.900-2.100 15.900-5.800l-7.500-5.800c-2.100 1.400-4.800 2.300-8.400 2.300-6.300 0-11.600-4.100-13.500-9.800l-7.900 6.100C6.500 42.600 14.600 48 24 48z"/></svg>
          <span>Continue with Google</span>
        </button>
        <a class="account-link" href="eventhub_signIn.php" id="MovetoLoginBtn">Already have an Account?</a>
      </form>
    </section>

    <!-- --- HTML: ARTWORK PANEL (decorative) --- -->
    <div class="visual-panel" role="img" aria-label="Event poster artwork">
      <div class="slide on" style="background-image:url('../Images/auth/signup-art-1.jpg')"></div>
      <div class="slide" style="background-image:url('../Images/auth/signup-art-2.jpg')"></div>
      <div class="slide" style="background-image:url('../Images/auth/signup-art-3.jpg')"></div>
    </div>
  </main>

  <!-- ADDED by Moses: the posters change by themselves (fade), every 4.5 seconds. Nothing to click. -->
  <script>
    (function () {
      var slides = document.querySelectorAll('.visual-panel .slide'), i = 0;
      if (slides.length < 2) return;
      setInterval(function () {
        slides[i].classList.remove('on');
        i = (i + 1) % slides.length;
        slides[i].classList.add('on');
      }, 4500);
    })();
  </script>
</body>
</html>
