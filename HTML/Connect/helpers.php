<?php
// ==========================================================
// CONNECT / helpers.php
// Small functions used by many pages.
// Use it like this (after db.php):
//     require_once "../Connect/helpers.php";
// ==========================================================

// ---------- printing ----------

// h(): make text safe to print inside HTML (use it on anything that came from the database)
function h($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}

function money($n) {
    return "$" . number_format((float) $n, 2);
}

function showDate($d) {
    return $d ? date("M j, Y", strtotime($d)) : "";
}

function showTime($t) {
    return $t ? substr($t, 0, 5) : "";
}

// tag(): a coloured pill for a status word
function tag($status) {
    $colours = [
        "Live" => "ok", "Published" => "ok", "Active" => "ok", "Paid" => "ok", "Approved" => "ok", "Released" => "ok",
        "Review" => "warn", "Pending" => "warn", "Ready" => "warn", "Held" => "warn", "Flagged" => "warn",
        "Open" => "dark", "New" => "outline", "Closed" => "outline",
        "Rejected" => "bad", "Suspended" => "bad", "Dispute" => "bad", "Cancelled" => "bad",
        "Draft" => "grey", "Refunded" => "grey", "Past" => "grey", "Unpublished" => "grey"
    ];
    $class = $colours[$status] ?? "grey";
    return '<span class="tag ' . $class . '">' . h($status) . "</span>";
}

// eventLabel(): the word an organiser sees for an event
function eventLabel($status, $date) {
    if ($status === "Published") {
        return ($date < date("Y-m-d")) ? "Past" : "Live";
    }
    if ($status === "Pending") {
        return "Review";
    }
    return $status;
}

// go(): send the browser to another page and stop
function go($url) {
    header("Location: " . $url);
    exit;
}

// ---------- database shortcuts (they only wrap mysqli prepared statements) ----------

// rows(): run a SELECT and return all rows.   rows($conn, "SELECT * FROM users WHERE user_type = ?", "s", ["Admin"])
function rows($conn, $sql, $types = "", $params = []) {
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        die("SQL problem: " . h(mysqli_error($conn)));
    }
    if ($types !== "") {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $list = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $list[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
    return $list;
}

// one(): like rows() but only the first row (or null)
function one($conn, $sql, $types = "", $params = []) {
    $list = rows($conn, $sql, $types, $params);
    return $list[0] ?? null;
}

// run(): run an INSERT, UPDATE or DELETE. Returns how many rows changed.
function run($conn, $sql, $types = "", $params = []) {
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        die("SQL problem: " . h(mysqli_error($conn)));
    }
    if ($types !== "") {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $count = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $count;
}

// nextId(): makes the next ID for a table, for example nextId($conn, "events", "event_id", "EV")
// gives EV001, then EV002, and so on. The table and column names come from our own code,
// never from user input, so they are safe to put in the SQL text.
function nextId($conn, $table, $column, $prefix) {
    $sql = "SELECT $column FROM $table ORDER BY LENGTH($column) DESC, $column DESC LIMIT 1";
    $result = mysqli_query($conn, $sql);
    $row = $result ? mysqli_fetch_assoc($result) : null;

    $number = 0;
    if ($row) {
        $number = (int) substr($row[$column], strlen($prefix));
    }
    return $prefix . str_pad($number + 1, 3, "0", STR_PAD_LEFT);
}

// writeAudit(): adds one row to audit_log (the Admin "Audit log" page shows these).
// Example: writeAudit($conn, "Approved event", "Riverside Live Night");
function writeAudit($conn, $action, $detail) {
    $id   = nextId($conn, "audit_log", "audit_id", "AU");
    $user = $_SESSION["user_id"] ?? "A001";
    run($conn, "INSERT INTO audit_log (audit_id, action, detail, created_by) VALUES (?, ?, ?, ?)",
        "ssss", [$id, $action, $detail, $user]);
}

// ---- cover pictures: no database column, the file is named after the event id (Images/events/EV001.jpg) ----
$COVER_TYPES = ["jpg", "jpeg", "png", "gif", "webp"];

// coverUrl(): the picture for an event as a path from the HTML folder, or "" when there is none
function coverUrl($event_id) {
    $found = glob(__DIR__ . "/../Images/events/" . $event_id . ".*");
    if ($found && count($found) > 0) {
        return "Images/events/" . basename($found[0]);
    }
    return "";
}

// coverError(): "" if the uploaded file is fine (or nothing was uploaded), otherwise a message
function coverError($file) {
    global $COVER_TYPES;
    if (!$file || $file["error"] === UPLOAD_ERR_NO_FILE) { return ""; }
    if ($file["error"] !== UPLOAD_ERR_OK) { return "The picture could not be uploaded. Try a smaller file."; }
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    if (!in_array($ext, $COVER_TYPES) || @getimagesize($file["tmp_name"]) === false) { return "Choose a JPG, PNG, GIF or WEBP picture."; }
    if ($file["size"] > 5 * 1024 * 1024) { return "Choose a picture under 5 MB."; }
    return "";
}

// saveCover(): keeps the new picture and removes the old one
// It returns true when there was nothing to save or the file was saved, false when saving failed.
function saveCover($event_id, $file) {
    if (!$file || $file["error"] !== UPLOAD_ERR_OK) { return true; }
    $folder = __DIR__ . "/../Images/events/";
    if (!is_dir($folder)) { mkdir($folder); }
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $saved = move_uploaded_file($file["tmp_name"], $folder . $event_id . "." . $ext);
    if ($saved) {
        foreach (glob($folder . $event_id . ".*") as $old) {          // remove an older picture with another file type
            if (basename($old) !== $event_id . "." . $ext) { unlink($old); }
        }
    }
    return $saved;
}
?>
