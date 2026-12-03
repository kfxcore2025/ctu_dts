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

$id = (int)($d['id'] ?? 0);
$name = trim($d['office_name'] ?? '');
$code = strtoupper(trim($d['office_code'] ?? ''));
$description = trim($d['description'] ?? '');

if (!$id || !$name || !$code) {
    echo json_encode(['success' => false, 'message' => 'Please complete all fields.']);
    exit;
}

$chk = $conn->prepare("SELECT id FROM offices WHERE (office_name = ? OR office_code = ?) AND id != ?");
$chk->bind_param("ssi", $name, $code, $id);
$chk->execute();
if ($chk->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Office name or code already used by another office.']);
    exit;
}
$chk->close();

$stmt = $conn->prepare("UPDATE offices SET office_name = ?, office_code = ?, description = ? WHERE id = ?");
$stmt->bind_param("sssi", $name, $code, $description, $id);
if ($stmt->execute()) echo json_encode(['success' => true]);
else echo json_encode(['success' => false, 'message' => 'Failed to update office.']);
$stmt->close();
$conn->close();
