<?php
// ==============================================================
// FILE: eventhub_signIn.php
// Sign-in page: shows the form (GET) and checks credentials (POST).
// Layout: PHP logic at the top, then HTML, CSS and markup.
// Search tags used below: SECTION:, PHP:, CSS:, HTML:
// ==============================================================
$EH_MODE = 'Guest';   // ADDED by Moses: sign-in / sign-up / reset always use the not-signed-in session, so the form shows even if another role is signed in
require_once __DIR__ . '/config.php';

// --- PHP: already signed in? Skip this page and go home ---
if (current_user()) redirect(role_home($_SESSION['user_type'] ?? ''));   // CHANGED by Moses: signed-in users go to their own zone   // (log_in() handles ?next= for fresh sign-ins)

// ==============================================================
// SECTION: PAGE STATE
// $flash  = one-time message from another page (e.g. "password updated")
// $errors = per-field error messages shown under the inputs
// $old    = identity text re-filled after a failed attempt
// ==============================================================
$flash  = flash_get();
$errors = ['identity' => '', 'password' => ''];
$old    = '';

// ==============================================================
// SECTION: HANDLE SIGN-IN FORM (POST)
// Order of checks: CSRF -> required fields -> account exists -> password -> active -> log in
// ==============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = trim((string)($_POST['identity'] ?? ''));
    $pw  = (string)($_POST['password'] ?? '');

    // --- PHP: security check - reject forged / expired forms ---
    if (!csrf_ok()) {
        $errors['identity'] = 'Your session expired. Please try again.';
    } else {
        // --- PHP: required-field validation ---
        if ($old === '') $errors['identity'] = 'Enter your email or username.';
        if ($pw === '')  $errors['password'] = 'Enter your password.';

        if (!$errors['identity'] && !$errors['password']) {
            // --- PHP: look up the account and verify the password ---
            $u = find_user_by_identity($old);
            // ADDED by Moses: Admin accounts do not sign in here (they use Admin/login.php). Same message as an unknown account.
            if (!$u || ($u['Role'] ?? '') === 'Admin') {
                $errors['identity'] = 'No account found with that email or username.';
            } elseif (!password_verify($pw, $u['PasswordHash'])) {
                $errors['password'] = 'Incorrect password. Try again or reset it.';
            } elseif (!$u['IsActive']) {
                $errors['identity'] = 'This account has been deactivated.';
            } else {
                // --- PHP: success - upgrade the stored hash if the algorithm changed, then sign in ---
                if (password_needs_rehash($u['PasswordHash'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                        ->execute([password_hash($pw, PASSWORD_DEFAULT), $u['UserID']]);
                }
                log_in($u);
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
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light">
<title>EventHub – Sign in</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Gloock&family=Inter:wght@400;500;600;700;800&display=swap">
<style>

/* ==============================================================
   CSS: DESIGN TOKENS (same values as the landing page and the sign-up page)
   ============================================================== */
:root{
  --ink:#171615; --muted:#77736f; --line:#e7e4e1; --soft:#f7f6f5; --coral:#ed626b;
  --field-h:52px;   /* every input and button is this tall */
  --field-r:12px;   /* input corner radius; buttons are pills (99px) */
  box-sizing:border-box;padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px)
}

/* --- CSS: BASE / RESET --- */
*{box-sizing:border-box}
html{scroll-padding-top:env(safe-area-inset-top,0px)}
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#fff;color:var(--ink);font-family:Inter,Arial,sans-serif}

/* ==============================================================
   CSS: PAGE LAYOUT
   Two columns (form and artwork) centred in the middle of the page
   ============================================================== */
.page{width:min(100% - 48px,1020px);margin:0 auto;padding:40px 0;display:grid;grid-template-columns:minmax(0,420px) minmax(0,1fr);column-gap:72px;align-items:center}

/* --- CSS: FORM COLUMN (logo, heading, wrapper) --- */
.left{width:100%}
.logo{display:block;font-family:Gloock,Georgia,serif;font-size:26px;letter-spacing:-.4px;color:var(--ink);text-decoration:none;margin-bottom:34px}
.wrap{width:100%}
h1{font-family:Gloock,Georgia,serif;font-size:42px;line-height:1.08;margin:0 0 10px;font-weight:400;letter-spacing:-1px}
.sub{margin:0 0 28px;font-size:16px;font-weight:500;line-height:1.5;color:var(--muted)}

/* --- CSS: FORM FIELDS (labels, inputs, focus ring) --- */
label{display:block;font-size:13px;font-weight:700;line-height:18px;margin:0 0 6px}
.field{margin-bottom:16px}
input:not([type=hidden]){width:100%;height:var(--field-h);border:1px solid var(--line);border-radius:var(--field-r);background:#fff;color:var(--ink);padding:0 16px;font:500 15px Inter,Arial,sans-serif;outline:none;transition:border-color .15s,box-shadow .15s}
input:focus{border-color:var(--ink);box-shadow:0 0 0 3px rgba(23,22,21,.08)}

/* --- CSS: BUTTONS (primary = Sign In, secondary = Google) --- */
.btn{width:100%;height:var(--field-h);border-radius:99px;font:800 16px Inter,Arial,sans-serif;text-decoration:none;color:inherit;display:flex;align-items:center;justify-content:center;transition:background .2s,border-color .2s,transform .1s;cursor:pointer}
.btn:active{transform:scale(.985)}
.primary{background:var(--coral);color:#fff;border:1px solid var(--coral);margin-top:26px}
.primary:hover{background:#dc505a;border-color:#dc505a}
.secondary{background:#fff;color:var(--ink);border:1.5px solid var(--ink);margin-top:12px;gap:14px}   /* gap = space between the Google logo and the text */
.secondary:hover{background:var(--soft)}
.secondary svg{width:22px;height:22px;flex:none}
.btn:focus-visible,.link:focus-visible{outline:2px solid var(--coral);outline-offset:2px}

/* --- CSS: LINKS UNDER THE FORM (Forgot Password / Create Account) --- */
.links{display:flex;justify-content:center;gap:28px;margin-top:22px;flex-wrap:wrap}
.link{color:var(--ink);font:600 14px Inter,Arial,sans-serif;text-decoration:underline;text-underline-offset:3px;padding:2px}
.link:hover{color:var(--coral)}

/* --- CSS: ARTWORK PANEL (right column) - the same three posters as sign-up, but in a different order and
   sliding sideways instead of fading. Changes by itself: no dots, bars or buttons. Images: Images/auth/ --- */
.art{position:relative;justify-self:center;aspect-ratio:3/4;height:min(80vh,720px);max-width:100%;border-radius:28px;overflow:hidden;background:#1a0d07;box-shadow:0 18px 44px rgba(31,24,20,.18)}
.art .slide{position:absolute;inset:0;background:center/cover no-repeat;transform:translateX(100%);transition:transform .9s cubic-bezier(.65,0,.25,1)}
.art .slide.on{transform:translateX(0)}
.art .slide.out{transform:translateX(-100%)}

/* --- CSS: RESPONSIVE - stack columns on tablets / phones --- */
@media (max-width:900px){
  .page{width:min(100% - 40px,480px);grid-template-columns:1fr;row-gap:32px;padding:28px 0}
  .art{order:-1;aspect-ratio:auto;width:100%;height:200px;border-radius:22px}
  h1{font-size:36px}
}
@media (max-width:420px){.page{width:min(100% - 32px,480px)} h1{font-size:32px} .art{height:140px}}

/* --- CSS: ACCESSIBILITY - turn off animation for users who ask for it --- */
@media (prefers-reduced-motion:reduce){*{transition:none!important}}

/* --- CSS: VALIDATION MESSAGES & FLASH BANNER --- */
.fe{margin:5px 0 0;font:600 12px/16px Inter,Arial,sans-serif;color:#b3261e}
.fe:empty{display:none}
.msg{margin:0 0 20px;padding:12px 14px;border-radius:var(--field-r);font:600 14px Inter,Arial,sans-serif;background:#eaf5ee;color:#1d6b3a}
input[aria-invalid="true"]{border-color:#b3261e}
button.btn{font-family:Inter,Arial,sans-serif}
</style>
<link rel="icon" type="image/svg+xml" href="../Images/brand/logo-mark.svg">
</head>
<body>

<!-- ==============================================================
     HTML: PAGE CONTENT
     Left: sign-in form. Right: decorative panel.
     ============================================================== -->
<main class="page">
  <section class="left">
    <a class="logo" href="eventhub_landing.php" style="color:inherit;text-decoration:none"><img src="../Images/brand/logo-full.svg" alt="EventHub" style="height:34px;width:auto;display:block"></a>

    <!-- --- HTML: SIGN-IN FORM — Posts to this same file. The hidden csrf field is required. --- -->
    <form class="wrap" method="post" action="eventhub_signIn.php" novalidate>
      <?php /* CHANGED by Moses: remembers the page the visitor wanted (e.g. choose seats) */ ?>
      <input type="hidden" name="next" value="<?= htmlspecialchars((string)($_POST['next'] ?? $_GET['next'] ?? '')) ?>">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <h1>Welcome Back</h1>
      <p class="sub">Sign in to manage your tickets</p>

      <!-- --- HTML: flash message (only shown when set) --- -->
      <?php if ($flash): ?><p class="msg" role="status"><?= e($flash) ?></p><?php endif; ?>

      <div class="field">
        <label for="email">Email / Username</label>
        <input id="email" name="identity" type="text" autocomplete="username" value="<?= e($old) ?>"<?= $errors['identity'] ? ' aria-invalid="true"' : '' ?>>
        <p class="fe" role="alert"><?= e($errors['identity']) ?></p>
      </div>
      <div class="field">
        <label for="pw">Password</label>
        <input id="pw" name="password" type="password" autocomplete="current-password"<?= $errors['password'] ? ' aria-invalid="true"' : '' ?>>
        <p class="fe" role="alert"><?= e($errors['password']) ?></p>
      </div>

      <!-- --- HTML: submit + alternative actions --- -->
      <button class="btn primary" type="submit">Sign In</button>
      <a class="btn secondary" href="#" title="Google sign-in isn't connected yet">
        <!-- ADDED by Moses: the coloured Google logo -->
        <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.800 2.400 30.300 0 24 0 14.600 0 6.500 5.400 2.600 13.200l7.900 6.100C12.400 13.600 17.700 9.500 24 9.500z"/><path fill="#4285F4" d="M46.500 24.500c0-1.600-.1-3.100-.4-4.500H24v9h12.700c-.6 3-2.300 5.500-4.800 7.200l7.500 5.800c4.400-4.100 7.100-10.100 7.100-17.500z"/><path fill="#FBBC05" d="M10.500 28.700c-.5-1.400-.8-3-.8-4.700s.3-3.200.8-4.700l-7.900-6.100C.9 16.400 0 20.100 0 24s.9 7.600 2.600 10.800l7.900-6.100z"/><path fill="#34A853" d="M24 48c6.500 0 11.900-2.100 15.900-5.800l-7.500-5.800c-2.100 1.400-4.800 2.300-8.400 2.300-6.300 0-11.600-4.100-13.500-9.800l-7.900 6.100C6.500 42.600 14.600 48 24 48z"/></svg>
        <span>Continue with Google</span>
      </a>
      <div class="links">
        <a class="link" href="eventhub_passReset.php">Forgot Password?</a>
        <a class="link" id="MovetoCreateBtn" href="eventhub_signup.php">Create Account</a>
      </div>
    </form>
  </section>

  <!-- --- HTML: ARTWORK PANEL (decorative, hidden from screen readers) --- -->
  <aside class="art" aria-hidden="true">
    <div class="slide on" style="background-image:url('../Images/auth/signup-art-3.jpg')"></div>
    <div class="slide" style="background-image:url('../Images/auth/signup-art-1.jpg')"></div>
    <div class="slide" style="background-image:url('../Images/auth/signup-art-2.jpg')"></div>
  </aside>
  <!-- ADDED by Moses: posters slide across by themselves every 5 seconds. Nothing to click. -->
  <script>
  (function(){
    var s=document.querySelectorAll('.art .slide'),i=0;
    if(s.length<2)return;
    setInterval(function(){
      var cur=s[i]; i=(i+1)%s.length; var nxt=s[i];
      nxt.style.transition='none'; nxt.classList.remove('out'); nxt.style.transform='translateX(100%)';
      void nxt.offsetWidth; nxt.style.transition=''; nxt.style.transform='';
      cur.classList.remove('on'); cur.classList.add('out'); nxt.classList.add('on');
    },5000);
  })();
  </script>
</main>
</body>
</html>
