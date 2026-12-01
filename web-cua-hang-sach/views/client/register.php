<style>
    /* Giữ thanh menu trên cùng luôn nằm ngang thẳng hàng */
    header, nav, .navbar {
        width: 100% !important;
        display: block;
    }
    header a, nav a, .navbar a {
        white-space: nowrap;
    }

    /* Khung bao riêng cho trang Đăng ký (không tác động lên body hay footer) */
    .register-page-wrapper {
        width: 100%;
        min-height: calc(100vh - 220px);
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 50px 20px;
        background-color: #f4f7fa;
        box-sizing: border-box;
    }

    .register-card {
        width: 100%;
        max-width: 420px;
        background: #ffffff;
        padding: 36px 32px;
        border-radius: 14px;
        box-shadow: 0 8px 25px rgba(15, 43, 72, 0.08);
        border: 1px solid #e2e8f0;
        text-align: center;
    }

    .register-card h2 {
        margin: 0 0 24px 0;
        color: #0f2b48;
        font-size: 24px;
        font-weight: 700;
    }

    .register-input {
        width: 100%;
        padding: 12px 14px;
        margin-bottom: 16px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 14px;
        background-color: #eef4ff;
        box-sizing: border-box;
    }

    .register-input:first-of-type {
        background-color: #ffffff;
    }

    .register-input:focus {
        outline: none;
        border-color: #16a34a;
        background-color: #ffffff;
    }

    .btn-register-submit {
        width: 100%;
        padding: 12px;
        background-color: #28a745;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        margin-top: 4px;
    }

    .btn-register-submit:hover {
        background-color: #218838;
    }

    .register-footer-link {
        margin-top: 18px;
        font-size: 14px;
        color: #475569;
    }

    .register-footer-link a {
        color: #4f46e5;
        text-decoration: underline;
        font-weight: 600;
    }

    /* Đảm bảo Footer luôn nằm trọn vẹn ở đáy trang */
    footer {
        width: 100% !important;
        clear: both;
    }
</style>

<div class="register-page-wrapper">
    <div class="register-card">
        <h2>Đăng Ký Tài Khoản</h2>

        <?php if (!empty($error)): ?>
            <div style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 13px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form action="index.php?action=register" method="POST">
            <input type="text" name="full_name" class="register-input" placeholder="Họ và tên" required>
            <input type="email" name="email" class="register-input" placeholder="Email" required>
            <input type="password" name="password" class="register-input" placeholder="Mật khẩu" required>
            <button type="submit" class="btn-register-submit">Đăng Ký</button>
        </form>

        <div class="register-footer-link">
            Đã có tài khoản? <a href="index.php?action=login">Đăng nhập ngay</a>
        </div>
    </div>
</div>