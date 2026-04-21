<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/csrf.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /coe_billing_module/login.php');
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /coe_billing_module/create.php');
    exit;
}

verify_csrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /coe_billing_module/admin/users.php');
    exit;
}

$fullName = trim($_POST['full_name'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$role = trim($_POST['role'] ?? 'user');
$isActive = (int)($_POST['is_active'] ?? 1);

if ($fullName === '' || $username === '' || $password === '') {
    header('Location: /coe_billing_module/admin/users.php');
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$username]);

if ($stmt->fetch()) {
    header('Location: /coe_billing_module/admin/users.php?msg=exists');
    exit;
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("
    INSERT INTO users (full_name, username, password_hash, role, is_active)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->execute([$fullName, $username, $passwordHash, $role, $isActive]);

header('Location: /coe_billing_module/admin/users.php?msg=saved');
exit;