<?php
$error = $error ?? '';
$old   = $old ?? ['full_name' => '', 'email' => '', 'phone' => ''];
?>

<div class="auth-split-wrap">
    <div class="auth-split">
        <div class="auth-visual" style="background-image: url('assets/images/banner_reading.jpg');">
            <div>
                <span class="hero-tag"><i class="fa-solid fa-wand-magic-sparkles"></i> Thành viên mới</span>
                <h2>Tạo tài khoản Smart Bookstore miễn phí</h2>
                <p>Chỉ mất 30 giây để sở hữu tủ sách cá nhân, nhận gợi ý từ Trợ lý AI và đặt hàng dễ dàng.</p>
                <ul class="auth-visual-list">
                    <li><i class="fa-solid fa-truck-fast"></i> Miễn phí giao hàng cho đơn từ 250.000 đ</li>
                    <li><i class="fa-solid fa-star"></i> Gửi đánh giá &amp; lưu sách yêu thích</li>
                    <li><i class="fa-solid fa-shield-halved"></i> Mật khẩu mã hóa chuẩn Bcrypt an toàn</li>
                </ul>
            </div>
            <div style="font-size: 12px; color: rgba(255,255,255,0.85);">Đồ án Phát triển Ứng dụng Web (IS207 - UIT)</div>
        </div>

        <div class="auth-form-panel">
            <h1>Đăng ký tài khoản</h1>
            <p class="auth-sub">Điền thông tin cơ bản để bắt đầu mua sắm</p>

            <?php if ($error !== ''): ?>
                <div class="flash flash-error" style="margin-bottom: 16px;"><span><?= e($error) ?></span></div>
            <?php endif; ?>

            <form action="index.php?action=handleRegister" method="POST">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="full_name">Họ và tên *</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($old['full_name']) ?>" placeholder="Nguyễn Văn A" required>
                </div>
                <div class="form-group">
                    <label for="email">Địa chỉ Email *</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?= e($old['email']) ?>" placeholder="example@domain.com" required>
                </div>
                <div class="form-group">
                    <label for="phone">Số điện thoại</label>
                    <input type="text" id="phone" name="phone" class="form-control" value="<?= e($old['phone']) ?>" placeholder="0909111222">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Mật khẩu (≥ 6 ký tự) *</label>
                        <input type="password" id="password" name="password" class="form-control" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Nhập lại mật khẩu *</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-teal btn-lg btn-block">ĐĂNG KÝ TÀI KHOẢN</button>
            </form>

            <div style="text-align: center; margin-top: 18px; font-size: 13.5px; color: #475569;">
                Đã có tài khoản? <a href="index.php?action=login" style="font-weight: 700;">Đăng nhập ngay</a>
            </div>
        </div>
    </div>
</div>
