<?php
session_start();

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/csrf.php';

verify_csrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    $_SESSION['login_error'] = 'Please enter username and password.';
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
$stmt->execute([$username]);
$userData = $stmt->fetch();

if (!$userData) {
    $_SESSION['login_error'] = 'Invalid username or password.';
    header('Location: login.php');
    exit;
}

if (!password_verify($password, $userData['password_hash'])) {
    $_SESSION['login_error'] = 'Invalid username or password.';
    header('Location: login.php');
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id']   = $userData['id'];
$_SESSION['full_name'] = $userData['full_name'];
$_SESSION['username']  = $userData['username'];
$_SESSION['role']      = $userData['role'];

if ($userData['role'] === 'admin') {
    header('Location: /coe_billing_module/admin/dashboard.php');
    exit;
}

header('Location: /coe_billing_module/create.php');
exit;