<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success' => false, 'message' => 'Invalid request.']);
  exit;
}

$email = strtolower(trim($_POST['email'] ?? ''));
$code = trim($_POST['code'] ?? $_POST['verification_code'] ?? '');

if ($email === '' || $code === '') {
  echo json_encode(['success' => false, 'message' => 'Please enter the verification code.']);
  exit;
}

// Allow 6 digits only
$code = preg_replace('/[^0-9]/', '', $code);
if (strlen($code) !== 6) {
  echo json_encode(['success' => false, 'message' => 'Verification code must be 6 digits.']);
  exit;
}

$stmt = $conn->prepare("SELECT id, is_verified, verification_code, code_created_at FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
  echo json_encode(['success' => false, 'message' => 'No account found for this Gmail. Please sign up first.']);
  exit;
}

if ((int)$user['is_verified'] === 1) {
  echo json_encode(['success' => true, 'message' => 'This account is already verified. Please login.']);
  exit;
}

if (empty($user['verification_code'])) {
  echo json_encode(['success' => false, 'message' => 'No verification code found. Please click Resend Code.']);
  exit;
}

// 10 minutes expiry - same as email says
if (!empty($user['code_created_at'])) {
  $created = strtotime($user['code_created_at']);
  if ($created && (time() - $created) > 600) {
    echo json_encode(['success' => false, 'message' => 'Code expired. Please click Resend Code for a new one.']);
    exit;
  }
}

if ($user['verification_code'] !== $code) {
  echo json_encode(['success' => false, 'message' => 'Invalid verification code. Please check your Gmail and try again.']);
  exit;
}

// Success - verify account, clear code
$stmt = $conn->prepare("UPDATE users SET is_verified = 1, verification_code = NULL WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'message' => 'Account verified! You can now login.']);