<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /coe_billing_module/login.php');
    exit;
}

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/csrf.php';

$doctors = $pdo->query("SELECT id, doctor_name FROM doctors WHERE is_active = 1 ORDER BY doctor_name ASC")->fetchAll();
$services = $pdo->query("SELECT id, service_name, gross_amount FROM services WHERE is_active = 1 ORDER BY service_name ASC")->fetchAll();

$currentYear = (int) date('Y');
$currentMonth = (int) date('m');

if ($currentMonth >= 4) {
    $fyStart = substr((string)$currentYear, -2);
    $fyEnd   = substr((string)($currentYear + 1), -2);
} else {
    $fyStart = substr((string)($currentYear - 1), -2);
    $fyEnd   = substr((string)$currentYear, -2);
}

$invoiceCount = (int)$pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
$nextNumber = str_pad((string)($invoiceCount + 1), 3, '0', STR_PAD_LEFT);
$defaultInvoiceNo = "HCJMRI/{$fyStart}-{$fyEnd}/{$nextNumber}";
$defaultInvoiceDate = date('Y-m-d');

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function old($key, $default = '')
{
    return $_POST[$key] ?? $default;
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
if (!empty($_POST['service_id']) && is_array($_POST['service_id'])) {
    $serviceIds = $_POST['service_id'] ?? [];
    $units = $_POST['units'] ?? [];
    $gross = $_POST['gross'] ?? [];
    $discount = $_POST['discount_percent'] ?? [];
    $amount = $_POST['amount'] ?? [];

    for ($i = 0; $i < count($serviceIds); $i++) {
        $initialRows[] = [
            'service_id' => $serviceIds[$i] ?? '',
            'units' => $units[$i] ?? '1',
            'gross' => $gross[$i] ?? '0.00',
            'discount_percent' => $discount[$i] ?? '0',
            'amount' => $amount[$i] ?? '0.00'
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Invoice - COE Billing Module</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/coe_billing_module/assets/css/create_invoice.css" rel="stylesheet">
</head>
<body>

<div class="topbar">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="page-title">COE Billing Module</div>
            <div class="sub-text">Create Bill / Invoice Entry Screen</div>
        </div>

        <div class="text-end">
            <div><strong>Welcome, <?php echo h($_SESSION['full_name']); ?></strong></div>
            <div>
    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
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
    <form id="invoiceForm" method="post" action="preview.php">
        <?php echo csrf_input(); ?>
        <div class="card main-card mb-4">
            <div class="card-body p-4">
                <div class="section-title">Patient Information</div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Patient Name <span class="required-star">*</span></label>
                        <input type="text" name="patient_name" class="form-control" placeholder="Enter patient full name" value="<?php echo h(old('patient_name')); ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Contact No.</label>
                        <input type="text" name="contact_no" class="form-control" placeholder="Enter contact number" value="<?php echo h(old('contact_no')); ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">State</label>
                        <select name="state" class="form-select">
                            <option value="">Select State</option>
                            <?php foreach ($states as $state): ?>
                                <option value="<?php echo h($state); ?>" <?php echo old('state') === $state ? 'selected' : ''; ?>>
                                    <?php echo h($state); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Address</label>
                        <textarea name="address" rows="2" class="form-control" placeholder="Enter patient address"><?php echo h(old('address')); ?></textarea>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">DOB</label>
                        <input type="date" name="dob" id="dob" class="form-control" value="<?php echo h(old('dob')); ?>">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Age</label>
                        <input type="text" name="age_display" id="age_display" class="form-control readonly-box" placeholder="Auto" value="<?php echo h(old('age_display')); ?>" readonly>
                        <input type="hidden" name="age_value" id="age_value" value="<?php echo h(old('age_value')); ?>">
                        <input type="hidden" name="age_unit" id="age_unit" value="<?php echo h(old('age_unit')); ?>">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Sex <span class="required-star">*</span></label>
                        <select name="sex" class="form-select" required>
                            <option value="">Select</option>
                            <option value="Male" <?php echo old('sex') === 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo old('sex') === 'Female' ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo old('sex') === 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Consulting Doctor <span class="required-star">*</span></label>
                        <select name="consulting_doctor_id" class="form-select" required>
                            <option value="">Select Doctor</option>
                            <?php foreach ($doctors as $doctor): ?>
                                <option value="<?php echo (int)$doctor['id']; ?>" <?php echo (string)old('consulting_doctor_id') === (string)$doctor['id'] ? 'selected' : ''; ?>>
                                    <?php echo h($doctor['doctor_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Visit Type <span class="required-star">*</span></label>
                        <select name="visit_type" class="form-select" required>
                            <option value="">Select Visit</option>
                            <option value="Primary Visit" <?php echo old('visit_type') === 'Primary Visit' ? 'selected' : ''; ?>>Primary Visit</option>
                            <option value="Follow-up Visit" <?php echo old('visit_type') === 'Follow-up Visit' ? 'selected' : ''; ?>>Follow-up Visit</option>
                            <option value="Emergency Visit" <?php echo old('visit_type') === 'Emergency Visit' ? 'selected' : ''; ?>>Emergency Visit</option>

                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Category <span class="required-star">*</span></label>
                        <select name="category" class="form-select" required>
                            <option value="">Select Category</option>
                            <option value="Sweetlings" <?php echo old('category') === 'Sweetlings' ? 'selected' : ''; ?>>Sweetlings</option>
                            <option value="Sweetlings Plus" <?php echo old('category') === 'Sweetlings Plus' ? 'selected' : ''; ?>>Sweetlings Plus</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Enrollment No. <span class="required-star">*</span></label>
                        <input type="text" name="enrollment_no" class="form-control" placeholder="Enter enrollment no" value="<?php echo h(old('enrollment_no')); ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Invoice No.</label>
                        <input type="text" name="invoice_no" class="form-control readonly-box" value="<?php echo h(old('invoice_no', $defaultInvoiceNo)); ?>" readonly>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Invoice Date <span class="required-star">*</span></label>
                        <input type="date" name="invoice_date" class="form-control" value="<?php echo h(old('invoice_date', $defaultInvoiceDate)); ?>" required>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Token No.</label>
                        <input type="text" name="token_no" class="form-control" placeholder="Enter token no" value="<?php echo h(old('token_no')); ?>">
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
                                    <option value="Cash" <?php echo old('payment_mode') === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                    <option value="Debit/Credit Card" <?php echo old('payment_mode') === 'Debit/Credit Card' ? 'selected' : ''; ?>>Debit/Credit Card</option>
                                    <option value="UPI" <?php echo old('payment_mode') === 'UPI' ? 'selected' : ''; ?>>UPI</option>
                                </select>
                            </div>

                            <div class="col-md-6 <?php echo in_array(old('payment_mode'), ['Debit/Credit Card', 'UPI'], true) ? '' : 'd-none'; ?>" id="transactionFieldWrap">
                                <label class="form-label">Transaction ID</label>
                                <input type="text" name="transaction_id" id="transaction_id" class="form-control" placeholder="Enter transaction id" value="<?php echo h(old('transaction_id')); ?>">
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
                            <span class="totals-box" id="sub_total_text"><?php echo h(old('sub_total', '0.00')); ?></span>
                        </div>

                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span>Total Discount</span>
                            <span class="totals-box" id="total_discount_text"><?php echo h(old('total_discount', '0.00')); ?></span>
                        </div>

                        <div class="d-flex justify-content-between py-3">
                            <span><strong>Net Receivable</strong></span>
                            <span class="totals-box text-primary" id="net_receivable_text"><?php echo h(old('net_receivable', '0.00')); ?></span>
                        </div>

                        <input type="hidden" name="sub_total" id="sub_total" value="<?php echo h(old('sub_total', '0.00')); ?>">
                        <input type="hidden" name="total_discount" id="total_discount" value="<?php echo h(old('total_discount', '0.00')); ?>">
                        <input type="hidden" name="net_receivable" id="net_receivable" value="<?php echo h(old('net_receivable', '0.00')); ?>">

                        <div class="d-grid gap-2 mt-3">
                            <button type="submit" class="btn btn-success btn-lg">Save Invoice</button>
                            <button type="reset" class="btn btn-outline-secondary">Reset Form</button>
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