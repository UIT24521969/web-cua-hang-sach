<?php

class User {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function checkEmailExists(string $email): bool {
        $stmt = $this->pdo->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => trim($email)]);
        return $stmt->fetchColumn() !== false;
    }

    public function register(
        string $fullName,
        string $email,
        string $password,
        ?string $phone = null,
        ?string $address = null
    ): bool {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (full_name, email, password, phone, address, role_id, status)
             VALUES (:full_name, :email, :password, :phone, :address, 3, 'active')"
        );
        return $stmt->execute([
            'full_name' => trim($fullName),
            'email'     => trim($email),
            'password'  => $hashed,
            'phone'     => $phone !== null ? trim($phone) : null,
            'address'   => $address !== null ? trim($address) : null,
        ]);
    }

    public function createUserByAdmin(
        string $fullName,
        string $email,
        string $password,
        string $phone,
        string $address,
        int $roleId
    ): bool {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (full_name, email, password, phone, address, role_id, status)
             VALUES (:full_name, :email, :password, :phone, :address, :role_id, 'active')"
        );
        return $stmt->execute([
            'full_name' => trim($fullName),
            'email'     => trim($email),
            'password'  => $hashed,
            'phone'     => trim($phone) !== '' ? trim($phone) : null,
            'address'   => trim($address) !== '' ? trim($address) : null,
            'role_id'   => $roleId,
        ]);
    }

    /**
     * Đăng nhập: trả về ['user' => array|null, 'error' => string]
     */
    public function loginWithStatus(string $email, string $password): array {
        $stmt = $this->pdo->prepare(
            'SELECT u.user_id, u.full_name, u.email, u.password, u.phone, u.address, u.role_id, u.status, u.created_at, r.role_name
             FROM users u
             LEFT JOIN roles r ON u.role_id = r.role_id
             WHERE u.email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => trim($email)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string)$user['password'])) {
            return ['user' => null, 'error' => 'Email hoặc mật khẩu không chính xác!'];
        }
        if (($user['status'] ?? 'active') === 'locked') {
            return ['user' => null, 'error' => 'Tài khoản của bạn đã bị tạm khóa. Vui lòng liên hệ Quản trị viên!'];
        }

        unset($user['password']);
        return ['user' => $user, 'error' => ''];
    }

    public function login(string $email, string $password): ?array {
        $res = $this->loginWithStatus($email, $password);
        return $res['user'];
    }

    public function findById(int $userId): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT u.user_id, u.full_name, u.email, u.phone, u.address, u.role_id, u.status, u.created_at, r.role_name
             FROM users u
             LEFT JOIN roles r ON u.role_id = r.role_id
             WHERE u.user_id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function updateProfile(int $userId, string $fullName, string $phone, string $address): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET full_name = :full_name, phone = :phone, address = :address WHERE user_id = :id'
        );
        return $stmt->execute([
            'full_name' => trim($fullName),
            'phone'     => trim($phone),
            'address'   => trim($address),
            'id'        => $userId,
        ]);
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): array {
        $stmt = $this->pdo->prepare('SELECT password FROM users WHERE user_id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $dbHash = (string)$stmt->fetchColumn();

        if ($dbHash === '' || !password_verify($currentPassword, $dbHash)) {
            return ['ok' => false, 'message' => 'Mật khẩu hiện tại không chính xác!'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = $this->pdo->prepare('UPDATE users SET password = :pw WHERE user_id = :id');
        $upd->execute(['pw' => $newHash, 'id' => $userId]);
        return ['ok' => true, 'message' => 'Đổi mật khẩu thành công!'];
    }

    public function getAllRoles(): array {
        return $this->pdo->query('SELECT role_id, role_name FROM roles ORDER BY role_id ASC')->fetchAll();
    }

    public function getAllUsers(string $keyword = ''): array {
        $sql = 'SELECT u.user_id, u.full_name, u.email, u.phone, u.address, u.role_id, u.status, u.created_at, r.role_name,
                       (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.user_id) AS order_count
                FROM users u
                LEFT JOIN roles r ON u.role_id = r.role_id';
        $params = [];
        if ($keyword !== '') {
            $sql .= ' WHERE u.full_name LIKE :kw1 OR u.email LIKE :kw2 OR u.phone LIKE :kw3';
            $kw = '%' . $keyword . '%';
            $params = ['kw1' => $kw, 'kw2' => $kw, 'kw3' => $kw];
        }
        $sql .= ' ORDER BY u.role_id ASC, u.user_id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function roleExists(int $roleId): bool {
        $stmt = $this->pdo->prepare('SELECT 1 FROM roles WHERE role_id = :id LIMIT 1');
        $stmt->execute(['id' => $roleId]);
        return $stmt->fetchColumn() !== false;
    }

    public function updateRole(int $userId, int $roleId): bool {
        $stmt = $this->pdo->prepare('UPDATE users SET role_id = :role_id WHERE user_id = :id');
        return $stmt->execute(['role_id' => $roleId, 'id' => $userId]);
    }

    public function toggleStatus(int $userId): array {
        $user = $this->findById($userId);
        if (!$user) {
            return ['ok' => false, 'message' => 'Không tìm thấy tài khoản.'];
        }
        $newStatus = ($user['status'] ?? 'active') === 'active' ? 'locked' : 'active';
        $stmt = $this->pdo->prepare('UPDATE users SET status = :st WHERE user_id = :id');
        $stmt->execute(['st' => $newStatus, 'id' => $userId]);
        $label = $newStatus === 'locked' ? 'Đã tạm khóa' : 'Đã mở khóa';
        return ['ok' => true, 'message' => "{$label} tài khoản #{$userId} ({$user['email']})!"];
    }

    public function deleteUser(int $userId): array {
        $ordCount = $this->pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = :id');
        $ordCount->execute(['id' => $userId]);
        if ((int)$ordCount->fetchColumn() > 0) {
            return ['ok' => false, 'message' => "Tài khoản #{$userId} đã phát sinh đơn hàng nên không thể xóa (hãy dùng nút Khóa tài khoản)."];
        }

        $impCount = $this->pdo->prepare('SELECT COUNT(*) FROM import_receipts WHERE user_id = :id');
        $impCount->execute(['id' => $userId]);
        if ((int)$impCount->fetchColumn() > 0) {
            return ['ok' => false, 'message' => "Tài khoản #{$userId} đã lập phiếu nhập kho nên không thể xóa (hãy dùng nút Khóa tài khoản)."];
        }

        $del = $this->pdo->prepare('DELETE FROM users WHERE user_id = :id');
        $del->execute(['id' => $userId]);
        return ['ok' => true, 'message' => "Đã xóa thành công tài khoản #{$userId}!"];
    }
}
