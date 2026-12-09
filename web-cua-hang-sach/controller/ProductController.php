<?php

require_once 'config/db_connect.php';
require_once 'models/Book.php';
require_once 'models/Order.php';

class ProductController {
    private $pdo;
    private $bookModel;
    private $orderModel;

    public function __construct($pdo = null) {
        if ($pdo) {
            $this->pdo = $pdo;
        } else {
            require 'config/db_connect.php';
            $this->pdo = $pdo ?? ($conn ?? ($db ?? null));
        }

        $this->bookModel = new Book($this->pdo);
        $this->orderModel = new Order($this->pdo);
    }

    private function redirect($url) {
        if (!headers_sent()) {
            header("Location: " . $url);
        } else {
            echo "<script>window.location.href = '" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "';</script>";
        }
        exit();
    }

    // 1. Trang xem danh sách sản phẩm / Trang chủ (Hỗ trợ lọc danh mục & tìm kiếm từ khóa/ISBN)
    public function index() {
        $category_id = isset($_GET['category_id']) ? $_GET['category_id'] : null;
        $keyword = trim($_GET['keyword'] ?? '');

        if ($keyword !== '' && $this->pdo) {
            $cols = $this->pdo->query("SHOW COLUMNS FROM books")->fetchAll(PDO::FETCH_COLUMN);
            $hasIsbn = in_array('isbn', $cols);
            $idCol = in_array('book_id', $cols) ? 'book_id' : 'id';

            $searchParam = "%{$keyword}%";
            if ($hasIsbn) {
                $stmt = $this->pdo->prepare("
                    SELECT * FROM books 
                    WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ? OR {$idCol} = ?
                    ORDER BY {$idCol} DESC
                ");
                $stmt->execute([$searchParam, $searchParam, $searchParam, $keyword]);
            } else {
                $stmt = $this->pdo->prepare("
                    SELECT * FROM books 
                    WHERE title LIKE ? OR author LIKE ? OR {$idCol} = ?
                    ORDER BY {$idCol} DESC
                ");
                $stmt->execute([$searchParam, $searchParam, $keyword]);
            }
            $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $books = $this->bookModel->getAllBooks($category_id);
        }

        $categories = $this->bookModel->getCategories();
        require_once 'views/client/home.php';
    }

    // 2. Trang chi tiết sản phẩm
    public function detail() {
        $id = isset($_GET['id']) ? $_GET['id'] : 0;
        $book = $this->bookModel->getBookById($id);
        if (!$book) {
            $this->redirect("index.php");
        }
        require_once 'views/client/detail.php';
    }

    // 3. Thêm sản phẩm vào giỏ hàng
    public function addToCart() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $book_id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
        $qty = isset($_REQUEST['quantity']) ? max(1, (int)$_REQUEST['quantity']) : 1;
        $book = $this->bookModel->getBookById($book_id);

        if ($book) {
            if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
            $maxStock = (int)($book['stock_qty'] ?? ($book['stock_quantity'] ?? ($book['stock'] ?? 99)));

            if ($maxStock <= 0) {
                $_SESSION['cart_err'] = "Sách \"" . $book['title'] . "\" hiện đã hết hàng trong kho!";
            } else {
                if (isset($_SESSION['cart'][$book_id])) {
                    $newQty = $_SESSION['cart'][$book_id]['quantity'] + $qty;
                    $_SESSION['cart'][$book_id]['quantity'] = min($maxStock, $newQty);
                    $_SESSION['cart'][$book_id]['stock'] = $maxStock;
                } else {
                    $_SESSION['cart'][$book_id] = [
                        'title'       => $book['title'],
                        'author'      => $book['author'] ?? 'Đang cập nhật',
                        'price'       => $book['price'],
                        'cover_image' => $book['cover_image'] ?? '',
                        'stock'       => $maxStock,
                        'quantity'    => min($maxStock, $qty)
                    ];
                }
                $_SESSION['cart_msg'] = "Đã thêm \"" . $book['title'] . "\" vào giỏ hàng!";
            }
        }
        $this->redirect("index.php?action=cart");
    }

    // 4. Hiển thị giỏ hàng
    public function viewCart() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
        require_once 'views/client/cart.php';
    }

    // 5. Cập nhật số lượng trong giỏ hàng
    public function updateCart() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quantities'])) {
            foreach ($_POST['quantities'] as $bookId => $qty) {
                $bookId = (int)$bookId;
                $qty = (int)$qty;

                if (isset($_SESSION['cart'][$bookId])) {
                    if ($qty <= 0) {
                        unset($_SESSION['cart'][$bookId]);
                    } else {
                        $maxStock = $_SESSION['cart'][$bookId]['stock'] ?? 99;
                        $_SESSION['cart'][$bookId]['quantity'] = min($maxStock, $qty);
                    }
                }
            }
            $_SESSION['cart_msg'] = "Đã cập nhật số lượng giỏ hàng!";
        }
        $this->redirect("index.php?action=cart");
    }

    // 6. Xóa từng sách hoặc xóa toàn bộ giỏ hàng
    public function removeFromCart() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $bookId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        if ($bookId > 0 && isset($_SESSION['cart'][$bookId])) {
            $title = $_SESSION['cart'][$bookId]['title'];
            unset($_SESSION['cart'][$bookId]);
            $_SESSION['cart_msg'] = "Đã xóa \"" . $title . "\" khỏi giỏ hàng!";
        } elseif (isset($_GET['clear']) && $_GET['clear'] == '1') {
            $_SESSION['cart'] = [];
            $_SESSION['cart_msg'] = "Đã làm trống toàn bộ giỏ hàng!";
        }
        $this->redirect("index.php?action=cart");
    }

    // 7. Chuyển hướng sang trang Thanh toán
    public function checkout() {
        $this->redirect("index.php?action=payment");
    }

    // 8. Xử lý Thanh toán & Cập nhật tồn kho
    public function payment() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $errorMsg = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_confirm_payment'])) {
            $receiverName    = trim($_POST['receiver_name'] ?? '');
            $receiverPhone   = trim($_POST['receiver_phone'] ?? '');
            $shippingAddress = trim($_POST['shipping_address'] ?? '');
            $paymentMethod   = $_POST['payment_method'] ?? '';
            $transactionCode = trim($_POST['transaction_code'] ?? '');

            if (empty($receiverName) || empty($receiverPhone) || empty($shippingAddress)) {
                $errorMsg = "Vui lòng nhập đầy đủ họ tên, số điện thoại và địa chỉ nhận hàng!";
            } elseif (!preg_match('/^[0-9]{9,11}$/', preg_replace('/\s+/', '', $receiverPhone))) {
                $errorMsg = "Số điện thoại không hợp lệ (cần từ 9 - 11 chữ số)!";
            } elseif ($paymentMethod === 'BANKING' && empty($transactionCode)) {
                $errorMsg = "Giao dịch chuyển khoản thất bại: Vui lòng nhập mã giao dịch chuyển khoản để xác nhận!";
            } elseif (empty($_SESSION['cart'])) {
                $errorMsg = "Giỏ hàng trống hoặc phiên giao dịch đã hết hạn!";
            } elseif (!$this->pdo) {
                $errorMsg = "Lỗi kết nối cơ sở dữ liệu trong ProductController!";
            } else {
                try {
                    $userId = $_SESSION['user']['user_id'] ?? ($_SESSION['user']['id'] ?? 1);
                    $totalAmount = 0;
                    foreach ($_SESSION['cart'] as $item) {
                        $totalAmount += $item['price'] * $item['quantity'];
                    }

                    $orderId = $this->orderModel->createOrder($userId, $totalAmount, $_SESSION['cart']);

                    if (!$orderId) {
                        throw new Exception("Không thể tạo đơn hàng trong cơ sở dữ liệu!");
                    }

                    $stmtUpdateOrder = $this->pdo->prepare("UPDATE orders SET status = 'Completed' WHERE order_id = ?");
                    $stmtUpdateOrder->execute([$orderId]);

                    $cols = $this->pdo->query("SHOW COLUMNS FROM books")->fetchAll(PDO::FETCH_COLUMN);
                    $stockCol = null;
                    foreach (['stock_qty', 'stock_quantity', 'quantity', 'stock', 'inventory'] as $candidate) {
                        if (in_array($candidate, $cols)) {
                            $stockCol = $candidate;
                            break;
                        }
                    }

                    if ($stockCol) {
                        $stmtDeductStock = $this->pdo->prepare("UPDATE books SET {$stockCol} = {$stockCol} - ? WHERE book_id = ? AND {$stockCol} >= ?");
                        foreach ($_SESSION['cart'] as $bookId => $item) {
                            $stmtDeductStock->execute([$item['quantity'], $bookId, $item['quantity']]);
                            if ($stmtDeductStock->rowCount() === 0) {
                                throw new Exception("Sách '" . $item['title'] . "' không đủ số lượng tồn kho để hoàn tất thanh toán!");
                            }
                        }
                    }

                    unset($_SESSION['cart']);

                    echo "
                    <div style='max-width: 600px; margin: 60px auto; background: #ffffff; padding: 40px; border-radius: 12px; text-align: center; box-shadow: 0 4px 20px rgba(0,0,0,0.08);'>
                        <div style='font-size: 52px; margin-bottom: 10px;'>✅</div>
                        <h2 style='color: #16a34a; margin-bottom: 10px;'>Thanh Toán Hoàn Tất!</h2>
                        <p style='color: #334155;'>Đơn hàng <strong>#DH{$orderId}</strong> đã chuyển sang trạng thái <strong>Completed</strong> và cập nhật tồn kho thành công.</p>
                        <div style='background: #f8fafc; padding: 15px; border-radius: 8px; text-align: left; margin: 20px 0; font-size: 14px; color: #475569;'>
                            <p style='margin: 5px 0;'><strong>Người nhận:</strong> " . htmlspecialchars($receiverName) . " (" . htmlspecialchars($receiverPhone) . ")</p>
                            <p style='margin: 5px 0;'><strong>Địa chỉ giao hàng:</strong> " . htmlspecialchars($shippingAddress) . "</p>
                            <p style='margin: 5px 0;'><strong>Phương thức:</strong> " . ($paymentMethod === 'BANKING' ? "Chuyển khoản (Mã GD: " . htmlspecialchars($transactionCode) . ")" : "Thanh toán khi nhận hàng (COD)") . "</p>
                        </div>
                        <a href='index.php' style='display: inline-block; background: #0284c7; color: #fff; padding: 12px 28px; text-decoration: none; border-radius: 8px; font-weight: bold;'>
                            Về Trang Chủ
                        </a>
                    </div>";
                    return;

                } catch (Exception $e) {
                    $errorMsg = $e->getMessage();
                }
            }
        }

        if (file_exists('views/client/payment.php')) {
            require_once 'views/client/payment.php';
        } else {
            require_once 'views/payment.php';
        }
    }

    // 9. Lịch sử đơn hàng của khách hàng
    public function myOrders() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['user'])) {
            $this->redirect("index.php?action=login");
        }

        $userId = $_SESSION['user']['user_id'] ?? ($_SESSION['user']['id'] ?? 0);
        $orders = [];
        $orderDetailsMap = [];

        if ($this->pdo && $userId > 0) {
            // Lấy danh sách đơn hàng của user
            $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_id DESC");
            $stmt->execute([$userId]);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Lấy chi tiết từng cuốn sách trong mỗi đơn
            if (!empty($orders)) {
                $stmtDetail = $this->pdo->prepare("
                    SELECT od.*, b.title, b.author, b.cover_image
                    FROM order_details od
                    LEFT JOIN books b ON od.book_id = b.book_id
                    WHERE od.order_id = ?
                ");
                foreach ($orders as $ord) {
                    $oid = $ord['order_id'];
                    $stmtDetail->execute([$oid]);
                    $orderDetailsMap[$oid] = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);
                }
            }
        }

        require_once 'views/client/my_orders.php';
    }

    // 10. Hủy đơn hàng & Hoàn trả tồn kho
    public function cancelOrder() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['user'])) {
            $this->redirect("index.php?action=login");
        }

        $userId = $_SESSION['user']['user_id'] ?? ($_SESSION['user']['id'] ?? 0);
        $orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

        if ($this->pdo && $userId > 0 && $orderId > 0) {
            try {
                $this->pdo->beginTransaction();

                // Chỉ cho hủy đơn thuộc về chính user đó và chưa bị hủy
                $stmtCheck = $this->pdo->prepare("SELECT * FROM orders WHERE order_id = ? AND user_id = ? LIMIT 1");
                $stmtCheck->execute([$orderId, $userId]);
                $order = $stmtCheck->fetch(PDO::FETCH_ASSOC);

                if (!$order) {
                    throw new Exception("Không tìm thấy đơn hàng hợp lệ!");
                }
                if (strtolower($order['status']) === 'cancelled') {
                    throw new Exception("Đơn hàng #DH{$orderId} đã được hủy trước đó!");
                }

                // Cập nhật trạng thái sang Cancelled
                $stmtCancel = $this->pdo->prepare("UPDATE orders SET status = 'Cancelled' WHERE order_id = ?");
                $stmtCancel->execute([$orderId]);

                // Hoàn trả lại số lượng tồn kho cho từng cuốn sách trong đơn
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
                    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

                    $stmtRestore = $this->pdo->prepare("UPDATE books SET {$stockCol} = {$stockCol} + ? WHERE book_id = ?");
                    foreach ($items as $item) {
                        $stmtRestore->execute([(int)$item['quantity'], (int)$item['book_id']]);
                    }
                }

                $this->pdo->commit();
                $_SESSION['order_msg'] = "Đã hủy đơn hàng #DH{$orderId} và hoàn trả số lượng sách về kho!";
            } catch (Exception $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                $_SESSION['order_err'] = $e->getMessage();
            }
        }

        $this->redirect("index.php?action=my-orders");
    }
}
?>