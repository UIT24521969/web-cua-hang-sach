<?php
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private User $userModel;

    public function __construct(PDO $pdo) {
        $this->userModel = new User($pdo);
    }

    public function handleRegister(): void {
        if (is_logged_in()) {
            redirect('index.php');
        }

        $error = '';
        $old = ['full_name' => '', 'email' => '', 'phone' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                $error = 'Phiên biểu mẫu không hợp lệ (CSRF). Vui lòng tải lại trang và thử lại.';
            } else {
                $fullName = trim($_POST['full_name'] ?? '');
                $email    = trim($_POST['email'] ?? '');
                $phone    = trim($_POST['phone'] ?? '');
                $password = (string)($_POST['password'] ?? '');
                $confirm  = (string)($_POST['confirm_password'] ?? '');

                $old = ['full_name' => $fullName, 'email' => $email, 'phone' => $phone];

                if ($fullName === '' || $email === '' || $password === '') {
                    $error = 'Vui lòng điền đầy đủ họ tên, email và mật khẩu!';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Địa chỉ email không đúng định dạng!';
                } elseif (strlen($password) < 6) {
                    $error = 'Mật khẩu phải có ít nhất 6 ký tự!';
                } elseif ($password !== $confirm) {
                    $error = 'Mật khẩu nhập lại không khớp!';
                } elseif ($this->userModel->checkEmailExists($email)) {
                    $error = 'Email này đã được đăng ký!';
                } else {
                    if ($this->userModel->register($fullName, $email, $password, $phone !== '' ? $phone : null)) {
                        set_flash('success', 'Đăng ký tài khoản thành công! Vui lòng đăng nhập.');
                        redirect('index.php?action=login');
                    } else {
                        $error = 'Đã xảy ra lỗi khi tạo tài khoản. Vui lòng thử lại!';
                    }
                }
            }
        }

        $pageTitle = 'Đăng ký tài khoản';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/client/register.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function handleLogin(): void {
        if (is_logged_in()) {
            redirect(is_warehouse_or_admin() ? 'index.php?action=admin' : 'index.php');
        }

        $error = '';
        $oldEmail = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                $error = 'Phiên biểu mẫu không hợp lệ (CSRF). Vui lòng tải lại trang và thử lại.';
            } else {
                $email    = trim($_POST['email'] ?? '');
                $password = (string)($_POST['password'] ?? '');
                $oldEmail = $email;

                $authRes = $this->userModel->loginWithStatus($email, $password);
                if ($authRes['user']) {
                    $user = $authRes['user'];
                    session_regenerate_id(true);
                    $_SESSION['user'] = $user;
                    set_flash('success', 'Chào mừng trở lại, ' . $user['full_name'] . '!');

                    if (in_array((int)$user['role_id'], [1, 2], true)) {
                        redirect('index.php?action=admin');
                    }
                    redirect('index.php?action=home');
                } else {
                    $error = $authRes['error'];
                }
            }
        }

        $pageTitle = 'Đăng nhập hệ thống';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/client/login.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function handleLogout(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect('index.php');
    }
}
