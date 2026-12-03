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
$full_name = trim($d['full_name'] ?? '');
$email = strtolower(trim($d['email'] ?? ''));
$role = $d['role'] ?? 'User';
$office = $d['office'] ?? '';
$verified = (int)($d['is_verified'] ?? 1);
$pass = $d['password'] ?? '';

if (!$id || !$full_name || !$email) {
    echo json_encode(['success' => false, 'message' => 'Invalid data.']);
    exit;
}

// Prevent duplicate email on other accounts
$chk = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$chk->bind_param("si", $email, $id);
$chk->execute();
if ($chk->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'This email is already used by another account.']);
    exit;
}
$chk->close();

if ($pass !== '') {
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, role = ?, office = ?, is_verified = ?, password = ? WHERE id = ?");
    $stmt->bind_param("ssssisi", $full_name, $email, $role, $office, $verified, $hash, $id);
} else {
    $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, role = ?, office = ?, is_verified = ? WHERE id = ?");
    $stmt->bind_param("ssssii", $full_name, $email, $role, $office, $verified, $id);
}

if ($stmt->execute()) echo json_encode(['success' => true]);
else echo json_encode(['success' => false, 'message' => 'Failed to update user.']);
$stmt->close();
$conn->close();
