<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/csrf.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /coe_billing_module/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /coe_billing_module/invoices.php');
    exit;
}

verify_csrf();

$invoiceId = (int)($_POST['invoice_id'] ?? 0);

if ($invoiceId <= 0) {
    die('Invalid invoice ID.');
}

$data = $_POST;

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        UPDATE invoices SET
            patient_name = ?,
            address = ?,
            contact_no = ?,
            state = ?,
            dob = ?,
            age_value = ?,
            age_unit = ?,
            sex = ?,
            consulting_doctor_id = ?,
            visit_type = ?,
            category = ?,
            enrollment_no = ?,
            invoice_date = ?,
            token_no = ?,
            sub_total = ?,
            total_discount = ?,
            net_receivable = ?,
            payment_mode = ?,
            transaction_id = ?
        WHERE id = ?
    ");

    $stmt->execute([
        $data['patient_name'] ?? '',
        $data['address'] ?? '',
        $data['contact_no'] ?? '',
        $data['state'] ?? '',
        $data['dob'] ?? null,
        $data['age_value'] ?? null,
        $data['age_unit'] ?? '',
        $data['sex'] ?? '',
        $data['consulting_doctor_id'] ?? null,
        $data['visit_type'] ?? '',
        $data['category'] ?? '',
        $data['enrollment_no'] ?? '',
        $data['invoice_date'] ?? null,
        $data['token_no'] ?? '',
        $data['sub_total'] ?? 0,
        $data['total_discount'] ?? 0,
        $data['net_receivable'] ?? 0,
        $data['payment_mode'] ?? '',
        $data['transaction_id'] ?? null,
        $invoiceId
    ]);

    $stmt = $pdo->prepare("DELETE FROM invoice_items WHERE invoice_id = ?");
    $stmt->execute([$invoiceId]);

    $serviceIds = $data['service_id'] ?? [];
    $units = $data['units'] ?? [];
    $gross = $data['gross'] ?? [];
    $discount = $data['discount_percent'] ?? [];
    $amount = $data['amount'] ?? [];

    for ($i = 0; $i < count($serviceIds); $i++) {
        if (empty($serviceIds[$i])) {
            continue;
        }

        $stmt = $pdo->prepare("
            INSERT INTO invoice_items (
                invoice_id,
                sr_no,
                service_id,
                units,
                gross,
                discount_percent,
                amount
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $invoiceId,
            $i + 1,
            $serviceIds[$i],
            $units[$i] ?? 1,
            $gross[$i] ?? 0,
            $discount[$i] ?? 0,
            $amount[$i] ?? 0
        ]);
    }

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die('Something went wrong while updating the invoice.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Updated</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container py-5 text-center">
    <h3 class="text-success">Invoice Updated Successfully</h3>
    <p><strong>Invoice No:</strong> <?php echo htmlspecialchars($data['invoice_no'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
    <div class="mt-3">
        <a href="/coe_billing_module/invoices.php" class="btn btn-primary">Go to Previous Invoices</a>
    </div>
</div>
</body>
</html>