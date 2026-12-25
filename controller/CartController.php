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

        if (isset($_SESSION['checkout_selected']) && is_array($_SESSION['checkout_selected'])) {
            $sel = array_map('intval', $_SESSION['checkout_selected']);
            if (!in_array($bookId, $sel, true)) {
                $sel[] = $bookId;
                $_SESSION['checkout_selected'] = $sel;
            }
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

    private function resolveSelectedIds(array $cart, ?array $overrideIds = null): array {
        $validIds = array_map('intval', array_keys($cart));
        if (empty($validIds)) {
            return [];
        }
        if ($overrideIds !== null) {
            $picked = array_unique(array_map('intval', $overrideIds));
            return array_values(array_intersect($validIds, $picked));
        }
        if (isset($_SESSION['checkout_selected']) && is_array($_SESSION['checkout_selected'])) {
            $saved = array_unique(array_map('intval', $_SESSION['checkout_selected']));
            return array_values(array_intersect($validIds, $saved));
        }
        return $validIds;
    }

    public function viewCart(): void {
        $cart = $this->syncCartWithDb();
        $selectedIds = $this->resolveSelectedIds($cart);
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
            if (isset($_POST['has_selection_form'])) {
                $postedIds = (isset($_POST['selected_ids']) && is_array($_POST['selected_ids']))
                    ? $_POST['selected_ids']
                    : [];
                $_SESSION['checkout_selected'] = $this->resolveSelectedIds($_SESSION['cart'] ?? [], $postedIds);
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
            unset($_SESSION['checkout_selected']);
            set_flash('success', 'Đã làm trống toàn bộ giỏ hàng!');
        } elseif ($bookId > 0 && isset($_SESSION['cart'][$bookId])) {
            $title = $_SESSION['cart'][$bookId]['title'];
            unset($_SESSION['cart'][$bookId]);
            if (isset($_SESSION['checkout_selected']) && is_array($_SESSION['checkout_selected'])) {
                $_SESSION['checkout_selected'] = array_values(array_diff(
                    array_map('intval', $_SESSION['checkout_selected']),
                    [$bookId]
                ));
            }
            set_flash('success', "Đã xóa \"{$title}\" khỏi giỏ hàng!");
        }
        redirect('index.php?action=cart');
    }

    public function payment(): void {
        // Xử lý khi người dùng nhấn "Tiến hành thanh toán" từ trang giỏ hàng (kèm checkbox & số lượng mới nhất)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['from_cart'])) {
            if (!verify_csrf()) {
                set_flash('error', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn (CSRF). Vui lòng thử lại.');
                redirect('index.php?action=cart');
            }

            if (!empty($_POST['quantities']) && is_array($_POST['quantities']) && !empty($_SESSION['cart'])) {
                foreach ($_POST['quantities'] as $bookId => $qty) {
                    $bookId = (int)$bookId;
                    $qty    = (int)$qty;
                    if (!isset($_SESSION['cart'][$bookId])) {
                        continue;
                    }
                    if ($qty > 0) {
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
            }

            $cartNow = $this->syncCartWithDb();
            $postedIds = (isset($_POST['selected_ids']) && is_array($_POST['selected_ids']))
                ? $_POST['selected_ids']
                : [];
            $selectedIds = $this->resolveSelectedIds($cartNow, $postedIds);
            $_SESSION['checkout_selected'] = $selectedIds;

            if (!empty($cartNow) && empty($selectedIds)) {
                set_flash('warning', 'Vui lòng chọn ít nhất một cuốn sách trong giỏ hàng để thanh toán!');
                redirect('index.php?action=cart');
            }

            require_login('Vui lòng đăng nhập trước khi tiến hành thanh toán đơn hàng.');
            redirect('index.php?action=payment');
        }

        require_login('Vui lòng đăng nhập trước khi tiến hành thanh toán đơn hàng.');
        $cart = $this->syncCartWithDb();
        $selectedIds = $this->resolveSelectedIds($cart);
        $errorMsg = '';
        $successOrder = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_confirm_payment'])) {
            $postedIds = (isset($_POST['selected_ids']) && is_array($_POST['selected_ids']))
                ? $_POST['selected_ids']
                : [];
            $selectedIds = $this->resolveSelectedIds($cart, $postedIds);
            $_SESSION['checkout_selected'] = $selectedIds;

            $selectedCart = [];
            foreach ($selectedIds as $sid) {
                if (isset($cart[$sid])) {
                    $selectedCart[$sid] = $cart[$sid];
                }
            }

            if (!verify_csrf()) {
                $errorMsg = 'Phiên thanh toán không hợp lệ (CSRF). Vui lòng thử lại.';
            } elseif (empty($cart)) {
                $errorMsg = 'Giỏ hàng trống hoặc sách đã hết hàng!';
            } elseif (empty($selectedCart)) {
                $errorMsg = 'Vui lòng chọn ít nhất một cuốn sách trong giỏ hàng để thanh toán!';
            } else {
                $receiverName    = trim($_POST['receiver_name'] ?? '');
                $receiverPhone   = trim($_POST['receiver_phone'] ?? '');
                $shippingAddress = trim($_POST['shipping_address'] ?? '');
                $allowedMethods  = ['COD', 'QR', 'VISA', 'MASTERCARD', 'MOMO', 'VNPAY', 'ZALOPAY'];
                $rawMethod       = strtoupper(trim((string)($_POST['payment_method'] ?? 'COD')));
                $paymentMethod   = in_array($rawMethod, $allowedMethods, true) ? $rawMethod : 'COD';
                $transactionCode = trim($_POST['transaction_code'] ?? '');
                $couponCode      = trim($_POST['coupon_code'] ?? '');
                $note            = trim($_POST['note'] ?? '');
                $rawShipMethod   = (string)($_POST['shipping_method'] ?? 'standard');
                $shippingMethod  = in_array($rawShipMethod, Order::ALLOWED_SHIPPING_METHODS, true)
                    ? $rawShipMethod
                    : 'standard';
                $rawShipZone     = (string)($_POST['shipping_zone'] ?? '');
                $shippingZone    = in_array($rawShipZone, Order::ALLOWED_SHIPPING_ZONES, true)
                    ? $rawShipZone
                    : '';

                $qrWalletMethods = ['QR', 'MOMO', 'VNPAY', 'ZALOPAY'];
                $cardMethods     = ['VISA', 'MASTERCARD'];

                $phoneClean = preg_replace('/\s+/', '', $receiverPhone);
                if ($receiverName === '' || $receiverPhone === '' || $shippingAddress === '') {
                    $errorMsg = 'Vui lòng nhập đầy đủ họ tên, số điện thoại và địa chỉ nhận hàng!';
                } elseif (!preg_match('/^[0-9]{9,11}$/', $phoneClean)) {
                    $errorMsg = 'Số điện thoại không hợp lệ (cần từ 9 đến 11 chữ số)!';
                } elseif (in_array($paymentMethod, $qrWalletMethods, true) && $transactionCode === '') {
                    $errorMsg = 'Vui lòng nhập mã giao dịch / mã tham chiếu để xác nhận thanh toán (' . payment_method_label($paymentMethod) . ')!';
                } elseif (in_array($paymentMethod, $cardMethods, true)) {
                    $cardHolder = trim($_POST['card_holder'] ?? '');
                    $cardNumber = preg_replace('/\D+/', '', (string)($_POST['card_number'] ?? ''));
                    $cardExpiry = trim($_POST['card_expiry'] ?? '');
                    $cardCvv    = trim($_POST['card_cvv'] ?? '');

                    if ($cardHolder === '') {
                        $errorMsg = 'Vui lòng nhập tên chủ thẻ in trên thẻ!';
                    } elseif (!preg_match('/^[0-9]{13,19}$/', $cardNumber)) {
                        $errorMsg = 'Số thẻ không hợp lệ (cần từ 13 đến 19 chữ số)!';
                    } elseif (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $cardExpiry, $expMatch)) {
                        $errorMsg = 'Ngày hết hạn không hợp lệ (định dạng MM/YY, ví dụ: 08/29)!';
                    } elseif ((int)($expMatch[2] . $expMatch[1]) < (int)date('ym')) {
                        $errorMsg = 'Thẻ đã hết hạn sử dụng. Vui lòng kiểm tra lại hoặc chọn phương thức khác!';
                    } elseif (!preg_match('/^[0-9]{3,4}$/', $cardCvv)) {
                        $errorMsg = 'Mã bảo mật CVV/CVC không hợp lệ (cần 3 hoặc 4 chữ số)!';
                    } else {
                        // Chỉ lưu 4 số cuối đã che, tuyệt đối không lưu số thẻ đầy đủ hoặc CVV.
                        $prefix = ($paymentMethod === 'VISA') ? 'VISA' : 'MC';
                        $transactionCode = $prefix . '-****-' . substr($cardNumber, -4);
                    }
                }

                if ($errorMsg === '') {
                    $userId = (int)current_user()['user_id'];
                    $res = $this->orderModel->createOrder($userId, $selectedCart, [
                        'receiver_name'    => $receiverName,
                        'receiver_phone'   => $phoneClean,
                        'shipping_address' => $shippingAddress,
                        'shipping_method'  => $shippingMethod,
                        'shipping_zone'    => $shippingZone !== '' ? $shippingZone : null,
                        'payment_method'   => $paymentMethod,
                        'transaction_code' => $transactionCode,
                        'coupon_code'      => $couponCode,
                        'note'             => $note,
                    ]);

                    if ($res['ok']) {
                        // Chỉ xóa những sách đã đặt mua, giữ lại các sách chưa chọn trong giỏ hàng
                        foreach (array_keys($selectedCart) as $purchasedId) {
                            unset($_SESSION['cart'][$purchasedId]);
                        }
                        unset($_SESSION['checkout_selected']);
                        $cart = $_SESSION['cart'] ?? [];
                        $selectedIds = $this->resolveSelectedIds($cart);

                        $successOrder = [
                            'order_id'             => $res['order_id'],
                            'subtotal'             => $res['subtotal'],
                            'shipping_method'      => $res['shipping_method'],
                            'shipping_zone'        => $res['shipping_zone'],
                            'shipping_fee'         => $res['shipping_fee'],
                            'shipping_discount'    => $res['shipping_discount'],
                            'coupon_code'          => $res['coupon_code'],
                            'discount_amount'      => $res['discount_amount'],
                            'total_amount'         => $res['total_amount'],
                            'status'               => $res['status'],
                            'receiver_name'        => $receiverName,
                            'receiver_phone'       => $phoneClean,
                            'shipping_address'     => $shippingAddress,
                            'payment_method'       => $paymentMethod,
                            'transaction_code'     => $transactionCode,
                            'remaining_cart_count' => cart_count(),
                        ];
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
