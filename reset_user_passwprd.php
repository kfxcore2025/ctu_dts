<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/db_connect.php';

if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? $_SESSION['role'] ?? '') !== 'administrator') {
    echo json_encode(['success' => false, 'message' => 'Administrator access only.']);
    exit;
}

$d = json_decode(file_get_contents("php://input"), true);
$id = (int)($d['id'] ?? 0);
$newPass = $d['new_password'] ?? $d['password'] ?? '';

if (!$id || !$newPass) {
    echo json_encode(['success' => false, 'message' => 'Please enter a new password.']);
    exit;
}

if (strlen($newPass) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
    exit;
}

$hash = password_hash($newPass, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE users SET password = ?, reset_code = NULL WHERE id = ?");
$stmt->bind_param("si", $hash, $id);

if ($stmt->execute()) echo json_encode(['success' => true, 'message' => 'Password reset successfully.']);
else echo json_encode(['success' => false, 'message' => 'Failed to reset password.']);
$stmt->close();
$conn->close();