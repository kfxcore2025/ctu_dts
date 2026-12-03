<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "ctu_dts");
if ($conn->connect_error) {
  echo json_encode(['success'=>false,'message'=>'Database connection failed: '.$conn->connect_error]);
  exit;
}
$conn->set_charset("utf8mb4");

$months = isset($_GET['months']) ? (int)$_GET['months'] : 6;
if ($months !== 3 && $months !== 6) $months = 6;

$check = $conn->query("SHOW TABLES LIKE 'documents'");
if (!$check || $check->num_rows === 0) {
  echo json_encode(['success'=>false,'message'=>'documents table not found']);
  exit;
}

// Alamin yung date column mo
$cols = [];
$cr = $conn->query("SHOW COLUMNS FROM documents");
while ($crow = $cr->fetch_assoc()) $cols[] = $crow['Field'];

$dateCol = "";
if (in_array('created_at', $cols)) $dateCol = "created_at";
else if (in_array('date_submitted', $cols)) $dateCol = "date_submitted";
else if (in_array('date_created', $cols)) $dateCol = "date_created";
else if (in_array('submitted_at', $cols)) $dateCol = "submitted_at";
else if (in_array('date', $cols)) $dateCol = "date";

// Total
$res = $conn->query("SELECT COUNT(*) c FROM documents");
$total = $res ? (int)$res->fetch_assoc()['c'] : 0;

// Pending
$res = $conn->query("SELECT COUNT(*) c FROM documents WHERE status='Pending'");
$pending = $res ? (int)$res->fetch_assoc()['c'] : 0;

// For Receive
$res = $conn->query("SELECT COUNT(*) c FROM documents WHERE status='For Receive'");
$for_receive = $res ? (int)$res->fetch_assoc()['c'] : 0;

// Approved
$res = $conn->query("SELECT COUNT(*) c FROM documents WHERE status='Approved'");
$approved = $res ? (int)$res->fetch_assoc()['c'] : 0;

// Chart
$labels = [];
$submitted = [];
$approved_arr = [];
$pending_arr = [];
for ($i = $months - 1; $i >= 0; $i--) {
  $m = date('Y-m', strtotime("-$i months"));
  $labels[] = date('M', strtotime($m));
  if ($dateCol === "") {
    $submitted[] = 0;
    $approved_arr[] = 0;
    $pending_arr[] = 0;
  } else {
    $r1 = $conn->query("SELECT COUNT(*) c FROM documents WHERE DATE_FORMAT($dateCol,'%Y-%m')='$m'");
    $submitted[] = $r1 ? (int)$r1->fetch_assoc()['c'] : 0;
    $r2 = $conn->query("SELECT COUNT(*) c FROM documents WHERE status='Approved' AND DATE_FORMAT($dateCol,'%Y-%m')='$m'");
    $approved_arr[] = $r2 ? (int)$r2->fetch_assoc()['c'] : 0;
    $r3 = $conn->query("SELECT COUNT(*) c FROM documents WHERE status='Pending' AND DATE_FORMAT($dateCol,'%Y-%m')='$m'");
    $pending_arr[] = $r3 ? (int)$r3->fetch_assoc()['c'] : 0;
  }
}

echo json_encode([
  'success' => true,
  'total' => $total,
  'pending' => $pending,
  'for_receive' => $for_receive,
  'approved' => $approved,
  'labels' => $labels,
  'submitted' => $submitted,
  'approved_arr' => $approved_arr,
  'pending_arr' => $pending_arr
]);
$conn->close();