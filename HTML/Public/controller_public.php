<?php
// ==========================================================
// PUBLIC / controller_public.php        (front controller, same idea as the lectures)
// Owner: Sasha (customer booking pipeline: browse events > choose seats > checkout and pay > confirmation > My tickets).
// The customer pages:  controller_public.php?cmd=Home
// Anyone can look at events. Choosing seats, checkout and My tickets need a Customer login.
// ==========================================================

$CATEGORIES = ["Concert", "Conference", "Festival", "Theatre", "Sport", "Other"];
$cmd = $_REQUEST["cmd"] ?? "Home";
$msg = $_GET["msg"] ?? "";

// these pages need a logged-in Customer (auth_check also sends others to the login page)
$locked = ["Seats", "Checkout", "PlaceOrder", "Confirmation", "MyTickets"];
if (in_array($cmd, $locked)) {
    $need_type = "Customer";
    require_once "../Connect/auth_check.php";
} else {
    require_once "../Connect/session.php";   // CHANGED by Moses: open pages use the customer session if signed in (else organiser, else guest)
    eh_session("Public");
}

require_once "../Connect/db.php";
require_once "../Connect/helpers.php";
require_once "../Connect/models/model_events.php";
require_once "../Connect/models/model_orders.php";
require_once "../Connect/models/model_seats.php";
require_once "../Connect/models/model_landing.php";
require_once "../Connect/models/model_speakers.php";
require_once "model_public.php";

$me = $_SESSION["user_id"] ?? "";

// back to a page with a message (red when $bad is true)
function back($url, $note, $bad = false) {
    go($url . "&msg=" . urlencode($note) . ($bad ? "&bad=1" : ""));
}

switch ($cmd) {

    case "Home":
        // CHANGED by Moses: the home page is now the Accts landing page (live events, new nav, organiser sections).
        // The old Public home page (view_home.php) is no longer used. This redirect keeps old links and bookmarks working.
        go("../Accts/eventhub_landing.php");
        break;

    case "Events":
        $word     = trim($_GET["word"] ?? "");
        $category = $_GET["category"] ?? "";
        $city     = trim($_GET["city"] ?? "");
        $when     = $_GET["when"] ?? "";
        if (!in_array($category, $CATEGORIES)) { $category = ""; }
        $list = publicEvents($conn, $word, $category, $city, $when);
        $page_title = "Discover events"; $active = ($category === "") ? "Discover" : $category;
        include "view_top.php";
        include "view_events.php";
        include "view_bottom.php";
        break;

    case "Event":
        $event = publicEvent($conn, $_GET["id"] ?? "");
        if (!$event) { go("controller_public.php?cmd=Events&msg=" . urlencode("That event is not available.") . "&bad=1"); }
        $tiers = tiersOnSale($conn, $event["event_id"]);
        $speakers = speakersOf($conn, $event["event_id"]);
        $page_title = $event["title"]; $active = "";
        include "view_top.php";
        include "view_event.php";
        include "view_bottom.php";
        break;

    case "Seats":
        $event = publicEvent($conn, $_GET["id"] ?? "");
        if (!$event) { go("controller_public.php?cmd=Events&msg=" . urlencode("That event is not available.") . "&bad=1"); }
        $tiers = tiersOnSale($conn, $event["event_id"]);
        if (count($tiers) === 0) { back("controller_public.php?cmd=Event&id=" . $event["event_id"], "Tickets are not on sale right now.", true); }
        $layout = eventLayout($event);   // CHANGED by Moses: the organiser can set seats per row
        $taken  = takenSeats($conn, $event["event_id"]);
        $chosen_tier = $_GET["tier"] ?? "";
        $page_title = "Choose your seats"; $active = "";
        include "view_top.php";
        include "view_seats.php";
        include "view_bottom.php";
        break;

    // Checkout (POST from the seat page) shows the summary; PlaceOrder (POST) makes the order
    // CHANGED by Moses: the flow is now Seats > Checkout (details) > Payment (card form, demo) > PlaceOrder > Confirmation
    case "Checkout":
    case "Payment":
    case "PlaceOrder":
        $event = publicEvent($conn, $_POST["event_id"] ?? "");
        if (!$event) { go("controller_public.php?cmd=Events&msg=" . urlencode("That event is not available.") . "&bad=1"); }
        $seats_url = "controller_public.php?cmd=Seats&id=" . $event["event_id"];

        $chosen = array_values(array_unique($_POST["seats"] ?? []));
        $tier = null;
        foreach (tiersOnSale($conn, $event["event_id"]) as $t) {
            if ($t["tier_id"] === ($_POST["tier_id"] ?? "")) { $tier = $t; }
        }
        if ($tier === null)                      { back($seats_url, "Please choose a ticket type.", true); }
        if (count($chosen) < 1 || count($chosen) > 10) { back($seats_url . "&tier=" . $tier["tier_id"], "Please choose between 1 and 10 seats.", true); }
        if ($tier["left"] < count($chosen))      { back($seats_url . "&tier=" . $tier["tier_id"], "Only " . $tier["left"] . " tickets are left in that ticket type.", true); }

        $taken = takenSeats($conn, $event["event_id"]);
        foreach ($chosen as $label) {
            if (isset($taken[$label])) { back($seats_url . "&tier=" . $tier["tier_id"], "Seat " . $label . " was just taken. Please choose another seat.", true); }
        }

        $total = count($chosen) * $tier["price"];
        $customer = one($conn, "SELECT name, email FROM users WHERE user_id = ?", "s", [$me]);
        $error = "";

        // ADDED by Moses: the terms box is ticked on the Checkout page; Payment and PlaceOrder need it
        $pay_error = ""; $pay_name = $customer["name"];
        $show = $cmd;
        if (($cmd === "Payment" || $cmd === "PlaceOrder") && ($_POST["terms"] ?? "") !== "1") {
            $error = "Please tick the box to agree to the terms.";
            $show = "Checkout";
        }
        if ($show === "PlaceOrder") {
            // DEMO payment: check the card looks right, then book. The card details are never stored or logged.
            $pay_name  = trim($_POST["card_name"] ?? "");
            $pay_error = cardProblem($pay_name, $_POST["card_number"] ?? "", $_POST["card_expiry"] ?? "", $_POST["card_cvv"] ?? "");
            if ($pay_error === "") {
                $result = bookSeats($conn, $event, $tier["tier_id"], $me, $chosen);
                if ($result["ok"]) {
                    $_SESSION["pay_last4"] = substr(preg_replace("/\D/", "", $_POST["card_number"]), -4);   // shown once on the confirmation page, then forgotten
                    go("controller_public.php?cmd=Confirmation&id=" . urlencode($result["order_id"]));
                }
                back($seats_url . "&tier=" . $tier["tier_id"], $result["message"], true);
            }
            $show = "Payment";                                  // card problem: show the card form again
        }

        if ($show === "Payment") {
            $page_title = "Payment"; $active = "";
            include "view_top.php";
            include "view_payment.php";
            include "view_bottom.php";
        } else {
            $page_title = "Checkout"; $active = "";
            include "view_top.php";
            include "view_checkout.php";
            include "view_bottom.php";
        }
        break;

    case "Confirmation":
        $order = getOrder($conn, $_GET["id"] ?? "");
        if (!$order || $order["customer_id"] !== $me) { back("controller_public.php?cmd=MyTickets", "That order was not found.", true); }
        $event = getEvent($conn, $order["event_id"]);
        $seat_list = seatsOfOrder($conn, $order["order_id"]);
        // ADDED by Moses: details for the ticket card on the confirmation page
        $ticket   = one($conn, "SELECT name FROM ticket_types WHERE tier_id = ?", "s", [$order["tier_id"]]);
        $holder   = one($conn, "SELECT name, email FROM users WHERE user_id = ?", "s", [$me]);
        $last4    = $_SESSION["pay_last4"] ?? ""; unset($_SESSION["pay_last4"]);
        $page_title = "Order confirmed"; $active = "";
        include "view_top.php";
        include "view_done.php";
        include "view_bottom.php";
        break;

    case "MyTickets":
        $mine = myTickets($conn, $me);
        $page_title = "My tickets"; $active = "Tickets";
        include "view_top.php";
        include "view_tickets.php";
        include "view_bottom.php";
        break;

    default:
        go("../Accts/eventhub_landing.php");
}
?>
