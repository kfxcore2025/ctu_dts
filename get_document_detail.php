<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}
$code = trim($_GET['tracking_code'] ?? $_GET['code'] ?? '');
if (!$code) {
    echo json_encode(['success' => false, 'message' => 'No tracking code.']);
    exit;
}
$stmt = $conn->prepare("SELECT tracking_code, document_name, from_office, to_office, assigned_to, reason, description, status, routing_note, due_date, priority, submitted_by, originated_office, DATE_FORMAT(created_at, '%b %d, %Y') AS date_submitted FROM documents WHERE tracking_code = ?");
$stmt->bind_param("s", $code);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Document not found.']);
    exit;
}
// Visibility: only sent to / sent by, Administrator can view all
$my_office = $_SESSION['user_office'] ?? $_SESSION['office'] ?? '';
$my_role = strtolower($_SESSION['user_role'] ?? $_SESSION['role'] ?? 'user');
if ($my_role !== 'administrator' && $row['from_office'] !== $my_office && $row['to_office'] !== $my_office) {
    echo json_encode(['success' => false, 'message' => 'View only. Not sent to you or sent by you.']);
    exit;
}
echo json_encode(['success' => true, 'document' => $row]);
$conn->close();
