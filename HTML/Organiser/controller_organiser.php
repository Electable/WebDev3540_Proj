<?php
// ==========================================================
// ORGANISER / controller_organiser.php        (front controller, same idea as the lectures)
// Every Organiser page goes through here:  controller_organiser.php?cmd=MyEvents
// The controller checks the login, reads the cmd, asks the models (SQL) for data,
// then includes a view (HTML). Actions that change data use POST, then redirect.
// ==========================================================

$need_type = "Organiser";
require_once "../Connect/auth_check.php";      // session, 15 minute timeout, Organiser only
require_once "../Connect/db.php";
require_once "../Connect/helpers.php";
require_once "../Connect/models/model_events.php";
require_once "../Connect/models/model_speakers.php";
require_once "../Connect/models/model_tickets.php";
require_once "../Connect/models/model_orders.php";
require_once "../Connect/models/model_seats.php";
require_once "../Connect/models/model_users.php";
require_once "../Connect/models/model_approvals.php";
require_once "model_prefs.php";

$me         = $_SESSION["user_id"];
$cmd        = $_REQUEST["cmd"] ?? "MyEvents";
$msg        = $_GET["msg"] ?? "";
$CATEGORIES = ["Concert", "Conference", "Festival", "Theatre", "Sport", "Other"];
$ZONES      = ["America/Vancouver", "America/Edmonton", "America/Toronto", "America/Halifax", "UTC"];

// ---------- small helpers used by the commands ----------

// find an event that belongs to this organiser, or go back to My Events
function myEvent($conn, $id, $me) {
    $event = getEvent($conn, $id);
    if (!$event || $event["organiser_id"] !== $me) {
        go("controller_organiser.php?cmd=MyEvents&msg=" . urlencode("That event was not found.") . "&bad=1");
    }
    return $event;
}

function canEdit($event) {
    return $event["status"] === "Draft" || $event["status"] === "Rejected";
}

// which event the Dashboard and Ticket types links in the menu point to
$mine = [];                                   // cancelled events are removed from the organiser's lists (the record stays for orders and Admin)
foreach (eventsOf($conn, $me) as $e) { if ($e["status"] !== "Cancelled") { $mine[] = $e; } }
$nav_event = $_GET["id"] ?? ($_POST["event_id"] ?? "");
if ($nav_event === "" && count($mine) > 0) {
    $nav_event = $mine[0]["event_id"];
    foreach ($mine as $e) {
        if ($e["status"] === "Published" && $e["event_date"] >= date("Y-m-d")) { $nav_event = $e["event_id"]; break; }
    }
}

// check the Create event form, returns a list of error messages
function checkEventForm($f, $CATEGORIES, $isNew) {
    $errors = [];
    if ($f["title"] === "" || strlen($f["title"]) > 80)  { $errors["title"] = "Enter a title (up to 80 characters)."; }
    if (!in_array($f["category"], $CATEGORIES))          { $errors["category"] = "Choose a category."; }
    if (strlen($f["description"]) > 500)                 { $errors["description"] = "Description is too long (500 characters)."; }
    if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $f["event_date"])) { $errors["event_date"] = "Choose a date."; }
    elseif ($isNew && $f["event_date"] < date("Y-m-d"))  { $errors["event_date"] = "The date cannot be in the past."; }
    if ($f["start_time"] === "")                         { $errors["start_time"] = "Choose a start time."; }
    if ($f["venue"] === "" || strlen($f["venue"]) > 80)  { $errors["venue"] = "Enter a venue (up to 80 characters)."; }
    if ($f["capacity"] < 1 || $f["capacity"] > 200000)   { $errors["capacity"] = "Capacity must be 1 or more."; }
    // ADDED by Moses: seat map shape
    if ($f["seats_per_row"] < 1 || $f["seats_per_row"] > 50) { $errors["seats_per_row"] = "Seats per row must be between 1 and 50."; }
    if ($isNew) {
        if ($f["tier_name"] === "" || strlen($f["tier_name"]) > 40) { $errors["tier_name"] = "Enter a ticket name."; }
        if ($f["tier_price"] < 0)                        { $errors["tier_price"] = "Price cannot be negative."; }
        if ($f["tier_qty"] < 1)                          { $errors["tier_qty"] = "Enter how many tickets."; }
        elseif ($f["tier_qty"] > $f["capacity"])         { $errors["tier_qty"] = "More tickets than the capacity."; }
    }
    return $errors;
}

// ---------- the commands ----------

switch ($cmd) {

    case "MyEvents":
        $tabs = ["All", "Live", "Draft"];
        $tab  = $_GET["tab"] ?? ($_COOKIE["eventhub_tab"] ?? "All");     // cookie remembers the last tab
        if (!in_array($tab, $tabs)) { $tab = "All"; }
        if (isset($_GET["tab"])) { setcookie("eventhub_tab", $tab, time() + 86400 * 30, "/"); }

        $list = [];
        foreach ($mine as $e) {
            if ($tab === "Live"   && $e["status"] !== "Published") { continue; }
            if ($tab === "Draft"  && $e["status"] !== "Draft") { continue; }
            $list[] = $e;
        }
        $page_title = "My Events"; $active = "MyEvents";
        include "view_top.php";
        include "view_my_events.php";
        include "view_bottom.php";
        break;

    case "CreateEvent":
        $event_id = $_GET["id"] ?? "";
        $errors = [];
        if ($event_id !== "") {
            $event = myEvent($conn, $event_id, $me);
            if (!canEdit($event)) { go("controller_organiser.php?cmd=Dashboard&id=$event_id&msg=" . urlencode("Only drafts and rejected events can be edited.") . "&bad=1"); }
            $form = $event;
            $form["speakers"] = speakersOf($conn, $event_id);
        } else {
            $prefs = getPrefs($conn, $me);
            $form = ["event_id" => "", "title" => "", "category" => $prefs["default_category"] ?? "", "description" => "",
                     "event_date" => "", "start_time" => "", "venue" => "", "capacity" => "", "seats_per_row" => 10,
                     "tier_name" => "General admission", "tier_price" => "", "tier_qty" => "",
                     "headline" => "", "tagline" => "", "lineup_title" => "", "theme_main" => "#ed626b", "theme_dark" => "#171615", "speakers" => []];
        }
        $page_title = ($event_id === "") ? "Create event" : "Edit event"; $active = "CreateEvent";
        include "view_top.php";
        include "view_event_form.php";
        include "view_bottom.php";
        break;

    case "SaveEvent":
        $event_id = $_POST["event_id"] ?? "";
        $form = [
            "event_id"    => $event_id,
            "title"       => trim($_POST["title"] ?? ""),
            "category"    => $_POST["category"] ?? "",
            "description" => trim($_POST["description"] ?? ""),
            "event_date"  => $_POST["event_date"] ?? "",
            "start_time"  => $_POST["start_time"] ?? "",
            "venue"       => trim($_POST["venue"] ?? ""),
            "capacity"    => (int) ($_POST["capacity"] ?? 0),
            "seats_per_row" => (int) ($_POST["seats_per_row"] ?? 10),
            "tier_name"   => trim($_POST["tier_name"] ?? ""),
            "tier_price"  => (float) ($_POST["tier_price"] ?? 0),
            "tier_qty"    => (int) ($_POST["tier_qty"] ?? 0),
            // event page design (headline, tagline, colours)
            "headline"     => trim($_POST["headline"] ?? ""),
            "tagline"      => trim($_POST["tagline"] ?? ""),
            "lineup_title" => trim($_POST["lineup_title"] ?? ""),
            "theme_main"   => goodColour($_POST["theme_main"] ?? "", "#ed626b"),
            "theme_dark"   => goodColour($_POST["theme_dark"] ?? "", "#171615")
        ];
        // speakers / headliners: one slot per row of the form
        $slots = [];
        for ($i = 0; $i < $SPEAKER_SLOTS; $i++) {
            $slots[$i] = ["speaker_id" => $_POST["sp_id"][$i] ?? "", "name" => trim($_POST["sp_name"][$i] ?? ""),
                          "role" => trim($_POST["sp_role"][$i] ?? ""),
                          "remove" => isset($_POST["sp_remove"][$i])];
        }
        $form["speakers"] = $slots;
        $isNew = ($event_id === "");
        // ADDED by Moses: if the organiser typed rows and seats per row but no total, the total is rows x seats per row
        $postedRows = (int) ($_POST["seat_rows"] ?? 0);
        if ($form["capacity"] < 1 && $postedRows > 0 && $form["seats_per_row"] > 0) { $form["capacity"] = $postedRows * $form["seats_per_row"]; }
        if (!$isNew) { $event = myEvent($conn, $event_id, $me); if (!canEdit($event)) { go("controller_organiser.php?cmd=MyEvents"); } }

        $errors = checkEventForm($form, $CATEGORIES, $isNew);
        // ADDED by Moses: when editing, sold seats and ticket types must still fit the new seat map
        if (!$isNew && !isset($errors["capacity"]) && !isset($errors["seats_per_row"])) {
            $problem = seatLayoutProblem($conn, $event_id, $form["capacity"], $form["seats_per_row"]);
            if ($problem !== "") { $errors["capacity"] = $problem; }
        }
        if (strlen($form["headline"]) > 80)     { $errors["headline"] = "Headline is too long (80 characters)."; }
        if (strlen($form["tagline"]) > 120)     { $errors["tagline"] = "Tagline is too long (120 characters)."; }
        if (strlen($form["lineup_title"]) > 60) { $errors["lineup_title"] = "Heading is too long (60 characters)."; }
        for ($i = 0; $i < $SPEAKER_SLOTS; $i++) {
            $sp = $slots[$i];
            $photo = ["name" => $_FILES["sp_photo"]["name"][$i] ?? "", "tmp_name" => $_FILES["sp_photo"]["tmp_name"][$i] ?? "",
                      "error" => $_FILES["sp_photo"]["error"][$i] ?? UPLOAD_ERR_NO_FILE, "size" => $_FILES["sp_photo"]["size"][$i] ?? 0];
            $bad = coverError($photo);
            if ($bad !== "")                                    { $errors["sp_$i"] = $bad; }
            elseif ($sp["name"] === "" && $photo["error"] === UPLOAD_ERR_OK) { $errors["sp_$i"] = "Add the speaker's name too."; }
            elseif (strlen($sp["name"]) > 60 || strlen($sp["role"]) > 60) { $errors["sp_$i"] = "Name and role: up to 60 characters."; }
        }
        $bad_cover = coverError($_FILES["cover"] ?? null);
        if ($bad_cover !== "") { $errors["cover"] = $bad_cover; }
        // every event needs a cover picture: it is the banner customers see
        $has_upload = isset($_FILES["cover"]) && $_FILES["cover"]["error"] === UPLOAD_ERR_OK;
        if (!$has_upload && !isset($errors["cover"]) && ($isNew || coverUrl($event_id) === "")) {
            $errors["cover"] = "Add a cover picture. It is the banner customers see for your event.";
        }
        if (count($errors) > 0) {
            $page_title = $isNew ? "Create event" : "Edit event"; $active = "CreateEvent";
            include "view_top.php";
            include "view_event_form.php";
            include "view_bottom.php";
            break;
        }

        $time = $form["start_time"] . ":00";
        if (strlen($form["start_time"]) > 5) { $time = $form["start_time"]; }
        if ($isNew) {
            $event_id = addEvent($conn, $me, $form["title"], $form["category"], $form["description"], $form["event_date"], $time, $form["venue"], $form["capacity"], $form["seats_per_row"]);
            addTier($conn, $event_id, $form["tier_name"], $form["tier_price"], $form["tier_qty"], "", $form["event_date"], $me);
            writeAudit($conn, "Created event", $form["title"]);
        } else {
            updateEvent($conn, $event_id, $form["title"], $form["category"], $form["description"], $form["event_date"], $time, $form["venue"], $form["capacity"], $form["seats_per_row"]);
            writeAudit($conn, "Edited event", $form["title"]);
        }

        // the page design and the speakers
        saveEventPage($conn, $event_id, $form["headline"], $form["tagline"], $form["lineup_title"], $form["theme_main"], $form["theme_dark"]);
        $mine_ids = array_column(speakersOf($conn, $event_id), "speaker_id");      // only this event's own speakers can be changed
        for ($i = 0; $i < $SPEAKER_SLOTS; $i++) {
            $sp = $slots[$i];
            $sid = in_array($sp["speaker_id"], $mine_ids) ? $sp["speaker_id"] : "";
            if ($sid !== "" && ($sp["remove"] || $sp["name"] === "")) { deleteSpeaker($conn, $sid, $event_id); continue; }
            if ($sp["name"] === "") { continue; }
            if ($sid === "") { $sid = addSpeaker($conn, $event_id, $sp["name"], $sp["role"], $i, $me); }
            else             { updateSpeaker($conn, $sid, $event_id, $sp["name"], $sp["role"], $i); }
            saveSpeakerPhoto($sid, ["name" => $_FILES["sp_photo"]["name"][$i] ?? "", "tmp_name" => $_FILES["sp_photo"]["tmp_name"][$i] ?? "",
                                    "error" => $_FILES["sp_photo"]["error"][$i] ?? UPLOAD_ERR_NO_FILE]);
        }

        if (!saveCover($event_id, $_FILES["cover"] ?? null)) {
            go("controller_organiser.php?cmd=Dashboard&id=$event_id&msg=" . urlencode("The event was saved but the picture could not be stored. Open Edit and upload it again.") . "&bad=1");
        }

        if (!$isNew && $event["status"] === "Rejected") {
            setEventStatus($conn, $event_id, "Draft");        // edited after a rejection: back to a draft
        }

        if (($_POST["go"] ?? "") === "submit") {
            setEventStatus($conn, $event_id, "Published");      // no admin approval: goes live straight away
            writeAudit($conn, "Published event", $form["title"]);
            go("controller_organiser.php?cmd=Dashboard&id=$event_id&msg=" . urlencode("Event published. Customers can see it now."));
        }
        go("controller_organiser.php?cmd=Dashboard&id=$event_id&msg=" . urlencode("Draft saved."));
        break;

    case "SubmitEvent":
        $event = myEvent($conn, $_POST["id"] ?? "", $me);
        if (!canEdit($event)) { go("controller_organiser.php?cmd=Dashboard&id=" . $event["event_id"]); }
        $visible = 0;
        foreach (tiersOf($conn, $event["event_id"]) as $t) { if ($t["visible"]) { $visible++; } }
        if ($visible === 0) {
            go("controller_organiser.php?cmd=Dashboard&id=" . $event["event_id"] . "&msg=" . urlencode("Add at least one visible ticket type before publishing.") . "&bad=1");
        }
        if (coverUrl($event["event_id"]) === "") {
            go("controller_organiser.php?cmd=Dashboard&id=" . $event["event_id"] . "&msg=" . urlencode("Add a cover picture before publishing. Use Edit to upload one.") . "&bad=1");
        }
        setEventStatus($conn, $event["event_id"], "Published");   // no admin approval: goes live straight away
        writeAudit($conn, "Published event", $event["title"]);
        go("controller_organiser.php?cmd=Dashboard&id=" . $event["event_id"] . "&msg=" . urlencode("Event published. Customers can see it now."));
        break;

    case "CancelEvent":
        $event = myEvent($conn, $_POST["id"] ?? "", $me);
        if ($event["event_date"] < date("Y-m-d")) {
            go("controller_organiser.php?cmd=Dashboard&id=" . $event["event_id"] . "&msg=" . urlencode("That event is already over.") . "&bad=1");
        }
        if ($event["status"] !== "Cancelled") {
            setEventStatus($conn, $event["event_id"], "Cancelled");
            writeAudit($conn, "Cancelled event", $event["title"]);
        }
        go("controller_organiser.php?cmd=MyEvents&msg=" . urlencode("Event cancelled and removed from your list."));
        break;

    case "Dashboard":
        if ($nav_event === "") { go("controller_organiser.php?cmd=MyEvents&msg=" . urlencode("Create an event first.") . "&bad=1"); }
        $event  = myEvent($conn, $nav_event, $me);
        $tiers  = tiersOf($conn, $event["event_id"]);
        $orders = ordersOfEvent($conn, $event["event_id"]);
        $order_count = 0;
        foreach ($orders as $o) { if ($o["status"] !== "Refunded") { $order_count++; } }
        $decision = ($event["status"] === "Rejected") ? lastDecision($conn, $event["event_id"]) : null;
        $page_title = $event["title"]; $active = "Dashboard";
        include "view_top.php";
        include "view_dashboard.php";
        include "view_bottom.php";
        break;

    case "Seats":
        if ($nav_event === "") { go("controller_organiser.php?cmd=MyEvents&msg=" . urlencode("Create an event first.") . "&bad=1"); }
        $event  = myEvent($conn, $nav_event, $me);
        $layout = eventLayout($event);
        $taken  = takenSeats($conn, $event["event_id"]);
        $page_title = "Seats"; $active = "Seats";
        include "view_top.php";
        include "view_seats.php";
        include "view_bottom.php";
        break;

    // ADDED by Moses: change the seat map (rows, seats per row, total) of an event, also after it is published.
    // The total can go up or down but never below the seats already sold or the tickets already created.
    case "SaveSeatLayout":
        $event = myEvent($conn, $_POST["event_id"] ?? "", $me);
        if ($event["status"] === "Cancelled") { go("controller_organiser.php?cmd=Seats&id=" . $event["event_id"] . "&msg=" . urlencode("A cancelled event cannot be changed.") . "&bad=1"); }
        $perRow = (int) ($_POST["seats_per_row"] ?? 0);
        $total  = (int) ($_POST["capacity"] ?? 0);
        $rowsIn = (int) ($_POST["seat_rows"] ?? 0);
        if ($total < 1 && $rowsIn > 0 && $perRow > 0) { $total = $rowsIn * $perRow; }
        $problem = seatLayoutProblem($conn, $event["event_id"], $total, $perRow);
        if ($problem !== "") { go("controller_organiser.php?cmd=Seats&id=" . $event["event_id"] . "&msg=" . urlencode($problem) . "&bad=1"); }
        setSeatLayout($conn, $event["event_id"], $total, $perRow);
        writeAudit($conn, "Changed seat map", $event["title"] . ": " . $total . " seats, " . $perRow . " per row");
        go("controller_organiser.php?cmd=Seats&id=" . $event["event_id"] . "&msg=" . urlencode("Seat map saved: " . $total . " seats, " . $perRow . " per row."));
        break;

    case "TicketTypes":
        if ($nav_event === "") { go("controller_organiser.php?cmd=MyEvents&msg=" . urlencode("Create an event first.") . "&bad=1"); }
        $event  = myEvent($conn, $nav_event, $me);
        $tiers  = tiersOf($conn, $event["event_id"]);
        $edit   = isset($_GET["edit"]) ? getTier($conn, $_GET["edit"]) : null;
        if ($edit && $edit["event_id"] !== $event["event_id"]) { $edit = null; }
        $errors = [];
        $form = $edit ?? ["tier_id" => "", "name" => "", "price" => "", "quantity" => "", "sales_start" => "", "sales_end" => "", "blurb" => "", "perks" => ""];
        $page_title = "Ticket types"; $active = "TicketTypes";
        include "view_top.php";
        include "view_ticket_types.php";
        include "view_bottom.php";
        break;

    case "SaveTier":
        $event   = myEvent($conn, $_POST["event_id"] ?? "", $me);
        $tier_id = $_POST["tier_id"] ?? "";
        $form = [
            "tier_id" => $tier_id, "name" => trim($_POST["name"] ?? ""), "price" => (float) ($_POST["price"] ?? 0),
            "quantity" => (int) ($_POST["quantity"] ?? 0), "sales_start" => $_POST["sales_start"] ?? "", "sales_end" => $_POST["sales_end"] ?? "",
            "blurb" => trim($_POST["blurb"] ?? ""), "perks" => trim(str_replace("\r", "", $_POST["perks"] ?? ""))
        ];
        $tiers = tiersOf($conn, $event["event_id"]);
        $old = ($tier_id !== "") ? getTier($conn, $tier_id) : null;
        $others = 0;
        foreach ($tiers as $t) { if ($t["tier_id"] !== $tier_id) { $others += $t["quantity"]; } }

        $errors = [];
        if ($form["name"] === "" || strlen($form["name"]) > 40) { $errors["name"] = "Enter a name (up to 40 characters)."; }
        if ($form["price"] < 0 || $form["price"] > 99999)       { $errors["price"] = "Enter a price of 0 or more."; }
        if ($form["quantity"] < 1)                              { $errors["quantity"] = "Enter how many tickets."; }
        elseif ($others + $form["quantity"] > $event["capacity"]) { $errors["quantity"] = "All tickets together cannot be more than the capacity (" . $event["capacity"] . ")."; }
        elseif ($old && $form["quantity"] < $old["sold"])       { $errors["quantity"] = "Already sold " . $old["sold"] . " tickets."; }
        if (strlen($form["blurb"]) > 80)                        { $errors["blurb"] = "Keep the short line under 80 characters."; }
        if (strlen($form["perks"]) > 400)                       { $errors["perks"] = "What is included is too long (400 characters)."; }
        if ($form["sales_start"] !== "" && $form["sales_end"] !== "" && $form["sales_end"] < $form["sales_start"]) { $errors["sales_end"] = "The end date is before the start date."; }

        if (count($errors) > 0) {
            $edit = $old;
            $page_title = "Ticket types"; $active = "TicketTypes";
            include "view_top.php";
            include "view_ticket_types.php";
            include "view_bottom.php";
            break;
        }
        if ($tier_id === "" ) {
            addTier($conn, $event["event_id"], $form["name"], $form["price"], $form["quantity"], $form["sales_start"], $form["sales_end"], $me, $form["blurb"], $form["perks"]);
            $note = "Ticket type added.";
        } else {
            if (!$old || $old["event_id"] !== $event["event_id"]) { go("controller_organiser.php?cmd=MyEvents"); }
            updateTier($conn, $tier_id, $form["name"], $form["price"], $form["quantity"], $form["sales_start"], $form["sales_end"], $form["blurb"], $form["perks"]);
            $note = "Ticket type saved.";
        }
        writeAudit($conn, "Changed ticket types", $event["title"] . ": " . $form["name"]);
        go("controller_organiser.php?cmd=TicketTypes&id=" . $event["event_id"] . "&msg=" . urlencode($note));
        break;

    case "ToggleTier":
    case "DeleteTier":
        $event = myEvent($conn, $_POST["event_id"] ?? "", $me);
        $tier  = getTier($conn, $_POST["tier_id"] ?? "");
        $flag  = "";
        if (!$tier || $tier["event_id"] !== $event["event_id"]) { go("controller_organiser.php?cmd=MyEvents"); }
        if ($cmd === "ToggleTier") {
            setTierVisible($conn, $tier["tier_id"], $tier["visible"] ? 0 : 1);
            $note = $tier["visible"] ? "Ticket type hidden." : "Ticket type visible.";
        } elseif (deleteTier($conn, $tier["tier_id"]) > 0) {
            writeAudit($conn, "Deleted ticket type", $event["title"] . ": " . $tier["name"]);
            $note = "Ticket type deleted.";
        } else {
            $note = "A ticket type with sales cannot be deleted. Hide it instead.";
            $flag = "&bad=1";
        }
        go("controller_organiser.php?cmd=TicketTypes&id=" . $event["event_id"] . "&msg=" . urlencode($note) . $flag);
        break;

    case "Profile":
        $user = getUser($conn, $me);
        $errors = [];
        $page_title = "Profile"; $active = "";
        include "view_top.php";
        include "view_profile.php";
        include "view_bottom.php";
        break;

    case "SaveProfile":
        $user  = getUser($conn, $me);
        $name  = trim($_POST["name"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $city  = trim($_POST["city"] ?? "");
        $errors = [];
        if ($name === "" || strlen($name) > 50) { $errors["name"] = "Enter a name (up to 50 characters)."; }
        if (strlen($phone) > 20)                { $errors["phone"] = "Phone number is too long."; }
        if (strlen($city) > 40)                 { $errors["city"] = "City is too long."; }
        if (count($errors) > 0) {
            $user["name"] = $name; $user["phone"] = $phone; $user["city"] = $city;
            $page_title = "Profile"; $active = "";
            include "view_top.php";
            include "view_profile.php";
            include "view_bottom.php";
            break;
        }
        updateProfile($conn, $me, $name, $phone, $city);
        $_SESSION["name"] = $name;
        writeAudit($conn, "Updated profile", $name);
        go("controller_organiser.php?cmd=Profile&msg=" . urlencode("Profile saved."));
        break;

    case "Settings":
        $prefs = getPrefs($conn, $me);
        $errors = [];
        $page_title = "Settings"; $active = "";
        include "view_top.php";
        include "view_settings.php";
        include "view_bottom.php";
        break;

    case "SavePrefs":
        $zone = $_POST["timezone"] ?? "America/Vancouver";
        if (!in_array($zone, $ZONES)) { $zone = "America/Vancouver"; }
        $cat = $_POST["default_category"] ?? "";
        if (!in_array($cat, $CATEGORIES)) { $cat = ""; }
        getPrefs($conn, $me);       // makes sure the row exists
        savePrefs($conn, $me, isset($_POST["order_emails"]) ? 1 : 0, isset($_POST["status_emails"]) ? 1 : 0,
                  isset($_POST["weekly_summary"]) ? 1 : 0, $zone, $cat);
        go("controller_organiser.php?cmd=Settings&msg=" . urlencode("Settings saved."));
        break;

    case "SavePassword":
        $user  = getUser($conn, $me);
        $old   = $_POST["old"] ?? "";
        $new   = $_POST["new"] ?? "";
        $again = $_POST["again"] ?? "";
        $errors = [];
        if (!password_verify($old, $user["password_hash"])) { $errors["old"] = "That is not your current password."; }
        if (strlen($new) < 8)                               { $errors["new"] = "Use at least 8 characters."; }
        elseif ($new !== $again)                            { $errors["again"] = "The two passwords are different."; }
        if (count($errors) > 0) {
            $prefs = getPrefs($conn, $me);
            $page_title = "Settings"; $active = "";
            include "view_top.php";
            include "view_settings.php";
            include "view_bottom.php";
            break;
        }
        setPassword($conn, $me, $new);
        writeAudit($conn, "Changed password", $user["name"]);
        go("controller_organiser.php?cmd=Settings&msg=" . urlencode("Password changed."));
        break;

    default:
        go("controller_organiser.php?cmd=MyEvents");
}
?>
