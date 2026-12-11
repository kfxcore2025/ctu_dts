<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_connect.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success' => false, 'message' => 'Invalid request.']);
  exit;
}

// MUST BE EXACT SAME AS test_mail.php - 16 letters, no spaces
$GMAIL_USER = 'kfxcore2025@gmail.com';
$GMAIL_PASS = 'dxutxekhnplmitjb'; // <- Use your Gmail App Password here, not your regular Gmail password

function sendCodeMail(string $email, string $full_name, string $code): void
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
  $mail->Timeout = 20;
  $mail->setFrom($GMAIL_USER, 'CTU Document Tracking System');
  $mail->addAddress($email);
  $mail->addReplyTo($GMAIL_USER, 'CTU DTS');
  $mail->Subject = 'CTU DTS - Email Verification Required';
  $mail->isHTML(true);
  $mail->Body = '
    <div style="font-family:Arial,sans-serif;background:#F6F1E8;padding:24px;">
      <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;">
        <div style="background:#5A1111;color:#ffffff;padding:24px 28px;">
          <div style="font-size:19px;font-weight:800;">Cebu Technological University</div>
          <div style="font-size:13px;opacity:.9;">Daanbantayan Campus &bull; Document Tracking System</div>
        </div>
        <div style="padding:28px;">
          <div style="font-size:20px;font-weight:700;color:#1A1A1A;">Welcome to CTU DTS, ' . htmlspecialchars($full_name) . '</div>
          <p style="font-size:14px;color:#444;line-height:1.7;">Thank you for registering your account in the Centralized and Automated Document Tracking System of Cebu Technological University &mdash; Daanbantayan Campus.</p>
          <p style="font-size:14px;color:#444;line-height:1.7;">To complete your registration and secure your account, please verify your email address by entering the verification code below:</p>
          <div style="text-align:center;margin:24px 0;">
            <span style="display:inline-block;background:#FFF8E8;border:2px dashed #8B1E1E;border-radius:12px;padding:14px 30px;font-size:32px;font-weight:800;letter-spacing:8px;color:#5A1111;">' . htmlspecialchars($code) . '</span>
            <div style="font-size:12px;color:#888;margin-top:8px;">Your 6-Digit Verification Code</div>
          </div>
          <p style="font-size:14px;color:#444;line-height:1.7;">Please enter this code on the verification page within <b>10 minutes</b>.</p>
          <div style="background:#FFF8E8;border-radius:10px;padding:14px 16px;margin:18px 0;">
            <div style="font-size:13px;font-weight:700;color:#5A1111;">For your security:</div>
            <ul style="font-size:13px;color:#555;line-height:1.6;margin:8px 0 0;padding-left:18px;">
              <li>Do not share this code with anyone, including CTU staff. Our team will never ask for your verification code.</li>
              <li>If you did not create an account in CTU DTS, please disregard this email.</li>
              <li>If the code has expired, please click <b>Resend Code</b> on the verification page to request a new one.</li>
            </ul>
          </div>
          <p style="font-size:14px;color:#444;line-height:1.7;margin-bottom:0;">Thank you for using CTU DTS.<br /><b>CTU DTS Team</b><br /><span style="font-size:13px;color:#888;">MIS Office &bull; Cebu Technological University &mdash; Daanbantayan Campus</span></p>
        </div>
      </div>
    </div>';
  $mail->AltBody = "Welcome to CTU DTS, $full_name.\n\nYour verification code is: $code\n\nThis code expires in 10 minutes.";
  $mail->send();
}

// RESEND - FIXED: accept BOTH action=resend (from verify.html) and resend=1
$isResend = (isset($_POST['resend']) && $_POST['resend'] == '1') || (isset($_POST['action']) && $_POST['action'] === 'resend');
if ($isResend) {
  $email = strtolower(trim($_POST['email'] ?? ''));
  if (!$email) {
    echo json_encode(['success' => false, 'message' => 'Email is missing.']);
    exit;
  }
  $stmt = $conn->prepare("SELECT id, is_verified, full_name FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $existing = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if (!$existing) {
    echo json_encode(['success' => false, 'message' => 'No account found for this Gmail. Please sign up first.']);
    exit;
  }
  if ((int)$existing['is_verified'] === 1) {
    echo json_encode(['success' => false, 'message' => 'This account is already verified. Please login.']);
    exit;
  }
  $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
  $stmt = $conn->prepare("UPDATE users SET verification_code = ?, code_created_at = NOW() WHERE email = ?");
  $stmt->bind_param("ss", $code, $email);
  $stmt->execute();
  $stmt->close();
  try {
    sendCodeMail($email, (string)$existing['full_name'], $code);
  } catch (Exception $e) {
    file_put_contents(__DIR__ . '/mail_error.log', date('Y-m-d H:i:s') . ' RESEND TO ' . $email . ' FAILED: ' . $e->getMessage() . "\n", FILE_APPEND);
    echo json_encode(['success' => false, 'message' => 'Failed to send code to ' . $email . '. Error: ' . $e->getMessage()]);
    exit;
  }
  echo json_encode(['success' => true, 'message' => 'New code sent to ' . $email . '. Please check Inbox and Spam.']);
  exit;
}

// SIGNUP
$full_name = trim($_POST['full_name'] ?? $_POST['fullName'] ?? $_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? $_POST['gmail'] ?? ''));
$password = $_POST['password'] ?? '';
// FIXED: confirm is OPTIONAL on server. Frontend already checks match.
// If signup.html does not send confirm_password, use password so it will not trigger "Please complete all required fields."
$confirm = $_POST['confirm_password'] ?? $_POST['confirm'] ?? $_POST['confirmPassword'] ?? $password;
$role = trim($_POST['role'] ?? 'Office Staff');
// FIXED: accept office OR office_department OR department
$office = trim($_POST['office'] ?? $_POST['office_department'] ?? $_POST['department'] ?? '');

if (!$full_name || !$email || !$password || !$role || !$office) {
  echo json_encode(['success' => false, 'message' => 'Please complete all required fields.']);
  exit;
}
if (!str_ends_with($email, '@gmail.com')) {
  echo json_encode(['success' => false, 'message' => 'Please use a Gmail address.']);
  exit;
}
if ($password !== $confirm) {
  echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
  exit;
}
if (strlen($password) < 6) {
  echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
  exit;
}
// FIXED: Only these 3 can self-register. Administrator blocked.
$allowedRoles = ['Office Staff', 'Non-Teaching Staff', 'Chairperson'];
if (!in_array($role, $allowedRoles, true)) {
  echo json_encode(['success' => false, 'message' => 'Only Office Staff, Non-Teaching Staff, and Chairperson can self-register.']);
  exit;
}

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
  echo json_encode(['success' => false, 'message' => 'This Gmail is already registered. Please login.']);
  exit;
}
$stmt->close();

$code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role, office, verification_code, code_created_at, is_verified) VALUES (?,?,?,?,?,?,NOW(),0)");
$stmt->bind_param("ssssss", $full_name, $email, $hash, $role, $office, $code);
if (!$stmt->execute()) {
  echo json_encode(['success' => false, 'message' => 'Failed to create account. Please try again.']);
  exit;
}
$stmt->close();

try {
  sendCodeMail($email, $full_name, $code);
} catch (Exception $e) {
  file_put_contents(__DIR__ . '/mail_error.log', date('Y-m-d H:i:s') . ' SIGNUP TO ' . $email . ' FAILED: ' . $e->getMessage() . "\n", FILE_APPEND);
  echo json_encode(['success' => false, 'message' => 'Account created, but email failed to send to ' . $email . '. Error: ' . $e->getMessage(), 'email' => $email]);
  exit;
}

echo json_encode(['success' => true, 'message' => 'Account created. Verification code sent to ' . $email . '. Please check Inbox and Spam.', 'email' => $email]);
$conn->close();
