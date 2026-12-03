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

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid office.']);
    exit;
}

// Block delete if office still has documents
$chk = $conn->prepare("SELECT COUNT(*) AS c FROM documents WHERE from_office = (SELECT office_name FROM offices WHERE id = ?) OR to_office = (SELECT office_name FROM offices WHERE id = ?)");
$chk->bind_param("ii", $id, $id);
$chk->execute();
$count = (int)($chk->get_result()->fetch_assoc()['c'] ?? 0);
$chk->close();

if ($count > 0) {
    echo json_encode(['success' => false, 'message' => 'Cannot delete. This office still has ' . $count . ' document(s).']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM offices WHERE id = ?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) echo json_encode(['success' => true]);
else echo json_encode(['success' => false, 'message' => 'Failed to delete office.']);
$stmt->close();
$conn->close();
