<?php
// ==========================================================
// CONNECT / session.php        ADDED by Moses.
// WHY: a browser shares ONE cookie jar between all its tabs, so with one session cookie you can only be signed in as one
// person at a time. Here every role gets its OWN session cookie, so the same browser can hold an Admin, an Organiser and a
// Customer sign-in at once (Admin in one tab, Customer in another):
//
//     Admin pages      -> cookie eh_admin
//     Organiser pages  -> cookie eh_organiser
//     Customer pages   -> cookie eh_customer
//     not signed in    -> cookie eh_guest      (holds the CSRF token of the sign-in form)
//
// Use it instead of session_start():   eh_session("Admin");     // or "Organiser", "Customer", "Guest", "Public", "Auto"
//   Admin / Organiser / Customer  that role's session only
//   Guest   the not-signed-in session (sign-in, sign-up and reset pages, so they always show the form)
//   Public  the customer session if signed in, else the organiser session, else guest (open customer pages)
//   Auto    the role that signed in last (cookie eh_last), else any signed-in role, else guest (landing, profile, logout)
// ==========================================================

const EH_SESSION_NAMES = ["Admin" => "eh_admin", "Organiser" => "eh_organiser", "Customer" => "eh_customer"];

// eh_has_user(): is this session cookie a real signed-in session? (opens it read-only, then closes it again)
function eh_has_user($name) {
    $id = $_COOKIE[$name] ?? "";
    if (!preg_match('/^[A-Za-z0-9,-]{16,128}$/', $id)) { return false; }
    session_name($name);
    session_id($id);
    session_start(["read_and_close" => true]);
    $signed_in = !empty($_SESSION["user_id"]) || !empty($_SESSION["uid"]);
    $_SESSION = [];
    return $signed_in;
}

// eh_session_name(): which session cookie this kind of page should use
function eh_session_name($mode) {
    if (isset(EH_SESSION_NAMES[$mode])) { return EH_SESSION_NAMES[$mode]; }
    if ($mode === "Guest") { return "eh_guest"; }
    $order = ($mode === "Public") ? ["Customer", "Organiser"] : ["Customer", "Organiser", "Admin"];
    $last = $_COOKIE["eh_last"] ?? "";
    if ($mode === "Auto" && isset(EH_SESSION_NAMES[$last])) {      // the role used last goes first
        array_unshift($order, $last);
    }
    foreach ($order as $role) {
        if (eh_has_user(EH_SESSION_NAMES[$role])) { return EH_SESSION_NAMES[$role]; }
    }
    return "eh_guest";
}

// eh_session(): start the right session for this page (call it once, before any output)
function eh_session($mode = "Auto") {
    if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
    $name = eh_session_name($mode);
    session_set_cookie_params(["httponly" => true, "samesite" => "Lax", "secure" => !empty($_SERVER["HTTPS"]), "path" => "/"]);
    session_name($name);
    session_id(!empty($_COOKIE[$name]) && preg_match('/^[A-Za-z0-9,-]{16,128}$/', $_COOKIE[$name]) ? $_COOKIE[$name] : session_create_id());
    session_start();
    return $name;
}

// eh_sign_in_as(): called after a successful sign-in. Closes the guest session and opens (a fresh) session of the user's role.
function eh_sign_in_as($user_type) {
    $name = EH_SESSION_NAMES[$user_type] ?? "eh_customer";
    session_write_close();
    session_set_cookie_params(["httponly" => true, "samesite" => "Lax", "secure" => !empty($_SERVER["HTTPS"]), "path" => "/"]);
    session_name($name);
    session_id(session_create_id());                              // new id at every sign-in (prevents session fixation)
    session_start();
    setcookie("eh_last", $user_type, ["path" => "/", "samesite" => "Lax"]);   // pages that serve every role open this role first
}

// eh_sign_out(): end the session of the current page and remove its cookie
function eh_sign_out() {
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
    session_destroy();
}

// eh_csrf(): this session's anti-forgery token (made once, kept in the session). ADDED by Moses.
// WHY: without it another website could make a signed-in admin's browser submit a form here (e.g. refund an order).
// Every POST to a protected page must carry it; Connect/views/view_csrf.php adds it to every form, auth_check.php checks it.
function eh_csrf() {
    if (empty($_SESSION["eh_csrf"])) { $_SESSION["eh_csrf"] = bin2hex(random_bytes(32)); }
    return $_SESSION["eh_csrf"];
}
