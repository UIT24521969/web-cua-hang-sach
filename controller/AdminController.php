<?php
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Import.php';

class AdminController {
    private Book $bookModel;
    private Order $orderModel;
    private User $userModel;
    private Import $importModel;

    public function __construct(PDO $pdo) {
        require_role([1, 2]); // Admin (1) và Nhân viên kho (2)
        $this->bookModel   = new Book($pdo);
        $this->orderModel  = new Order($pdo);
        $this->userModel   = new User($pdo);
        $this->importModel = new Import($pdo);
    }

    public function dashboard(): void {
        $kpis       = $this->orderModel->getDashboardKpis();
        $alertBooks = $this->orderModel->getLowStockBooks(5);
        $topBooks   = $this->orderModel->getTopSellingBooks(5);
        $allBooks   = $this->bookModel->getAllBooksSimple();

        $outOfStockCount = 0;
        $lowStockCount = 0;
        foreach ($alertBooks as $b) {
            if ((int)$b['stock_qty'] === 0) {
                $outOfStockCount++;
            } else {
                $lowStockCount++;
            }
        }

        $activeAdminTab = 'dashboard';
        $pageTitle = 'Dashboard Quản trị - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/admin/dashboard.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function quickRestock(): void {
        require_post_csrf('index.php?action=admin');

        $bookId = (int)($_POST['book_id'] ?? 0);
        $addQty = (int)($_POST['add_qty'] ?? 0);

        if ($bookId > 0 && $addQty > 0 && $addQty <= 5000) {
            $this->bookModel->addStock($bookId, $addQty);
            set_flash('success', "Đã nhập thêm +{$addQty} cuốn vào kho cho sách #{$bookId} thành công!");
        } else {
            set_flash('error', 'Vui lòng chọn sách và nhập số lượng hợp lệ (1 - 5000).');
        }
        redirect('index.php?action=admin');
    }

    public function reports(): void {
        $fromDate = trim($_GET['from_date'] ?? '');
        $toDate   = trim($_GET['to_date'] ?? '');

        if ($fromDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $fromDate = '';
        }
        if ($toDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = '';
        }

        $summary      = $this->orderModel->getProfitSummary($fromDate ?: null, $toDate ?: null);
        $revByPeriod  = $this->orderModel->getRevenueByPeriod($fromDate ?: null, $toDate ?: null);
        $revByCat     = $this->orderModel->getRevenueByCategory($fromDate ?: null, $toDate ?: null);
        $statusDist   = $this->orderModel->getOrderStatusDistribution($fromDate ?: null, $toDate ?: null);
        $topBooks     = $this->orderModel->getTopSellingBooks(8, $fromDate ?: null, $toDate ?: null);
        $topCustomers = $this->orderModel->getTopCustomers(5, $fromDate ?: null, $toDate ?: null);
        $lowStock     = $this->orderModel->getLowStockBooks(5);

        $activeAdminTab = 'reports';
        $includeChartJs = true;
        $pageTitle = 'Báo cáo & Thống kê - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/admin/reports.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function exportReport(): void {
        $type     = trim($_GET['type'] ?? 'inventory');
        $fromDate = trim($_GET['from_date'] ?? '');
        $toDate   = trim($_GET['to_date'] ?? '');

        if (ob_get_length()) {
            ob_end_clean();
        }

        $prefixMap = [
            'orders'    => 'Bao_Cao_Don_Hang_',
            'imports'   => 'Bao_Cao_Nhap_Kho_',
            'inventory' => 'Bao_Cao_Ton_Kho_',
        ];
        $prefix = $prefixMap[$type] ?? $prefixMap['inventory'];
        $filename = $prefix . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM cho Excel

        if ($type === 'orders') {
            fputcsv($out, ['Mã Đơn', 'Khách Hàng', 'Email', 'Người Nhận', 'SĐT', 'Địa Chỉ', 'Phương Thức', 'Mã GD', 'Gói Vận Chuyển', 'Phí Ship (VNĐ)', 'Tổng Tiền (VNĐ)', 'Trạng Thái', 'Ngày Đặt']);
            foreach ($this->orderModel->getOrdersForExport($fromDate ?: null, $toDate ?: null) as $r) {
                fputcsv($out, [
                    csv_safe('DH' . $r['order_id']),
                    csv_safe($r['full_name'] ?? ('User #' . $r['user_id'])),
                    csv_safe($r['email'] ?? ''),
                    csv_safe($r['receiver_name'] ?? ''),
                    csv_safe($r['receiver_phone'] ?? ''),
                    csv_safe($r['shipping_address'] ?? ''),
                    csv_safe(payment_method_label($r['payment_method'] ?? 'COD')),
                    csv_safe($r['transaction_code'] ?? ''),
                    csv_safe(shipping_method_label($r['shipping_method'] ?? 'standard')),
                    (float)($r['shipping_fee'] ?? 0),
                    $r['total_amount'],
                    csv_safe(status_label($r['status'])),
                    $r['order_date'],
                ]);
            }
        } elseif ($type === 'imports') {
            fputcsv($out, ['Mã Phiếu', 'Nhà Cung Cấp', 'Người Lập Phiếu', 'Tổng Chi Phí (VNĐ)', 'Ngày Nhập']);
            foreach ($this->importModel->getImportReceipts($fromDate ?: null, $toDate ?: null) as $r) {
                fputcsv($out, [
                    csv_safe('PN' . $r['import_id']),
                    csv_safe($r['supplier_name'] ?? ''),
                    csv_safe($r['staff_name'] ?? ''),
                    $r['total_cost'],
                    $r['import_date'],
                ]);
            }
        } else {
            fputcsv($out, ['Mã Sách', 'Tên Sách', 'Tác Giả', 'Thể Loại', 'NXB', 'ISBN', 'Giá Bán (VNĐ)', 'Tồn Kho', 'Tình Trạng']);
            foreach ($this->bookModel->getInventoryForExport() as $r) {
                $st = (int)$r['stock_qty'];
                $state = ($st === 0) ? 'Hết hàng' : (($st <= 5) ? 'Sắp hết hàng' : 'Ổn định');
                fputcsv($out, [
                    $r['book_id'],
                    csv_safe($r['title']),
                    csv_safe($r['author'] ?? ''),
                    csv_safe($r['category_name'] ?? ''),
                    csv_safe($r['publisher'] ?? ''),
                    csv_safe($r['isbn'] ?? ''),
                    $r['price'],
                    $st,
                    $state,
                ]);
            }
        }

        fclose($out);
        exit();
    }

    public function manageOrders(): void {
        $statusFilter = trim($_GET['status'] ?? '');
        $keyword      = trim($_GET['keyword'] ?? '');
        $orders       = $this->orderModel->getAllOrders($statusFilter, $keyword);
        $orderDetailsMap = $this->orderModel->getOrderDetailsMap($orders);

        $activeAdminTab = 'orders';
        $pageTitle = 'Quản lý Đơn hàng - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/admin/orders.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function updateOrderStatus(): void {
        require_post_csrf('index.php?action=admin-orders');
        $orderId   = (int)($_POST['order_id'] ?? 0);
        $newStatus = trim($_POST['status'] ?? '');

        $res = $this->orderModel->updateOrderStatus($orderId, $newStatus);
        set_flash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('index.php?action=admin-orders');
    }

    public function deleteOrder(): void {
        require_role([1]); // Chỉ Admin
        require_post_csrf('index.php?action=admin-orders');
        $orderId = (int)($_POST['order_id'] ?? 0);

        $res = $this->orderModel->deleteOrder($orderId);
        set_flash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('index.php?action=admin-orders');
    }

    public function manageUsers(): void {
        require_role([1]); // Chỉ Admin
        $keyword = trim($_GET['keyword'] ?? '');
        $users   = $this->userModel->getAllUsers($keyword);
        $roles   = $this->userModel->getAllRoles();

        $activeAdminTab = 'users';
        $pageTitle = 'Quản lý Tài khoản & Phân quyền - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/admin/users.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function updateUserRole(): void {
        require_role([1]);
        require_post_csrf('index.php?action=admin-users');

        $targetUserId   = (int)($_POST['user_id'] ?? 0);
        $newRoleId      = (int)($_POST['role_id'] ?? 3);
        $currentAdminId = (int)current_user()['user_id'];

        if ($targetUserId === $currentAdminId && $newRoleId !== 1) {
            set_flash('error', 'Bạn không thể tự hạ quyền Admin của chính mình!');
        } elseif ($targetUserId > 0 && $this->userModel->roleExists($newRoleId)) {
            $this->userModel->updateRole($targetUserId, $newRoleId);
            set_flash('success', "Đã cập nhật quyền của tài khoản #{$targetUserId} thành " . role_label($newRoleId) . '!');
        } else {
            set_flash('error', 'Vai trò hoặc tài khoản không hợp lệ.');
        }
        redirect('index.php?action=admin-users');
    }

    public function createUser(): void {
        require_role([1]);
        require_post_csrf('index.php?action=admin-users');

        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $address  = trim($_POST['address'] ?? '');
        $roleId   = (int)($_POST['role_id'] ?? 2);

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            set_flash('error', 'Vui lòng nhập họ tên, email hợp lệ và mật khẩu tối thiểu 6 ký tự.');
        } elseif ($this->userModel->checkEmailExists($email)) {
            set_flash('error', 'Email này đã tồn tại trong hệ thống!');
        } elseif (!$this->userModel->roleExists($roleId)) {
            set_flash('error', 'Vai trò được chọn không hợp lệ.');
        } else {
            $this->userModel->createUserByAdmin($fullName, $email, $password, $phone, $address, $roleId);
            set_flash('success', "Đã tạo tài khoản \"{$fullName}\" ({$email}) với vai trò " . role_label($roleId) . '!');
        }
        redirect('index.php?action=admin-users');
    }

    public function toggleUserStatus(): void {
        require_role([1]);
        require_post_csrf('index.php?action=admin-users');

        $targetUserId   = (int)($_POST['user_id'] ?? 0);
        $currentAdminId = (int)current_user()['user_id'];

        if ($targetUserId === $currentAdminId) {
            set_flash('error', 'Bạn không thể tự khóa tài khoản đang đăng nhập!');
        } elseif ($targetUserId > 0) {
            $res = $this->userModel->toggleStatus($targetUserId);
            set_flash($res['ok'] ? 'success' : 'error', $res['message']);
        }
        redirect('index.php?action=admin-users');
    }

    public function deleteUser(): void {
        require_role([1]);
        require_post_csrf('index.php?action=admin-users');

        $targetUserId   = (int)($_POST['user_id'] ?? 0);
        $currentAdminId = (int)current_user()['user_id'];

        if ($targetUserId === $currentAdminId) {
            set_flash('error', 'Không thể xóa chính tài khoản Admin đang đăng nhập!');
        } elseif ($targetUserId > 0) {
            $res = $this->userModel->deleteUser($targetUserId);
            set_flash($res['ok'] ? 'success' : 'error', $res['message']);
        }
        redirect('index.php?action=admin-users');
    }

    public function resetDemoData(): void {
        require_role([1]);
        require_post_csrf('index.php?action=admin');

        try {
            $this->orderModel->resetDemoOrders();
            unset($_SESSION['cart']);
            set_flash('success', 'Đã đặt lại toàn bộ đơn hàng và đưa tồn kho tất cả sách về 20 cuốn!');
        } catch (Exception $e) {
            set_flash('error', 'Lỗi khi đặt lại dữ liệu: ' . $e->getMessage());
        }
        redirect('index.php?action=admin');
    }
}
