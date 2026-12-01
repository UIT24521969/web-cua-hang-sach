<?php

class User {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function checkEmailExists($email) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    
    public function register($full_name, $email, $password, $phone = '', $address = '') {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $sql = "INSERT INTO users (full_name, email, password, phone, address, role_id) VALUES (?, ?, ?, ?, ?, 3)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$full_name, $email, $hashed_password, $phone, $address]);
    }

    
    public function login($email, $password) {
        $user = $this->checkEmailExists($email);
        if ($user && password_verify($password, $user['password'])) {
            return $user; 
        }
        return false; 
    }
}
?>