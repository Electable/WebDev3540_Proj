<?php /* ADDED by Moses: SQL for the admin_settings table. WHY: platform rules (for example the session timeout and landing page texts) are stored as key / value rows so an admin can change them without editing code. */ ?>
<?php
// ==========================================================
// ADMIN / model_settings.php        Table: admin_settings
// A key / value table. Each row is one platform setting.
// ==========================================================

// CHANGED by Moses: the Landing group (S011-S024, the landing page texts) is not listed here. WHY: it is edited on the
// Admin "Landing page" editor instead, so showing it twice was confusing. The rows stay in admin_settings because the
// public landing page reads them.
function allSettings($conn) {
    return rows($conn, "SELECT * FROM admin_settings WHERE setting_group <> 'Landing' ORDER BY setting_group, setting_key");
}

function saveSetting($conn, $setting_id, $value) {
    run($conn, "UPDATE admin_settings SET setting_value = ? WHERE setting_id = ?", "ss", [$value, $setting_id]);
}

function addSetting($conn, $group, $key, $value, $admin_id) {
    $id = nextId($conn, "admin_settings", "setting_id", "S");
    run($conn, "INSERT INTO admin_settings (setting_id, setting_group, setting_key, setting_value, created_by) VALUES (?, ?, ?, ?, ?)",
        "sssss", [$id, $group, $key, $value, $admin_id]);
}

function settingKeyExists($conn, $key) {
    return one($conn, "SELECT setting_id FROM admin_settings WHERE setting_key = ?", "s", [$key]) !== null;
}
?>
