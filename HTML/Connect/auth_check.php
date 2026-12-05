<?php
// ==========================================================
// CONNECT / auth_check.php
// Put this at the very top of every protected page (before any HTML):
//
//     $need_type = "Organiser";            // or "Admin"
//     require_once "../Connect/auth_check.php";
//
// It does four things:
//   1. sends you to the login page if you are not logged in
//   2. logs you out after the idle time in admin_settings (15 minutes by default)
//   3. logs you out if an admin suspended the account
//   4. checks that you are the right type of user for this section
//
// Session keys that other team members can rely on:
//   $_SESSION["user_id"]   (example: O001)
//   $_SESSION["user_type"] (Organiser, Customer or Admin)
//   $_SESSION["name"]
// ==========================================================

// CHANGED by Moses: open the session of the role this page needs (admin pages -> admin cookie, etc.), so another role
// signed in in the same browser does not interfere. See Connect/session.php.
require_once __DIR__ . "/session.php";
eh_session(isset($need_type) ? $need_type : "Auto");

require_once __DIR__ . "/db.php";

// CHANGED by Moses: the Admin section has its own sign-in page (Admin/login.php); everyone else uses the Accts page
$login_page = (isset($need_type) && $need_type === "Admin") ? "../Admin/login.php" : "../Accts/eventhub_signIn.php";

// idle time allowed: the admin_settings row "session_timeout_minutes" (default 15), kept between 1 and 240
$max_idle = 15 * 60;
$res = mysqli_query($conn, "SELECT setting_value FROM admin_settings WHERE setting_key = 'session_timeout_minutes'");
$row = $res ? mysqli_fetch_assoc($res) : null;
if ($row && (int) $row["setting_value"] >= 1 && (int) $row["setting_value"] <= 240) {
    $max_idle = (int) $row["setting_value"] * 60;
}

// 1. not logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: " . $login_page . "?next=" . urlencode($_SERVER["REQUEST_URI"]));   // come back here after login
    exit;
}

// 2. idle too long
if (time() - ($_SESSION["last"] ?? time()) > $max_idle) {
    session_unset();
    session_destroy();
    header("Location: " . $login_page . "?timeout=1");
    exit;
}
$_SESSION["last"] = time(); // still active, restart the timer

// 3. the account was suspended by an admin after login
$check = mysqli_prepare($conn, "SELECT status FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($check, "s", $_SESSION["user_id"]);
mysqli_stmt_execute($check);
$who = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
mysqli_stmt_close($check);
if (!$who || $who["status"] === "Suspended") {
    session_unset();
    session_destroy();
    header("Location: " . $login_page . "?suspended=1");
    exit;
}

// 4. wrong section for this user type
if (isset($need_type) && $_SESSION["user_type"] !== $need_type) {
    header("Location: ../Accts/eventhub_signIn.php?denied=1");
    exit;
}

// 5. ADDED by Moses: every POST must carry this session's anti-forgery token (see eh_csrf() in session.php)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals(eh_csrf(), (string) ($_POST["eh_csrf"] ?? ""))) {
        http_response_code(403);
        die("Your session expired or the form was not sent from this site. Go back, reload the page and try again.");
    }
}
?>
