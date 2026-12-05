<?php /* ADDED by Moses: the Admin Audit log page needs to read every change the platform records (who did what, when). WHY: an admin must be able to trace changes; rows are written by writeAudit() in Connect/helpers.php, this file only reads them. */ ?>
<?php
// ==========================================================
// ADMIN / model_audit.php        Table: audit_log
// Rows are added with writeAudit() in Connect/helpers.php. The Admin only reads them here.
// ==========================================================

function allAudit($conn, $search = "") {
    if ($search === "") {
        return rows($conn, "SELECT a.*, u.name AS who FROM audit_log a JOIN users u ON u.user_id = a.created_by
                            ORDER BY a.record_datetime DESC, LENGTH(a.audit_id) DESC, a.audit_id DESC LIMIT 200");
    }
    $like = "%" . $search . "%";
    return rows($conn, "SELECT a.*, u.name AS who FROM audit_log a JOIN users u ON u.user_id = a.created_by
                        WHERE a.action LIKE ? OR a.detail LIKE ? OR u.name LIKE ?
                        ORDER BY a.record_datetime DESC, LENGTH(a.audit_id) DESC, a.audit_id DESC LIMIT 200", "sss", [$like, $like, $like]);
}
?>
