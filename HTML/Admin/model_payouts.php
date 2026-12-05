<?php /* ADDED by Moses: SQL for the payouts table. WHY: after an event ends the platform pays the organiser, so the Admin needs to create a payout, verify the bank, and hold or release the money. */ ?>
<?php
// ==========================================================
// ADMIN / model_payouts.php        Table: payouts
// ==========================================================

function allPayouts($conn) {
    return rows($conn, "SELECT p.*, e.title, u.name AS organiser FROM payouts p
                        JOIN events e ON e.event_id = p.event_id JOIN users u ON u.user_id = p.organiser_id
                        ORDER BY p.record_datetime DESC, p.payout_id DESC");
}

function getPayout($conn, $payout_id) {
    return one($conn, "SELECT p.*, e.title FROM payouts p JOIN events e ON e.event_id = p.event_id WHERE p.payout_id = ?", "s", [$payout_id]);
}

// finished events (date has passed) that are published and do not have a payout yet
function eventsWithoutPayout($conn) {
    return rows($conn, "SELECT e.event_id, e.title, e.organiser_id, u.name AS organiser,
                          (SELECT COALESCE(SUM(o.total), 0) FROM orders o WHERE o.event_id = e.event_id AND o.status = 'Paid') AS revenue
                        FROM events e JOIN users u ON u.user_id = e.organiser_id
                        WHERE e.status = 'Published' AND e.event_date < CURDATE()
                          AND NOT EXISTS (SELECT 1 FROM payouts p WHERE p.event_id = e.event_id)
                        ORDER BY e.event_date");
}

function addPayout($conn, $event_id, $organiser_id, $amount, $admin_id) {
    $id = nextId($conn, "payouts", "payout_id", "P");
    run($conn, "INSERT INTO payouts (payout_id, organiser_id, event_id, amount, bank_verified, status, created_by) VALUES (?, ?, ?, ?, 0, 'Held', ?)",
        "sssds", [$id, $organiser_id, $event_id, $amount, $admin_id]);
    return $id;
}

function setPayoutStatus($conn, $payout_id, $status) {
    run($conn, "UPDATE payouts SET status = ? WHERE payout_id = ?", "ss", [$status, $payout_id]);
}

function setBankVerified($conn, $payout_id, $value) {
    run($conn, "UPDATE payouts SET bank_verified = ? WHERE payout_id = ?", "is", [$value, $payout_id]);
}
?>
