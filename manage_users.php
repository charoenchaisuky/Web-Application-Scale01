<?php
require_once 'includes/auth_guard.php';
guardPage('manage_users', ['admin','manager']);

require_once __DIR__ . '/services/api/database.php';
$conn = getDbConnection();

// Manager เห็นเฉพาะ operator
if ($_SESSION['role'] === 'manager') {
    $stmt = $conn->prepare("
        SELECT id, username, fullname, role, is_active
        FROM users
        WHERE role = 'operator'
        ORDER BY id ASC
    ");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} 
// Admin เห็นทุกคน
else {
    $users = $conn->query("
        SELECT id, username, fullname, role, is_active
        FROM users
        ORDER BY id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

$active_menu = "manage_users.php";

include 'includes/header.php';
include 'includes/sidebar.php';
include 'includes/topbar.php';
?>

<style>
.user-badge {
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 12px;
    color: #fff;
}
.badge-admin { background:#007bff; }
.badge-manager { background:#28a745; }
.badge-operator { background:#6c757d; }

.manage-btn {
    width: 120px;
}
.manage-btn:hover {
    transform: translateY(-2px);
    transition: all .15s;
}
</style>

<div class="container-fluid">

    <h1 class="h3 mb-4 text-gray-800">จัดการสิทธิ์การมองเห็นเมนู</h1>

    <div class="card shadow mb-4">
        <div class="card-body">

            <table class="table table-hover table-bordered" id="dataTable">
                <thead class="thead-light">
                    <tr>
                        <th width="50">ID</th>
                        <th>ชื่อผู้ใช้</th>
                        <th>ชื่อเต็ม</th>
                        <th class="text-center no-wrap-col-small">Role</th>
                        <th class="text-center" width="180">จัดการสิทธิ์</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= $u['username'] ?></td>
                        <td><?= $u['fullname'] ?></td>
                        <td class="text-center">
                            <span class="user-badge badge-<?= $u['role'] ?>">
                                <?= $u['role'] ?>
                            </span>

                            <?php if ($u['is_active']): ?>
                                <span class="badge badge-success ml-1">Active</span>
                            <?php else: ?>
                                <span class="badge badge-secondary ml-1">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-primary btn-sm manage-btn"
                                    data-user="<?= $u['id'] ?>"
                                    data-name="<?= $u['fullname'] ?>">
                                <i class="fas fa-user-shield"></i> ตั้งสิทธิ์
                            </button>
                            <button class="btn btn-warning btn-sm reset-pass-btn"
                                    data-user="<?= $u['id'] ?>"
                                    data-name="<?= $u['fullname'] ?>">
                                <i class="fas fa-key"></i> รีเซ็ตรหัสผ่าน
                            </button>
                            <?php if ($u['is_active']): ?>
                                <button class="btn btn-danger btn-sm toggle-active-btn"
                                        data-user="<?= $u['id'] ?>"
                                        data-name="<?= $u['fullname'] ?>"
                                        data-active="1">
                                    <i class="fas fa-user-slash"></i> ปิดการใช้งาน
                                </button>
                            <?php else: ?>
                                <button class="btn btn-success btn-sm toggle-active-btn"
                                        data-user="<?= $u['id'] ?>"
                                        data-name="<?= $u['fullname'] ?>"
                                        data-active="0">
                                    <i class="fas fa-user-check"></i> เปิดใช้งาน
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>

        </div>
    </div>

</div>

<?php include 'includes/footer_scripts.php'; ?>
