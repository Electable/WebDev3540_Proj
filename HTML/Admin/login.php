<?php
// ==========================================================
// ADMIN / login.php        The sign-in page for Admins ONLY.
// ADDED by Moses. WHY: admin accounts are the most powerful ones, so they do not use the public sign-in page.
//   - This page accepts Admin accounts only. A customer or organiser who types their details here gets the same
//     "wrong details" message as a stranger.
//   - The public page (Accts/eventhub_signIn.php) refuses Admin accounts, and no public page links here.
//   - It reuses the team's session code (Accts/config.php: csrf, find_user_by_identity, log_in), so there is
//     still only ONE way to start a session. log_in() then sends the Admin to the Overview page.
//   - Basic lock-out: 5 wrong tries lock this browser session for 5 minutes (kept in the session, so it slows
//     guessing down but is not a full defence).
// ==========================================================
$EH_MODE = 'Admin';   // ADDED by Moses: admin sign-in checks/starts the Admin session only
require_once __DIR__ . '/../Accts/config.php';

// already signed in? an Admin goes to the Overview, anyone else to their own zone
if (current_user()) redirect(role_home($_SESSION['user_type'] ?? ''));

$error = '';
$old   = '';
$MAX_TRIES = 5;
$LOCK_SECONDS = 300;
$locked_for = max(0, (int)($_SESSION['admin_lock_until'] ?? 0) - time());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = trim((string)($_POST['identity'] ?? ''));
    $pw  = (string)($_POST['password'] ?? '');

    if ($locked_for > 0) {
        $error = 'Too many attempts. Try again in ' . ceil($locked_for / 60) . ' minute(s).';
    } elseif (!csrf_ok()) {
        $error = 'Your session expired. Please try again.';
    } else {
        $u = ($old !== '') ? find_user_by_identity($old) : null;
        // one message for every failure, so nobody can tell which part was wrong
        if ($u && ($u['Role'] ?? '') === 'Admin' && $pw !== '' && password_verify($pw, $u['PasswordHash']) && $u['IsActive']) {
            unset($_SESSION['admin_fails'], $_SESSION['admin_lock_until']);
            log_in($u);                                        // goes to Admin Overview (role_home)
        }
        $_SESSION['admin_fails'] = (int)($_SESSION['admin_fails'] ?? 0) + 1;
        if ($_SESSION['admin_fails'] >= $MAX_TRIES) {
            $_SESSION['admin_lock_until'] = time() + $LOCK_SECONDS;
            $_SESSION['admin_fails'] = 0;
            $error = 'Too many attempts. Try again in 5 minutes.';
        } else {
            $error = 'Those admin details are not correct.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin sign in - EventHub</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Gloock&family=Inter:wght@400;500;600;700&display=swap">
  <style>
    :root { --ink:#171615; --paper:#f7f6f5; --muted:#a8a39e; --line:#34312e; --coral:#ed626b; }
    * { box-sizing:border-box; }
    body { margin:0; min-height:100vh; display:grid; place-items:center; padding:24px; background:var(--ink); color:#fff; font-family:Inter, system-ui, sans-serif; }
    .card { width:100%; max-width:400px; }
    .tag { display:inline-block; padding:6px 12px; border:1px solid var(--line); border-radius:99px; font-size:11px; font-weight:700; letter-spacing:.12em; color:var(--muted); }
    h1 { font-family:Gloock, serif; font-weight:400; font-size:44px; line-height:1.05; margin:18px 0 6px; }
    p.sub { margin:0 0 28px; color:var(--muted); font-size:14px; }
    label { display:block; margin:0 0 6px; font-size:12px; font-weight:600; color:var(--muted); }
    input { width:100%; height:52px; padding:0 16px; margin-bottom:16px; border:1px solid var(--line); border-radius:12px; background:#211f1d; color:#fff; font:inherit; font-size:15px; }
    input:focus { outline:none; border-color:var(--coral); }
    button { width:100%; height:52px; border:0; border-radius:99px; background:var(--coral); color:#fff; font:inherit; font-size:15px; font-weight:600; cursor:pointer; }
    button:hover { filter:brightness(1.06); }
    .error { margin:0 0 16px; padding:12px 14px; border-radius:12px; background:#3a1f21; color:#ffb3b8; font-size:13px; }
    .back { display:block; margin-top:22px; text-align:center; color:var(--muted); font-size:13px; text-decoration:none; }
    .back:hover { color:#fff; }
  </style>
<link rel="icon" type="image/svg+xml" href="../Images/brand/logo-mark.svg">
</head>
<body>
  <main class="card">
    <span class="tag">ADMIN</span>
    <h1 style="margin:0 0 6px"><img src="../Images/brand/logo-full-light.svg" alt="EventHub admin" style="height:34px;width:auto;display:block"></h1>
    <p class="sub">Sign in to manage events, orders, users and payouts.</p>
    <?php if ($error !== '') { ?><div class="error" role="alert"><?php echo e($error); ?></div><?php } ?>
    <form method="post" action="login.php" novalidate>
      <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">
      <label for="identity">Admin email or username</label>
      <input id="identity" name="identity" type="text" autocomplete="username" value="<?php echo e($old); ?>" required>
      <label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
      <button type="submit">Sign in</button>
    </form>
    <a class="back" href="../Accts/eventhub_landing.php">Back to EventHub</a>
  </main>
</body>
</html>
