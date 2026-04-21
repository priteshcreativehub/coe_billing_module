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

$stmt = $pdo->query("SELECT id, full_name, username, role, is_active FROM users ORDER BY id DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$message = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - Admin</title>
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
            color: #fff;
        }
        .page-card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.06);
        }
        .table thead th {
            background: #e9f2ff;
            text-align: center;
            vertical-align: middle;
        }
        .table tbody td {
            vertical-align: middle;
        }
    </style>
</head>
<body>

<div class="topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-0">COE Billing Module</h4>
            <small>Users Management</small>
        </div>
        <div class="text-end">
            <div><strong><?php echo htmlspecialchars($_SESSION['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
            <div>
                <a href="/coe_billing_module/admin/dashboard.php" class="top-link me-3">Dashboard</a>
                <a href="/coe_billing_module/create.php" class="top-link me-3">Create Invoice</a>
                <a href="/coe_billing_module/logout.php" class="top-link">Logout</a>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">

    <?php if ($message === 'saved'): ?>
        <div class="alert alert-success">User created successfully.</div>
    <?php elseif ($message === 'exists'): ?>
        <div class="alert alert-danger">Username already exists.</div>
    <?php elseif ($message === 'toggled'): ?>
        <div class="alert alert-success">User status updated successfully.</div>
    <?php endif; ?>

    <div class="card page-card p-4 mb-4">
        <h3 class="mb-3">Create User</h3>

        <form method="post" action="/coe_billing_module/admin/user_save.php" class="row g-3">
            <?php echo csrf_input(); ?>

            <div class="col-md-4">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>

            <div class="col-md-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div class="col-md-3">
                <label class="form-label">Password</label>
                <input type="text" name="password" class="form-control" required>
            </div>

            <div class="col-md-2">
                <label class="form-label">Role</label>
                <select name="role" class="form-select" required>
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="is_active" class="form-select" required>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary">Create User</button>
            </div>
        </form>
    </div>

    <div class="card page-card p-4">
        <h3 class="mb-3">Users List</h3>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead>
                    <tr>
                        <th style="width:60px;">#</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th style="width:180px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php foreach ($users as $index => $user): ?>
                            <tr>
                                <td class="text-center"><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-center">
                                    <?php echo ((int)$user['is_active'] === 1) ? 'Active' : 'Inactive'; ?>
                                </td>
                                <td class="text-center">
                                    <form method="post" action="/coe_billing_module/admin/user_toggle.php" class="d-inline">
                                        <?php echo csrf_input(); ?>
                                        <input type="hidden" name="user_id" value="<?php echo (int)$user['id']; ?>">
                                        <input type="hidden" name="current_status" value="<?php echo (int)$user['is_active']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-warning">
                                            <?php echo ((int)$user['is_active'] === 1) ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No users found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>