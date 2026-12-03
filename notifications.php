<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/db_connect.php';

if (!isset($_SESSION['user_id'])) {
  echo json_encode(['success' => false, 'message' => 'Please login first.']);
  exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$office = $_SESSION['user_office'] ?? $_SESSION['office'] ?? '';
$userId = (string)($_SESSION['user_id'] ?? '');

$conn->query("CREATE TABLE IF NOT EXISTS notifications (id INT AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(100) NULL, office VARCHAR(150) NULL, tracking_code VARCHAR(100) NULL, type VARCHAR(50) NOT NULL DEFAULT 'info', title VARCHAR(200) NOT NULL, message TEXT NOT NULL, link VARCHAR(255) NOT NULL DEFAULT 'receive.html', is_read TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_office_read (office, is_read), INDEX idx_created (created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

if ($action === 'mark_all_read') {
  $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE is_read = 0 AND (office = ? OR office = 'ALL' OR user_id = ?)");
  $stmt->bind_param("ss", $office, $userId);
  $stmt->execute();
  $stmt->close();
  echo json_encode(['success' => true]);
  exit;
}

if ($action === 'mark_read') {
  $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
  $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND (office = ? OR user_id = ?)");
  $stmt->bind_param("iss", $id, $office, $userId);
  $stmt->execute();
  $stmt->close();
  echo json_encode(['success' => true]);
  exit;
}

// List - only for my office
$stmt = $conn->prepare("SELECT id, tracking_code, type, title, message, link, is_read, created_at FROM notifications WHERE office = ? OR office = 'ALL' OR user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->bind_param("ss", $office, $userId);
$stmt->execute();
$res = $stmt->get_result();
$list = [];
while ($r = $res->fetch_assoc()) $list[] = $r;
$stmt->close();

$countStmt = $conn->prepare("SELECT COUNT(*) AS c FROM notifications WHERE is_read = 0 AND (office = ? OR office = 'ALL' OR user_id = ?)");
$countStmt->bind_param("ss", $office, $userId);
$countStmt->execute();
$unread = (int)($countStmt->get_result()->fetch_assoc()['c'] ?? 0);
$countStmt->close();

echo json_encode(['success' => true, 'notifications' => $list, 'unread' => $unread]);
$conn->close();
