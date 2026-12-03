<?php
require 'db_connect.php';
header('Content-Type: application/json');

$email = $_POST['email'] ?? '';
$code = $_POST['code'] ?? '';

if (!$email || strlen($code) !== 6) {
  echo json_encode(['success' => false, 'message' => 'Invalid code.']);
  exit;
}

$stmt = $conn->prepare("SELECT id FROM users WHERE email=? AND verification_code=? AND code_created_at >= NOW() - INTERVAL 10 MINUTE");
$stmt->bind_param("ss", $email, $code);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
  echo json_encode(['success' => false, 'message' => 'Wrong or expired code. Click Resend Code.']);
  exit;
}

$up = $conn->prepare("UPDATE users SET is_verified=1, verification_code=NULL WHERE email=?");
$up->bind_param("s", $email);
$up->execute();

echo json_encode(['success' => true, 'message' => 'Verified!']);
