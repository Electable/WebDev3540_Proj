<?php /* ADDED by Moses: SQL for the reports table. WHY: customers and organisers can be reported, so the Admin needs a place to open, review and close a complaint about a user. */ ?>
<?php
// ==========================================================
// ADMIN / model_reports.php        Table: reports
// A report is a complaint about a user. Status: New, Open, Closed.
// ==========================================================

function allReports($conn, $status = "") {
    $sql = "SELECT r.*, u.name AS reported, u.user_type FROM reports r JOIN users u ON u.user_id = r.reported_user_id";
    if ($status === "") {
        return rows($conn, $sql . " ORDER BY r.record_datetime DESC, r.report_id DESC");
    }
    return rows($conn, $sql . " WHERE r.status = ? ORDER BY r.record_datetime DESC, r.report_id DESC", "s", [$status]);
}

function reportsOfUser($conn, $user_id) {
    return rows($conn, "SELECT * FROM reports WHERE reported_user_id = ? ORDER BY record_datetime DESC", "s", [$user_id]);
}

function addReport($conn, $user_id, $reason, $note, $admin_id) {
    $id = nextId($conn, "reports", "report_id", "R");
    if ($note === "") { $note = null; }
    run($conn, "INSERT INTO reports (report_id, reported_user_id, reason, status, note, created_by) VALUES (?, ?, ?, 'New', ?, ?)",
        "sssss", [$id, $user_id, $reason, $note, $admin_id]);
    return $id;
}

function setReport($conn, $report_id, $status, $note) {
    if ($note === "") { $note = null; }
    run($conn, "UPDATE reports SET status = ?, note = ? WHERE report_id = ?", "sss", [$status, $note, $report_id]);
}
?>
