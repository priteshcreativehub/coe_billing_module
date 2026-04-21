<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /coe_billing_module/login.php');
    exit;
}

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST)) {
    header('Location: /coe_billing_module/create.php');
    exit;
}

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$data = $_POST;

$doctorMap = [];
$serviceMap = [];

$doctors = $pdo->query("SELECT id, doctor_name FROM doctors WHERE is_active = 1")->fetchAll();
foreach ($doctors as $doctor) {
    $doctorMap[(string)$doctor['id']] = $doctor['doctor_name'];
}

$services = $pdo->query("SELECT id, service_name FROM services WHERE is_active = 1")->fetchAll();
foreach ($services as $service) {
    $serviceMap[(string)$service['id']] = $service['service_name'];
}

$doctorName = '';
if (!empty($data['consulting_doctor_id']) && isset($doctorMap[(string)$data['consulting_doctor_id']])) {
    $doctorName = $doctorMap[(string)$data['consulting_doctor_id']];
}

$serviceIds = $data['service_id'] ?? [];
$units = $data['units'] ?? [];
$gross = $data['gross'] ?? [];
$discount = $data['discount_percent'] ?? [];
$amount = $data['amount'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Preview - COE Billing Module</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f5f7fb;
            font-family: Arial, sans-serif;
        }

        .topbar {
            background: linear-gradient(90deg, #0d6efd, #0b5ed7);
            color: #fff;
            padding: 14px 0;
        }

        .preview-card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #1f2d3d;
            margin-bottom: 18px;
            border-left: 4px solid #0d6efd;
            padding-left: 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
        }

        .info-box {
            background: #f8fbff;
            border: 1px solid #e2ebf5;
            border-radius: 10px;
            padding: 12px 14px;
            min-height: 76px;
        }

        .info-label {
            font-size: 12px;
            font-weight: 700;
            color: #667085;
            text-transform: uppercase;
            margin-bottom: 6px;
            letter-spacing: 0.3px;
        }

        .info-value {
            font-size: 15px;
            font-weight: 500;
            color: #1f2d3d;
            line-height: 1.45;
            word-break: break-word;
        }

        .info-box.span-2 {
            grid-column: span 2;
        }

        .table thead th {
            background: #e9f2ff;
            text-align: center;
            vertical-align: middle;
        }

        .table tbody td {
            vertical-align: middle;
        }

        .summary-box {
            max-width: 400px;
            margin-left: auto;
        }

        @media (max-width: 991px) {
            .info-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .info-box.span-2 {
                grid-column: span 2;
            }
        }

        @media (max-width: 575px) {
            .info-grid {
                grid-template-columns: 1fr;
            }

            .info-box.span-2 {
                grid-column: span 1;
            }
        }
    </style>
</head>
<body>

<div class="topbar">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="mb-0">Preview Invoice</h4>
            
        </div>
        <div class="text-end">
            <div><strong><?php echo h($_SESSION['full_name']); ?></strong></div>
            <div>
                <a href="/coe_billing_module/create.php" class="text-white text-decoration-none me-3">Create Invoice</a>
                <a href="/coe_billing_module/logout.php" class="text-white text-decoration-none">Logout</a>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">

    <div class="card preview-card p-4 mb-4">
        <div class="section-title">Patient Information</div>

        <div class="info-grid">
            <div class="info-box span-2">
                <div class="info-label">Patient Name</div>
                <div class="info-value"><?php echo h($data['patient_name'] ?? ''); ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">Contact No.</div>
                <div class="info-value"><?php echo h($data['contact_no'] ?? ''); ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">State</div>
                <div class="info-value"><?php echo h($data['state'] ?? ''); ?></div>
            </div>

            <div class="info-box span-2">
                <div class="info-label">Address</div>
                <div class="info-value"><?php echo nl2br(h($data['address'] ?? '')); ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">DOB</div>
                <div class="info-value"><?php echo h($data['dob'] ?? ''); ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">Age / Sex</div>
                <div class="info-value">
                    <?php echo h($data['age_display'] ?? ''); ?>
                    <?php if (!empty($data['sex'])): ?>
                        / <?php echo h($data['sex']); ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="info-box span-2">
                <div class="info-label">Consulting Doctor</div>
                <div class="info-value"><?php echo h($doctorName); ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">Visit Type</div>
                <div class="info-value"><?php echo h($data['visit_type'] ?? ''); ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">Category</div>
                <div class="info-value"><?php echo h($data['category'] ?? ''); ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">Enrollment No.</div>
                <div class="info-value"><?php echo h($data['enrollment_no'] ?? ''); ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">Invoice No.</div>
                <div class="info-value"><?php echo h($data['invoice_no'] ?? ''); ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">Invoice Date</div>
                <div class="info-value"><?php echo h($data['invoice_date'] ?? ''); ?></div>
            </div>

            <div class="info-box">
                <div class="info-label">Token No.</div>
                <div class="info-value"><?php echo h($data['token_no'] ?? ''); ?></div>
            </div>
        </div>
    </div>

    <div class="card preview-card p-4 mb-4">
        <div class="section-title">Services</div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead>
                    <tr>
                        <th style="width: 70px;">Sr</th>
                        <th>Service</th>
                        <th style="width: 110px;">Units</th>
                        <th style="width: 130px;">Gross</th>
                        <th style="width: 130px;">Discount</th>
                        <th style="width: 140px;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($serviceIds)): ?>
                        <?php for ($i = 0; $i < count($serviceIds); $i++): ?>
                            <?php
                            $sid = (string)($serviceIds[$i] ?? '');
                            $serviceName = $serviceMap[$sid] ?? $sid;
                            ?>
                            <tr>
                                <td class="text-center"><?php echo $i + 1; ?></td>
                                <td><?php echo h($serviceName); ?></td>
                                <td class="text-center"><?php echo h($units[$i] ?? ''); ?></td>
                                <td class="text-end"><?php echo h($gross[$i] ?? '0.00'); ?></td>
                                <td class="text-end"><?php echo h($discount[$i] ?? '0'); ?>%</td>
                                <td class="text-end"><?php echo h($amount[$i] ?? '0.00'); ?></td>
                            </tr>
                        <?php endfor; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No services added.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="summary-box">
            <div class="d-flex justify-content-between border-bottom py-2">
                <span><strong>Sub Total</strong></span>
                <span><?php echo h($data['sub_total'] ?? '0.00'); ?></span>
            </div>
            <div class="d-flex justify-content-between border-bottom py-2">
                <span><strong>Total Discount</strong></span>
                <span><?php echo h($data['total_discount'] ?? '0.00'); ?></span>
            </div>
            <div class="d-flex justify-content-between py-2">
                <span><strong>Net Receivable</strong></span>
                <span><strong><?php echo h($data['net_receivable'] ?? '0.00'); ?></strong></span>
            </div>
        </div>
    </div>

    <div class="card preview-card p-4 mb-4">
        <div class="section-title">Payment Details</div>

        <div class="info-grid">
            <div class="info-box">
                <div class="info-label">Payment Mode</div>
                <div class="info-value"><?php echo h($data['payment_mode'] ?? ''); ?></div>
            </div>

            <?php if (!empty($data['transaction_id'])): ?>
                <div class="info-box">
                    <div class="info-label">Transaction ID</div>
                    <div class="info-value"><?php echo h($data['transaction_id']); ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="d-flex justify-content-between flex-wrap gap-2">

        <form method="post" action="/coe_billing_module/create.php" class="m-0">
            <?php echo csrf_input(); ?>
            <?php foreach ($data as $key => $value): ?>
                <?php if (is_array($value)): ?>
                    <?php foreach ($value as $v): ?>
                        <input type="hidden" name="<?php echo h($key); ?>[]" value="<?php echo h($v); ?>">
                    <?php endforeach; ?>
                <?php else: ?>
                    <input type="hidden" name="<?php echo h($key); ?>" value="<?php echo h($value); ?>">
                <?php endif; ?>
            <?php endforeach; ?>

            <button type="submit" class="btn btn-secondary px-4">Edit</button>
        </form>

        <form method="post" action="/coe_billing_module/save_final.php" class="m-0">
            <?php echo csrf_input(); ?>
            <?php foreach ($data as $key => $value): ?>
                <?php if (is_array($value)): ?>
                    <?php foreach ($value as $v): ?>
                        <input type="hidden" name="<?php echo h($key); ?>[]" value="<?php echo h($v); ?>">
                    <?php endforeach; ?>
                <?php else: ?>
                    <input type="hidden" name="<?php echo h($key); ?>" value="<?php echo h($value); ?>">
                <?php endif; ?>
            <?php endforeach; ?>

            <button type="submit" class="btn btn-success px-4">Save Final</button>
        </form>

    </div>

</div>

</body>
</html>