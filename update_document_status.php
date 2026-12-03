<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/db_connect.php';

if(!isset($_SESSION['user_id'])){
  echo json_encode(['success' => false, 'message' => 'Please login first.']);
  exit;
}

$tracking_code = trim($_POST['tracking_code'] ?? '');
$action = trim($_POST['action'] ?? '');
$status = trim($_POST['status'] ?? '');
$to_office = trim($_POST['to_office'] ?? '');
$remarks = trim($_POST['remarks'] ?? '');

if(!$tracking_code || !$action){
  echo json_encode(['success' => false, 'message' => 'Missing tracking code or action.']);
  exit;
}

// Kunin yung document
$stmt = $conn->prepare("SELECT * FROM documents WHERE tracking_code = ? LIMIT 1");
$stmt->bind_param("s", $tracking_code);
$stmt->execute();
$doc = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$doc){
  echo json_encode(['success' => false, 'message' => 'Document not found.']);
  exit;
}

// ===== SECURITY CHECK: View lang pag hindi sayo =====
// Kunin office ng naka-login
$my_office = $_SESSION['office'] ?? 'MIS Office';
if($my_office === '' || $my_office === null) $my_office = 'MIS Office';

// Pwede lang mag-action pag from_office = my_office OR to_office = my_office
if($doc['from_office'] !== $my_office && $doc['to_office'] !== $my_office){
  echo json_encode(['success' => false, 'message' => 'View only - not sent to you or sent by you.']);
  exit;
}

if($action === 'forward'){
  if(!$to_office){
    echo json_encode(['success' => false, 'message' => 'Please select office to forward to.']);
    exit;
  }
  // Yung dating to_office, magiging from_office na ngayon. Yung bagong to_office, yung pinili.
  $new_from = $doc['to_office'];
  $stmt = $conn->prepare("UPDATE documents SET from_office = ?, to_office = ?, status = 'In Transit', routing_note = ? WHERE tracking_code = ?");
  $stmt->bind_param("ssss", $new_from, $to_office, $remarks, $tracking_code);
  $stmt->execute();
  $stmt->close();
  echo json_encode(['success' => true, 'message' => 'Forwarded to ' . $to_office]);
  exit;
}

if($action === 'receive'){
  $stmt = $conn->prepare("UPDATE documents SET status = 'Received' WHERE tracking_code = ?");
  $stmt->bind_param("s", $tracking_code);
  $stmt->execute();
  $stmt->close();
  echo json_encode(['success' => true, 'message' => 'Document received.']);
  exit;
}

if($action === 'return'){
  $stmt = $conn->prepare("UPDATE documents SET status = 'Returned', routing_note = ? WHERE tracking_code = ?");
  $stmt->bind_param("ss", $remarks, $tracking_code);
  $stmt->execute();
  $stmt->close();
  echo json_encode(['success' => true, 'message' => 'Document returned.']);
  exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
$conn->close();
?>