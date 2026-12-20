<?php
$user         = $user ?? current_user() ?? [];
$orderSummary = $orderSummary ?? ['total_orders' => 0, 'completed_orders' => 0, 'total_spent' => 0];
$roleId       = (int)($user['role_id'] ?? 3);
?>

<div class="page-head">
    <h2 class="page-title">👤 Hồ Sơ Cá Nhân</h2>
    <a href="index.php?action=my-orders" class="btn btn-primary btn-sm">📦 Xem đơn hàng của tôi</a>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Vai trò tài khoản</div>
            <div style="margin-top: 6px;"><span class="badge <?= e(role_badge_class($roleId)) ?>"><?= e(role_label($roleId)) ?></span></div>
        </div>
        <div class="kpi-icon" style="background: #e0f2fe; color: #0284c7;">🪪</div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Tổng đơn đã đặt</div>
            <div class="kpi-value"><?= (int)$orderSummary['total_orders'] ?></div>
            <div class="kpi-sub">Hoàn thành: <?= (int)$orderSummary['completed_orders'] ?> đơn</div>
        </div>
        <div class="kpi-icon" style="background: #dcfce7; color: #16a34a;">🧾</div>
    </div>
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Tổng chi tiêu</div>
            <div class="kpi-value text-success"><?= format_vnd($orderSummary['total_spent']) ?></div>
        </div>
        <div class="kpi-icon" style="background: #fef3c7; color: #d97706;">💰</div>
    </div>
</div>

<div class="charts-grid-2">
    <div class="card">
        <div class="card-header header-light">
            <h3>📝 Cập nhật thông tin cá nhân</h3>
        </div>
        <div class="card-body">
            <form action="index.php?action=profile-update" method="POST">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Email đăng nhập (không thể đổi)</label>
                    <input type="email" class="form-control" value="<?= e($user['email'] ?? '') ?>" disabled style="background: #f1f5f9;">
                </div>
                <div class="form-group">
                    <label for="full_name">Họ và tên *</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" required value="<?= e($user['full_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="phone">Số điện thoại</label>
                    <input type="text" id="phone" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>" placeholder="0909111222">
                </div>
                <div class="form-group">
                    <label for="address">Địa chỉ giao hàng mặc định</label>
                    <textarea id="address" name="address" class="form-control" placeholder="Số nhà, tên đường, phường/xã, quận/huyện..."><?= e($user['address'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">💾 Lưu thay đổi</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header header-light">
            <h3>🔒 Đổi mật khẩu bảo mật</h3>
        </div>
        <div class="card-body">
            <form action="index.php?action=profile-password" method="POST">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="current_password">Mật khẩu hiện tại *</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="new_password">Mật khẩu mới (tối thiểu 6 ký tự) *</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" minlength="6" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Xác nhận mật khẩu mới *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-navy">🔑 Cập nhật mật khẩu</button>
            </form>
        </div>
    </div>
</div>
