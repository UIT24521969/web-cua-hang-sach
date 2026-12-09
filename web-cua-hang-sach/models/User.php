<?php

class User {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Kiểm tra email đã tồn tại chưa
    public function checkEmailExists($email) {
        $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    }

    // Đăng ký tài khoản mới (mặc định role_id = 3 là Khách hàng)
    public function register($full_name, $email, $password) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (full_name, email, password, role_id) 
                VALUES (:full_name, :email, :password, 3)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'full_name' => $full_name,
            'email'     => $email,
            'password'  => $hashedPassword
        ]);
    }

    // Đăng nhập
   public function login($email, $password) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => trim($email)]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $dbPass = trim($user['password'] ?? '');
            $inputPass = trim($password);

            // Chấp nhận cả mật khẩu đã mã hóa hash lẫn mật khẩu nhập tay trong phpMyAdmin
            if (password_verify($inputPass, $dbPass) || $inputPass === $dbPass) {
                unset($user['password']);
                return $user;
            }
        }
        return false;
    }
}
?>