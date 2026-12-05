<?php
// ==========================================================
// CONNECT / model_approvals.php        Table: event_approvals
// The Admin writes a row every time an event is approved, rejected or unpublished.
// The Organiser reads the last row to see why an event was rejected.
// ==========================================================

function addDecision($conn, $event_id, $decision, $reason, $admin_id) {
    $id = nextId($conn, "event_approvals", "approval_id", "AP");
    if ($reason === "") { $reason = null; }
    run($conn, "INSERT INTO event_approvals (approval_id, event_id, decision, reason, created_by) VALUES (?, ?, ?, ?, ?)",
        "sssss", [$id, $event_id, $decision, $reason, $admin_id]);
}

function lastDecision($conn, $event_id) {
    return one($conn, "SELECT * FROM event_approvals WHERE event_id = ? ORDER BY LENGTH(approval_id) DESC, approval_id DESC LIMIT 1",
               "s", [$event_id]);
}

function recentDecisions($conn) {
    return rows($conn, "SELECT a.*, e.title, u.name AS admin FROM event_approvals a
                        JOIN events e ON e.event_id = a.event_id JOIN users u ON u.user_id = a.created_by
                        ORDER BY a.record_datetime DESC, a.approval_id DESC LIMIT 10");
}
?>
