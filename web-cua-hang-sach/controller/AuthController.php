<?php

require_once 'config/db_connect.php';
require_once 'models/User.php';

class AuthController {
    private $userModel;

    public function __construct($pdo) {
        $this->userModel = new User($pdo);
    }

    // Hàm hỗ trợ chuyển trang an toàn kể cả khi HTML header đã được render
    private function redirect($url) {
        if (!headers_sent()) {
            header("Location: " . $url);
        } else {
            echo "<script>window.location.href = '" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "';</script>";
        }
        exit();
    }

    // Xử lý sự kiện Đăng ký
    public function handleRegister() {
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $full_name = trim($_POST['full_name'] ?? '');
            $email     = trim($_POST['email'] ?? '');
            $password  = $_POST['password'] ?? '';

            if (empty($full_name) || empty($email) || empty($password)) {
                $error = "Vui lòng điền đầy đủ thông tin!";
            } elseif ($this->userModel->checkEmailExists($email)) {
                $error = "Email này đã được đăng ký!";
            } else {
                if ($this->userModel->register($full_name, $email, $password)) {
                    $this->redirect("index.php?action=login&registered=1");
                } else {
                    $error = "Đã có lỗi xảy ra khi lưu tài khoản, vui lòng thử lại!";
                }
            }
        }
        require_once 'views/client/register.php';
    }

    // Xử lý sự kiện Đăng nhập & Phân luồng vai trò
    public function handleLogin() {
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            $user = $this->userModel->login($email, $password);
            if ($user) {
                if (session_status() === PHP_SESSION_NONE) session_start();
                $_SESSION['user'] = $user;

                // Phân luồng giao diện: role_id = 1 vào Admin, role_id = 3 vào Trang chủ
                if ((int)($user['role_id'] ?? 3) === 1) {
                    $this->redirect("index.php?action=admin");
                } else {
                    $this->redirect("index.php?action=home");
                }
            } else {
                $error = "Email hoặc mật khẩu không chính xác!";
            }
        }
        require_once 'views/client/login.php';
    }

    // Xử lý Đăng xuất
    public function handleLogout() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        unset($_SESSION['user']);
        session_destroy();
        $this->redirect("index.php");
    }
}
?>