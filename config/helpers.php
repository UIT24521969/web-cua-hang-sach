<?php
/**
 * Tập hợp các hàm tiện ích chung, bảo mật (XSS, CSRF, CSV Injection),
 * phân quyền RBAC và định dạng hiển thị cho Smart Bookstore.
 */

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('format_vnd')) {
    function format_vnd($amount): string {
        return number_format((float)$amount, 0, ',', '.') . ' đ';
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf(): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $stored = $_SESSION['csrf_token'] ?? '';
        return is_string($sent) && $stored !== '' && hash_equals($stored, $sent);
    }
}

if (!function_exists('require_post_csrf')) {
    function require_post_csrf(string $redirectUrl = 'index.php'): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            set_flash('error', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn (CSRF). Vui lòng thử lại.');
            redirect($redirectUrl);
        }
    }
}

if (!function_exists('set_flash')) {
    function set_flash(string $type, string $message): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['flashes']) || !is_array($_SESSION['flashes'])) {
            $_SESSION['flashes'] = [];
        }
        $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('get_flashes')) {
    function get_flashes(): array {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $flashes = $_SESSION['flashes'] ?? [];
        unset($_SESSION['flashes']);
        return is_array($flashes) ? $flashes : [];
    }
}

if (!function_exists('current_user')) {
    function current_user(): ?array {
        return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool {
        return current_user() !== null;
    }
}

if (!function_exists('user_role')) {
    function user_role(): int {
        $u = current_user();
        return $u ? (int)($u['role_id'] ?? 3) : 0;
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool {
        return user_role() === 1;
    }
}

if (!function_exists('is_warehouse_or_admin')) {
    function is_warehouse_or_admin(): bool {
        return in_array(user_role(), [1, 2], true);
    }
}

if (!function_exists('require_login')) {
    function require_login(string $message = 'Vui lòng đăng nhập để tiếp tục.'): void {
        if (!is_logged_in()) {
            set_flash('warning', $message);
            redirect('index.php?action=login');
        }
    }
}

if (!function_exists('require_role')) {
    function require_role(array $allowedRoles): void {
        if (!is_logged_in()) {
            set_flash('warning', 'Vui lòng đăng nhập để truy cập khu vực quản trị.');
            redirect('index.php?action=login');
        }
        if (!in_array(user_role(), $allowedRoles, true)) {
            set_flash('error', 'Bạn không có quyền truy cập chức năng này.');
            redirect('index.php?action=home');
        }
    }
}

if (!function_exists('redirect')) {
    function redirect(string $url): void {
        if (!headers_sent()) {
            header('Location: ' . $url);
        } else {
            $safe = json_encode($url);
            echo "<script>window.location.href = {$safe};</script>";
        }
        exit();
    }
}

if (!function_exists('book_cover_url')) {
    function book_cover_url(?string $cover): string {
        $cover = trim((string)($cover ?? ''));
        if ($cover === '') {
            return 'assets/images/default_book.svg';
        }
        if (preg_match('#^https?://#i', $cover)) {
            return $cover;
        }
        $baseDir = dirname(__DIR__);
        if (strpos($cover, 'assets/') === 0 && is_file($baseDir . '/' . $cover)) {
            return $cover;
        }
        $fileName = basename($cover);
        if (is_file($baseDir . '/assets/images/uploads/' . $fileName)) {
            return 'assets/images/uploads/' . $fileName;
        }
        if (is_file($baseDir . '/assets/images/' . $fileName)) {
            return 'assets/images/' . $fileName;
        }
        return 'assets/images/default_book.svg';
    }
}

if (!function_exists('csv_safe')) {
    function csv_safe($value): string {
        $str = (string)($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }
}

if (!function_exists('cart_count')) {
    function cart_count(): int {
        if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            return 0;
        }
        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += (int)($item['quantity'] ?? 0);
        }
        return $total;
    }
}

if (!function_exists('wishlist_count')) {
    function wishlist_count(?PDO $pdo = null): int {
        if (!is_logged_in()) {
            return 0;
        }
        if ($pdo) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM wishlists WHERE user_id = ?');
            $stmt->execute([(int)current_user()['user_id']]);
            $cnt = (int)$stmt->fetchColumn();
            $_SESSION['wishlist_count'] = $cnt;
            return $cnt;
        }
        return (int)($_SESSION['wishlist_count'] ?? 0);
    }
}

if (!function_exists('payment_method_label')) {
    function payment_method_label(?string $method): string {
        $key = strtoupper(trim((string)($method ?? 'COD')));
        $map = [
            'COD'        => 'Tiền mặt khi nhận hàng (COD)',
            'QR'         => 'Quét mã QR (VietQR)',
            'BANKING'    => 'Chuyển khoản ngân hàng',
            'VISA'       => 'Thẻ quốc tế Visa',
            'MASTERCARD' => 'Thẻ quốc tế Mastercard',
            'MOMO'       => 'Ví điện tử MoMo',
            'VNPAY'      => 'Ví VNPAY / VNPAY-QR',
            'ZALOPAY'    => 'Ví ZaloPay',
        ];
        return $map[$key] ?? $key;
    }
}

if (!function_exists('shipping_method_label')) {
    function shipping_method_label(?string $method): string {
        return ($method === 'express') ? 'Giao nhanh (2 giờ / Hỏa tốc)' : 'Giao tiêu chuẩn (2–4 ngày)';
    }
}

if (!function_exists('status_label')) {
    function status_label(string $status): string {
        $map = [
            'Pending'    => 'Chờ xác nhận',
            'Processing' => 'Đang đóng gói',
            'Shipping'   => 'Đang giao hàng',
            'Completed'  => 'Hoàn thành',
            'Cancelled'  => 'Đã hủy',
        ];
        return $map[$status] ?? $status;
    }
}

if (!function_exists('status_badge_class')) {
    function status_badge_class(string $status): string {
        $map = [
            'Pending'    => 'badge-pending',
            'Processing' => 'badge-processing',
            'Shipping'   => 'badge-shipping',
            'Completed'  => 'badge-completed',
            'Cancelled'  => 'badge-cancelled',
        ];
        return $map[$status] ?? 'badge-default';
    }
}

if (!function_exists('role_label')) {
    function role_label(int $roleId): string {
        $map = [
            1 => 'Quản trị viên (Admin)',
            2 => 'Nhân viên kho (Warehouse)',
            3 => 'Khách hàng (Customer)',
        ];
        return $map[$roleId] ?? 'Khách hàng';
    }
}

if (!function_exists('role_badge_class')) {
    function role_badge_class(int $roleId): string {
        $map = [
            1 => 'badge-role-admin',
            2 => 'badge-role-warehouse',
            3 => 'badge-role-customer',
        ];
        return $map[$roleId] ?? 'badge-role-customer';
    }
}
