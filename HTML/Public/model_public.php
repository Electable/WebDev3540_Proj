<?php
// ==========================================================
// PUBLIC / model_public.php        Tables: events, ticket_types, users (read only here)
// Owner: Sasha (customer booking pipeline: browse events > choose seats > checkout and pay > confirmation > My tickets).
// The customer pages only show events that are Published and have not happened yet.
// Only SQL and small helper functions in here.
// ==========================================================

// the part of the SELECT that every list uses: the organiser, the cheapest price and the tickets left
$PUBLIC_SELECT = "SELECT e.*, u.name AS organiser, COALESCE(NULLIF(TRIM(SUBSTRING_INDEX(e.venue, ',', -1)), e.venue), u.city) AS city,
    (SELECT MIN(t.price) FROM ticket_types t WHERE t.event_id = e.event_id AND t.visible = 1) AS price_from,
    (SELECT COALESCE(SUM(t.quantity - t.sold), 0) FROM ticket_types t WHERE t.event_id = e.event_id AND t.visible = 1) AS left_count
    FROM events e JOIN users u ON u.user_id = e.organiser_id
    WHERE e.status = 'Published' AND e.event_date >= CURDATE()";

// publicEvents(): upcoming events, with optional filters. $when is "", "week", "weekend" or "month".
function publicEvents($conn, $word = "", $category = "", $city = "", $when = "", $limit = 60) {
    global $PUBLIC_SELECT;
    $sql = $PUBLIC_SELECT;
    $types = "";
    $params = [];

    if ($word !== "") {
        $sql .= " AND (e.title LIKE ? OR e.description LIKE ? OR e.category LIKE ? OR e.venue LIKE ?)";
        $like = "%" . $word . "%";
        $types .= "ssss";
        array_push($params, $like, $like, $like, $like);
    }
    if ($category !== "") {
        $sql .= " AND e.category = ?";
        $types .= "s";
        $params[] = $category;
    }
    if ($city !== "") {
        $sql .= " AND (u.city LIKE ? OR e.venue LIKE ?)";   // CHANGED by Moses: the city can also be written in the venue ("Arena, Vancouver")
        $types .= "ss";
        array_push($params, "%" . $city . "%", "%" . $city . "%");
    }
    if ($when === "week") {
        $sql .= " AND e.event_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
    } elseif ($when === "weekend") {
        $friday = date("Y-m-d", strtotime("friday this week"));
        $sunday = date("Y-m-d", strtotime("sunday this week"));
        $sql .= " AND e.event_date BETWEEN ? AND ?";
        $types .= "ss";
        array_push($params, $friday, $sunday);
    } elseif ($when === "month") {
        $sql .= " AND e.event_date <= LAST_DAY(CURDATE())";
    }

    $sql .= " ORDER BY e.event_date, e.start_time LIMIT " . (int) $limit;
    $list = rows($conn, $sql, $types, $params);

    // an event with no visible ticket type cannot be bought, so it is not listed
    $show = [];
    foreach ($list as $e) {
        if ($e["price_from"] !== null) { $show[] = $e; }
    }
    return $show;
}

function publicEvent($conn, $event_id) {
    global $PUBLIC_SELECT;
    return one($conn, $PUBLIC_SELECT . " AND e.event_id = ?", "s", [$event_id]);
}

// tiersOnSale(): the visible ticket types that are inside their sales dates (tickets left are worked out here)
function tiersOnSale($conn, $event_id) {
    $list = rows($conn, "SELECT * FROM ticket_types WHERE event_id = ? AND visible = 1
                         AND (sales_start IS NULL OR sales_start <= CURDATE())
                         AND (sales_end IS NULL OR sales_end >= CURDATE()) ORDER BY price", "s", [$event_id]);
    foreach ($list as $i => $t) {
        $list[$i]["left"] = max(0, $t["quantity"] - $t["sold"]);
    }
    return $list;
}

// myTickets(): the orders of one customer with the event, the ticket type and the seats (newest first)
function myTickets($conn, $user_id) {
    $list = rows($conn, "SELECT o.order_id, o.event_id, o.total, o.status, e.title, e.category, e.venue, e.event_date, e.start_time,
                                e.status AS event_status, t.name AS tier
                         FROM orders o JOIN events e ON e.event_id = o.event_id JOIN ticket_types t ON t.tier_id = o.tier_id
                         WHERE o.customer_id = ? ORDER BY o.order_date DESC, o.order_id DESC", "s", [$user_id]);
    foreach ($list as $i => $t) {
        $list[$i]["seat_list"] = implode(", ", seatsOfOrder($conn, $t["order_id"]));
    }
    return $list;
}

// ---------- small helpers for printing ----------

// niceDate(): "14 Jun · 7:00 PM"
function niceDate($date, $time) {
    $text = date("j M", strtotime($date));
    if ($time) { $text .= " · " . date("g:i A", strtotime($time)); }
    return $text;
}

// artClass(): the colour used when an event has no cover picture
function artClass($category) {
    $map = ["Concert" => "art-stage", "Festival" => "art-stage", "Sport" => "cup", "Theatre" => "comedy"];
    return $map[$category] ?? "cup";
}

// artBox(): the picture area of a card. Shows the cover picture, or a colour when there is none.
function artBox($event, $showCategory = true) {
    $cover = coverUrl($event["event_id"]);
    // the cover picture is the background of the box, so it always fills it
    $style = ($cover !== "") ? ' style="background:url(\'../' . h($cover) . '\') center / cover no-repeat"' : "";
    $html = '<div class="event-art ' . artClass($event["category"]) . '"' . $style . '>';
    if ($showCategory) { $html .= '<span class="category">' . h($event["category"]) . "</span>"; }
    return $html . "</div>";
}

// priceText(): "From $35.00", "Free" or "Sold out"
function priceText($event) {
    if ((int) $event["left_count"] <= 0) { return '<span class="sold-out">Sold out</span>'; }
    if ((float) $event["price_from"] == 0) { return "Free"; }
    return "From " . h(money($event["price_from"]));
}

// ADDED by Moses (Public is Sasha's): the DEMO payment step. This only checks that the card details LOOK right so the
// workflow feels real. Nothing is charged and NOTHING about the card is saved, logged or sent anywhere.
// Returns "" if the details look fine, else the message to show.
function cardProblem($name, $number, $expiry, $cvv) {
    $digits = preg_replace("/\D/", "", (string) $number);
    if (trim($name) === "" || strlen(trim($name)) > 60)       { return "Enter the name on the card."; }
    if (strlen($digits) < 13 || strlen($digits) > 19)          { return "Enter a valid card number."; }
    $sum = 0; $alt = false;                                    // Luhn check: the check every real card number passes
    for ($i = strlen($digits) - 1; $i >= 0; $i--) {
        $d = (int) $digits[$i];
        if ($alt) { $d *= 2; if ($d > 9) { $d -= 9; } }
        $sum += $d; $alt = !$alt;
    }
    if ($sum % 10 !== 0)                                       { return "That card number does not look right. Check it and try again."; }
    if (!preg_match("#^(0[1-9]|1[0-2])\s*/\s*(\d{2})$#", trim((string) $expiry), $m)) { return "Enter the expiry date as MM/YY."; }
    $endOfMonth = strtotime("20" . $m[2] . "-" . $m[1] . "-01 +1 month");
    if ($endOfMonth <= time())                                 { return "That card has expired."; }
    $need = (substr($digits, 0, 2) === "34" || substr($digits, 0, 2) === "37") ? 4 : 3;   // American Express has a 4 digit code
    if (!preg_match("/^\d{" . $need . "}$/", trim((string) $cvv))) { return "Enter the " . $need . " digit security code."; }
    return "";
}
?>
