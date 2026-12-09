<?php
$users = $users ?? [];
$currentAdminId = (int)($_SESSION['user']['user_id'] ?? 0);
?>
<style>
    .admin-users-wrap {
        max-width: 1200px;
        margin: 35px auto;
        padding: 0 20px;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .admin-users-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        border-left: 5px solid #7c3aed;
        padding-left: 14px;
        margin-bottom: 22px;
    }
    .admin-users-header h2 {
        margin: 0;
        color: #0f172a;
        font-size: 22px;
    }
    .search-user-bar {
        display: flex;
        gap: 8px;
        margin-bottom: 20px;
        max-width: 480px;
    }
    .search-user-bar input {
        flex: 1;
        padding: 9px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 14px;
        outline: none;
    }
    .search-user-bar button {
        background: #0f172a;
        color: #fff;
        border: none;
        padding: 9px 16px;
        border-radius: 8px;
        font-weight: 700;
        cursor: pointer;
    }
    .users-card {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.05);
        overflow-x: auto;
    }
    .admin-users-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 880px;
    }
    .admin-users-table th {
        background: #0f172a;
        color: #ffffff;
        text-align: left;
        padding: 13px 16px;
        font-size: 13px;
        text-transform: uppercase;
    }
    .admin-users-table td {
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        font-size: 13.5px;
        color: #1e293b;
    }
    .badge-role-admin {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
    }
    .badge-role-user {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
    }
    .role-select {
        padding: 6px 10px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        font-size: 13px;
        font-weight: 600;
        background: #f8fafc;
    }
    .btn-role-save {
        background: #7c3aed;
        color: #ffffff;
        border: none;
        padding: 7px 12px;
        border-radius: 6px;
        font-size: 12.5px;
        font-weight: bold;
        cursor: pointer;
    }
    .btn-role-save:hover { background: #6d28d9; }
    .btn-user-del {
        background: #dc2626;
        color: #ffffff;
        border: none;
        padding: 7px 11px;
        border-radius: 6px;
        font-size: 12.5px;
        font-weight: bold;
        cursor: pointer;
    }
    .btn-user-del:hover { background: #b91c1c; }
</style>

<div class="admin-users-wrap">
    <div class="admin-users-header">
        <h2>👥 Quản Lý Tài Khoản & Phân Quyền Hệ Thống (RBAC)</h2>
        <div style="display: flex; gap: 10px;">
            <a href="index.php?action=admin" style="background: #0f172a; color: #fff; padding: 9px 16px; border-radius: 8px; text-decoration: none; font-size: 13.5px; font-weight: bold;">
                ← Quay lại Dashboard Kho
            </a>
        </div>
    </div>

    <?php if (!empty($_SESSION['admin_user_msg'])): ?>
        <div style="background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 14px; font-weight: 600;">
            ✅ <?= htmlspecialchars($_SESSION['admin_user_msg']) ?>
        </div>
        <?php unset($_SESSION['admin_user_msg']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['admin_user_err'])): ?>
        <div style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 14px; font-weight: 600;">
            ⚠️ <?= htmlspecialchars($_SESSION['admin_user_err']) ?>
        </div>
        <?php unset($_SESSION['admin_user_err']); ?>
    <?php endif; ?>

    <form class="search-user-bar" action="index.php" method="GET">
        <input type="hidden" name="action" value="admin-users">
        <input type="text" name="keyword" value="<?= htmlspecialchars($_GET['keyword'] ?? '') ?>" placeholder="Tìm theo họ tên, email hoặc SĐT...">
        <button type="submit">🔍 Tìm</button>
        <?php if (!empty($_GET['keyword'])): ?>
            <a href="index.php?action=admin-users" style="background: #e2e8f0; color: #334155; padding: 9px 14px; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: bold; display: flex; align-items: center;">Xóa lọc</a>
        <?php endif; ?>
    </form>

    <div class="users-card">
        <table class="admin-users-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Họ và tên</th>
                    <th>Email / Số điện thoại</th>
                    <th>Vai trò hiện tại</th>
                    <th>Ngày tạo</th>
                    <th>Phân quyền & Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 35px; color: #64748b;">
                            Không tìm thấy tài khoản nào phù hợp.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <?php
                            $uid = (int)$u['user_id'];
                            $rid = (int)($u['role_id'] ?? 2);
                            $isSelf = ($uid === $currentAdminId);
                        ?>
                        <tr style="<?= $isSelf ? 'background-color: #f8fafc;' : '' ?>">
                            <td><strong>#<?= $uid ?></strong></td>
                            <td>
                                <strong><?= htmlspecialchars($u['full_name'] ?? 'Chưa cập nhật') ?></strong>
                                <?php if ($isSelf): ?>
                                    <span style="font-size: 11px; background: #0f172a; color: #38bdf8; padding: 2px 7px; border-radius: 10px; margin-left: 5px;">Bạn</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><?= htmlspecialchars($u['email'] ?? '') ?></div>
                                <?php if (!empty($u['phone'])): ?>
                                    <div style="font-size: 12px; color: #64748b;">SĐT: <?= htmlspecialchars($u['phone']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($rid === 1): ?>
                                    <span class="badge-role-admin">👑 Admin (Quản trị)</span>
                                <?php else: ?>
                                    <span class="badge-role-user">👤 Customer (Khách hàng)</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 12.5px; color: #64748b;">
                                <?= htmlspecialchars($u['created_at'] ?? 'N/A') ?>
                            </td>
                            <td>
                                <?php if ($isSelf): ?>
                                    <span style="font-size: 12.5px; color: #64748b; font-style: italic;">Tài khoản đang đăng nhập</span>
                                <?php else: ?>
                                    <div style="display: flex; gap: 6px; align-items: center;">
                                        <form action="index.php?action=admin-update-role" method="POST" style="display: flex; gap: 6px; align-items: center; margin: 0;">
                                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                                            <select name="role_id" class="role-select">
                                                <option value="1" <?= $rid === 1 ? 'selected' : '' ?>>Admin (role_id = 1)</option>
                                                <option value="2" <?= $rid === 2 ? 'selected' : '' ?>>Customer (role_id = 2)</option>
                                            </select>
                                            <button type="submit" class="btn-role-save">Cấp quyền</button>
                                        </form>

                                        <form action="index.php?action=admin-delete-user" method="POST" style="margin: 0;" onsubmit="return confirm('Xóa vĩnh viễn tài khoản #<?= $uid ?> (<?= htmlspecialchars($u['email'] ?? '') ?>)?');">
                                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                                            <button type="submit" class="btn-user-del">Xóa</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>