<?php
require_once __DIR__ . "/model_seats.php";
// ==========================================================
// CONNECT / model_orders.php        Table: orders
// Customers create orders in the Ticket section. Organiser and Admin only read them,
// and the Admin can refund one.
// ==========================================================

$ORDER_FIELDS = "o.*, e.title, c.name AS customer, c.email, t.name AS tier";
$ORDER_JOINS  = "FROM orders o JOIN events e ON e.event_id = o.event_id
                 JOIN users c ON c.user_id = o.customer_id
                 JOIN ticket_types t ON t.tier_id = o.tier_id";

function ordersOfEvent($conn, $event_id) {
    global $ORDER_FIELDS, $ORDER_JOINS;
    return rows($conn, "SELECT $ORDER_FIELDS $ORDER_JOINS WHERE o.event_id = ? ORDER BY o.order_date DESC, o.order_id DESC",
                "s", [$event_id]);
}

function ordersOfUser($conn, $user_id) {
    global $ORDER_FIELDS, $ORDER_JOINS;
    return rows($conn, "SELECT $ORDER_FIELDS $ORDER_JOINS WHERE o.customer_id = ? ORDER BY o.order_date DESC",
                "s", [$user_id]);
}

// Admin list with an optional search word and status
function allOrders($conn, $search = "", $status = "") {
    global $ORDER_FIELDS, $ORDER_JOINS;
    $sql = "SELECT $ORDER_FIELDS $ORDER_JOINS WHERE 1 = 1";
    $types = "";
    $params = [];
    if ($search !== "") {
        $sql .= " AND (o.order_id LIKE ? OR c.name LIKE ? OR c.email LIKE ? OR e.title LIKE ?)";
        $like = "%" . $search . "%";
        $types .= "ssss";
        array_push($params, $like, $like, $like, $like);
    }
    if ($status !== "") {
        $sql .= " AND o.status = ?";
        $types .= "s";
        $params[] = $status;
    }
    $sql .= " ORDER BY o.order_date DESC, o.order_id DESC LIMIT 100";
    return rows($conn, $sql, $types, $params);
}

function getOrder($conn, $order_id) {
    return one($conn, "SELECT * FROM orders WHERE order_id = ?", "s", [$order_id]);
}

// refund: mark the order and give the tickets back to the ticket type
function refundOrder($conn, $order_id) {
    $order = getOrder($conn, $order_id);
    if (!$order || $order["status"] === "Refunded") {
        return false;
    }
    run($conn, "UPDATE orders SET status = 'Refunded' WHERE order_id = ?", "s", [$order_id]);
    freeSeats($conn, $order_id);                       // the seats can be booked again
    run($conn, "UPDATE ticket_types SET sold = GREATEST(sold - ?, 0) WHERE tier_id = ?",
        "is", [$order["quantity"], $order["tier_id"]]);
    return true;
}

// totals for the Admin overview: number of orders and money (refunded orders do not count)
function orderTotals($conn) {
    return one($conn, "SELECT COUNT(*) AS n, COALESCE(SUM(total), 0) AS money FROM orders WHERE status <> 'Refunded'");
}
?>
