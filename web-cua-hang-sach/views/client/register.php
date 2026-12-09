<style>
    .auth-page-wrapper {
        min-height: calc(100vh - 140px);
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #064e3b 0%, #0f766e 45%, #115e59 100%);
        padding: 48px 16px;
        width: 100%;
    }

    .auth-card {
        width: 100%;
        max-width: 460px;
        background: #ffffff;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 20px 45px rgba(0, 0, 0, 0.28);
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    .auth-header {
        background: linear-gradient(180deg, #0f766e 0%, #115e59 100%);
        color: #ffffff;
        text-align: center;
        padding: 32px 24px 28px;
    }

    .auth-header h1 {
        font-size: 24px;
        font-weight: 700;
        margin: 0 0 8px;
        color: #ffffff;
    }

    .auth-header p {
        font-size: 13.5px;
        color: #ccfbf1;
        margin: 0;
    }

    .auth-body {
        padding: 28px 32px 32px;
    }

    .alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #dc2626;
        padding: 10px 14px;
        border-radius: 8px;
        font-size: 13.5px;
        margin-bottom: 18px;
        text-align: center;
    }

    .auth-form-group {
        margin-bottom: 18px;
        text-align: left;
    }

    .auth-form-group label {
        display: block;
        font-size: 13.5px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 7px;
    }

    .auth-form-control {
        width: 100%;
        box-sizing: border-box;
        padding: 12px 14px;
        font-size: 14px;
        color: #0f172a;
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        outline: none;
        transition: all 0.2s ease;
    }

    .auth-form-control:focus {
        background-color: #ffffff;
        border-color: #0f766e;
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.15);
    }

    .btn-auth-submit {
        width: 100%;
        padding: 13px;
        margin-top: 6px;
        background-color: #1e293b;
        color: #ffffff;
        font-size: 14.5px;
        font-weight: 700;
        letter-spacing: 0.5px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: background-color 0.2s ease;
    }

    .btn-auth-submit:hover {
        background-color: #0f172a;
    }

    .auth-divider {
        display: flex;
        align-items: center;
        text-align: center;
        margin: 22px 0 18px;
        color: #94a3b8;
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: 0.6px;
    }

    .auth-divider::before,
    .auth-divider::after {
        content: '';
        flex: 1;
        border-bottom: 1px solid #e2e8f0;
    }

    .auth-divider span {
        padding: 0 12px;
    }

    .btn-auth-google {
        display: flex;
        align-items: center;
        width: 100%;
        box-sizing: border-box;
        background-color: #1a73e8;
        color: #ffffff !important;
        text-decoration: none;
        border-radius: 6px;
        padding: 3px;
        font-size: 14px;
        font-weight: 600;
    }

    .btn-auth-google:hover {
        background-color: #1557b0;
    }

    .google-icon-wrap {
        background: #ffffff;
        width: 38px;
        height: 38px;
        border-radius: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .btn-google-text {
        flex: 1;
        text-align: center;
        padding-right: 38px;
    }

    .google-note {
        text-align: center;
        font-size: 12px;
        color: #64748b;
        margin: 10px 0 0;
        line-height: 1.45;
    }

    .auth-footer-links {
        text-align: center;
        margin-top: 22px;
        font-size: 13.5px;
        color: #475569;
    }

    .auth-footer-links a {
        color: #10b981;
        font-weight: 700;
        text-decoration: none;
    }

    .auth-footer-links a:hover {
        text-decoration: underline;
    }

    .auth-back-home {
        display: block;
        text-align: center;
        margin-top: 12px;
        font-size: 12.5px;
        color: #94a3b8;
        text-decoration: none;
    }

    .auth-back-home:hover {
        color: #0f766e;
    }
</style>

<div class="auth-page-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Đăng ký tài khoản</h1>
            <p>Hệ thống quản lý &amp; bán sách trực tuyến Smart Bookstore</p>
        </div>

        <div class="auth-body">
            <?php if (!empty($error)): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="index.php?action=handleRegister" method="POST" onsubmit="return validatePassword()">
                <div class="auth-form-group">
                    <label for="full_name">Họ và tên người dùng</label>
                    <input type="text" id="full_name" name="full_name" class="auth-form-control"
                           placeholder="Ví dụ: Nguyễn Văn A" required>
                </div>

                <div class="auth-form-group">
                    <label for="email">Địa chỉ Email người dùng</label>
                    <input type="email" id="email" name="email" class="auth-form-control"
                           placeholder="example@domain.com" required>
                </div>

                <div class="auth-form-group">
                    <label for="password">Mật khẩu (Tối thiểu 6 ký tự)</label>
                    <input type="password" id="password" name="password" class="auth-form-control"
                           placeholder="••••••••" minlength="6" required>
                </div>

                <div class="auth-form-group">
                    <label for="confirm_password">Nhập lại mật khẩu</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="auth-form-control"
                           placeholder="••••••••" minlength="6" required>
                </div>

                <button type="submit" class="btn-auth-submit">ĐĂNG KÝ HỆ THỐNG</button>
            </form>

            <div class="auth-divider"><span>HOẶC NHANH HƠN VỚI</span></div>

            <a href="javascript:void(0)" onclick="alert('Tính năng đăng ký nhanh Google đang được tích hợp!');" class="btn-auth-google">
                <span class="google-icon-wrap">
                    <svg width="18" height="18" viewBox="0 0 48 48">
                        <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                        <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                        <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                    </svg>
                </span>
                <span class="btn-google-text">Đăng ký bằng Google</span>
            </a>

            <p class="google-note">Đăng ký nhanh bằng Google để tiết kiệm thời gian và tránh gõ lại email.</p>

            <div class="auth-footer-links">
                Đã có tài khoản? <a href="index.php?action=login">Đăng nhập ngay</a>
            </div>
            <a href="index.php" class="auth-back-home">&larr; Quay lại trang chủ</a>
        </div>
    </div>
</div>

<script>
    function validatePassword() {
        const pw = document.getElementById('password').value;
        const cpw = document.getElementById('confirm_password').value;
        if (pw !== cpw) {
            alert('Mật khẩu nhập lại không khớp! Vui lòng kiểm tra lại.');
            return false;
        }
        return true;
    }
</script>