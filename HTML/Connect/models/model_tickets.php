<?php
// ==========================================================
// CONNECT / model_tickets.php        Table: ticket_types
// ==========================================================

function tiersOf($conn, $event_id) {
    return rows($conn, "SELECT * FROM ticket_types WHERE event_id = ? ORDER BY price", "s", [$event_id]);
}

function getTier($conn, $tier_id) {
    return one($conn, "SELECT * FROM ticket_types WHERE tier_id = ?", "s", [$tier_id]);
}

function addTier($conn, $event_id, $name, $price, $quantity, $start, $end, $user_id, $blurb = "", $perks = "") {
    $id = nextId($conn, "ticket_types", "tier_id", "T");
    if ($start === "") { $start = null; }
    if ($end === "")   { $end = null; }
    run($conn, "INSERT INTO ticket_types (tier_id, event_id, name, price, quantity, sold, sales_start, sales_end, visible, created_by, blurb, perks)
                VALUES (?, ?, ?, ?, ?, 0, ?, ?, 1, ?, ?, ?)",
        "sssdisssss", [$id, $event_id, $name, $price, $quantity, $start, $end, $user_id, $blurb, $perks]);
    return $id;
}

function updateTier($conn, $tier_id, $name, $price, $quantity, $start, $end, $blurb = "", $perks = "") {
    if ($start === "") { $start = null; }
    if ($end === "")   { $end = null; }
    run($conn, "UPDATE ticket_types SET name = ?, price = ?, quantity = ?, sales_start = ?, sales_end = ?, blurb = ?, perks = ? WHERE tier_id = ?",
        "sdisssss", [$name, $price, $quantity, $start, $end, $blurb, $perks, $tier_id]);
}

function setTierVisible($conn, $tier_id, $visible) {
    run($conn, "UPDATE ticket_types SET visible = ? WHERE tier_id = ?", "is", [$visible, $tier_id]);
}

// a tier that already sold tickets cannot be deleted (orders point to it)
function deleteTier($conn, $tier_id) {
    return run($conn, "DELETE FROM ticket_types WHERE tier_id = ? AND sold = 0", "s", [$tier_id]);
}
?>
