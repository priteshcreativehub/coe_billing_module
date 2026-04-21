<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/csrf.php';

verify_csrf();

$data = $_POST;

try {

    $pdo->beginTransaction();

    // INSERT INTO invoices
    $stmt = $pdo->prepare("
        INSERT INTO invoices (
            patient_name, address, contact_no, state,
            dob, age_value, age_unit, sex,
            consulting_doctor_id, visit_type, category, enrollment_no,
            invoice_no, invoice_date, token_no,
            sub_total, total_discount, net_receivable,
            payment_mode, transaction_id,
            created_by
        ) VALUES (
            ?,?,?,?,?,?,?,?,
            ?,?,?,?,
            ?,?,?,
            ?,?,?,
            ?,?,
            ?
        )
    ");

    $stmt->execute([
        $data['patient_name'],
        $data['address'],
        $data['contact_no'],
        $data['state'],

        $data['dob'],
        $data['age_value'],
        $data['age_unit'],
        $data['sex'],

        $data['consulting_doctor_id'],
        $data['visit_type'],
        $data['category'],
        $data['enrollment_no'],

        $data['invoice_no'],
        $data['invoice_date'],
        $data['token_no'],

        $data['sub_total'],
        $data['total_discount'],
        $data['net_receivable'],

        $data['payment_mode'],
        $data['transaction_id'] ?? null,

        $_SESSION['user_id']
    ]);

    $invoice_id = $pdo->lastInsertId();

    // INSERT INTO invoice_items
    $serviceIds = $data['service_id'];
    $units = $data['units'];
    $gross = $data['gross'];
    $discount = $data['discount_percent'];
    $amount = $data['amount'];

    for ($i = 0; $i < count($serviceIds); $i++) {

        $stmt = $pdo->prepare("
            INSERT INTO invoice_items (
                invoice_id, sr_no,
                service_id, units, gross, discount_percent, amount
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $invoice_id,
            $i + 1,
            $serviceIds[$i],
            $units[$i],
            $gross[$i],
            $discount[$i],
            $amount[$i]
        ]);
    }

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    die('Something went wrong while saving the invoice.')
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Saved</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container py-5 text-center">
    <h3 class="text-success">✅ Invoice Saved Successfully</h3>

    <p><strong>Invoice No:</strong> <?= htmlspecialchars($data['invoice_no']) ?></p>

    <a href="create.php" class="btn btn-primary mt-3">Create New Invoice</a>
</div>

</body>
</html>