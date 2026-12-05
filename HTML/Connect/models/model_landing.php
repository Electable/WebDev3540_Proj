<?php
// ==========================================================
// CONNECT / model_landing.php        Table: admin_settings (group "Landing")
// The text on the customer landing page that the Admin can change. A setting that was never saved
// uses the default below, so the page always has something to show.
// The picture of the organiser section is a file: Images/landing/organiser.jpg (the Admin uploads it).
// ==========================================================

$LANDING_DEFAULTS = [
    "landing_hero_title"   => "Find your next night out",
    "landing_hero_text"    => "Concerts, sport, theatre and conferences. One place to browse, book and keep your tickets.",
    "landing_steps_title"  => "Four steps, no friction",
    "landing_step1_title"  => "Find",   "landing_step1_text" => "Browse by city, date, or type.",
    "landing_step2_title"  => "Choose", "landing_step2_text" => "Pick your seats on the seat map.",
    "landing_step3_title"  => "Pay",    "landing_step3_text" => "One checkout. Keep your receipt and tickets.",
    "landing_step4_title"  => "Go",     "landing_step4_text" => "Your tickets are in My tickets, ready to scan.",
    "landing_org_title"    => "Sell out, on your terms.",
    "landing_org_text"     => "Custom ticket types, live sales and payouts in one dashboard.",
    "landing_org_button"   => "Start selling"
];

// landingGet(): every landing text (saved value, or the default)
function landingGet($conn) {
    global $LANDING_DEFAULTS;
    $text = $LANDING_DEFAULTS;
    $saved = rows($conn, "SELECT setting_key, setting_value FROM admin_settings WHERE setting_key LIKE 'landing\\_%'");
    foreach ($saved as $s) {
        if (isset($text[$s["setting_key"]])) { $text[$s["setting_key"]] = $s["setting_value"]; }
    }
    return $text;
}

// landingSave(): update the setting if it exists, otherwise add it
function landingSave($conn, $key, $value, $user_id) {
    $old = one($conn, "SELECT setting_id FROM admin_settings WHERE setting_key = ?", "s", [$key]);
    if ($old) {
        run($conn, "UPDATE admin_settings SET setting_value = ? WHERE setting_id = ?", "ss", [$value, $old["setting_id"]]);
    } else {
        $id = nextId($conn, "admin_settings", "setting_id", "S");
        run($conn, "INSERT INTO admin_settings (setting_id, setting_group, setting_key, setting_value, created_by) VALUES (?, 'Landing', ?, ?, ?)",
            "ssss", [$id, $key, $value, $user_id]);
    }
}

// the organiser-section picture, as a path from the HTML folder ("" if none)
function landingPicture() {
    $found = glob(__DIR__ . "/../../Images/landing/organiser.*");
    return ($found && count($found) > 0) ? "Images/landing/" . basename($found[0]) : "";
}

function saveLandingPicture($file) {
    if (!$file || $file["error"] !== UPLOAD_ERR_OK) { return; }
    $folder = __DIR__ . "/../../Images/landing/";
    if (!is_dir($folder)) { mkdir($folder); }
    foreach (glob($folder . "organiser.*") as $old) { unlink($old); }
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    move_uploaded_file($file["tmp_name"], $folder . "organiser." . $ext);
}
?>
