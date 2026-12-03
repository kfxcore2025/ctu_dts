<?php
session_start();

// 1. Burahin lahat ng session data
$_SESSION = array();

// 2. Burahin din yung session cookie sa browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Sirain yung session
session_destroy();

// 4. Balik sa MAIN LOGIN
header("Location: LoginForm/login.html");
exit;
?>