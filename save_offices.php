<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_connect.php';

if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role'] ?? $_SESSION['role'] ?? '') !== 'administrator') {
  echo json_encode(['success' => false, 'message' => 'Administrator access only.']);
  exit;
}

// Fallback: if old config.php is still loaded and has no getOfficeList(), define it here
if (!function_exists('getOfficeList')) {
  function getOfficeList()
  {
    return [
      'Accounting' => 'ACC',
      'Admin Office' => 'ADM',
      'Assistant Campus Director / Dean of Instruction' => 'ACD',
      'Back Office' => 'BKO',
      'BSFI Department' => 'BSFI',
      'BSHM Department' => 'BSHM',
      'BSIE Department' => 'BSIE',
      'BSIT Department' => 'BSIT',
      'BSTM Department' => 'BSTM',
      'Campus Director Office' => 'CDO',
      'Cashier Office' => 'CSH',
      'Civil Security Services' => 'CSS',
      'Clinic' => 'CLN',
      'COA' => 'COA',
      'College of Education' => 'CED',
      'College of Technology and Engineering' => 'CTE',
      'Cultural Department' => 'CUL',
      'DOST' => 'DOST',
      'Extension Office' => 'EXT',
      'Gender and Development (GAD)' => 'GAD',
      'Guidance Office' => 'GDN',
      'Hometel' => 'HTL',
      'HRMO' => 'HRM',
      'IAI / SIAP' => 'IAI',
      'ICPA' => 'ICPA',
      'Library' => 'LIB',
      'Maintenance / Carpentry' => 'MNT',
      'MIS Office' => 'MIS',
      'NSTP' => 'NSTP',
      'PACD / Guardhouse' => 'PACD',
      'Production Department' => 'PRD',
      'Research and Development' => 'RND',
      'Smart Room' => 'SMR',
      'SSG' => 'SSG',
      'Students Affairs Services' => 'SAS',
      'Supply Office' => 'SPL',
      'University Registrar' => 'REG',
    ];
  }
}

$conn->query("CREATE TABLE IF NOT EXISTS offices (id INT AUTO_INCREMENT PRIMARY KEY, office_name VARCHAR(150) NOT NULL UNIQUE, office_code VARCHAR(20) NOT NULL UNIQUE, description TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$inserted = 0;
$skipped = 0;
foreach (getOfficeList() as $name => $code) {
  $stmt = $conn->prepare("INSERT INTO offices (office_name, office_code) VALUES (?, ?) ON DUPLICATE KEY UPDATE office_code = VALUES(office_code)");
  $stmt->bind_param("ss", $name, $code);
  if ($stmt->execute()) {
    if ($stmt->affected_rows === 1) $inserted++;
    else $skipped++;
  }
  $stmt->close();
}

echo json_encode(['success' => true, 'message' => "Offices synced. Added: $inserted, Already exists: $skipped"]);
$conn->close();
