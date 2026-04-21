<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /coe_billing_module/login.php');
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die('Invalid invoice ID');
}

$invoiceId = (int)$_GET['id'];

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/csrf.php';

$stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->execute([$invoiceId]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die('Invoice not found');
}

$stmt = $pdo->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sr_no ASC");
$stmt->execute([$invoiceId]);
$items = $stmt->fetchAll();

$doctors = $pdo->query("SELECT id, doctor_name FROM doctors WHERE is_active = 1 ORDER BY doctor_name ASC")->fetchAll();
$services = $pdo->query("SELECT id, service_name, gross_amount FROM services WHERE is_active = 1 ORDER BY service_name ASC")->fetchAll();

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$states = [
    'Andhra Pradesh',
    'Arunachal Pradesh',
    'Assam',
    'Bihar',
    'Chhattisgarh',
    'Goa',
    'Gujarat',
    'Haryana',
    'Himachal Pradesh',
    'Jharkhand',
    'Karnataka',
    'Kerala',
    'Madhya Pradesh',
    'Maharashtra',
    'Manipur',
    'Meghalaya',
    'Mizoram',
    'Nagaland',
    'Odisha',
    'Punjab',
    'Rajasthan',
    'Sikkim',
    'Tamil Nadu',
    'Telangana',
    'Tripura',
    'Uttar Pradesh',
    'Uttarakhand',
    'West Bengal',
    'Andaman and Nicobar Islands',
    'Chandigarh',
    'Dadra and Nagar Haveli and Daman and Diu',
    'Delhi',
    'Jammu and Kashmir',
    'Ladakh',
    'Lakshadweep',
    'Puducherry'
];

$initialRows = [];
foreach ($items as $row) {
    $initialRows[] = [
        'service_id' => $row['service_id'],
        'units' => $row['units'],
        'gross' => $row['gross'],
        'discount_percent' => $row['discount_percent'],
        'amount' => $row['amount']
    ];
}

$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Invoice - COE Billing Module</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/coe_billing_module/assets/css/create_invoice.css" rel="stylesheet">
</head>
<body>

<div class="topbar">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="page-title">COE Billing Module</div>
            <div class="sub-text">Edit Invoice</div>
        </div>

        <div class="text-end">
            <div><strong>Welcome, <?php echo h($_SESSION['full_name']); ?></strong></div>
            <div>
                <?php if ($isAdmin): ?>
                    <a href="/coe_billing_module/admin/dashboard.php" class="top-link me-3">Dashboard</a>
                <?php endif; ?>
                <a href="/coe_billing_module/create.php" class="top-link me-3">Create Invoice</a>
                <a href="/coe_billing_module/invoices.php" class="top-link me-3">Previous Invoices</a>
                <a href="/coe_billing_module/logout.php" class="top-link">Logout</a>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">
    <form id="invoiceForm" method="post" action="update_invoice.php">
        <?php echo csrf_input(); ?>
        <input type="hidden" name="invoice_id" value="<?php echo (int)$invoice['id']; ?>">

        <div class="card main-card mb-4">
            <div class="card-body p-4">
                <div class="section-title">Patient Information</div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Patient Name <span class="required-star">*</span></label>
                        <input type="text" name="patient_name" class="form-control" value="<?php echo h($invoice['patient_name']); ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Contact No.</label>
                        <input type="text" name="contact_no" class="form-control" value="<?php echo h($invoice['contact_no']); ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">State</label>
                        <select name="state" class="form-select">
                            <option value="">Select State</option>
                            <?php foreach ($states as $state): ?>
                                <option value="<?php echo h($state); ?>" <?php echo $invoice['state'] === $state ? 'selected' : ''; ?>>
                                    <?php echo h($state); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Address</label>
                        <textarea name="address" rows="2" class="form-control"><?php echo h($invoice['address']); ?></textarea>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">DOB</label>
                        <input type="date" name="dob" id="dob" class="form-control" value="<?php echo h($invoice['dob']); ?>">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Age</label>
                        <input type="text" name="age_display" id="age_display" class="form-control readonly-box" value="<?php echo h(trim(($invoice['age_value'] ?? '') . ' ' . ($invoice['age_unit'] ?? ''))); ?>" readonly>
                        <input type="hidden" name="age_value" id="age_value" value="<?php echo h($invoice['age_value']); ?>">
                        <input type="hidden" name="age_unit" id="age_unit" value="<?php echo h($invoice['age_unit']); ?>">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Sex <span class="required-star">*</span></label>
                        <select name="sex" class="form-select" required>
                            <option value="">Select</option>
                            <option value="Male" <?php echo $invoice['sex'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo $invoice['sex'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo $invoice['sex'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Consulting Doctor <span class="required-star">*</span></label>
                        <select name="consulting_doctor_id" class="form-select" required>
                            <option value="">Select Doctor</option>
                            <?php foreach ($doctors as $doctor): ?>
                                <option value="<?php echo (int)$doctor['id']; ?>" <?php echo (string)$invoice['consulting_doctor_id'] === (string)$doctor['id'] ? 'selected' : ''; ?>>
                                    <?php echo h($doctor['doctor_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Visit Type <span class="required-star">*</span></label>
                        <select name="visit_type" class="form-select" required>
                            <option value="">Select Visit</option>
                            <option value="Primary Visit" <?php echo $invoice['visit_type'] === 'Primary Visit' ? 'selected' : ''; ?>>Primary Visit</option>
                            <option value="Follow-up Visit" <?php echo $invoice['visit_type'] === 'Follow-up Visit' ? 'selected' : ''; ?>>Follow-up Visit</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Category <span class="required-star">*</span></label>
                        <select name="category" class="form-select" required>
                            <option value="">Select Category</option>
                            <option value="Sweetlings" <?php echo $invoice['category'] === 'Sweetlings' ? 'selected' : ''; ?>>Sweetlings</option>
                            <option value="Sweetlings Plus" <?php echo $invoice['category'] === 'Sweetlings Plus' ? 'selected' : ''; ?>>Sweetlings Plus</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Enrollment No. <span class="required-star">*</span></label>
                        <input type="text" name="enrollment_no" class="form-control" value="<?php echo h($invoice['enrollment_no']); ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Invoice No.</label>
                        <input type="text" name="invoice_no" class="form-control readonly-box" value="<?php echo h($invoice['invoice_no']); ?>" readonly>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Invoice Date <span class="required-star">*</span></label>
                        <input type="date" name="invoice_date" class="form-control" value="<?php echo h($invoice['invoice_date']); ?>" required>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Token No.</label>
                        <input type="text" name="token_no" class="form-control" value="<?php echo h($invoice['token_no']); ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card main-card mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div class="section-title mb-0">Services Details</div>
                    <button type="button" class="btn btn-primary btn-sm" id="addRowBtn">+ Add Service Row</button>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle" id="servicesTable">
                        <thead>
                            <tr>
                                <th style="width: 70px;">Sr No</th>
                                <th style="width: 260px;">Service Name</th>
                                <th style="width: 110px;">Units</th>
                                <th style="width: 140px;">Gross</th>
                                <th style="width: 150px;">Discount (%)</th>
                                <th style="width: 150px;">Amount</th>
                                <th style="width: 90px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="servicesTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="card summary-card h-100">
                    <div class="card-body p-4">
                        <div class="section-title">Payment Details</div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Mode of Payment <span class="required-star">*</span></label>
                                <select name="payment_mode" id="payment_mode" class="form-select" required>
                                    <option value="">Select Payment Mode</option>
                                    <option value="Cash" <?php echo $invoice['payment_mode'] === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                    <option value="Debit/Credit Card" <?php echo $invoice['payment_mode'] === 'Debit/Credit Card' ? 'selected' : ''; ?>>Debit/Credit Card</option>
                                    <option value="UPI" <?php echo $invoice['payment_mode'] === 'UPI' ? 'selected' : ''; ?>>UPI</option>
                                </select>
                            </div>

                            <div class="col-md-6 <?php echo in_array($invoice['payment_mode'], ['Debit/Credit Card', 'UPI'], true) ? '' : 'd-none'; ?>" id="transactionFieldWrap">
                                <label class="form-label">Transaction ID</label>
                                <input type="text" name="transaction_id" id="transaction_id" class="form-control" value="<?php echo h($invoice['transaction_id']); ?>">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card summary-card h-100">
                    <div class="card-body p-4">
                        <div class="section-title">Invoice Summary</div>

                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span>Sub Total</span>
                            <span class="totals-box" id="sub_total_text"><?php echo h(number_format((float)$invoice['sub_total'], 2, '.', '')); ?></span>
                        </div>

                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span>Total Discount</span>
                            <span class="totals-box" id="total_discount_text"><?php echo h(number_format((float)$invoice['total_discount'], 2, '.', '')); ?></span>
                        </div>

                        <div class="d-flex justify-content-between py-3">
                            <span><strong>Net Receivable</strong></span>
                            <span class="totals-box text-primary" id="net_receivable_text"><?php echo h(number_format((float)$invoice['net_receivable'], 2, '.', '')); ?></span>
                        </div>

                        <input type="hidden" name="sub_total" id="sub_total" value="<?php echo h(number_format((float)$invoice['sub_total'], 2, '.', '')); ?>">
                        <input type="hidden" name="total_discount" id="total_discount" value="<?php echo h(number_format((float)$invoice['total_discount'], 2, '.', '')); ?>">
                        <input type="hidden" name="net_receivable" id="net_receivable" value="<?php echo h(number_format((float)$invoice['net_receivable'], 2, '.', '')); ?>">

                        <div class="d-grid gap-2 mt-3">
                            <button type="submit" class="btn btn-success btn-lg">Update Invoice</button>
                            <a href="/coe_billing_module/invoices.php" class="btn btn-outline-secondary">Back to Invoices</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    const services = <?php echo json_encode($services, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const initialRows = <?php echo json_encode($initialRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>
<script src="/coe_billing_module/assets/js/create_invoice.js"></script>
</body>
</html>