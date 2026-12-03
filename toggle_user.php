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
$verified = isset($d['is_verified']) ? (int)$d['is_verified'] : null;

if (!$id || $verified === null) {
    echo json_encode(['success' => false, 'message' => 'Invalid data.']);
    exit;
}

if ($id === (int)$_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'You cannot disable your own account.']);
    exit;
}

$stmt = $conn->prepare("UPDATE users SET is_verified = ? WHERE id = ?");
$stmt->bind_param("ii", $verified, $id);
if ($stmt->execute()) echo json_encode(['success' => true]);
else echo json_encode(['success' => false, 'message' => 'Failed to update user status.']);
$stmt->close();
$conn->close();