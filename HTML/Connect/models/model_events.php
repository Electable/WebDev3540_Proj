<?php
// ==========================================================
// CONNECT / model_events.php        Table: events
// Only SQL in here. Used by both the Organiser and the Admin section.
// "sold" and "revenue" are worked out from the orders table (refunded orders do not count).
// ==========================================================

$EVENT_FIELDS = "e.*, u.name AS organiser,
    (SELECT COALESCE(SUM(o.quantity), 0) FROM orders o WHERE o.event_id = e.event_id AND o.status <> 'Refunded') AS sold,
    (SELECT COALESCE(SUM(o.total), 0)    FROM orders o WHERE o.event_id = e.event_id AND o.status <> 'Refunded') AS revenue";

function eventsOf($conn, $organiser_id) {
    global $EVENT_FIELDS;
    return rows($conn, "SELECT $EVENT_FIELDS FROM events e JOIN users u ON u.user_id = e.organiser_id
                        WHERE e.organiser_id = ? ORDER BY e.event_date DESC", "s", [$organiser_id]);
}

// every event (Admin). $status "" means all statuses.
function allEvents($conn, $status = "") {
    global $EVENT_FIELDS;
    if ($status === "") {
        return rows($conn, "SELECT $EVENT_FIELDS FROM events e JOIN users u ON u.user_id = e.organiser_id
                            ORDER BY e.event_date DESC");
    }
    return rows($conn, "SELECT $EVENT_FIELDS FROM events e JOIN users u ON u.user_id = e.organiser_id
                        WHERE e.status = ? ORDER BY e.event_date DESC", "s", [$status]);
}

function getEvent($conn, $event_id) {
    global $EVENT_FIELDS;
    return one($conn, "SELECT $EVENT_FIELDS FROM events e JOIN users u ON u.user_id = e.organiser_id
                       WHERE e.event_id = ?", "s", [$event_id]);
}

function addEvent($conn, $organiser_id, $title, $category, $description, $date, $time, $venue, $capacity, $perRow = 10) {
    $id = nextId($conn, "events", "event_id", "EV");
    run($conn, "INSERT INTO events (event_id, organiser_id, title, category, description, event_date, start_time, venue, capacity, seats_per_row, status, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Draft', ?)",
        "ssssssssiis", [$id, $organiser_id, $title, $category, $description, $date, $time, $venue, $capacity, $perRow, $organiser_id]);
    return $id;
}

function updateEvent($conn, $event_id, $title, $category, $description, $date, $time, $venue, $capacity, $perRow = 10) {
    run($conn, "UPDATE events SET title = ?, category = ?, description = ?, event_date = ?, start_time = ?, venue = ?, capacity = ?, seats_per_row = ?
                WHERE event_id = ?",
        "ssssssiis", [$title, $category, $description, $date, $time, $venue, $capacity, $perRow, $event_id]);
}

// ADDED by Moses: change only the seat map (number of seats and seats per row) of an event, any time before it is cancelled
function setSeatLayout($conn, $event_id, $capacity, $perRow) {
    run($conn, "UPDATE events SET capacity = ?, seats_per_row = ? WHERE event_id = ?", "iis", [$capacity, $perRow, $event_id]);
}

// saveEventPage(): the look of the public event page (headline, tagline, line-up heading, two colours)
function saveEventPage($conn, $event_id, $headline, $tagline, $lineup_title, $main, $dark) {
    run($conn, "UPDATE events SET headline = ?, tagline = ?, lineup_title = ?, theme_main = ?, theme_dark = ? WHERE event_id = ?",
        "ssssss", [$headline, $tagline, $lineup_title, $main, $dark, $event_id]);
}

function setEventStatus($conn, $event_id, $status) {
    run($conn, "UPDATE events SET status = ? WHERE event_id = ?", "ss", [$status, $event_id]);
}
?>
