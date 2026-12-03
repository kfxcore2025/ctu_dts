<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db_connect.php';

$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Please enter your email and password.']);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Account not found. Please sign up first.']);
    exit;
}

if (!password_verify($password, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Incorrect password. Please try again.']);
    exit;
}

if (isset($user['is_verified']) && (int)$user['is_verified'] === 0) {
    echo json_encode([
        'success' => false,
        'need_verify' => true,
        'email' => $email,
        'message' => 'Your email is not verified yet. Please enter the verification code.'
    ]);
    exit;
}

$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['full_name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['user_office'] = $user['office'] ?? '';

if (strtolower($user['role']) === 'administrator') {
    $redirect = '/ctu-dts/Admin/dashboard_admin.html';
} else {
    $redirect = '/ctu-dts/user/dashboard_user.html';
}

echo json_encode([
    'success' => true,
    'message' => 'Login successful. Welcome, ' . $user['full_name'] . '.',
    'redirect' => $redirect,
    'role' => $user['role'],
    'name' => $user['full_name'],
    'office' => $user['office'] ?? '',
    'email' => $user['email']
]);

$conn->close();