<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /coe_billing_module/login.php');
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /coe_billing_module/create.php');
    exit;
}

require_once __DIR__ . '/../config/db.php';

$totalInvoices = $pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalDoctors = $pdo->query("SELECT COUNT(*) FROM doctors")->fetchColumn();
$totalServices = $pdo->query("SELECT COUNT(*) FROM services")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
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
    text-decoration: underline;
}

.card-box {
    border: none;
    border-radius: 14px;
    padding: 20px;
    background: #fff;
    box-shadow: 0 10px 25px rgba(0,0,0,0.06);
    transition: 0.2s;
}

.card-box:hover {
    transform: translateY(-3px);
}

.card-title {
    font-size: 18px;
    font-weight: 700;
}

.card-value {
    font-size: 28px;
    font-weight: bold;
}

.menu-card {
    border: none;
    border-radius: 14px;
    padding: 25px;
    background: #fff;
    box-shadow: 0 10px 25px rgba(0,0,0,0.06);
    text-align: center;
    transition: 0.2s;
}

.menu-card:hover {
    transform: translateY(-4px);
}

.menu-title {
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 10px;
}

.menu-desc {
    color: #666;
    font-size: 14px;
}

.menu-link {
    text-decoration: none;
    color: inherit;
}
</style>
</head>

<body>

<div class="topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0">COE Billing Module</h4>
            <small>Admin Dashboard</small>
        </div>

        <div class="text-end">
            <div><strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong></div>
            <div>
                <a href="/coe_billing_module/create.php" class="top-link me-3">Create Invoice</a>
                <a href="/coe_billing_module/invoices.php" class="top-link me-3">Invoices</a>
                <a href="/coe_billing_module/logout.php" class="top-link">Logout</a>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">

    <!-- STATS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card-box text-center">
                <div class="card-title">Invoices</div>
                <div class="card-value"><?php echo $totalInvoices; ?></div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-box text-center">
                <div class="card-title">Users</div>
                <div class="card-value"><?php echo $totalUsers; ?></div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-box text-center">
                <div class="card-title">Doctors</div>
                <div class="card-value"><?php echo $totalDoctors; ?></div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-box text-center">
                <div class="card-title">Services</div>
                <div class="card-value"><?php echo $totalServices; ?></div>
            </div>
        </div>
    </div>

    <!-- MENU -->
    <div class="row g-4">

        <div class="col-md-3">
            <a href="/coe_billing_module/admin/users.php" class="menu-link">
                <div class="menu-card">
                    <div class="menu-title">Users</div>
                    <div class="menu-desc">Create, edit and manage users</div>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="/coe_billing_module/admin/doctors.php" class="menu-link">
                <div class="menu-card">
                    <div class="menu-title">Doctors</div>
                    <div class="menu-desc">Manage consulting doctors</div>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="/coe_billing_module/admin/services.php" class="menu-link">
                <div class="menu-card">
                    <div class="menu-title">Services</div>
                    <div class="menu-desc">Manage billing services</div>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="/coe_billing_module/invoices.php" class="menu-link">
                <div class="menu-card">
                    <div class="menu-title">Invoices</div>
                    <div class="menu-desc">View, edit and print invoices</div>
                </div>
            </a>
        </div>

    </div>

</div>

</body>
</html>