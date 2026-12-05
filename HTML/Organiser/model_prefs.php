<?php
// ==========================================================
// ORGANISER / model_prefs.php        Table: organiser_preferences
// One row per organiser. If the organiser has no row yet, one is created with defaults.
// ==========================================================

function getPrefs($conn, $organiser_id) {
    $row = one($conn, "SELECT * FROM organiser_preferences WHERE organiser_id = ?", "s", [$organiser_id]);
    if (!$row) {
        $id = nextId($conn, "organiser_preferences", "pref_id", "PR");
        run($conn, "INSERT INTO organiser_preferences (pref_id, organiser_id, order_emails, status_emails, weekly_summary, timezone, default_category, created_by)
                    VALUES (?, ?, 1, 1, 0, 'America/Vancouver', NULL, ?)", "sss", [$id, $organiser_id, $organiser_id]);
        $row = one($conn, "SELECT * FROM organiser_preferences WHERE organiser_id = ?", "s", [$organiser_id]);
    }
    return $row;
}

function savePrefs($conn, $organiser_id, $order_emails, $status_emails, $weekly_summary, $timezone, $default_category) {
    if ($default_category === "") { $default_category = null; }
    run($conn, "UPDATE organiser_preferences SET order_emails = ?, status_emails = ?, weekly_summary = ?, timezone = ?, default_category = ?
                WHERE organiser_id = ?",
        "iiisss", [$order_emails, $status_emails, $weekly_summary, $timezone, $default_category, $organiser_id]);
}
?>
