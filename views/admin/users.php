<?php
$users          = $users ?? [];
$roles          = $roles ?? [];
$currentAdminId = (int)(current_user()['user_id'] ?? 0);
?>

<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-head">
    <h2 class="page-title">👥 Quản Lý Tài Khoản &amp; Phân Quyền (RBAC)</h2>
    <span class="text-muted" style="font-size: 13px;">Đồng bộ 3 vai trò: 1=Admin • 2=Warehouse • 3=Customer</span>
</div>

<!-- TẠO TÀI KHOẢN MỚI (ADMIN / NHÂN VIÊN KHO / KHÁCH HÀNG) -->
<div class="card" style="margin-bottom: 20px;">
    <div class="card-header header-teal">
        <h3>➕ Tạo tài khoản mới &amp; Gán vai trò</h3>
    </div>
    <div class="card-body">
        <form action="index.php?action=admin-create-user" method="POST">
            <?= csrf_field() ?>
            <div class="form-row">
                <div class="form-group">
                    <label>Họ và tên *</label>
                    <input type="text" name="full_name" class="form-control" required placeholder="VD: Nguyễn Văn Kho">
                </div>
                <div class="form-group">
                    <label>Email đăng nhập *</label>
                    <input type="email" name="email" class="form-control" required placeholder="nhanvien@smartbookstore.vn">
                </div>
                <div class="form-group">
                    <label>Mật khẩu (≥ 6 ký tự) *</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="form-group">
                    <label>Vai trò *</label>
                    <select name="role_id" class="form-control">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int)$r['role_id'] ?>" <?= (int)$r['role_id'] === 2 ? 'selected' : '' ?>>
                                <?= (int)$r['role_id'] ?> - <?= e($r['role_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Số điện thoại</label>
                    <input type="text" name="phone" class="form-control" placeholder="0909...">
                </div>
            </div>
            <button type="submit" class="btn btn-teal">+ Tạo tài khoản</button>
        </form>
    </div>
</div>

<div class="filter-bar">
    <form action="index.php" method="GET" style="display: flex; gap: 8px; flex: 1; max-width: 480px;">
        <input type="hidden" name="action" value="admin-users">
        <input type="text" name="keyword" class="form-control" value="<?= e($_GET['keyword'] ?? '') ?>" placeholder="Tìm theo họ tên, email hoặc SĐT...">
        <button type="submit" class="btn btn-navy">🔍 Tìm</button>
        <?php if (!empty($_GET['keyword'])): ?>
            <a href="index.php?action=admin-users" class="btn btn-outline">Xóa lọc</a>
        <?php endif; ?>
    </form>
    <span class="text-muted" style="font-size: 13px;">Tổng: <strong><?= count($users) ?></strong> tài khoản</span>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Họ và tên</th>
                    <th>Email / SĐT</th>
                    <th>Vai trò</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-center">Số đơn</th>
                    <th>Phân quyền &amp; Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="7" class="text-center text-muted" style="padding: 36px;">Không tìm thấy tài khoản nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u):
                        $uid      = (int)$u['user_id'];
                        $rid      = (int)($u['role_id'] ?? 3);
                        $isActive = ($u['status'] ?? 'active') === 'active';
                        $isSelf   = ($uid === $currentAdminId);
                    ?>
                        <tr style="<?= $isSelf ? 'background: #f8fafc;' : (!$isActive ? 'background: #fef2f2;' : '') ?>">
                            <td><strong>#<?= $uid ?></strong></td>
                            <td>
                                <strong><?= e($u['full_name']) ?></strong>
                                <?php if ($isSelf): ?><span class="badge badge-processing" style="margin-left: 4px;">Bạn</span><?php endif; ?>
                            </td>
                            <td style="font-size: 13px;">
                                <?= e($u['email']) ?>
                                <?php if (!empty($u['phone'])): ?><div class="text-muted">📞 <?= e($u['phone']) ?></div><?php endif; ?>
                            </td>
                            <td><span class="badge <?= e(role_badge_class($rid)) ?>"><?= e(role_label($rid)) ?></span></td>
                            <td class="text-center">
                                <span class="badge <?= $isActive ? 'badge-completed' : 'badge-cancelled' ?>">
                                    <?= $isActive ? 'Hoạt động' : 'Đã khóa' ?>
                                </span>
                            </td>
                            <td class="text-center"><?= (int)($u['order_count'] ?? 0) ?></td>
                            <td>
                                <?php if ($isSelf): ?>
                                    <span class="text-muted" style="font-size: 12.5px; font-style: italic;">Đang đăng nhập</span>
                                <?php else: ?>
                                    <div style="display: flex; gap: 5px; align-items: center; flex-wrap: wrap;">
                                        <form action="index.php?action=admin-update-role" method="POST" style="display: flex; gap: 5px; margin: 0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                                            <select name="role_id" class="form-control" style="padding: 5px 8px; width: auto;">
                                                <?php foreach ($roles as $r): ?>
                                                    <option value="<?= (int)$r['role_id'] ?>" <?= $rid === (int)$r['role_id'] ? 'selected' : '' ?>>
                                                        <?= (int)$r['role_id'] ?> - <?= e($r['role_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-purple btn-sm">Lưu</button>
                                        </form>
                                        <form action="index.php?action=admin-toggle-user" method="POST" style="margin: 0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                                            <button type="submit" class="btn <?= $isActive ? 'btn-warning' : 'btn-success' ?> btn-sm" title="<?= $isActive ? 'Khóa tài khoản' : 'Mở khóa' ?>">
                                                <?= $isActive ? '🔒 Khóa' : '🔓 Mở' ?>
                                            </button>
                                        </form>
                                        <form action="index.php?action=admin-delete-user" method="POST" style="margin: 0;"
                                              onsubmit="return confirm('Xóa vĩnh viễn tài khoản #<?= $uid ?> (<?= e($u['email']) ?>)?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= $uid ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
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
