<?php
require_once __DIR__ . '/../models/Book.php';
require_once __DIR__ . '/../models/Order.php';

class CartController {
    private Book $bookModel;
    private Order $orderModel;

    public function __construct(PDO $pdo) {
        $this->bookModel = new Book($pdo);
        $this->orderModel = new Order($pdo);
    }

    public function addToCart(): void {
        $isAjax = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
            || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

        $bookId = (int)($_REQUEST['id'] ?? 0);
        $qty    = max(1, (int)($_REQUEST['quantity'] ?? 1));
        $book   = $this->bookModel->getBookById($bookId);

        if (!$book || ($book['status'] ?? 'active') !== 'active') {
            if ($isAjax) {
                if (ob_get_length()) ob_clean();
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(404);
                echo json_encode(['ok' => false, 'message' => 'Sách không tồn tại hoặc đã ngừng kinh doanh!'], JSON_UNESCAPED_UNICODE);
                exit();
            }
            set_flash('error', 'Không tìm thấy sách để thêm vào giỏ hàng.');
            redirect('index.php');
        }

        $maxStock = (int)$book['stock_qty'];
        if ($maxStock <= 0) {
            $msg = "Sách \"{$book['title']}\" hiện đã hết hàng trong kho!";
            if ($isAjax) {
                if (ob_get_length()) ob_clean();
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(409);
                echo json_encode(['ok' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
                exit();
            }
            set_flash('error', $msg);
            redirect($_SERVER['HTTP_REFERER'] ?? 'index.php?action=cart');
        }

        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        if (isset($_SESSION['cart'][$bookId])) {
            $newQty = min($maxStock, (int)$_SESSION['cart'][$bookId]['quantity'] + $qty);
            $_SESSION['cart'][$bookId]['quantity'] = $newQty;
            $_SESSION['cart'][$bookId]['stock']    = $maxStock;
            $_SESSION['cart'][$bookId]['price']    = (float)$book['price'];
        } else {
            $_SESSION['cart'][$bookId] = [
                'title'       => $book['title'],
                'author'      => $book['author'] ?? 'Đang cập nhật',
                'price'       => (float)$book['price'],
                'cover_image' => $book['cover_image'] ?? 'default_book.svg',
                'stock'       => $maxStock,
                'quantity'    => min($maxStock, $qty),
            ];
        }

        $okMsg = "Đã thêm \"{$book['title']}\" vào giỏ hàng!";
        if ($isAjax) {
            if (ob_get_length()) ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true, 'message' => $okMsg, 'cart_count' => cart_count()], JSON_UNESCAPED_UNICODE);
            exit();
        }
        set_flash('success', $okMsg);
        redirect('index.php?action=cart');
    }

    private function syncCartWithDb(): array {
        $cart = $_SESSION['cart'] ?? [];
        if (empty($cart) || !is_array($cart)) {
            return [];
        }

        $synced = [];
        foreach ($cart as $bookId => $item) {
            $bookId = (int)$bookId;
            $book = $this->bookModel->getBookById($bookId);
            if (!$book || (int)$book['stock_qty'] <= 0) {
                continue;
            }
            $maxStock = (int)$book['stock_qty'];
            $qty = max(1, min($maxStock, (int)($item['quantity'] ?? 1)));
            $synced[$bookId] = [
                'title'       => $book['title'],
                'author'      => $book['author'] ?? 'Đang cập nhật',
                'price'       => (float)$book['price'],
                'cover_image' => $book['cover_image'] ?? 'default_book.svg',
                'stock'       => $maxStock,
                'quantity'    => $qty,
            ];
        }
        $_SESSION['cart'] = $synced;
        return $synced;
    }

    public function viewCart(): void {
        $cart = $this->syncCartWithDb();
        $pageTitle = 'Giỏ hàng - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/client/cart.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function updateCart(): void {
        require_post_csrf('index.php?action=cart');

        if (!empty($_POST['quantities']) && is_array($_POST['quantities'])) {
            foreach ($_POST['quantities'] as $bookId => $qty) {
                $bookId = (int)$bookId;
                $qty    = (int)$qty;
                if (!isset($_SESSION['cart'][$bookId])) {
                    continue;
                }
                if ($qty <= 0) {
                    unset($_SESSION['cart'][$bookId]);
                } else {
                    $book = $this->bookModel->getBookById($bookId);
                    $maxStock = $book ? (int)$book['stock_qty'] : 0;
                    if ($maxStock <= 0) {
                        unset($_SESSION['cart'][$bookId]);
                    } else {
                        $_SESSION['cart'][$bookId]['quantity'] = min($maxStock, $qty);
                        $_SESSION['cart'][$bookId]['stock'] = $maxStock;
                    }
                }
            }
            set_flash('success', 'Đã cập nhật số lượng giỏ hàng!');
        }
        redirect('index.php?action=cart');
    }

    public function removeFromCart(): void {
        require_post_csrf('index.php?action=cart');

        $clearAll = isset($_POST['clear']) && $_POST['clear'] === '1';
        $bookId = (int)($_POST['id'] ?? 0);

        if ($clearAll) {
            $_SESSION['cart'] = [];
            set_flash('success', 'Đã làm trống toàn bộ giỏ hàng!');
        } elseif ($bookId > 0 && isset($_SESSION['cart'][$bookId])) {
            $title = $_SESSION['cart'][$bookId]['title'];
            unset($_SESSION['cart'][$bookId]);
            set_flash('success', "Đã xóa \"{$title}\" khỏi giỏ hàng!");
        }
        redirect('index.php?action=cart');
    }

    public function payment(): void {
        require_login('Vui lòng đăng nhập trước khi tiến hành thanh toán đơn hàng.');
        $cart = $this->syncCartWithDb();
        $errorMsg = '';
        $successOrder = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_confirm_payment'])) {
            if (!verify_csrf()) {
                $errorMsg = 'Phiên thanh toán không hợp lệ (CSRF). Vui lòng thử lại.';
            } elseif (empty($cart)) {
                $errorMsg = 'Giỏ hàng trống hoặc sách đã hết hàng!';
            } else {
                $receiverName    = trim($_POST['receiver_name'] ?? '');
                $receiverPhone   = trim($_POST['receiver_phone'] ?? '');
                $shippingAddress = trim($_POST['shipping_address'] ?? '');
                $paymentMethod   = ($_POST['payment_method'] ?? 'COD') === 'BANKING' ? 'BANKING' : 'COD';
                $transactionCode = trim($_POST['transaction_code'] ?? '');
                $couponCode      = trim($_POST['coupon_code'] ?? '');
                $note            = trim($_POST['note'] ?? '');

                $phoneClean = preg_replace('/\s+/', '', $receiverPhone);
                if ($receiverName === '' || $receiverPhone === '' || $shippingAddress === '') {
                    $errorMsg = 'Vui lòng nhập đầy đủ họ tên, số điện thoại và địa chỉ nhận hàng!';
                } elseif (!preg_match('/^[0-9]{9,11}$/', $phoneClean)) {
                    $errorMsg = 'Số điện thoại không hợp lệ (cần từ 9 đến 11 chữ số)!';
                } elseif ($paymentMethod === 'BANKING' && $transactionCode === '') {
                    $errorMsg = 'Vui lòng nhập mã giao dịch chuyển khoản để xác nhận thanh toán!';
                } else {
                    $userId = (int)current_user()['user_id'];
                    $res = $this->orderModel->createOrder($userId, $cart, [
                        'receiver_name'    => $receiverName,
                        'receiver_phone'   => $phoneClean,
                        'shipping_address' => $shippingAddress,
                        'payment_method'   => $paymentMethod,
                        'transaction_code' => $transactionCode,
                        'coupon_code'      => $couponCode,
                        'note'             => $note,
                    ]);

                    if ($res['ok']) {
                        $_SESSION['cart'] = [];
                        $successOrder = [
                            'order_id'         => $res['order_id'],
                            'subtotal'         => $res['subtotal'],
                            'coupon_code'      => $res['coupon_code'],
                            'discount_amount'  => $res['discount_amount'],
                            'total_amount'     => $res['total_amount'],
                            'status'           => $res['status'],
                            'receiver_name'    => $receiverName,
                            'receiver_phone'   => $phoneClean,
                            'shipping_address' => $shippingAddress,
                            'payment_method'   => $paymentMethod,
                            'transaction_code' => $transactionCode,
                        ];
                        $cart = [];
                    } else {
                        $errorMsg = $res['message'];
                    }
                }
            }
        }

        $pageTitle = 'Thanh toán đơn hàng - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/client/payment.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function myOrders(): void {
        require_login('Vui lòng đăng nhập để xem lịch sử đơn hàng.');
        $userId = (int)current_user()['user_id'];
        $orders = $this->orderModel->getOrdersByUserId($userId);
        $orderDetailsMap = $this->orderModel->getOrderDetailsMap($orders);

        $pageTitle = 'Đơn hàng của tôi - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/client/my_orders.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function cancelOrder(): void {
        require_login();
        require_post_csrf('index.php?action=my-orders');

        $orderId = (int)($_POST['order_id'] ?? 0);
        $userId  = (int)current_user()['user_id'];
        $res = $this->orderModel->cancelOrderByUser($orderId, $userId);
        set_flash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('index.php?action=my-orders');
    }

    public function trackOrder(): void {
        $rawCode  = trim($_GET['code'] ?? $_GET['id'] ?? '');
        $orderId  = (int)preg_replace('/[^0-9]/', '', $rawCode);
        $order    = null;
        $items    = [];
        $errorMsg = '';

        if ($rawCode !== '' && $orderId <= 0) {
            $errorMsg = 'Mã đơn hàng không hợp lệ. Vui lòng nhập mã như DH1 hoặc 1.';
        } elseif ($orderId > 0) {
            $found = $this->orderModel->getOrderById($orderId);
            if (!$found) {
                $errorMsg = "Không tìm thấy đơn hàng #DH{$orderId} trong hệ thống.";
            } elseif (!is_logged_in()) {
                $errorMsg = 'Vui lòng đăng nhập để tra cứu chi tiết đơn hàng của bạn.';
            } elseif (!is_warehouse_or_admin() && (int)current_user()['user_id'] !== (int)$found['user_id']) {
                $errorMsg = "Bạn không có quyền xem thông tin của đơn hàng #DH{$orderId}.";
            } else {
                $order = $found;
                $items = $this->orderModel->getOrderItems($orderId);
            }
        }

        $pageTitle = 'Theo dõi đơn hàng - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/client/track_order.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function invoice(): void {
        require_login('Vui lòng đăng nhập để xem hóa đơn.');
        $orderId = (int)($_GET['id'] ?? 0);
        $order = $orderId > 0 ? $this->orderModel->getOrderById($orderId) : null;

        if (!$order) {
            set_flash('error', 'Không tìm thấy đơn hàng cần in hóa đơn.');
            redirect('index.php?action=my-orders');
        }
        if (!is_warehouse_or_admin() && (int)current_user()['user_id'] !== (int)$order['user_id']) {
            set_flash('error', 'Bạn không có quyền xem hóa đơn này.');
            redirect('index.php?action=my-orders');
        }

        $items = $this->orderModel->getOrderItems($orderId);
        $pageTitle = "Hóa đơn #DH{$orderId} - Smart Bookstore";
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/client/invoice.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }
}
