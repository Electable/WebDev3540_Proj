<?php
// ==========================================================
// CONNECT / model_seats.php        Table: seats  (the 11th table, one row per seat that is taken)
// A seat that has no row is available. The map of an event is made from its capacity:
// 10 seats per row by default (the organiser can change it: events.seats_per_row), rows A, B, C ... so 25 seats give A1-A10, B1-B10, C1-C5.
// Used by the Organiser (seat map), the Admin (refund gives seats back) and the Public pages (booking).
// ==========================================================

$SEATS_PER_ROW = 10;

// row 0 is "A", row 25 is "Z", row 26 is "AA" and so on
function rowName($i) {
    $name = "";
    $i = $i + 1;
    while ($i > 0) {
        $m = ($i - 1) % 26;
        $name = chr(65 + $m) . $name;
        $i = intdiv($i - 1, 26);
    }
    return $name;
}

// seatLayout(): array of rows, each row is a list of seat labels.
// CHANGED by Moses: the organiser can choose how many seats are in a row ($perRow); 10 is the default.
function seatLayout($capacity, $perRow = 0) {
    global $SEATS_PER_ROW;
    $SEATS_PER_ROW = ($perRow >= 1) ? (int) $perRow : $SEATS_PER_ROW;
    $layout = [];
    $made = 0;
    $row = 0;
    while ($made < $capacity) {
        $labels = [];
        for ($n = 1; $n <= $SEATS_PER_ROW && $made < $capacity; $n++) {
            $labels[] = rowName($row) . $n;
            $made++;
        }
        $layout[] = $labels;
        $row++;
    }
    return $layout;
}

// ADDED by Moses: the seat map of one event row (uses the event's own seats_per_row)
function eventLayout($event) {
    return seatLayout((int) $event["capacity"], (int) ($event["seats_per_row"] ?? 10));
}

// ADDED by Moses: can this event have $capacity seats with $perRow seats in a row? Returns "" if yes, else the reason.
// WHY (accounting for changes): seats that are already sold must still exist on the new map, and the ticket types must still fit.
function seatLayoutProblem($conn, $event_id, $capacity, $perRow) {
    if ($perRow < 1 || $perRow > 50)         { return "Seats per row must be between 1 and 50."; }
    if ($capacity < 1 || $capacity > 200000) { return "The number of seats must be between 1 and 200000."; }
    $valid = [];
    foreach (seatLayout($capacity, $perRow) as $row) { foreach ($row as $label) { $valid[$label] = true; } }
    foreach (rows($conn, "SELECT seat_label FROM seats WHERE event_id = ?", "s", [$event_id]) as $s) {
        if (!isset($valid[$s["seat_label"]])) { return "Seat " . $s["seat_label"] . " is already sold and would no longer exist. Make the map bigger."; }
    }
    $tickets = 0;
    foreach (rows($conn, "SELECT quantity FROM ticket_types WHERE event_id = ?", "s", [$event_id]) as $t) { $tickets += (int) $t["quantity"]; }
    if ($tickets > $capacity) { return "Your ticket types add up to " . $tickets . " tickets, more than " . $capacity . " seats. Lower the tickets on the Ticket types page first."; }
    return "";
}

// takenSeats(): [label => [order_id, customer]] for one event
function takenSeats($conn, $event_id) {
    $list = rows($conn, "SELECT s.seat_label, s.order_id, c.name AS customer
                         FROM seats s JOIN orders o ON o.order_id = s.order_id JOIN users c ON c.user_id = o.customer_id
                         WHERE s.event_id = ?", "s", [$event_id]);
    $taken = [];
    foreach ($list as $s) {
        $taken[$s["seat_label"]] = $s;
    }
    return $taken;
}

function seatsOfOrder($conn, $order_id) {
    $list = rows($conn, "SELECT seat_label FROM seats WHERE order_id = ? ORDER BY LENGTH(seat_label), seat_label", "s", [$order_id]);
    $labels = [];
    foreach ($list as $s) { $labels[] = $s["seat_label"]; }
    return $labels;
}

// freeSeats(): give the seats of an order back (used by a refund)
function freeSeats($conn, $order_id) {
    run($conn, "DELETE FROM seats WHERE order_id = ?", "s", [$order_id]);
}

// bookSeats(): make the order and take the seats. Returns ["ok" => true, "order_id" => ...] or ["ok" => false, "message" => ...]
// Everything happens in one transaction, so two people cannot get the same seat.
function bookSeats($conn, $event, $tier_id, $customer_id, $labels) {
    $count = count($labels);
    if ($count < 1 || $count > 10) {
        return ["ok" => false, "message" => "Choose between 1 and 10 seats."];
    }

    // every chosen seat must exist on this event's map
    $valid = [];
    foreach (eventLayout($event) as $row) { foreach ($row as $label) { $valid[$label] = true; } }
    foreach ($labels as $label) {
        if (!isset($valid[$label])) { return ["ok" => false, "message" => "That seat does not exist."]; }
    }

    // ADDED by Moses (Topic 10 requirement: safe seat booking under heavy traffic).
    //  - SERIALIZABLE isolation for this one booking transaction: two buyers can never both get the same seat.
    //  - innodb_lock_wait_timeout = 5 seconds: a buyer waits only briefly for a lock, then gets a "busy, try again"
    //    message instead of hanging (short-lived wait, no pile-up under a rush).
    //  - Locks are always taken in the same order (ticket type first, then the chosen seats in sorted order), so two
    //    buyers cannot deadlock each other. If the database still reports a deadlock or timeout we roll back cleanly.
    sort($labels);
    mysqli_query($conn, "SET SESSION innodb_lock_wait_timeout = 5");
    mysqli_query($conn, "SET TRANSACTION ISOLATION LEVEL SERIALIZABLE");
    mysqli_begin_transaction($conn);
    try {
        // lock the ticket type row (SELECT ... FOR UPDATE) so the stock count cannot change under us
        $tier = one($conn, "SELECT * FROM ticket_types WHERE tier_id = ? AND event_id = ? AND visible = 1 FOR UPDATE", "ss", [$tier_id, $event["event_id"]]);
        if (!$tier) {
            mysqli_rollback($conn);
            return ["ok" => false, "message" => "Choose a ticket type."];
        }
        if ($tier["quantity"] - $tier["sold"] < $count) {
            mysqli_rollback($conn);
            return ["ok" => false, "message" => "Not enough tickets left in that ticket type."];
        }

        // lock the chosen seats (SELECT ... FOR UPDATE) and refuse if any is already booked
        $marks = implode(",", array_fill(0, $count, "?"));
        $taken = rows($conn, "SELECT seat_label FROM seats WHERE event_id = ? AND seat_label IN (" . $marks . ") ORDER BY seat_label FOR UPDATE",
                      str_repeat("s", $count + 1), array_merge([$event["event_id"]], $labels));
        if (count($taken) > 0) {
            mysqli_rollback($conn);
            return ["ok" => false, "message" => "Seat " . $taken[0]["seat_label"] . " was just taken. Please choose another seat."];
        }

        $order_id = nextId($conn, "orders", "order_id", "UNT-");
        $total = $count * $tier["price"];
        run($conn, "INSERT INTO orders (order_id, event_id, tier_id, customer_id, quantity, total, order_date, status, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, CURDATE(), 'Paid', ?)",
            "ssssids", [$order_id, $event["event_id"], $tier_id, $customer_id, $count, $total, $customer_id]);

        foreach ($labels as $label) {
            $seat_id = nextId($conn, "seats", "seat_id", "ST");
            $added = run($conn, "INSERT IGNORE INTO seats (seat_id, event_id, seat_label, order_id, created_by) VALUES (?, ?, ?, ?, ?)",
                         "sssss", [$seat_id, $event["event_id"], $label, $order_id, $customer_id]);
            if ($added !== 1) {
                mysqli_rollback($conn);
                return ["ok" => false, "message" => "Seat " . $label . " was just taken. Please choose another seat."];
            }
        }

        run($conn, "UPDATE ticket_types SET sold = sold + ? WHERE tier_id = ?", "is", [$count, $tier_id]);
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $e) {
        // deadlock (1213) or lock wait timeout (1205): nothing was saved, ask the buyer to try again
        mysqli_rollback($conn);
        return ["ok" => false, "message" => "Lots of people are booking right now. Please try again in a moment."];
    }
    return ["ok" => true, "order_id" => $order_id];
}
?>
