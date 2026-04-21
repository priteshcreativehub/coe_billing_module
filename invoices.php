<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/csrf.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /coe_billing_module/login.php');
    exit;
}

$search = trim($_GET['search'] ?? '');
$fromDate = trim($_GET['from_date'] ?? '');
$toDate = trim($_GET['to_date'] ?? '');

$sql = "
    SELECT
        i.*,
        u.full_name AS created_by_name,
        d.doctor_name
    FROM invoices i
    LEFT JOIN users u ON i.created_by = u.id
    LEFT JOIN doctors d ON i.consulting_doctor_id = d.id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND (
        i.invoice_no LIKE ?
        OR i.patient_name LIKE ?
        OR i.contact_no LIKE ?
        OR i.enrollment_no LIKE ?
    )";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($fromDate !== '') {
    $sql .= " AND i.invoice_date >= ?";
    $params[] = $fromDate;
}

if ($toDate !== '') {
    $sql .= " AND i.invoice_date <= ?";
    $params[] = $toDate;
}

if (isset($_SESSION['role']) && $_SESSION['role'] === 'user') {
    $sql .= " AND i.created_by = ?";
    $params[] = (int)$_SESSION['user_id'];
}

$sql .= " ORDER BY i.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Previous Invoices - COE Billing Module</title>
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

        .top-link {
            color: #fff;
            text-decoration: none;
        }

        .top-link:hover {
            color: #fff;
            text-decoration: underline;
        }

        .page-card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.06);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #1f2d3d;
            margin-bottom: 16px;
        }

        .table thead th {
            background: #e9f2ff;
            vertical-align: middle;
            text-align: center;
            font-size: 14px;
        }

        .table tbody td {
            vertical-align: middle;
            font-size: 14px;
        }

        .badge-soft {
            background: #eef4ff;
            color: #0d6efd;
            border: 1px solid #d8e7ff;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }

        .amount-text {
            font-weight: 700;
            color: #1f2d3d;
        }
    </style>
</head>
<body>

<div class="topbar">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="mb-0">Previous Invoices</h4>
        </div>

        <div class="text-end">
            <div><strong><?php echo h($_SESSION['full_name']); ?></strong></div>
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

    <div class="card page-card p-4 mb-4">
        <div class="section-title">Search Invoices</div>

        <form method="get" class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Search</label>
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search by invoice no, patient, contact, enrollment"
                    value="<?php echo h($search); ?>"
                >
            </div>

            <div class="col-md-2">
                <label class="form-label">From Date</label>
                <input
                    type="date"
                    name="from_date"
                    class="form-control"
                    value="<?php echo h($fromDate); ?>"
                >
            </div>

            <div class="col-md-2">
                <label class="form-label">To Date</label>
                <input
                    type="date"
                    name="to_date"
                    class="form-control"
                    value="<?php echo h($toDate); ?>"
                >
            </div>

            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100">Search</button>
                <a href="/coe_billing_module/invoices.php" class="btn btn-outline-secondary w-100">Reset</a>
            </div>
        </form>
    </div>

    <div class="card page-card p-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="section-title mb-0">Invoice List</div>
            <span class="badge-soft">Total: <?php echo count($invoices); ?></span>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead>
                    <tr>
                        <th style="width: 60px;">#</th>
                        <th>Invoice No.</th>
                        <th>Patient Name</th>
                        <th>Contact</th>
                        <th>Doctor</th>
                        <th>Category</th>
                        <th>Visit Type</th>
                        <th>Date</th>
                        <th>Net Receivable</th>
                        <th>Created By</th>
                        <th style="width: 320px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($invoices)): ?>
                        <?php foreach ($invoices as $index => $invoice): ?>
                            <tr>
                                <td class="text-center"><?php echo $index + 1; ?></td>
                                <td><?php echo h($invoice['invoice_no']); ?></td>
                                <td><?php echo h($invoice['patient_name']); ?></td>
                                <td><?php echo h($invoice['contact_no']); ?></td>
                                <td><?php echo h($invoice['doctor_name']); ?></td>
                                <td><?php echo h($invoice['category']); ?></td>
                                <td><?php echo h($invoice['visit_type']); ?></td>
                                <td><?php echo h($invoice['invoice_date']); ?></td>
                                <td class="text-end amount-text"><?php echo h(number_format((float)$invoice['net_receivable'], 2)); ?></td>
                                <td><?php echo h($invoice['created_by_name']); ?></td>
                                <td class="text-center">
                                    <a href="/coe_billing_module/view_invoice.php?id=<?php echo (int)$invoice['id']; ?>" class="btn btn-sm btn-outline-primary me-1">View</a>
                                    <a href="/coe_billing_module/invoice_pdf.php?id=<?php echo (int)$invoice['id']; ?>" target="_blank" class="btn btn-sm btn-outline-danger me-1">Print</a>
                                    <a href="/coe_billing_module/edit_invoice.php?id=<?php echo (int)$invoice['id']; ?>" class="btn btn-sm btn-outline-success me-1">Edit</a>

                                    <?php if ($isAdmin): ?>
                                        <form method="post" action="/coe_billing_module/delete_invoice.php" class="d-inline-block m-0" onsubmit="return confirm('Are you sure you want to delete this invoice?');">
                                            <?php echo csrf_input(); ?>
                                            <input type="hidden" name="invoice_id" value="<?php echo (int)$invoice['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">No invoices found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>