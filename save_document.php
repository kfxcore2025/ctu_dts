<?php
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/db_connect.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

// IMPORTANT: Replace with your new App Password
$GMAIL_USER = 'kfxcore2025@gmail.com';
$GMAIL_PASS = 'dxutxekhnplmitjb';

function sendDocumentEmail(string $toEmail, string $toName, string $documentName, string $trackingCode, string $fromOffice, string $toOffice, string $dueDate, string $reason): void
{
    global $GMAIL_USER, $GMAIL_PASS;
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $GMAIL_USER;
    $mail->Password = $GMAIL_PASS;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->setFrom($GMAIL_USER, 'CTU Document Tracking System');
    $mail->addAddress($toEmail);
    $mail->Subject = 'CTU DTS - New Document Received: ' . $documentName . ' - ' . $trackingCode;
    $mail->isHTML(true);
    $mail->Body = '
    <div style="font-family:Arial,sans-serif;background:#F6F1E8;padding:24px;">
      <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,.08);">
        <div style="background:#5A1111;color:#ffffff;padding:24px 28px;">
          <div style="font-size:19px;font-weight:800;">Cebu Technological University</div>
          <div style="font-size:13px;opacity:.9;">Daanbantayan Campus &bull; Document Tracking System</div>
        </div>
        <div style="padding:28px;">
          <div style="font-size:20px;font-weight:700;color:#1A1A1A;">New Document Received</div>
          <p style="font-size:14px;color:#444;line-height:1.7;">Hi ' . htmlspecialchars($toName) . ',</p>
          <p style="font-size:14px;color:#444;line-height:1.7;">A new document has been forwarded to your office through the Centralized and Automated Document Tracking System. Please review the details below and log in to your account to receive and process this document.</p>
          <div style="background:#FFF8E8;border-radius:12px;padding:18px;margin:18px 0;">
            <table style="width:100%;font-size:14px;color:#333;border-collapse:collapse;">
              <tr><td style="padding:5px 0;color:#888;">Document Name</td><td style="padding:5px 0;font-weight:700;text-align:right;">' . htmlspecialchars($documentName) . '</td></tr>
              <tr><td style="padding:5px 0;color:#888;">Tracking Code</td><td style="padding:5px 0;font-weight:700;text-align:right;color:#5A1111;">' . htmlspecialchars($trackingCode) . '</td></tr>
              <tr><td style="padding:5px 0;color:#888;">From Office</td><td style="padding:5px 0;font-weight:700;text-align:right;">' . htmlspecialchars($fromOffice) . '</td></tr>
              <tr><td style="padding:5px 0;color:#888;">To Office</td><td style="padding:5px 0;font-weight:700;text-align:right;">' . htmlspecialchars($toOffice) . '</td></tr>
              <tr><td style="padding:5px 0;color:#888;">Reason</td><td style="padding:5px 0;font-weight:700;text-align:right;">' . htmlspecialchars($reason) . '</td></tr>
              <tr><td style="padding:5px 0;color:#888;">Due Date</td><td style="padding:5px 0;font-weight:700;text-align:right;">' . htmlspecialchars($dueDate) . '</td></tr>
            </table>
          </div>
          <p style="font-size:14px;color:#444;line-height:1.7;">Please log in to your CTU DTS account to receive this document and continue the routing process. If you have any questions regarding this document, please contact the originating office directly.</p>
          <p style="font-size:14px;color:#444;line-height:1.7;margin-bottom:0;">Thank you,<br /><b>CTU DTS Team</b><br /><span style="font-size:13px;color:#888;">MIS Office &bull; Cebu Technological University &mdash; Daanbantayan Campus</span></p>
          <hr style="border:none;border-top:1px solid #EEE;margin:22px 0;" />
          <p style="font-size:11px;color:#999;line-height:1.6;margin:0;">This is an automated message from the CTU Document Tracking System. Please do not reply to this email.<br />&copy; 2026 Cebu Technological University &mdash; Daanbantayan Campus. All rights reserved.</p>
        </div>
      </div>
    </div>';
    $mail->AltBody = "Hi $toName,\n\nA new document has been forwarded to your office through CTU DTS.\n\nDocument Name: $documentName\nTracking Code: $trackingCode\nFrom Office: $fromOffice\nTo Office: $toOffice\nReason: $reason\nDue Date: $dueDate\n\nPlease log in to your CTU DTS account to receive and process this document.\n\nThank you,\nCTU DTS Team";
    $mail->send();
}

$d = json_decode(file_get_contents("php://input"), true);
if (!$d) $d = $_POST;

$document_name = trim($d['document_name'] ?? '');
$to_office = trim($d['to_office'] ?? '');
$assigned_to = trim($d['assigned_to'] ?? '');
$reason = trim($d['reason'] ?? '');
$other_reason = trim($d['other_reason'] ?? '');
$description = trim($d['description'] ?? '');
$routing_note = trim($d['routing_note'] ?? '');
$due_date = trim($d['due_date'] ?? '');
$priority = trim($d['priority'] ?? 'Normal');

if ($document_name === '' || $to_office === '' || $assigned_to === '' || $reason === '') {
    echo json_encode(['success' => false, 'message' => 'Please complete all required fields.']);
    exit;
}
if ($reason === 'Other' && $other_reason !== '') $reason = 'Other: ' . $other_reason;
if ($reason === 'Other' && $other_reason === '') {
    echo json_encode(['success' => false, 'message' => 'Please specify the other reason.']);
    exit;
}

$from_office = $_SESSION['user_office'] ?? $_SESSION['office'] ?? '';
$submitted_by = $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? '';
if ($from_office === '') {
    $s = $conn->prepare("SELECT office, full_name FROM users WHERE id = ?");
    $s->bind_param("i", $_SESSION['user_id']);
    $s->execute();
    $u = $s->get_result()->fetch_assoc();
    $s->close();
    if ($u) { $from_office = $u['office']; $submitted_by = $u['full_name']; }
}
if ($from_office === '') {
    echo json_encode(['success' => false, 'message' => 'Your office is missing. Please logout and login again.']);
    exit;
}
if ($to_office === $from_office) {
    echo json_encode(['success' => false, 'message' => 'To Office must be different from From Office.']);
    exit;
}

$from_code = getOfficeCode($from_office);

$like = "DOC-" . $from_code . "-%";
$stmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING(tracking_code, -7) AS UNSIGNED)) AS max_num FROM documents WHERE tracking_code LIKE ?");
$stmt->bind_param("s", $like);
$stmt->execute();
$max = (int)($stmt->get_result()->fetch_assoc()['max_num'] ?? 0);
$stmt->close();
$next = $max + 1;
$tracking_code = "DOC-" . $from_code . "-" . str_pad($next, 7, "0", STR_PAD_LEFT);

if ($due_date === '') $due_date = date('Y-m-d', strtotime('+3 days'));

$final_note = $routing_note;
$prefix = "Assigned To: " . $assigned_to;
$final_note = $final_note !== '' ? $prefix . " | " . $final_note : $prefix;

$cols = [];
$cr = $conn->query("SHOW COLUMNS FROM documents");
while ($crow = $cr->fetch_assoc()) $cols[] = $crow['Field'];

$fields = ['tracking_code', 'document_name', 'from_office', 'to_office', 'reason', 'description', 'routing_note', 'status', 'submitted_by', 'originated_office'];
$values = [$tracking_code, $document_name, $from_office, $to_office, $reason, $description, $final_note, 'Pending', $submitted_by, $from_office];
$types = 'ssssssssss';

if (in_array('assigned_to', $cols)) { $fields[] = 'assigned_to'; $values[] = $assigned_to; $types .= 's'; }
if (in_array('from_code', $cols)) { $fields[] = 'from_code'; $values[] = $from_code; $types .= 's'; }
if (in_array('priority', $cols)) { $fields[] = 'priority'; $values[] = $priority; $types .= 's'; }
if (in_array('due_date', $cols)) { $fields[] = 'due_date'; $values[] = $due_date; $types .= 's'; }
if (in_array('date_submitted', $cols)) { $fields[] = 'date_submitted'; $values[] = date('Y-m-d H:i:s'); $types .= 's'; }
if (in_array('created_at', $cols)) { $fields[] = 'created_at'; $values[] = date('Y-m-d H:i:s'); $types .= 's'; }

$placeholders = implode(',', array_fill(0, count($fields), '?'));
$sql = "INSERT INTO documents (" . implode(',', $fields) . ") VALUES ($placeholders)";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$values);
if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to save document.']);
    exit;
}
$stmt->close();

$conn->query("CREATE TABLE IF NOT EXISTS notifications (id INT AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(100) NULL, office VARCHAR(150) NULL, tracking_code VARCHAR(100) NULL, type VARCHAR(50) NOT NULL DEFAULT 'info', title VARCHAR(200) NOT NULL, message TEXT NOT NULL, link VARCHAR(255) NOT NULL DEFAULT 'receive.html', is_read TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$notifTitle = 'New Document Received';
$notifMsg = "$document_name from $from_office ($tracking_code)";
$notifLink = 'receive.html';
$nstmt = $conn->prepare("INSERT INTO notifications (office, tracking_code, type, title, message, link) VALUES (?,?,?,?,?,?)");
$ntype = 'new_document';
$nstmt->bind_param("ssssss", $to_office, $tracking_code, $ntype, $notifTitle, $notifMsg, $notifLink);
$nstmt->execute();
$nstmt->close();

// Send professional email to all verified users in destination office
// Document is still saved even if email fails
try {
    $ustmt = $conn->prepare("SELECT full_name, email FROM users WHERE office = ? AND is_verified = 1");
    $ustmt->bind_param("s", $to_office);
    $ustmt->execute();
    $users = $ustmt->get_result();
    $dueDisplay = date('M d, Y', strtotime($due_date));
    while ($u = $users->fetch_assoc()) {
        try {
            sendDocumentEmail($u['email'], $u['full_name'], $document_name, $tracking_code, $from_office, $to_office, $dueDisplay, $reason);
        } catch (Exception $e) {
            // Continue to next user if one email fails
            continue;
        }
    }
    $ustmt->close();
} catch (Exception $e) {
    // Email failure does not block document submission
}

$qrUrl = CAMPUS_BASE_URL . "/track.php?code=" . urlencode($tracking_code);

echo json_encode([
    'success' => true,
    'message' => 'Document submitted successfully. The destination office has been notified.',
    'tracking_code' => $tracking_code,
    'qr_url' => $qrUrl,
    'from_office' => $from_office,
    'to_office' => $to_office
]);
$conn->close();