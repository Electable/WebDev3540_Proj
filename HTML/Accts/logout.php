<?php
// ==============================================================
// FILE: logout.php
// Signs the user out. Accepts POST only (with a valid CSRF token).
// Search tags used below: SECTION:
// ==============================================================
require_once __DIR__ . '/config.php';

// --- SECTION: PERFORM LOGOUT — Only act on a POST that carries a valid CSRF token; anything else just redirects ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    // CHANGED by Moses: ends only the session this page was showing (the role in use); other roles stay signed in.
    // Steps: wipe the data, expire this session's cookie, destroy the server-side copy (all done in eh_sign_out()).
    eh_sign_out();
}

// --- SECTION: REDIRECT — Always land back on the home page ---
redirect('eventhub_landing.php');
