<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/db_connect.php';

// Dapat naka-login, pero hindi natin haharangan para makita sa Routing
// Kung gusto mo higpitan, uncomment mo to:
// if(!isset($_SESSION['user_id'])){ echo json_encode([]); exit; }

$sql = "SELECT id, tracking_code, document_name, assigned_to, from_office, from_code, to_office, reason, description, routing_note, priority, status, submitted_by, date_submitted, created_at, originated_office FROM documents ORDER BY id DESC";
$res = $conn->query($sql);

$docs = [];
if ($res) {
  while ($row = $res->fetch_assoc()) {
    $docs[] = $row;
  }
}
echo json_encode($docs);
$conn->close();
