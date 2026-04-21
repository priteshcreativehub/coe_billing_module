<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /coe_billing_module/login.php');
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid invoice ID");
}

$invoiceId = (int)$_GET['id'];

require_once __DIR__ . '/config/db.php';


// Fetch invoice
$stmt = $pdo->prepare("
    SELECT i.*, d.doctor_name, u.full_name AS created_by_name
    FROM invoices i
    LEFT JOIN doctors d ON i.consulting_doctor_id = d.id
    LEFT JOIN users u ON i.created_by = u.id
    WHERE i.id = ?
");
$stmt->execute([$invoiceId]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invoice) {
    die("Invoice not found");
}

// Fetch items
$stmt = $pdo->prepare("
    SELECT ii.*, s.service_name
    FROM invoice_items ii
    LEFT JOIN services s ON ii.service_id = s.id
    WHERE ii.invoice_id = ?
    ORDER BY ii.sr_no ASC
");
$stmt->execute([$invoiceId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Invoice</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background:#f5f7fb; }
        .card { border-radius:12px; }
        .label { font-weight:600; }
    </style>
</head>
<body>

<div class="container py-4">

    <div class="card p-4 mb-3">
        <h4>Invoice Details</h4>
    </div>

    <div class="card p-4 mb-3">

        <h5>Patient Information</h5>

        <div class="row">
            <div class="col-md-4"><span class="label">Name:</span> <?=h($invoice['patient_name'])?></div>
            <div class="col-md-4"><span class="label">Contact:</span> <?=h($invoice['contact_no'])?></div>
            <div class="col-md-4"><span class="label">State:</span> <?=h($invoice['state'])?></div>

            <div class="col-md-6"><span class="label">Address:</span> <?=nl2br(h($invoice['address']))?></div>

            <div class="col-md-2"><span class="label">DOB:</span> <?=h($invoice['dob'])?></div>
            <div class="col-md-2"><span class="label">Age:</span> <?=h($invoice['age_value'].' '.$invoice['age_unit'])?></div>
            <div class="col-md-2"><span class="label">Sex:</span> <?=h($invoice['sex'])?></div>

            <div class="col-md-4"><span class="label">Doctor:</span> <?=h($invoice['doctor_name'])?></div>
            <div class="col-md-3"><span class="label">Visit Type:</span> <?=h($invoice['visit_type'])?></div>
            <div class="col-md-3"><span class="label">Category:</span> <?=h($invoice['category'])?></div>

            <div class="col-md-3"><span class="label">Enrollment:</span> <?=h($invoice['enrollment_no'])?></div>

            <div class="col-md-3"><span class="label">Invoice No:</span> <?=h($invoice['invoice_no'])?></div>
            <div class="col-md-3"><span class="label">Date:</span> <?=h($invoice['invoice_date'])?></div>
            <div class="col-md-3"><span class="label">Token:</span> <?=h($invoice['token_no'])?></div>

        </div>

    </div>

    <div class="card p-4 mb-3">

        <h5>Services</h5>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Sr</th>
                    <th>Service</th>
                    <th>Units</th>
                    <th>Gross</th>
                    <th>Discount</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $row): ?>
                    <tr>
                        <td><?=($i+1)?></td>
                        <td><?=h($row['service_name'])?></td>
                        <td><?=h($row['units'])?></td>
                        <td><?=h($row['gross'])?></td>
                        <td><?=h($row['discount_percent'])?>%</td>
                        <td><?=h($row['amount'])?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p><strong>Sub Total:</strong> <?=h($invoice['sub_total'])?></p>
        <p><strong>Total Discount:</strong> <?=h($invoice['total_discount'])?></p>
        <p><strong>Net Receivable:</strong> <?=h($invoice['net_receivable'])?></p>

        <hr>

        <p><strong>Payment Mode:</strong> <?=h($invoice['payment_mode'])?></p>

        <?php if (!empty($invoice['transaction_id'])): ?>
            <p><strong>Transaction ID:</strong> <?=h($invoice['transaction_id'])?></p>
        <?php endif; ?>

        <p><strong>Created By:</strong> <?=h($invoice['created_by_name'])?></p>

    </div>

    <div class="d-flex gap-2">
        <a href="invoices.php" class="btn btn-secondary">Back</a>
        <a href="edit_invoice.php?id=<?=$invoiceId?>" class="btn btn-primary">Edit</a>
        <a href="invoice_pdf.php?id=<?=$invoice['id']?>" target="_blank" class="btn btn-danger">
    Download PDF
</a>
    </div>

</div>

</body>
</html>