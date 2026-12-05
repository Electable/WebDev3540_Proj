<?php
// ==========================================================
// CONNECT / db.php
// The one MySQL connection for the whole project (database: eventhub).
// Every PHP page that needs the database starts with:
//     require_once "../Connect/db.php";
// Then it can use the variable $conn.
// To change the password or database name later, change it here only.
// ==========================================================

$host   = "localhost";
$dbuser = "root";       // XAMPP's default MySQL user
$dbpass = "";           // XAMPP's default password is empty
$dbname = "eventhub";

$conn = mysqli_connect($host, $dbuser, $dbpass, $dbname);

if (mysqli_connect_errno()) {
    die("Could not connect to the database: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>
