<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/db_connect.php';

if(!isset($_SESSION['user_id'])){
  echo json_encode(['success' => false, 'message' => 'Please login first.']);
  exit;
}

$current = trim($_POST['current_password'] ?? '');
$new = trim($_POST['new_password'] ?? '');
$confirm = trim($_POST['confirm_password'] ?? '');
$userId = $_SESSION['user_id'];

if(!$current || !$new || !$confirm){
  echo json_encode(['success' => false, 'message' => 'Please fill all password fields.']);
  exit;
}
if(strlen($new) < 8){
  echo json_encode(['success' => false, 'message' => 'New password must be at least 8 characters.']);
  exit;
}
if($new !== $confirm){
  echo json_encode(['success' => false, 'message' => 'New passwords do not match.']);
  exit;
}
if($new === $current){
  echo json_encode(['success' => false, 'message' => 'New password must be different from current password.']);
  exit;
}

// Kunin yung current password hash
$stmt = $conn->prepare("SELECT password FROM users WHERE id = ? OR email = ? LIMIT 1");
$stmt->bind_param("ss", $userId, $userId);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

if(!$user){
  echo json_encode(['success' => false, 'message' => 'Account not found.']);
  exit;
}

// Check kung tama yung current password - password_hash man o plain text
$stored = $user['password'];
$correct = false;
if(password_verify($current, $stored)){ $correct = true; }
elseif($current === $stored){ $correct = true; }

if(!$correct){
  echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']);
  exit;
}

// Save new password
$newHash = password_hash($new, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ? OR email = ?");
$stmt->bind_param("sss", $newHash, $userId, $userId);
if($stmt->execute()){
  echo json_encode(['success' => true, 'message' => 'Password updated successfully.']);
} else {
  echo json_encode(['success' => false, 'message' => 'Failed to update password.']);
}
$stmt->close();
$conn->close();