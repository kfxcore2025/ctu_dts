<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/db_connect.php';

if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? $_SESSION['role'] ?? '') !== 'administrator') {
    echo json_encode(['success' => false, 'message' => 'Administrator access only.']);
    exit;
}

$d = json_decode(file_get_contents("php://input"), true);
if (!$d) $d = $_POST;

$full_name = trim($d['full_name'] ?? '');
$email = strtolower(trim($d['email'] ?? ''));
$role = $d['role'] ?? 'User';
$office = $d['office'] ?? '';
$pass = $d['password'] ?? '';
$verified = (int)($d['is_verified'] ?? 1);

if (!$full_name || !$email || !$office || !$pass) {
    echo json_encode(['success' => false, 'message' => 'Please complete all fields.']);
    exit;
}

$chk = $conn->prepare("SELECT id FROM users WHERE email = ?");
$chk->bind_param("s", $email);
$chk->execute();
if ($chk->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Email already registered.']);
    exit;
}
$chk->close();

$hash = password_hash($pass, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role, office, is_verified) VALUES (?,?,?,?,?,?)");
$stmt->bind_param("sssssi", $full_name, $email, $hash, $role, $office, $verified);
if ($stmt->execute()) echo json_encode(['success' => true]);
else echo json_encode(['success' => false, 'message' => 'Failed to create user.']);
$stmt->close();
$conn->close();
