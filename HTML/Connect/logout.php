<?php
// ==========================================================
// CONNECT / logout.php
// Ends ONE role's session properly: clear the data, expire the cookie, destroy the session, leave.
// Link to it from any page with:  <a href="../Connect/logout.php?r=Admin">Log out</a>   (r = Admin, Organiser or Customer)
// CHANGED by Moses: ?r= says which sign-in to end, so signing out of the admin tab leaves a customer tab signed in.
// ==========================================================

require_once __DIR__ . "/session.php";

$r = $_GET["r"] ?? "Auto";
if (!isset(EH_SESSION_NAMES[$r])) { $r = "Auto"; }   // only the three known roles are accepted
eh_session($r);
eh_sign_out();

// admins go back to their own login page, everyone else to the landing page (guest nav)
header("Location: " . ($r === "Admin" ? "../Admin/login.php" : "../Accts/eventhub_landing.php"));
exit;
?>
