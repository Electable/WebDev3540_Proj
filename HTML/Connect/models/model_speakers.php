<?php
// ==========================================================
// CONNECT / model_speakers.php        Table: event_speakers
// Only SQL and small file helpers in here. Used by the Organiser form and the public event page.
// A speaker photo is a file named after the speaker id: Images/speakers/SP001.jpg
// ==========================================================

$SPEAKER_SLOTS = 8;        // how many speakers an event can show

function speakersOf($conn, $event_id) {
    return rows($conn, "SELECT * FROM event_speakers WHERE event_id = ? ORDER BY sort_order, speaker_id", "s", [$event_id]);
}

// CHANGED by Moses: also stores created_by (the signed-in organiser). WHY: every table needs a created_by column.
function addSpeaker($conn, $event_id, $name, $role, $order, $by = "system") {
    $id = nextId($conn, "event_speakers", "speaker_id", "SP");
    run($conn, "INSERT INTO event_speakers (speaker_id, event_id, name, role, sort_order, created_by) VALUES (?, ?, ?, ?, ?, ?)",
        "ssssis", [$id, $event_id, $name, $role, $order, $by]);
    return $id;
}

function updateSpeaker($conn, $speaker_id, $event_id, $name, $role, $order) {
    run($conn, "UPDATE event_speakers SET name = ?, role = ?, sort_order = ? WHERE speaker_id = ? AND event_id = ?",
        "ssiss", [$name, $role, $order, $speaker_id, $event_id]);
}

function deleteSpeaker($conn, $speaker_id, $event_id) {
    run($conn, "DELETE FROM event_speakers WHERE speaker_id = ? AND event_id = ?", "ss", [$speaker_id, $event_id]);
    foreach (glob(__DIR__ . "/../../Images/speakers/" . $speaker_id . ".*") as $f) { unlink($f); }
}

// speakerPhoto(): the photo as a path from the HTML folder, or "" when there is none
function speakerPhoto($speaker_id) {
    $found = glob(__DIR__ . "/../../Images/speakers/" . $speaker_id . ".*");
    if ($found && count($found) > 0) { return "Images/speakers/" . basename($found[0]); }
    return "";
}

// saveSpeakerPhoto(): keeps the new photo and removes an older one with another file type
function saveSpeakerPhoto($speaker_id, $file) {
    if (!$file || $file["error"] !== UPLOAD_ERR_OK) { return true; }
    $folder = __DIR__ . "/../../Images/speakers/";
    if (!is_dir($folder)) { mkdir($folder); }
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $saved = move_uploaded_file($file["tmp_name"], $folder . $speaker_id . "." . $ext);
    if ($saved) {
        foreach (glob($folder . $speaker_id . ".*") as $old) {
            if (basename($old) !== $speaker_id . "." . $ext) { unlink($old); }
        }
    }
    return $saved;
}

// the colour choices shown on the Organiser form (main colour, dark colour)
$THEMES = [
    "Coral"      => ["#ed626b", "#171615"],
    "Lime night" => ["#c6f432", "#14101f"],
    "Ocean"      => ["#3aa6ff", "#0b1b33"],
    "Sunset"     => ["#ff8a3d", "#2a1208"],
    "Violet"     => ["#a77bff", "#1a1030"],
    "Forest"     => ["#4cd08a", "#0e2219"]
];

// goodColour(): a safe #rrggbb value, or the fallback
function goodColour($value, $fallback) {
    return preg_match("/^#[0-9a-fA-F]{6}$/", (string) $value) ? strtolower($value) : $fallback;
}

// onColour(): black or white text, whichever is easier to read on top of the given colour
function onColour($hex) {
    $r = hexdec(substr($hex, 1, 2)); $g = hexdec(substr($hex, 3, 2)); $b = hexdec(substr($hex, 5, 2));
    return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 150 ? "#111111" : "#ffffff";
}
?>
