<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Order.php';

class ProfileController {
    private User $userModel;
    private Order $orderModel;

    public function __construct(PDO $pdo) {
        $this->userModel = new User($pdo);
        $this->orderModel = new Order($pdo);
    }

    public function index(): void {
        require_login('Vui lòng đăng nhập để xem hồ sơ cá nhân.');
        $uid = (int)current_user()['user_id'];
        $freshUser = $this->userModel->findById($uid);
        if ($freshUser) {
            $_SESSION['user'] = $freshUser;
        }
        $user = $_SESSION['user'];
        $orderSummary = $this->orderModel->getUserOrderSummary($uid);

        $pageTitle = 'Hồ sơ cá nhân - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/client/profile.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function update(): void {
        require_login();
        require_post_csrf('index.php?action=profile');

        $uid      = (int)current_user()['user_id'];
        $fullName = trim($_POST['full_name'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $address  = trim($_POST['address'] ?? '');

        if ($fullName === '') {
            set_flash('error', 'Họ và tên không được để trống!');
        } elseif ($phone !== '' && !preg_match('/^[0-9+\s\-]{8,15}$/', $phone)) {
            set_flash('error', 'Số điện thoại không hợp lệ!');
        } else {
            $this->userModel->updateProfile($uid, $fullName, $phone, $address);
            $fresh = $this->userModel->findById($uid);
            if ($fresh) {
                $_SESSION['user'] = $fresh;
            }
            set_flash('success', 'Đã cập nhật thông tin hồ sơ thành công!');
        }
        redirect('index.php?action=profile');
    }

    public function changePassword(): void {
        require_login();
        require_post_csrf('index.php?action=profile');

        $uid         = (int)current_user()['user_id'];
        $currentPass = (string)($_POST['current_password'] ?? '');
        $newPass     = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        if (strlen($newPass) < 6) {
            set_flash('error', 'Mật khẩu mới phải có ít nhất 6 ký tự!');
        } elseif ($newPass !== $confirmPass) {
            set_flash('error', 'Mật khẩu xác nhận không khớp!');
        } else {
            $res = $this->userModel->changePassword($uid, $currentPass, $newPass);
            set_flash($res['ok'] ? 'success' : 'error', $res['message']);
        }
        redirect('index.php?action=profile');
    }
}
