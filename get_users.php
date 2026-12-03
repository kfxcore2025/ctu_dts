<?php
header("Content-Type: application/json");
session_start();
require_once __DIR__ . '/db_connect.php';

if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? $_SESSION['role'] ?? '') !== 'administrator') {
    echo json_encode(['success' => false, 'message' => 'Administrator access only.']);
    exit;
}
$result = $conn->query("SELECT id, full_name, email, role, office, is_verified, created_at FROM users ORDER BY full_name ASC");
$users = [];
if ($result) while ($row = $result->fetch_assoc()) $users[] = $row;
echo json_encode($users);
$conn->close();
