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


}
?>