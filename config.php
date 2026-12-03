<?php
// CTU DTS - CONFIG
// Change IP ONLY HERE

define("DB_HOST", "localhost");
define("DB_USER", "root");
define("DB_PASS", "");
define("DB_NAME", "ctu_dts");

// CHANGE THIS WHEN YOUR IP CHANGES
// For now: campus IP. Later: your public Ngrok / Cloudflare link
define("CAMPUS_BASE_URL", "http://10.0.6.118/ctu-dts");

$baseUrl = CAMPUS_BASE_URL;
$campusUrl = CAMPUS_BASE_URL;
$BASE_URL = CAMPUS_BASE_URL;

// Single Office List - Used by Signup, Submit, get_next_code, save_document
function getOfficeList(): array {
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

function getOfficeCode(string $officeName): string {
    $list = getOfficeList();
    return $list[$officeName] ?? 'MIS';
}