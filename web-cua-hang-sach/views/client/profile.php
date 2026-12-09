<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$user = $_SESSION['user'] ?? [];
$roleName = ((int)($user['role_id'] ?? 2) === 1) ? 'Quản trị viên (Admin)' : 'Khách hàng thành viên';
?>
<style>
    .profile-wrap {
        max-width: 960px;
        margin: 40px auto;
        padding: 0 20px;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .profile-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-left: 5px solid #0284c7;
        padding-left: 15px;
        margin-bottom: 25px;
    }
    .profile-header h2 {
        margin: 0;
        color: #0f2b48;
        font-size: 24px;
    }
    .profile-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 25px;
    }
    @media (max-width: 768px) {
        .profile-grid { grid-template-columns: 1fr; }
    }
    .profile-card {
        background: #ffffff;
        border-radius: 14px;
        padding: 25px;
        box-shadow: 0 4px 18px rgba(15, 43, 72, 0.06);
        border: 1px solid #e2e8f0;
    }
    .profile-card h3 {
        margin-top: 0;
        margin-bottom: 18px;
        color: #0f2b48;
        font-size: 17px;
        padding-bottom: 10px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .form-group {
        margin-bottom: 15px;
    }
    .form-group label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 6px;
    }
    .form-group input, .form-group textarea {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 14px;
        color: #0f172a;
        outline: none;
        transition: border-color 0.2s;
    }
    .form-group input:focus, .form-group textarea:focus {
        border-color: #0284c7;
    }
    .form-group input[readonly] {
        background: #f1f5f9;
        color: #64748b;
        cursor: not-allowed;
    }
    .btn-profile-save {
        background: #0284c7;
        color: #ffffff;
        border: none;
        padding: 11px 20px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        width: 100%;
    }
    .btn-profile-save:hover { background: #0369a1; }
    .btn-pass-save {
        background: #0f2b48;
        color: #ffffff;
        border: none;
        padding: 11px 20px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        width: 100%;
    }
    .btn-pass-save:hover { background: #1e3a5f; }
    .role-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        background: <?= ((int)($user['role_id'] ?? 2) === 1) ? '#fef3c7; color: #b45309;' : '#e0f2fe; color: #0369a1;' ?>
    }
</style>

<div class="profile-wrap">
    <div class="profile-header">
        <div>
            <h2>👤 Hồ Sơ Cá Nhân & Bảo Mật</h2>
            <div style="margin-top: 6px;">
                <span class="role-badge"><?= $roleName ?></span>
            </div>
        </div>
        <a href="index.php" style="background: #f1f5f9; color: #0f172a; padding: 9px 16px; border-radius: 8px; text-decoration: none; font-size: 13.5px; font-weight: 700; border: 1px solid #cbd5e1;">
            ← Về Trang Chủ
        </a>
    </div>

    <?php if (!empty($_SESSION['profile_msg'])): ?>
        <div style="background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; padding: 13px 18px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
            ✅ <?= htmlspecialchars($_SESSION['profile_msg']) ?>
        </div>
        <?php unset($_SESSION['profile_msg']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['profile_err'])): ?>
        <div style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 13px 18px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
            ⚠️ <?= htmlspecialchars($_SESSION['profile_err']) ?>
        </div>
        <?php unset($_SESSION['profile_err']); ?>
    <?php endif; ?>

    <div class="profile-grid">
        <!-- CỘT 1: CẬP NHẬT THÔNG TIN CÁ NHÂN -->
        <div class="profile-card">
            <h3>📝 Thông Tin Tài Khoản</h3>
            <form action="index.php?action=profile-update" method="POST">
                <div class="form-group">
                    <label>Email đăng nhập (Không thể thay đổi)</label>
                    <input type="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Họ và tên <span style="color: #dc2626;">*</span></label>
                    <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Số điện thoại</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="Nhập số điện thoại liên hệ...">
                </div>

                <div class="form-group">
                    <label>Địa chỉ giao hàng mặc định</label>
                    <textarea name="address" rows="3" placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành phố..."><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn-profile-save">💾 Lưu Thông Tin Cá Nhân</button>
            </form>
        </div>

        <!-- CỘT 2: ĐỔI MẬT KHẨU -->
        <div class="profile-card">
            <h3>🔒 Đổi Mật Khẩu Đăng Nhập</h3>
            <form action="index.php?action=profile-password" method="POST">
                <div class="form-group">
                    <label>Mật khẩu hiện tại <span style="color: #dc2626;">*</span></label>
                    <input type="password" name="current_password" placeholder="Nhập mật khẩu đang sử dụng" required>
                </div>

                <div class="form-group">
                    <label>Mật khẩu mới <span style="color: #dc2626;">*</span></label>
                    <input type="password" name="new_password" minlength="6" placeholder="Tối thiểu 6 ký tự" required>
                </div>

                <div class="form-group">
                    <label>Xác nhận mật khẩu mới <span style="color: #dc2626;">*</span></label>
                    <input type="password" name="confirm_password" minlength="6" placeholder="Nhập lại mật khẩu mới" required>
                </div>

                <button type="submit" class="btn-pass-save">🔑 Cập Nhật Mật Khẩu</button>
            </form>
        </div>
    </div>
</div>