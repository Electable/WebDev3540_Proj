<?php
// ==========================================================
// CONNECT / model_users.php        Table: users
// ==========================================================

function getUser($conn, $user_id) {
    return one($conn, "SELECT * FROM users WHERE user_id = ?", "s", [$user_id]);
}

// Admin list. $search looks in name and email. $type and $status "" mean all.
function allUsers($conn, $search = "", $type = "", $status = "") {
    $sql = "SELECT * FROM users WHERE 1 = 1";
    $types = "";
    $params = [];
    if ($search !== "") {
        $sql .= " AND (name LIKE ? OR email LIKE ? OR user_id LIKE ?)";
        $like = "%" . $search . "%";
        $types .= "sss";
        array_push($params, $like, $like, $like);
    }
    if ($type !== "") {
        $sql .= " AND user_type = ?";
        $types .= "s";
        $params[] = $type;
    }
    if ($status !== "") {
        $sql .= " AND status = ?";
        $types .= "s";
        $params[] = $status;
    }
    $sql .= " ORDER BY record_datetime DESC, user_id";
    return rows($conn, $sql, $types, $params);
}

function updateProfile($conn, $user_id, $name, $phone, $city) {
    run($conn, "UPDATE users SET name = ?, phone = ?, city = ? WHERE user_id = ?",
        "ssss", [$name, $phone, $city, $user_id]);
}

function setPassword($conn, $user_id, $new_password) {
    $hash = password_hash($new_password, PASSWORD_DEFAULT);
    run($conn, "UPDATE users SET password_hash = ? WHERE user_id = ?", "ss", [$hash, $user_id]);
}

function setUserStatus($conn, $user_id, $status) {
    run($conn, "UPDATE users SET status = ? WHERE user_id = ?", "ss", [$status, $user_id]);
}

function countUsers($conn, $type) {
    $row = one($conn, "SELECT COUNT(*) AS n FROM users WHERE user_type = ?", "s", [$type]);
    return (int) $row["n"];
}
?>
