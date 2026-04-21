<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/csrf.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /coe_billing_module/login.php');
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die('Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /coe_billing_module/invoices.php');
    exit;
}

verify_csrf();

$invoiceId = (int) ($_POST['invoice_id'] ?? 0);

if ($invoiceId <= 0) {
    die('Invalid invoice ID.');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id = ?");
    $stmt->execute([$invoiceId]);

    $stmt = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
    $stmt->execute([$invoiceId]);

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die('Something went wrong while deleting the invoice.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Deleted</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container py-5 text-center">
    <h3 class="text-danger">Invoice Deleted Successfully</h3>

    <div class="mt-3">
        <a href="/coe_billing_module/invoices.php" class="btn btn-primary">Back to Invoices</a>
    </div>
</div>

</body>
</html>
