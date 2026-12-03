<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/db_connect.php';

// Not logged in
if (empty($_SESSION['user_id'])) {
  echo json_encode(['success' => false, 'message' => 'Not logged in.']);
  exit;
}

$stmt = $conn->prepare("SELECT full_name, email, role, office FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$user) {
  echo json_encode(['success' => false, 'message' => 'User not found.']);
  exit;
}

echo json_encode([
  'success' => true,
  'full_name' => $user['full_name'],
  'email' => $user['email'],
  'role' => $user['role'],
  'office' => $user['office']
]);