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

$userId = (int)($_POST['user_id'] ?? 0);
$currentStatus = (int)($_POST['current_status'] ?? 0);

if ($userId <= 0) {
    header('Location: /coe_billing_module/admin/users.php');
    exit;
}

$newStatus = ($currentStatus === 1) ? 0 : 1;

$stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
$stmt->execute([$newStatus, $userId]);

header('Location: /coe_billing_module/admin/users.php?msg=toggled');
exit;