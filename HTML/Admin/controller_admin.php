<?php
// ADDED by Moses: the whole Admin section (this controller, 4 models, 13 views). WHY: the Admin part was left to Moses, so it was
// rebuilt from the Phase 2 HTML pages into PHP + MySQL (MVC with ?cmd=, prepared statements, Admin-only session check).
// Every action that changes data writes a row to audit_log with writeAudit() so changes can be traced.
// ==========================================================
// ADMIN / controller_admin.php        (front controller, same idea as the lectures)
// Every Admin page goes through here:  controller_admin.php?cmd=Overview
// The controller checks the login, reads the cmd, asks the models (SQL) for data,
// then includes a view (HTML). Actions that change data use POST, then redirect.
// ==========================================================

$need_type = "Admin";
require_once "../Connect/auth_check.php";      // session, 15 minute timeout, Admin only
require_once "../Connect/db.php";
require_once "../Connect/helpers.php";
require_once "../Connect/models/model_events.php";
require_once "../Connect/models/model_tickets.php";
require_once "../Connect/models/model_orders.php";
require_once "../Connect/models/model_users.php";
require_once "../Connect/models/model_approvals.php";
require_once "../Connect/models/model_landing.php";
require_once "model_payouts.php";
require_once "model_reports.php";
require_once "model_settings.php";
require_once "model_audit.php";

$me  = $_SESSION["user_id"];
$cmd = $_REQUEST["cmd"] ?? "Overview";
$msg = $_GET["msg"] ?? "";
$pending_count = count(allEvents($conn, "Pending"));     // shown in the sidebar

// back(): return to a page with a message. Messages that start like a problem show in red.
function back($cmd, $note, $extra = "") {
    $bad = preg_match("/^(That |Please |Choose |Nothing|Event not|User not|Admin accounts|Fill in|The organiser)/", $note) ? "&bad=1" : "";
    go("controller_admin.php?cmd=" . $cmd . $extra . "&msg=" . urlencode($note) . $bad);
}

switch ($cmd) {

    // ADDED by Moses: dashboard numbers. WHY: gives the admin one screen of totals, pending work and the latest audit rows.
    case "Overview":
        $totals   = orderTotals($conn);
        $events   = allEvents($conn);
        $live = 0;
        foreach ($events as $e) { if ($e["status"] === "Published" && $e["event_date"] >= date("Y-m-d")) { $live++; } }
        $pending  = allEvents($conn, "Pending");
        $reports  = allReports($conn, "New");
        $audit    = array_slice(allAudit($conn), 0, 6);
        $best = $events;
        usort($best, function ($a, $b) { return $b["revenue"] <=> $a["revenue"]; });
        $best = array_slice($best, 0, 5);
        $page_title = "Overview"; $active = "Overview";
        include "view_top.php";
        include "view_overview.php";
        include "view_bottom.php";
        break;

    // ADDED by Moses: list of events waiting for approval plus recent decisions. WHY: kept for old Pending events.
    case "Approvals":
        $pending = allEvents($conn, "Pending");
        $recent  = recentDecisions($conn);
        $page_title = "Event approvals"; $active = "Events";
        include "view_top.php";
        include "view_approvals.php";
        include "view_bottom.php";
        break;

    // ADDED by Moses: Approve or Reject (a reason is required to reject). WHY: the organiser must be told why an event was refused; every decision is also written to the audit log.
    case "Decide":
        $event = getEvent($conn, $_POST["event_id"] ?? "");
        $decision = $_POST["decision"] ?? "";
        $reason = trim($_POST["reason"] ?? "");
        if (!$event || $event["status"] !== "Pending") { back("Approvals", "That event is not waiting for approval."); }
        if ($decision === "Approved") {
            setEventStatus($conn, $event["event_id"], "Published");
            addDecision($conn, $event["event_id"], "Approved", "", $me);
            writeAudit($conn, "Approved event", $event["title"]);
            back("Approvals", "Approved: " . $event["title"]);
        } elseif ($decision === "Rejected") {
            if ($reason === "") { back("Approvals", "Please write a reason for the organiser."); }
            setEventStatus($conn, $event["event_id"], "Rejected");
            addDecision($conn, $event["event_id"], "Rejected", substr($reason, 0, 200), $me);
            writeAudit($conn, "Rejected event", $event["title"]);
            back("Approvals", "Rejected: " . $event["title"]);
        }
        back("Approvals", "Choose approve or reject.");
        break;

    // ADDED by Moses: all events with a status filter (the status is checked against a fixed list). WHY: stops a made-up ?status= from reaching the SQL.
    case "Events":
        $status = $_GET["status"] ?? "";
        if (!in_array($status, ["", "Draft", "Pending", "Published", "Rejected", "Cancelled"])) { $status = ""; }
        $list = allEvents($conn, $status);
        $page_title = "Events"; $active = "Events";
        include "view_top.php";
        include "view_events.php";
        include "view_bottom.php";
        break;

    // ADDED by Moses: Unpublish (back to Draft) or Cancel an event; finished events cannot be changed. WHY: an admin can remove an event after it was published.
    case "EventAction":
        $event = getEvent($conn, $_POST["event_id"] ?? "");
        $what  = $_POST["what"] ?? "";
        if (!$event) { back("Events", "Event not found."); }
        if ($event["event_date"] < date("Y-m-d")) { back("Events", "That event is already over."); }
        if ($what === "Unpublish" && $event["status"] === "Published") {
            $reason = trim($_POST["reason"] ?? "");
            setEventStatus($conn, $event["event_id"], "Draft");
            addDecision($conn, $event["event_id"], "Unpublished", substr($reason, 0, 200), $me);
            writeAudit($conn, "Unpublished event", $event["title"]);
            back("Events", "Unpublished: " . $event["title"]);
        }
        if ($what === "Cancel" && $event["status"] !== "Cancelled") {
            setEventStatus($conn, $event["event_id"], "Cancelled");
            writeAudit($conn, "Cancelled event", $event["title"]);
            back("Events", "Cancelled: " . $event["title"]);
        }
        back("Events", "Nothing changed.");
        break;

    // ADDED by Moses: order search and status filter. WHY: support needs to find an order fast.
    case "Orders":
        $q = trim($_GET["q"] ?? "");
        $status = $_GET["status"] ?? "";
        if (!in_array($status, ["", "Paid", "Refunded", "Dispute"])) { $status = ""; }
        $list = allOrders($conn, $q, $status);
        $page_title = "Orders"; $active = "Orders";
        include "view_top.php";
        include "view_orders.php";
        include "view_bottom.php";
        break;

    // ADDED by Moses: refund one order. WHY: a refund also frees the seats again (see refundOrder in Connect/models/model_orders.php).
    case "Refund":
        $id = $_POST["order_id"] ?? "";
        if (refundOrder($conn, $id)) {
            writeAudit($conn, "Refunded order", $id);
            back("Orders", "Order " . $id . " refunded.");
        }
        back("Orders", "That order could not be refunded.");
        break;

    // ADDED by Moses: user list with search, type and status filters.
    case "Users":
        $q = trim($_GET["q"] ?? "");
        $type = $_GET["type"] ?? "";
        $status = $_GET["status"] ?? "";
        if (!in_array($type, ["", "Organiser", "Customer", "Admin"])) { $type = ""; }
        if (!in_array($status, ["", "Active", "Flagged", "Suspended"])) { $status = ""; }
        $list = allUsers($conn, $q, $type, $status);
        $page_title = "Users"; $active = "Users";
        include "view_top.php";
        include "view_users.php";
        include "view_bottom.php";
        break;

    // ADDED by Moses: one user with orders, reports and events (events only for organisers).
    case "UserDetail":
        $user = getUser($conn, $_GET["id"] ?? "");
        if (!$user) { back("Users", "User not found."); }
        $orders  = ordersOfUser($conn, $user["user_id"]);
        $reports = reportsOfUser($conn, $user["user_id"]);
        $events  = ($user["user_type"] === "Organiser") ? eventsOf($conn, $user["user_id"]) : [];
        $page_title = $user["name"]; $active = "Users";
        include "view_top.php";
        include "view_user_detail.php";
        include "view_bottom.php";
        break;

    // ADDED by Moses: Active / Flagged / Suspended with an optional reason. WHY: moderation; Admin accounts cannot be changed here so an admin cannot lock out another admin.
    case "SetUserStatus":
        $user = getUser($conn, $_POST["user_id"] ?? "");
        $status = $_POST["status"] ?? "";
        if (!$user || !in_array($status, ["Active", "Flagged", "Suspended"])) { back("Users", "Nothing changed."); }
        if ($user["user_type"] === "Admin") { back("UserDetail", "Admin accounts cannot be changed here.", "&id=" . $user["user_id"]); }
        setUserStatus($conn, $user["user_id"], $status);
        $why = trim($_POST["reason"] ?? "");
        writeAudit($conn, "Set user to " . $status, $user["name"] . ($why !== "" ? " - " . substr($why, 0, 80) : ""));
        back("UserDetail", $user["name"] . " is now " . $status . ".", "&id=" . $user["user_id"]);
        break;

    // ADDED by Moses: open a report about a user (from the Reports page or the user's own page). WHY: records a complaint to be reviewed later.
    case "AddReport":
        $user = getUser($conn, $_POST["user_id"] ?? "");
        $reason = trim($_POST["reason"] ?? "");
        $note = trim($_POST["note"] ?? "");
        $from = $_POST["from"] ?? "Reports";
        if (!$user || $reason === "" || strlen($reason) > 60) { back("Reports", "Choose a user and write a short reason."); }
        $id = addReport($conn, $user["user_id"], $reason, substr($note, 0, 200), $me);
        writeAudit($conn, "Opened report " . $id, $user["name"] . ": " . $reason);
        if ($from === "UserDetail") { back("UserDetail", "Report " . $id . " added.", "&id=" . $user["user_id"]); }
        back("Reports", "Report " . $id . " added.");
        break;

    // ADDED by Moses: payout list and the finished events that have no payout yet.
    case "Payouts":
        $list = allPayouts($conn);
        $waiting = eventsWithoutPayout($conn);
        $page_title = "Payouts"; $active = "Payouts";
        include "view_top.php";
        include "view_payouts.php";
        include "view_bottom.php";
        break;

    // ADDED by Moses: create a held payout for a finished, published event. WHY: only finished events with no payout yet qualify, so the same event is never paid twice.
    case "CreatePayout":
        $event = getEvent($conn, $_POST["event_id"] ?? "");
        $found = false;
        foreach (eventsWithoutPayout($conn) as $w) { if ($event && $w["event_id"] === $event["event_id"]) { $found = $w; } }
        if (!$found) { back("Payouts", "That event cannot get a payout."); }
        $id = addPayout($conn, $event["event_id"], $event["organiser_id"], $found["revenue"], $me);
        writeAudit($conn, "Created payout " . $id, $event["title"]);
        back("Payouts", "Payout " . $id . " created (held).");
        break;

    // ADDED by Moses: Ready / Held / Released. WHY: a payout cannot be released unless the organiser's bank is verified.
    case "SetPayout":
        $payout = getPayout($conn, $_POST["payout_id"] ?? "");
        $status = $_POST["status"] ?? "";
        if (!$payout || !in_array($status, ["Ready", "Held", "Released"])) { back("Payouts", "Nothing changed."); }
        if ($payout["status"] === "Released") { back("Payouts", "That payout was already paid out."); }   // CHANGED by Moses: the page hides the buttons, the server must refuse too
        if ($status === "Released" && !$payout["bank_verified"]) { back("Payouts", "The organiser's bank must be verified before a payout is released."); }
        setPayoutStatus($conn, $payout["payout_id"], $status);
        writeAudit($conn, $status . " payout", $payout["payout_id"] . " for " . $payout["title"]);
        back("Payouts", "Payout " . $payout["payout_id"] . " is now " . $status . ".");
        break;

    // ADDED by Moses: toggle the bank check on a payout. WHY: money safety, see SetPayout.
    case "VerifyBank":
        $payout = getPayout($conn, $_POST["payout_id"] ?? "");
        if (!$payout) { back("Payouts", "Nothing changed."); }
        if ($payout["status"] === "Released") { back("Payouts", "That payout was already paid out."); }   // CHANGED by Moses: same rule as SetPayout
        setBankVerified($conn, $payout["payout_id"], $payout["bank_verified"] ? 0 : 1);
        writeAudit($conn, "Changed bank check", $payout["payout_id"]);
        back("Payouts", "Bank check updated.");
        break;

    // ADDED by Moses: report list with status filter and the user list for the Add report form.
    case "Reports":
        $status = $_GET["status"] ?? "";
        if (!in_array($status, ["", "New", "Open", "Closed"])) { $status = ""; }
        $list  = allReports($conn, $status);
        $users = allUsers($conn, "", "", "");
        $page_title = "Reports"; $active = "Reports";
        include "view_top.php";
        include "view_reports.php";
        include "view_bottom.php";
        break;

    // ADDED by Moses: change a report to New / Open / Closed with a note.
    case "SetReport":
        $id = $_POST["report_id"] ?? "";
        $status = $_POST["status"] ?? "";
        if (!in_array($status, ["New", "Open", "Closed"])) { back("Reports", "Nothing changed."); }
        setReport($conn, $id, $status, substr(trim($_POST["note"] ?? ""), 0, 200));
        writeAudit($conn, "Report " . $status, $id);
        back("Reports", "Report " . $id . " is now " . $status . ".");
        break;

    // ADDED by Moses: show the landing page editor. WHY: landing texts live in admin_settings.
    case "Landing":
        $landing = landingGet($conn);
        $picture = landingPicture();
        $errors = [];
        $page_title = "Landing page"; $active = "Landing";
        include "view_top.php";
        include "view_landing.php";
        include "view_bottom.php";
        break;

    // ADDED by Moses: validate (not empty, 100 characters max, picture type and size) then save texts and picture. WHY: bad input is returned to the form with the error under the field instead of being saved.
    case "SaveLanding":
        $landing = [];
        $errors = [];
        foreach ($LANDING_DEFAULTS as $key => $default) {
            $landing[$key] = trim($_POST[$key] ?? "");
            if ($landing[$key] === "")          { $errors[$key] = "This cannot be empty."; }
            elseif (strlen($landing[$key]) > 100) { $errors[$key] = "Use 100 characters or fewer."; }
        }
        $bad_picture = coverError($_FILES["picture"] ?? null);
        if ($bad_picture !== "") { $errors["picture"] = $bad_picture; }

        if (count($errors) > 0) {
            $picture = landingPicture();
            $page_title = "Landing page"; $active = "Landing";
            include "view_top.php";
            include "view_landing.php";
            include "view_bottom.php";
            break;
        }

        foreach ($landing as $key => $value) { landingSave($conn, $key, $value, $me); }
        saveLandingPicture($_FILES["picture"] ?? null);
        writeAudit($conn, "Edited landing page", "Landing page texts and picture");
        back("Landing", "Landing page saved.");
        break;

    // ADDED by Moses: list all settings.
    case "Settings":
        $list = allSettings($conn);
        $page_title = "Settings"; $active = "Settings";
        include "view_top.php";
        include "view_settings.php";
        include "view_bottom.php";
        break;

    // ADDED by Moses: save only the settings that changed. WHY: each real change gets its own audit row.
    case "SaveSettings":
        $values = $_POST["value"] ?? [];
        $count = 0;
        foreach (allSettings($conn) as $s) {
            if (isset($values[$s["setting_id"]]) && $values[$s["setting_id"]] !== $s["setting_value"]) {
                saveSetting($conn, $s["setting_id"], substr(trim($values[$s["setting_id"]]), 0, 100));
                writeAudit($conn, "Changed setting", $s["setting_key"]);
                $count++;
            }
        }
        back("Settings", $count . " setting(s) saved.");
        break;

    // ADDED by Moses: add a new key. WHY: a duplicate key is refused so one setting never has two values.
    case "AddSetting":
        $group = trim($_POST["group"] ?? "");
        $key   = trim($_POST["key"] ?? "");
        $value = trim($_POST["value"] ?? "");
        if ($group === "" || $key === "" || strlen($group) > 30 || strlen($key) > 40 || strlen($value) > 100) { back("Settings", "Fill in a group and a key (short text)."); }
        if (settingKeyExists($conn, $key)) { back("Settings", "That key already exists."); }
        addSetting($conn, $group, $key, $value, $me);
        writeAudit($conn, "Added setting", $key);
        back("Settings", "Setting added.");
        break;

    // ADDED by Moses: audit log search.
    case "Audit":
        $q = trim($_GET["q"] ?? "");
        $list = allAudit($conn, $q);
        $page_title = "Audit log"; $active = "Audit";
        include "view_top.php";
        include "view_audit.php";
        include "view_bottom.php";
        break;

    default:
        go("controller_admin.php?cmd=Overview");
}
?>
