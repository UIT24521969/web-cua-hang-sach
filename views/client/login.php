<?php
$error    = $error ?? '';
$oldEmail = $oldEmail ?? '';
?>

<div class="auth-split-wrap">
    <div class="auth-split">
        <div class="auth-visual" style="background-image: url('assets/images/hero_bookstore.jpg');">
            <div>
                <span class="hero-tag"><i class="fa-solid fa-book-open-reader"></i> Smart Bookstore</span>
                <h2>Chào mừng trở lại thế giới tri thức</h2>
                <p>Đăng nhập để quản lý đơn hàng, lưu sách yêu thích và trò chuyện không giới hạn với Trợ lý AI.</p>
                <ul class="auth-visual-list">
                    <li><i class="fa-solid fa-circle-check"></i> Theo dõi hành trình đơn hàng 4 bước</li>
                    <li><i class="fa-solid fa-circle-check"></i> Lưu sách yêu thích &amp; địa chỉ giao nhanh</li>
                    <li><i class="fa-solid fa-circle-check"></i> Tư vấn chọn sách thông minh cùng AI</li>
                </ul>
            </div>
            <div style="font-size: 12px; color: rgba(255,255,255,0.85);">Đồ án Phát triển Ứng dụng Web (IS207 - UIT)</div>
        </div>

        <div class="auth-form-panel">
            <h1>Đăng nhập hệ thống</h1>
            <p class="auth-sub">Nhập email và mật khẩu để truy cập tài khoản của bạn</p>

            <?php if ($error !== ''): ?>
                <div class="flash flash-error" style="margin-bottom: 16px;"><span><?= e($error) ?></span></div>
            <?php endif; ?>

            <form action="index.php?action=handleLogin" method="POST">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="email">Địa chỉ Email</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?= e($oldEmail) ?>" placeholder="example@domain.com" required>
                </div>
                <div class="form-group">
                    <label for="password">Mật khẩu</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-navy btn-lg btn-block">ĐĂNG NHẬP</button>
            </form>

            <div class="demo-accounts">
                <strong>🧪 Tài khoản demo nhanh (mật khẩu: <code>123456</code>):</strong>
                <div class="demo-accounts-list">
                    <button type="button" class="demo-btn" onclick="fillDemoLogin('admin@smartbookstore.vn','123456')">👑 <strong>Admin:</strong> admin@smartbookstore.vn</button>
                    <button type="button" class="demo-btn" onclick="fillDemoLogin('warehouse@smartbookstore.vn','123456')">📦 <strong>Nhân viên kho:</strong> warehouse@smartbookstore.vn</button>
                    <button type="button" class="demo-btn" onclick="fillDemoLogin('user@smartbookstore.vn','123456')">👤 <strong>Khách hàng:</strong> user@smartbookstore.vn</button>
                </div>
            </div>

            <div style="text-align: center; margin-top: 18px; font-size: 13.5px; color: #475569;">
                Chưa có tài khoản? <a href="index.php?action=register" style="font-weight: 700;">Đăng ký ngay</a>
            </div>
        </div>
    </div>
</div>
