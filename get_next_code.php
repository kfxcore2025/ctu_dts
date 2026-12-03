<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_connect.php';

$from_office = trim($_GET['from_office'] ?? '');
if (!$from_office) {
    echo json_encode(['success' => false, 'message' => 'No office selected']);
    exit;
}

// SIGNUP LIST LANG + MIS Office - WALANG DAGDAG, WALANG ENTITY
// SSG - plain lang, walang space, walang entity tag
$map = [
    'Accounting' => 'ACC', 
    'Admin Office' => 'ADM',
    'Assistant Campus Director / Dean of Instruction' => 'ACD',
    'Back Office' => 'BKO',
    'BSFI Department' => 'BSFI',
    'BSIE Department' => 'BSIE',
    'BSIT Department' => 'BSIT',
    'Campus Director' => 'CD',
    'Cashier' => 'CSH',
    'Civil Security Services' => 'CSS',
    'Clinic' => 'CLN',
    'COA' => 'COA',
    'College of Education' => 'CED',
    'College of Technology and Engineering' => 'CTE',
    'DOST' => 'DOST',
    'Extension Services' => 'EXT',
    'Gender and Development (GAD)' => 'GAD',
    'Guidance Councilor' => 'GDN',
    'HM Department' => 'HM',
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

$from_code = $map[$from_office] ?? null;
if (!$from_code) {
    $chk = $conn->query("SHOW TABLES LIKE 'offices'");
    if ($chk && $chk->num_rows > 0) {
        $stmt = $conn->prepare("SELECT office_code FROM offices WHERE office_name = ?");
        if ($stmt) {
            $stmt->bind_param("s", $from_office);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $from_code = $row['office_code'] ?? null;
        }
    }
}
if (!$from_code) $from_code = 'MIS';

$cols = [];
$cr = $conn->query("SHOW COLUMNS FROM documents");
while ($crow = $cr->fetch_assoc()) $cols[] = $crow['Field'];

$max = 0;
if (in_array('from_code', $cols)) {
    $stmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING(tracking_code, -7) AS UNSIGNED)) as max_num FROM documents WHERE from_code = ?");
    $stmt->bind_param("s", $from_code);
    $stmt->execute();
    $max = (int)($stmt->get_result()->fetch_assoc()['max_num'] ?? 0);
    $stmt->close();
} else {
    $stmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING(tracking_code, -7) AS UNSIGNED)) as max_num FROM documents WHERE tracking_code LIKE ?");
    $like = "DOC-" . $from_code . "-%";
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $max = (int)($stmt->get_result()->fetch_assoc()['max_num'] ?? 0);
    $stmt->close();
}

$next = $max + 1;
$tracking_code = "DOC-" . $from_code . "-" . str_pad($next, 7, "0", STR_PAD_LEFT);
echo json_encode(['success' => true, 'tracking_code' => $tracking_code]);
$conn->close();