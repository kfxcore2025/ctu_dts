<?php
header("Content-Type: application/json");
require_once "config/db_connect.php";
$result = $conn->query("SELECT id, office_name, office_code, description, created_at FROM offices ORDER BY office_name ASC");
$offices = [];
if ($result) { while ($row = $result->fetch_assoc()) { $offices[] = $row; } }
echo json_encode($offices);