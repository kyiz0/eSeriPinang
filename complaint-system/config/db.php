<?php

$host = "localhost";
$user = "root";
$password = "";
$database = "complaintmanagementdatabase";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Connection Failed: " . mysqli_connect_error());
}

function ensure_complaint_column($conn, $column, $definition) {
    $column = mysqli_real_escape_string($conn, $column);
    $result = mysqli_query($conn, "SHOW COLUMNS FROM complaint LIKE '$column'");

    if ($result && mysqli_num_rows($result) === 0) {
        mysqli_query($conn, "ALTER TABLE complaint ADD COLUMN $column $definition");
    }
}

ensure_complaint_column($conn, 'TechnicianName', 'VARCHAR(100) NULL');
ensure_complaint_column($conn, 'TechnicianPhone', 'VARCHAR(30) NULL');
ensure_complaint_column($conn, 'PhotoPath', 'VARCHAR(255) NULL');

?>
