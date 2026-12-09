<?php
require_once 'config/db_connect.php';

class AdminController {
    private $pdo;
    private $stockCol;

   public function __construct($pdo = null) {
    
        if (session_status() === PHP_SESSION_NONE) session_start();

        // Chỉ cho phép tài khoản có role_id = 1 (Admin) truy cập
        if (!isset($_SESSION['user']) || (int)($_SESSION['user']['role_id'] ?? 0) !== 1) {
            if (!isset($_SESSION['user'])) {
                header("Location: index.php?action=login");
            } else {
                header("Location: index.php?action=home");
            }
            exit();
        }

        if ($pdo) {
            $this->pdo = $pdo;
        } else {
            require 'config/db_connect.php';
            $this->pdo = $pdo ?? ($conn ?? ($db ?? null));
        }
        if ($pdo) {
            $this->pdo = $pdo;
        } else {
            require 'config/db_connect.php';
            $this->pdo = $pdo ?? ($conn ?? ($db ?? null));
        }

        // Tự động kiểm tra cột tồn kho trong bảng books; nếu chưa có thì tự tạo cột 'stock'
        $this->stockCol = null;
        if ($this->pdo) {
            $cols = $this->pdo->query("SHOW COLUMNS FROM books")->fetchAll(PDO::FETCH_COLUMN);
            foreach (['stock', 'stock_quantity', 'quantity', 'inventory', 'so_luong'] as $candidate) {
                if (in_array($candidate, $cols)) {
                    $this->stockCol = $candidate;
                    break;
                }
            }

            // Nếu bảng books chưa có bất kỳ cột tồn kho nào -> Tự động thêm cột stock (mặc định 20 cuốn)
            if (!$this->stockCol) {
                $this->pdo->exec("ALTER TABLE books ADD COLUMN stock INT NOT NULL DEFAULT 20");
                $this->stockCol = 'stock';
            }
        }
    }

    public function dashboard() {
        $col = $this->stockCol;
        $lowThreshold = 5; // Ngưỡng cảnh báo sắp hết hàng (< 5 cuốn)

        // 1. Thống kê tổng quan
        $totalBooks = (int)$this->pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
        $totalStock = (int)$this->pdo->query("SELECT COALESCE(SUM({$col}), 0) FROM books")->fetchColumn();
        $totalOrders = (int)$this->pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetchColumn();
        $totalRevenue = (float)$this->pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed'")->fetchColumn();

        // 2. Danh sách sách CẢNH BÁO TỒN KHO (Hết hàng = 0 hoặc Sắp hết <= 5 cuốn)
        $stmtAlerts = $this->pdo->prepare("
            SELECT book_id, title, author, price, {$col} AS current_stock 
            FROM books 
            WHERE {$col} <= ? 
            ORDER BY {$col} ASC, book_id DESC
        ");
        $stmtAlerts->execute([$lowThreshold]);
        $alertBooks = $stmtAlerts->fetchAll(PDO::FETCH_ASSOC);

        // Phân loại số lượng hết hàng hẳn vs sắp hết
        $outOfStockCount = 0;
        $lowStockCount = 0;
        foreach ($alertBooks as $b) {
            if ((int)$b['current_stock'] === 0) {
                $outOfStockCount++;
            } else {
                $lowStockCount++;
            }
        }

        // 3. Top 5 sách bán chạy nhất
        $stmtTopBooks = $this->pdo->query("
            SELECT b.book_id, b.title, b.price, b.{$col} AS current_stock, COALESCE(SUM(od.quantity), 0) AS total_sold
            FROM books b
            LEFT JOIN order_details od ON b.book_id = od.book_id
            GROUP BY b.book_id, b.title, b.price, b.{$col}
            ORDER BY total_sold DESC
            LIMIT 5
        ");
        $topBooks = $stmtTopBooks->fetchAll(PDO::FETCH_ASSOC);

        $pdo = $this->pdo; // Truyền biến kết nối sang View để View dùng trực tiếp
        $allBooks = $this->pdo->query("
            SELECT book_id, title, {$col} AS current_stock 
            FROM books 
            ORDER BY title ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        require_once 'views/admin/dashboard.php';

        require_once 'views/admin/dashboard.php';
    }


    public function quickRestock() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $bookId = (int)($_POST['book_id'] ?? 0);
            $addQty = (int)($_POST['add_qty'] ?? 0);

            if ($bookId > 0 && $addQty > 0) {
                $col = $this->stockCol;
                $stmt = $this->pdo->prepare("UPDATE books SET {$col} = {$col} + ? WHERE book_id = ?");
                $stmt->execute([$addQty, $bookId]);
                $_SESSION['admin_msg'] = "Đã nhập thêm +{$addQty} cuốn vào kho thành công!";
            }
        }
        header("Location: index.php?action=admin-dashboard");
        exit();
    }

    public function resetDemoData() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $col = $this->stockCol;

        try {
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            $this->pdo->exec("TRUNCATE TABLE order_details");
            $this->pdo->exec("TRUNCATE TABLE orders");
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

            // Đưa tồn kho tất cả sách về 20 cuốn
            $this->pdo->exec("UPDATE books SET {$col} = 20");

            // Xóa sạch giỏ hàng hiện tại trong session
            unset($_SESSION['cart']);

            $_SESSION['admin_msg'] = "Đã đặt lại toàn bộ đơn hàng về 0 và khôi phục tồn kho về 20 cuốn/sách!";
        } catch (Exception $e) {
            $_SESSION['admin_msg'] = "Lỗi khi đặt lại dữ liệu: " . $e->getMessage();
        }

        $backUrl = $_SERVER['HTTP_REFERER'] ?? 'index.php?action=admin';
        header("Location: " . $backUrl);
        exit();
    }

// Quản lý danh sách đơn hàng phía Admin
    public function manageOrders() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user']) || (int)($_SESSION['user']['role_id'] ?? 0) !== 1) {
            header("Location: index.php");
            exit();
        }

        $statusFilter = trim($_GET['status'] ?? '');
        $orders = [];
        $orderDetailsMap = [];

        if ($this->pdo) {
            $sql = "
                SELECT o.*, u.full_name, u.email, u.phone
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.user_id
            ";
            $params = [];
            if ($statusFilter !== '') {
                $sql .= " WHERE o.status = ?";
                $params[] = $statusFilter;
            }
            $sql .= " ORDER BY o.order_id DESC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($orders)) {
                $stmtDetail = $this->pdo->prepare("
                    SELECT od.*, b.title
                    FROM order_details od
                    LEFT JOIN books b ON od.book_id = b.book_id
                    WHERE od.order_id = ?
                ");
                foreach ($orders as $ord) {
                    $oid = (int)$ord['order_id'];
                    $stmtDetail->execute([$oid]);
                    $orderDetailsMap[$oid] = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);
                }
            }
        }

        require_once 'views/admin/orders.php';
    }

    // Cập nhật trạng thái đơn hàng
    public function updateOrderStatus() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user']) || (int)($_SESSION['user']['role_id'] ?? 0) !== 1) {
            header("Location: index.php");
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->pdo) {
            $orderId = (int)($_POST['order_id'] ?? 0);
            $newStatus = trim($_POST['status'] ?? '');
            $allowedStatuses = ['Pending', 'Processing', 'Shipping', 'Completed', 'Cancelled'];

            if ($orderId > 0 && in_array($newStatus, $allowedStatuses, true)) {
                try {
                    $this->pdo->beginTransaction();

                    $stmtOld = $this->pdo->prepare("SELECT status FROM orders WHERE order_id = ? LIMIT 1");
                    $stmtOld->execute([$orderId]);
                    $oldStatus = $stmtOld->fetchColumn();

                    if ($oldStatus !== false) {
                        $stmtUpdate = $this->pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
                        $stmtUpdate->execute([$newStatus, $orderId]);

                        // Nếu chuyển từ trạng thái chưa hủy sang Cancelled -> hoàn lại tồn kho
                        if (strtolower($oldStatus) !== 'cancelled' && $newStatus === 'Cancelled') {
                            $cols = $this->pdo->query("SHOW COLUMNS FROM books")->fetchAll(PDO::FETCH_COLUMN);
                            $stockCol = null;
                            foreach (['stock_qty', 'stock_quantity', 'quantity', 'stock', 'inventory'] as $candidate) {
                                if (in_array($candidate, $cols)) {
                                    $stockCol = $candidate;
                                    break;
                                }
                            }
                            if ($stockCol) {
                                $stmtItems = $this->pdo->prepare("SELECT book_id, quantity FROM order_details WHERE order_id = ?");
                                $stmtItems->execute([$orderId]);
                                $stmtRestore = $this->pdo->prepare("UPDATE books SET {$stockCol} = {$stockCol} + ? WHERE book_id = ?");
                                foreach ($stmtItems->fetchAll(PDO::FETCH_ASSOC) as $item) {
                                    $stmtRestore->execute([(int)$item['quantity'], (int)$item['book_id']]);
                                }
                            }
                        }

                        $_SESSION['admin_order_msg'] = "Đã cập nhật đơn hàng #DH{$orderId} sang trạng thái {$newStatus}!";
                    }

                    $this->pdo->commit();
                } catch (Exception $e) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    $_SESSION['admin_order_err'] = "Lỗi cập nhật đơn hàng: " . $e->getMessage();
                }
            }
        }

        header("Location: index.php?action=admin-orders");
        exit();
    }
// Xuất báo cáo Tồn kho & Đơn hàng ra file Excel (CSV chuẩn UTF-8 BOM)
    public function exportReport() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user']) || (int)($_SESSION['user']['role_id'] ?? 0) !== 1) {
            header("Location: index.php");
            exit();
        }

        $type = $_GET['type'] ?? 'inventory'; // 'inventory' hoặc 'orders'
        
        // Xóa sạch bộ đệm đầu ra (ob_start) để file tải về không bị dính HTML
        if (ob_get_length()) {
            ob_end_clean();
        }

        $filename = ($type === 'orders')
            ? 'Bao_Cao_Doanh_Thu_' . date('Ymd_His') . '.csv'
            : 'Bao_Cao_Ton_Kho_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');
        // Ghi mã BOM UTF-8 để Excel hiển thị tiếng Việt có dấu chuẩn xác
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        if ($this->pdo) {
            if ($type === 'orders') {
                fputcsv($output, ['Mã Đơn Hàng', 'Khách Hàng', 'Email', 'Tổng Tiền (VNĐ)', 'Trạng Thái', 'Ngày Đặt']);
                $stmt = $this->pdo->query("
                    SELECT o.order_id, u.full_name, u.email, o.total_amount, o.status, o.order_date
                    FROM orders o
                    LEFT JOIN users u ON o.user_id = u.user_id
                    ORDER BY o.order_id DESC
                ");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    fputcsv($output, [
                        'DH' . $row['order_id'],
                        $row['full_name'] ?? ('User #' . $row['order_id']),
                        $row['email'] ?? '',
                        $row['total_amount'],
                        $row['status'],
                        $row['order_date']
                    ]);
                }
            } else {
                // Tự động dò cột tồn kho
                $cols = $this->pdo->query("SHOW COLUMNS FROM books")->fetchAll(PDO::FETCH_COLUMN);
                $stockCol = 'stock_qty';
                foreach (['stock_qty', 'stock_quantity', 'quantity', 'stock', 'inventory'] as $candidate) {
                    if (in_array($candidate, $cols)) {
                        $stockCol = $candidate;
                        break;
                    }
                }

                fputcsv($output, ['Mã Sách', 'Tên Sách', 'Tác Giả', 'Nhà Xuất Bản', 'Giá Bán (VNĐ)', 'Tồn Kho Hiện Tại', 'Tình Trạng']);
                $stmt = $this->pdo->query("SELECT book_id, title, author, publisher, price, {$stockCol} AS stock FROM books ORDER BY {$stockCol} ASC");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $st = (int)$row['stock'];
                    $statusText = ($st === 0) ? 'Hết hàng' : (($st <= 5) ? 'Sắp hết hàng' : 'Ổn định');
                    fputcsv($output, [
                        $row['book_id'],
                        $row['title'],
                        $row['author'] ?? '',
                        $row['publisher'] ?? '',
                        $row['price'],
                        $st,
                        $statusText
                    ]);
                }
            }
        }

        fclose($output);
        exit();
    }
// Xóa đơn hàng (tự động hoàn lại tồn kho nếu đơn chưa ở trạng thái Cancelled)
    public function deleteOrder() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user']) || (int)($_SESSION['user']['role_id'] ?? 0) !== 1) {
            header("Location: index.php");
            exit();
        }

        $orderId = (int)($_POST['order_id'] ?? $_GET['id'] ?? 0);
        if ($orderId <= 0 || !$this->pdo) {
            $_SESSION['admin_order_err'] = "Mã đơn hàng không hợp lệ!";
            header("Location: index.php?action=admin-orders");
            exit();
        }

        try {
            $this->pdo->beginTransaction();

            // 1. Lấy trạng thái đơn hiện tại
            $stmt = $this->pdo->prepare("SELECT status FROM orders WHERE order_id = ?");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                throw new Exception("Không tìm thấy đơn hàng #DH{$orderId}.");
            }

            // 2. Nếu đơn chưa Cancelled thì hoàn lại số lượng sách vào kho trước khi xóa
            if ($order['status'] !== 'Cancelled') {
                $cols = $this->pdo->query("SHOW COLUMNS FROM books")->fetchAll(PDO::FETCH_COLUMN);
                $stockCol = 'stock_qty';
                foreach (['stock_qty', 'stock_quantity', 'quantity', 'stock', 'inventory'] as $candidate) {
                    if (in_array($candidate, $cols)) {
                        $stockCol = $candidate;
                        break;
                    }
                }

                $itemStmt = $this->pdo->prepare("SELECT book_id, quantity FROM order_details WHERE order_id = ?");
                $itemStmt->execute([$orderId]);
                $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

                $restoreStmt = $this->pdo->prepare("UPDATE books SET {$stockCol} = {$stockCol} + ? WHERE book_id = ?");
                foreach ($items as $it) {
                    $restoreStmt->execute([(int)$it['quantity'], (int)$it['book_id']]);
                }
            }

            // 3. Xóa chi tiết đơn hàng trước rồi xóa đơn hàng (tránh lỗi khóa ngoại)
            $this->pdo->prepare("DELETE FROM order_details WHERE order_id = ?")->execute([$orderId]);
            $this->pdo->prepare("DELETE FROM orders WHERE order_id = ?")->execute([$orderId]);

            $this->pdo->commit();
            $_SESSION['admin_order_msg'] = "Đã xóa vĩnh viễn đơn hàng #DH{$orderId}!";
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $_SESSION['admin_order_err'] = "Lỗi khi xóa đơn: " . $e->getMessage();
        }

        header("Location: index.php?action=admin-orders");
        exit();
    }
// 1. Hiển thị danh sách tài khoản & phân quyền RBAC
    public function manageUsers() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user']) || (int)($_SESSION['user']['role_id'] ?? 0) !== 1) {
            header("Location: index.php");
            exit();
        }

        $users = [];
        $roles = [];
        $keyword = trim($_GET['keyword'] ?? '');

        if ($this->pdo) {
            try {
                $roles = $this->pdo->query("SELECT * FROM roles ORDER BY role_id ASC")->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                $roles = [
                    ['role_id' => 1, 'role_name' => 'Admin'],
                    ['role_id' => 2, 'role_name' => 'Customer']
                ];
            }

            $sql = "SELECT * FROM users";
            $params = [];
            if ($keyword !== '') {
                $sql .= " WHERE full_name LIKE ? OR email LIKE ? OR phone LIKE ?";
                $kw = "%{$keyword}%";
                $params = [$kw, $kw, $kw];
            }
            $sql .= " ORDER BY role_id ASC, user_id DESC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        require_once 'views/admin/users.php';
    }

    // 2. Cập nhật vai trò (RBAC: Admin = 1, Customer = 2)
    public function updateUserRole() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user']) || (int)($_SESSION['user']['role_id'] ?? 0) !== 1) {
            header("Location: index.php");
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->pdo) {
            $targetUserId   = (int)($_POST['user_id'] ?? 0);
            $newRoleId      = (int)($_POST['role_id'] ?? 2);
            $currentAdminId = (int)($_SESSION['user']['user_id'] ?? 0);

            if ($targetUserId === $currentAdminId && $newRoleId !== 1) {
                $_SESSION['admin_user_err'] = "Bạn không thể tự hạ quyền Admin của chính tài khoản đang đăng nhập!";
            } elseif ($targetUserId > 0 && in_array($newRoleId, [1, 2], true)) {
                $stmt = $this->pdo->prepare("UPDATE users SET role_id = ? WHERE user_id = ?");
                $stmt->execute([$newRoleId, $targetUserId]);
                $roleLabel = ($newRoleId === 1) ? 'Quản trị viên (Admin)' : 'Khách hàng (Customer)';
                $_SESSION['admin_user_msg'] = "Đã cập nhật quyền của tài khoản #{$targetUserId} thành {$roleLabel}!";
            }
        }

        header("Location: index.php?action=admin-users");
        exit();
    }

    // 3. Xóa tài khoản người dùng (có kiểm tra an toàn)
    public function deleteUser() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['user']) || (int)($_SESSION['user']['role_id'] ?? 0) !== 1) {
            header("Location: index.php");
            exit();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->pdo) {
            $targetUserId   = (int)($_POST['user_id'] ?? 0);
            $currentAdminId = (int)($_SESSION['user']['user_id'] ?? 0);

            if ($targetUserId === $currentAdminId) {
                $_SESSION['admin_user_err'] = "Không thể xóa chính tài khoản Admin đang đăng nhập!";
            } elseif ($targetUserId > 0) {
                try {
                    $checkStmt = $this->pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
                    $checkStmt->execute([$targetUserId]);
                    if ((int)$checkStmt->fetchColumn() > 0) {
                        $_SESSION['admin_user_err'] = "Tài khoản #{$targetUserId} đã phát sinh đơn hàng trong hệ thống nên không thể xóa!";
                    } else {
                        $this->pdo->prepare("DELETE FROM users WHERE user_id = ?")->execute([$targetUserId]);
                        $_SESSION['admin_user_msg'] = "Đã xóa thành công tài khoản #{$targetUserId}!";
                    }
                } catch (Exception $e) {
                    $_SESSION['admin_user_err'] = "Lỗi khi xóa tài khoản: " . $e->getMessage();
                }
            }
        }

        header("Location: index.php?action=admin-users");
        exit();
    }
}
?>