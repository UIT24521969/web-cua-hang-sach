<?php

class Order {
    private PDO $pdo;

    public const ALLOWED_STATUSES = ['Pending', 'Processing', 'Shipping', 'Completed', 'Cancelled'];
    public const ALLOWED_PAYMENT_METHODS = ['COD', 'QR', 'BANKING', 'VISA', 'MASTERCARD', 'MOMO', 'VNPAY', 'ZALOPAY'];
    public const ALLOWED_SHIPPING_METHODS = ['standard', 'express'];
    public const ALLOWED_SHIPPING_ZONES = ['inner_hcm', 'outer_hcm', 'province'];

    public const FREE_SHIP_THRESHOLD = 250000.0;
    public const ZONE_BASE_FEES = [
        'inner_hcm' => 15000.0,
        'outer_hcm' => 22000.0,
        'province'  => 30000.0,
    ];
    public const EXPRESS_SURCHARGE = [
        'inner_hcm' => 15000.0,
        'outer_hcm' => 20000.0,
        'province'  => 20000.0,
    ];
    public const FREE_QTY_LIMIT = 3;
    public const EXTRA_QTY_FEE  = 3000.0;
    public const MAX_EXTRA_FEE  = 30000.0;

    /**
     * Bỏ dấu tiếng Việt cơ bản để nhận diện khu vực giao hàng từ địa chỉ.
     */
    private static function normalizeAddress(string $text): string {
        $text = mb_strtolower($text, 'UTF-8');
        $map = [
            'à'=>'a','á'=>'a','ả'=>'a','ã'=>'a','ạ'=>'a',
            'ă'=>'a','ằ'=>'a','ắ'=>'a','ẳ'=>'a','ẵ'=>'a','ặ'=>'a',
            'â'=>'a','ầ'=>'a','ấ'=>'a','ẩ'=>'a','ẫ'=>'a','ậ'=>'a',
            'è'=>'e','é'=>'e','ẻ'=>'e','ẽ'=>'e','ẹ'=>'e',
            'ê'=>'e','ề'=>'e','ế'=>'e','ể'=>'e','ễ'=>'e','ệ'=>'e',
            'ì'=>'i','í'=>'i','ỉ'=>'i','ĩ'=>'i','ị'=>'i',
            'ò'=>'o','ó'=>'o','ỏ'=>'o','õ'=>'o','ọ'=>'o',
            'ô'=>'o','ồ'=>'o','ố'=>'o','ổ'=>'o','ỗ'=>'o','ộ'=>'o',
            'ơ'=>'o','ờ'=>'o','ớ'=>'o','ở'=>'o','ỡ'=>'o','ợ'=>'o',
            'ù'=>'u','ú'=>'u','ủ'=>'u','ũ'=>'u','ụ'=>'u',
            'ư'=>'u','ừ'=>'u','ứ'=>'u','ử'=>'u','ữ'=>'u','ự'=>'u',
            'ỳ'=>'y','ý'=>'y','ỷ'=>'y','ỹ'=>'y','ỵ'=>'y',
            'đ'=>'d',
        ];
        return strtr($text, $map);
    }

    /**
     * Tự động nhận diện vùng giao hàng từ chuỗi địa chỉ.
     */
    public static function detectShippingZone(string $address): string {
        $norm = self::normalizeAddress($address);
        if (trim($norm) === '') {
            return 'inner_hcm';
        }

        // Ngoại thành TP.HCM (kiểm tra trước để tránh bị bắt nhầm bởi từ khóa "tphcm")
        foreach (['binh chanh', 'cu chi', 'hoc mon', 'nha be', 'can gio'] as $kw) {
            if (strpos($norm, $kw) !== false) {
                return 'outer_hcm';
            }
        }

        // Nội thành TP.HCM
        $innerKws = [
            'tp.hcm', 'tphcm', 'tp hcm', 'ho chi minh', 'sai gon', 'saigon',
            'thu duc', 'binh thanh', 'phu nhuan', 'tan binh', 'tan phu', 'go vap', 'binh tan',
        ];
        foreach ($innerKws as $kw) {
            if (strpos($norm, $kw) !== false) {
                return 'inner_hcm';
            }
        }
        if (preg_match('/(?:^|[^\p{L}])(?:quan|q\.?)\s*(?:[1-9]|1[0-2])(?:$|[^\p{N}])/u', $norm)) {
            return 'inner_hcm';
        }

        return 'province';
    }

    /**
     * Thuật toán tính phí vận chuyển theo vùng, phương thức giao, số lượng sách và ngưỡng freeship.
     */
    public static function calculateShippingFee(
        float $subtotal,
        int $totalQty,
        string $address = '',
        string $shippingMethod = 'standard',
        ?string $zoneOverride = null
    ): array {
        if ($subtotal <= 0 || $totalQty <= 0) {
            return [
                'zone'             => 'inner_hcm',
                'zone_label'       => 'Nội thành TP.HCM',
                'method'           => 'standard',
                'base_fee'         => 0.0,
                'weight_surcharge' => 0.0,
                'express_fee'      => 0.0,
                'raw_fee'          => 0.0,
                'fee'              => 0.0,
                'is_free_shipping' => false,
                'amount_to_free'   => self::FREE_SHIP_THRESHOLD,
            ];
        }

        $method = in_array($shippingMethod, self::ALLOWED_SHIPPING_METHODS, true) ? $shippingMethod : 'standard';
        $zone = ($zoneOverride !== null && in_array($zoneOverride, self::ALLOWED_SHIPPING_ZONES, true))
            ? $zoneOverride
            : self::detectShippingZone($address);

        $zoneLabels = [
            'inner_hcm' => 'Nội thành TP.HCM',
            'outer_hcm' => 'Ngoại thành TP.HCM',
            'province'  => 'Tỉnh / TP khác',
        ];

        $baseFee = self::ZONE_BASE_FEES[$zone] ?? 30000.0;
        $extraQty = max(0, $totalQty - self::FREE_QTY_LIMIT);
        $weightSurcharge = min(self::MAX_EXTRA_FEE, $extraQty * self::EXTRA_QTY_FEE);
        $expressFee = ($method === 'express') ? (self::EXPRESS_SURCHARGE[$zone] ?? 20000.0) : 0.0;
        $rawFee = $baseFee + $weightSurcharge + $expressFee;

        $isFreeEligible = ($subtotal >= self::FREE_SHIP_THRESHOLD);
        if ($isFreeEligible) {
            // Đơn từ 250.000đ: miễn phí toàn bộ phí giao tiêu chuẩn & phụ phí cân nặng;
            // nếu chọn giao nhanh thì chỉ thu phần chênh lệch hỏa tốc.
            $finalFee = ($method === 'express') ? $expressFee : 0.0;
        } else {
            $finalFee = $rawFee;
        }

        return [
            'zone'             => $zone,
            'zone_label'       => $zoneLabels[$zone],
            'method'           => $method,
            'base_fee'         => $baseFee,
            'weight_surcharge' => $weightSurcharge,
            'express_fee'      => $expressFee,
            'raw_fee'          => $rawFee,
            'fee'              => $finalFee,
            'is_free_shipping' => ($finalFee <= 0.0),
            'amount_to_free'   => max(0.0, self::FREE_SHIP_THRESHOLD - $subtotal),
        ];
    }

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Đánh giá mã giảm giá (Voucher) phía server.
     * Trả về cả phần giảm tiền sách (book_discount) và giảm phí ship (shipping_discount).
     */
    public static function evaluateCoupon(string $rawCode, float $subtotal, float $shippingFee = 0.0): array {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return ['valid' => true, 'code' => null, 'discount' => 0.0, 'book_discount' => 0.0, 'shipping_discount' => 0.0, 'label' => ''];
        }

        if ($code === 'UIT10') {
            $discount = min(50000.0, round($subtotal * 0.10));
            return ['valid' => true, 'code' => $code, 'discount' => $discount, 'book_discount' => $discount, 'shipping_discount' => 0.0, 'label' => 'Giảm 10% (tối đa 50.000 đ)'];
        }
        if ($code === 'FREESHIP') {
            if ($subtotal < 150000) {
                return ['valid' => false, 'code' => null, 'discount' => 0.0, 'book_discount' => 0.0, 'shipping_discount' => 0.0, 'message' => 'Mã FREESHIP chỉ áp dụng cho đơn từ 150.000 đ!'];
            }
            if ($shippingFee <= 0) {
                return ['valid' => false, 'code' => null, 'discount' => 0.0, 'book_discount' => 0.0, 'shipping_discount' => 0.0, 'message' => 'Đơn hàng này đã được miễn phí giao hàng! Bạn có thể đổi sang mã UIT10 hoặc BOOK50K.'];
            }
            $shipDisc = min(25000.0, $shippingFee);
            return ['valid' => true, 'code' => $code, 'discount' => $shipDisc, 'book_discount' => 0.0, 'shipping_discount' => $shipDisc, 'label' => 'Hỗ trợ phí giao hàng (tối đa -25.000 đ)'];
        }
        if ($code === 'BOOK50K') {
            if ($subtotal < 300000) {
                return ['valid' => false, 'code' => null, 'discount' => 0.0, 'book_discount' => 0.0, 'shipping_discount' => 0.0, 'message' => 'Mã BOOK50K chỉ áp dụng cho đơn từ 300.000 đ!'];
            }
            return ['valid' => true, 'code' => $code, 'discount' => 50000.0, 'book_discount' => 50000.0, 'shipping_discount' => 0.0, 'label' => 'Giảm trực tiếp 50.000 đ'];
        }

        return ['valid' => false, 'code' => null, 'discount' => 0.0, 'book_discount' => 0.0, 'shipping_discount' => 0.0, 'message' => "Mã giảm giá \"{$code}\" không tồn tại hoặc đã hết hạn!"];
    }

    /**
     * Đảm bảo cột orders.payment_method, shipping_method và shipping_fee luôn sẵn sàng trên CSDL đã import trước đó.
     */
    private function ensureOrderSchema(): void {
        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM orders LIKE 'payment_method'");
            $col = $stmt ? $stmt->fetch() : null;
            $type = (string)($col['Type'] ?? '');
            foreach (['QR', 'VISA', 'MASTERCARD', 'MOMO', 'VNPAY', 'ZALOPAY'] as $m) {
                if (stripos($type, "'{$m}'") === false) {
                    $this->pdo->exec(
                        "ALTER TABLE orders MODIFY COLUMN payment_method ENUM('COD', 'QR', 'BANKING', 'VISA', 'MASTERCARD', 'MOMO', 'VNPAY', 'ZALOPAY') NOT NULL DEFAULT 'COD'"
                    );
                    break;
                }
            }

            $chkShipMethod = $this->pdo->query("SHOW COLUMNS FROM orders LIKE 'shipping_method'");
            if (!$chkShipMethod || !$chkShipMethod->fetch()) {
                $this->pdo->exec(
                    "ALTER TABLE orders ADD COLUMN shipping_method ENUM('standard', 'express') NOT NULL DEFAULT 'standard' AFTER discount_amount"
                );
            }

            $chkShipFee = $this->pdo->query("SHOW COLUMNS FROM orders LIKE 'shipping_fee'");
            if (!$chkShipFee || !$chkShipFee->fetch()) {
                $this->pdo->exec(
                    "ALTER TABLE orders ADD COLUMN shipping_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER shipping_method"
                );
            }
        } catch (Throwable $e) {
            // Bỏ qua nếu tài khoản DB không có quyền ALTER TABLE.
        }
    }

    /**
     * Tạo đơn hàng mới trong 1 transaction duy nhất.
     */
    public function createOrder(int $userId, array $cartItems, array $shippingData): array {
        if (empty($cartItems)) {
            return ['ok' => false, 'message' => 'Giỏ hàng trống!'];
        }

        // Cập nhật schema trước beginTransaction() vì DDL sẽ tự commit trong MySQL.
        $this->ensureOrderSchema();

        try {
            $this->pdo->beginTransaction();

            $stmtBook = $this->pdo->prepare("SELECT book_id, title, price, stock_qty FROM books WHERE book_id = :id AND status = 'active' FOR UPDATE");
            $stmtDeduct = $this->pdo->prepare('UPDATE books SET stock_qty = stock_qty - :qty WHERE book_id = :id AND stock_qty >= :qty_chk');

            $verifiedItems = [];
            $subtotal = 0.0;

            foreach ($cartItems as $bookId => $item) {
                $bookId = (int)$bookId;
                $qty = max(0, (int)($item['quantity'] ?? 0));
                if ($bookId <= 0 || $qty <= 0) {
                    continue;
                }

                $stmtBook->execute(['id' => $bookId]);
                $book = $stmtBook->fetch();
                if (!$book) {
                    throw new Exception("Sách #{$bookId} không tồn tại hoặc đã ngừng kinh doanh!");
                }
                if ((int)$book['stock_qty'] < $qty) {
                    throw new Exception("Sách \"{$book['title']}\" chỉ còn {$book['stock_qty']} cuốn trong kho, không đủ số lượng đặt ({$qty}).");
                }

                $unitPrice = (float)$book['price'];
                $subtotal += $unitPrice * $qty;
                $verifiedItems[] = [
                    'book_id'    => $bookId,
                    'quantity'   => $qty,
                    'unit_price' => $unitPrice,
                ];
            }

            if (empty($verifiedItems)) {
                throw new Exception('Không có sản phẩm hợp lệ trong giỏ hàng!');
            }

            $totalQty = 0;
            foreach ($verifiedItems as $it) {
                $totalQty += (int)$it['quantity'];
            }

            $shippingAddr   = trim($shippingData['shipping_address'] ?? '');
            $rawShipMethod  = (string)($shippingData['shipping_method'] ?? 'standard');
            $shippingMethod = in_array($rawShipMethod, self::ALLOWED_SHIPPING_METHODS, true)
                ? $rawShipMethod
                : 'standard';
            $zoneOverride   = !empty($shippingData['shipping_zone']) ? (string)$shippingData['shipping_zone'] : null;

            $shipCalc    = self::calculateShippingFee($subtotal, $totalQty, $shippingAddr, $shippingMethod, $zoneOverride);
            $shippingFee = (float)$shipCalc['fee'];

            $couponCheck = self::evaluateCoupon((string)($shippingData['coupon_code'] ?? ''), $subtotal, $shippingFee);
            if (!$couponCheck['valid']) {
                throw new Exception($couponCheck['message']);
            }
            $bookDiscount   = (float)$couponCheck['book_discount'];
            $shipDiscount   = (float)$couponCheck['shipping_discount'];
            $discountAmount = $bookDiscount + $shipDiscount;
            $totalAmount    = max(0.0, $subtotal - $bookDiscount) + max(0.0, $shippingFee - $shipDiscount);

            $rawMethod = strtoupper(trim((string)($shippingData['payment_method'] ?? 'COD')));
            $paymentMethod = in_array($rawMethod, self::ALLOWED_PAYMENT_METHODS, true) ? $rawMethod : 'COD';
            $initialStatus = ($paymentMethod === 'COD') ? 'Pending' : 'Processing';

            $stmtOrder = $this->pdo->prepare(
                'INSERT INTO orders (user_id, receiver_name, receiver_phone, shipping_address, payment_method, transaction_code, note, coupon_code, discount_amount, shipping_method, shipping_fee, total_amount, status)
                 VALUES (:user_id, :receiver_name, :receiver_phone, :shipping_address, :payment_method, :transaction_code, :note, :coupon_code, :discount_amount, :shipping_method, :shipping_fee, :total_amount, :status)'
            );
            $stmtOrder->execute([
                'user_id'          => $userId,
                'receiver_name'    => trim($shippingData['receiver_name'] ?? ''),
                'receiver_phone'   => trim($shippingData['receiver_phone'] ?? ''),
                'shipping_address' => $shippingAddr,
                'payment_method'   => $paymentMethod,
                'transaction_code' => $paymentMethod !== 'COD' ? trim($shippingData['transaction_code'] ?? '') : null,
                'note'             => trim($shippingData['note'] ?? '') !== '' ? trim($shippingData['note']) : null,
                'coupon_code'      => $couponCheck['code'],
                'discount_amount'  => $discountAmount,
                'shipping_method'  => $shippingMethod,
                'shipping_fee'     => $shippingFee,
                'total_amount'     => $totalAmount,
                'status'           => $initialStatus,
            ]);
            $orderId = (int)$this->pdo->lastInsertId();

            $stmtDetail = $this->pdo->prepare(
                'INSERT INTO order_details (order_id, book_id, quantity, unit_price)
                 VALUES (:order_id, :book_id, :quantity, :unit_price)'
            );

            foreach ($verifiedItems as $it) {
                $stmtDetail->execute([
                    'order_id'   => $orderId,
                    'book_id'    => $it['book_id'],
                    'quantity'   => $it['quantity'],
                    'unit_price' => $it['unit_price'],
                ]);
                $stmtDeduct->execute([
                    'qty'     => $it['quantity'],
                    'qty_chk' => $it['quantity'],
                    'id'      => $it['book_id'],
                ]);
                if ($stmtDeduct->rowCount() !== 1) {
                    throw new Exception('Số lượng tồn kho đã thay đổi. Vui lòng thử đặt lại.');
                }
            }

            $this->pdo->commit();
            return [
                'ok'                => true,
                'order_id'          => $orderId,
                'subtotal'          => $subtotal,
                'shipping_method'   => $shippingMethod,
                'shipping_zone'     => $shipCalc['zone_label'],
                'shipping_fee'      => $shippingFee,
                'shipping_discount' => $shipDiscount,
                'coupon_code'       => $couponCheck['code'],
                'discount_amount'   => $discountAmount,
                'total_amount'      => $totalAmount,
                'status'            => $initialStatus,
            ];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function getOrdersByUserId(int $userId): array {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE user_id = :uid ORDER BY order_id DESC');
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function getOrderDetailsMap(array $orders): array {
        $map = [];
        if (empty($orders)) {
            return $map;
        }
        $stmt = $this->pdo->prepare(
            'SELECT od.*, b.title, b.author, b.cover_image
             FROM order_details od
             LEFT JOIN books b ON od.book_id = b.book_id
             WHERE od.order_id = :oid'
        );
        foreach ($orders as $ord) {
            $oid = (int)$ord['order_id'];
            $stmt->execute(['oid' => $oid]);
            $map[$oid] = $stmt->fetchAll();
        }
        return $map;
    }

    public function getOrderById(int $orderId): ?array {
        $stmt = $this->pdo->prepare(
            'SELECT o.*, u.full_name, u.email, u.phone AS user_phone, u.address AS user_address
             FROM orders o
             LEFT JOIN users u ON o.user_id = u.user_id
             WHERE o.order_id = :oid
             LIMIT 1'
        );
        $stmt->execute(['oid' => $orderId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getOrderItems(int $orderId): array {
        $stmt = $this->pdo->prepare(
            'SELECT od.*, b.title, b.author, b.cover_image
             FROM order_details od
             LEFT JOIN books b ON od.book_id = b.book_id
             WHERE od.order_id = :oid'
        );
        $stmt->execute(['oid' => $orderId]);
        return $stmt->fetchAll();
    }

    public function cancelOrderByUser(int $orderId, int $userId): array {
        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE order_id = :oid AND user_id = :uid LIMIT 1 FOR UPDATE');
            $stmt->execute(['oid' => $orderId, 'uid' => $userId]);
            $order = $stmt->fetch();

            if (!$order) {
                throw new Exception('Không tìm thấy đơn hàng hợp lệ!');
            }
            if (!in_array($order['status'], ['Pending', 'Processing'], true)) {
                throw new Exception('Chỉ có thể hủy đơn hàng khi đang ở trạng thái Chờ xác nhận hoặc Đang đóng gói.');
            }

            $this->pdo->prepare("UPDATE orders SET status = 'Cancelled' WHERE order_id = :oid")
                ->execute(['oid' => $orderId]);
            $this->restoreStockForOrder($orderId);

            $this->pdo->commit();
            return ['ok' => true, 'message' => "Đã hủy đơn hàng #DH{$orderId} và hoàn trả tồn kho!"];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function getAllOrders(string $statusFilter = '', string $keyword = ''): array {
        $where = [];
        $params = [];

        if ($statusFilter !== '' && in_array($statusFilter, self::ALLOWED_STATUSES, true)) {
            $where[] = 'o.status = :st';
            $params['st'] = $statusFilter;
        }
        if ($keyword !== '') {
            $cleanId = (int)preg_replace('/[^0-9]/', '', $keyword);
            $kw = '%' . $keyword . '%';
            $where[] = '(u.full_name LIKE :kw1 OR u.email LIKE :kw2 OR o.receiver_name LIKE :kw3 OR o.receiver_phone LIKE :kw4 OR o.order_id = :oid)';
            $params['kw1'] = $kw;
            $params['kw2'] = $kw;
            $params['kw3'] = $kw;
            $params['kw4'] = $kw;
            $params['oid'] = $cleanId;
        }

        $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';
        $stmt = $this->pdo->prepare(
            "SELECT o.*, u.full_name, u.email, u.phone AS user_phone
             FROM orders o
             LEFT JOIN users u ON o.user_id = u.user_id
             {$whereSql}
             ORDER BY o.order_id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateOrderStatus(int $orderId, string $newStatus): array {
        if (!in_array($newStatus, self::ALLOWED_STATUSES, true)) {
            return ['ok' => false, 'message' => 'Trạng thái đơn hàng không hợp lệ!'];
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare('SELECT status FROM orders WHERE order_id = :oid LIMIT 1 FOR UPDATE');
            $stmt->execute(['oid' => $orderId]);
            $oldStatus = $stmt->fetchColumn();

            if ($oldStatus === false) {
                throw new Exception("Không tìm thấy đơn hàng #DH{$orderId}.");
            }
            if ($oldStatus === 'Cancelled' && $newStatus !== 'Cancelled') {
                throw new Exception("Đơn hàng #DH{$orderId} đã hủy và hoàn kho nên không thể mở lại.");
            }

            $this->pdo->prepare('UPDATE orders SET status = :st WHERE order_id = :oid')
                ->execute(['st' => $newStatus, 'oid' => $orderId]);

            if ($oldStatus !== 'Cancelled' && $newStatus === 'Cancelled') {
                $this->restoreStockForOrder($orderId);
            }

            $this->pdo->commit();
            return ['ok' => true, 'message' => "Đã cập nhật đơn hàng #DH{$orderId} sang trạng thái \"" . status_label($newStatus) . "\"!"];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function deleteOrder(int $orderId): array {
        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare('SELECT status FROM orders WHERE order_id = :oid LIMIT 1 FOR UPDATE');
            $stmt->execute(['oid' => $orderId]);
            $status = $stmt->fetchColumn();

            if ($status === false) {
                throw new Exception("Không tìm thấy đơn hàng #DH{$orderId}.");
            }
            if ($status !== 'Cancelled') {
                $this->restoreStockForOrder($orderId);
            }

            $this->pdo->prepare('DELETE FROM order_details WHERE order_id = :oid')->execute(['oid' => $orderId]);
            $this->pdo->prepare('DELETE FROM orders WHERE order_id = :oid')->execute(['oid' => $orderId]);

            $this->pdo->commit();
            return ['ok' => true, 'message' => "Đã xóa vĩnh viễn đơn hàng #DH{$orderId}!"];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private function restoreStockForOrder(int $orderId): void {
        $stmtItems = $this->pdo->prepare('SELECT book_id, quantity FROM order_details WHERE order_id = :oid');
        $stmtItems->execute(['oid' => $orderId]);
        $stmtRestore = $this->pdo->prepare('UPDATE books SET stock_qty = stock_qty + :qty WHERE book_id = :bid');
        foreach ($stmtItems->fetchAll() as $it) {
            $stmtRestore->execute(['qty' => (int)$it['quantity'], 'bid' => (int)$it['book_id']]);
        }
    }

    public function getUserOrderSummary(int $userId): array {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS total_orders,
                    COALESCE(SUM(CASE WHEN status != 'Cancelled' THEN total_amount ELSE 0 END), 0) AS total_spent,
                    COALESCE(SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END), 0) AS completed_orders
             FROM orders
             WHERE user_id = :uid"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetch() ?: ['total_orders' => 0, 'total_spent' => 0, 'completed_orders' => 0];
    }

    public function resetDemoOrders(): void {
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $this->pdo->exec('TRUNCATE TABLE order_details');
        $this->pdo->exec('TRUNCATE TABLE orders');
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        $this->pdo->exec('UPDATE books SET stock_qty = 20');
    }

    /* ==================== DASHBOARD & REPORTS ==================== */

    public function getDashboardKpis(): array {
        $totalBooks   = (int)$this->pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
        $totalStock   = (int)$this->pdo->query('SELECT COALESCE(SUM(stock_qty), 0) FROM books')->fetchColumn();
        $totalOrders  = (int)$this->pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Completed'")->fetchColumn();
        $pendingOrders = (int)$this->pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('Pending', 'Processing')")->fetchColumn();
        $totalRevenue = (float)$this->pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'Completed'")->fetchColumn();
        $totalImport  = (float)$this->pdo->query('SELECT COALESCE(SUM(total_cost), 0) FROM import_receipts')->fetchColumn();
        $totalUsers   = (int)$this->pdo->query('SELECT COUNT(*) FROM users WHERE role_id = 3')->fetchColumn();

        return [
            'total_books'    => $totalBooks,
            'total_stock'    => $totalStock,
            'total_orders'   => $totalOrders,
            'pending_orders' => $pendingOrders,
            'total_revenue'  => $totalRevenue,
            'total_import'   => $totalImport,
            'total_users'    => $totalUsers,
        ];
    }

    public function getLowStockBooks(int $threshold = 5): array {
        $stmt = $this->pdo->prepare(
            'SELECT book_id, title, author, price, stock_qty
             FROM books
             WHERE stock_qty <= :th
             ORDER BY stock_qty ASC, book_id DESC'
        );
        $stmt->execute(['th' => $threshold]);
        return $stmt->fetchAll();
    }

    private function buildDateFilter(string $col, ?string $fromDate, ?string $toDate, array &$params): string {
        $clauses = [];
        if ($fromDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $clauses[] = "{$col} >= :from_dt";
            $params['from_dt'] = $fromDate . ' 00:00:00';
        }
        if ($toDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $clauses[] = "{$col} <= :to_dt";
            $params['to_dt'] = $toDate . ' 23:59:59';
        }
        return $clauses ? (' AND ' . implode(' AND ', $clauses)) : '';
    }

    public function getTopSellingBooks(int $limit = 5, ?string $fromDate = null, ?string $toDate = null): array {
        $params = [];
        $dateSql = $this->buildDateFilter('o.order_date', $fromDate, $toDate, $params);
        $stmt = $this->pdo->prepare(
            "SELECT b.book_id, b.title, b.price, b.stock_qty, c.category_name,
                    COALESCE(SUM(od.quantity), 0) AS total_sold,
                    COALESCE(SUM(od.quantity * od.unit_price), 0) AS total_revenue
             FROM books b
             LEFT JOIN categories c ON b.category_id = c.category_id
             LEFT JOIN order_details od ON b.book_id = od.book_id
             LEFT JOIN orders o ON od.order_id = o.order_id AND o.status != 'Cancelled'{$dateSql}
             GROUP BY b.book_id, b.title, b.price, b.stock_qty, c.category_name
             ORDER BY total_sold DESC, total_revenue DESC
             LIMIT :lim"
        );
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getRevenueByPeriod(?string $fromDate = null, ?string $toDate = null): array {
        $groupByDay = false;
        if ($fromDate && $toDate) {
            $diffDays = (strtotime($toDate) - strtotime($fromDate)) / 86400;
            $groupByDay = ($diffDays >= 0 && $diffDays <= 31);
        }
        $fmt = $groupByDay ? '%Y-%m-%d' : '%Y-%m';
        $params = [];
        $dateSql = $this->buildDateFilter('order_date', $fromDate, $toDate, $params);

        $stmt = $this->pdo->prepare(
            "SELECT DATE_FORMAT(order_date, '{$fmt}') AS period,
                    COUNT(*) AS order_count,
                    COALESCE(SUM(total_amount), 0) AS revenue
             FROM orders
             WHERE status != 'Cancelled'{$dateSql}
             GROUP BY period
             ORDER BY period ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getRevenueByCategory(?string $fromDate = null, ?string $toDate = null): array {
        $params = [];
        $dateSql = $this->buildDateFilter('o.order_date', $fromDate, $toDate, $params);

        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(c.category_name, 'Chưa phân loại') AS category_name,
                    COALESCE(SUM(od.quantity), 0) AS qty_sold,
                    COALESCE(SUM(od.quantity * od.unit_price), 0) AS revenue
             FROM order_details od
             JOIN orders o ON od.order_id = o.order_id
             JOIN books b ON od.book_id = b.book_id
             LEFT JOIN categories c ON b.category_id = c.category_id
             WHERE o.status != 'Cancelled'{$dateSql}
             GROUP BY c.category_id, c.category_name
             ORDER BY revenue DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getOrderStatusDistribution(?string $fromDate = null, ?string $toDate = null): array {
        $params = [];
        $dateSql = $this->buildDateFilter('order_date', $fromDate, $toDate, $params);
        $stmt = $this->pdo->prepare(
            "SELECT status, COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS total
             FROM orders
             WHERE 1=1{$dateSql}
             GROUP BY status"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getTopCustomers(int $limit = 5, ?string $fromDate = null, ?string $toDate = null): array {
        $params = [];
        $dateSql = $this->buildDateFilter('o.order_date', $fromDate, $toDate, $params);
        $stmt = $this->pdo->prepare(
            "SELECT u.user_id, u.full_name, u.email,
                    COUNT(o.order_id) AS order_count,
                    COALESCE(SUM(o.total_amount), 0) AS total_spent
             FROM orders o
             JOIN users u ON o.user_id = u.user_id
             WHERE o.status != 'Cancelled'{$dateSql}
             GROUP BY u.user_id, u.full_name, u.email
             ORDER BY total_spent DESC
             LIMIT :lim"
        );
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getProfitSummary(?string $fromDate = null, ?string $toDate = null): array {
        $p1 = [];
        $d1 = $this->buildDateFilter('order_date', $fromDate, $toDate, $p1);
        $stRev = $this->pdo->prepare(
            "SELECT COUNT(*) AS completed_orders,
                    COALESCE(SUM(total_amount), 0) AS completed_revenue
             FROM orders
             WHERE status = 'Completed'{$d1}"
        );
        $stRev->execute($p1);
        $revRow = $stRev->fetch() ?: ['completed_orders' => 0, 'completed_revenue' => 0];

        $p2 = [];
        $d2 = $this->buildDateFilter('order_date', $fromDate, $toDate, $p2);
        $stAll = $this->pdo->prepare(
            "SELECT COUNT(*) AS total_orders,
                    COALESCE(SUM(CASE WHEN status != 'Cancelled' THEN total_amount ELSE 0 END), 0) AS gross_revenue,
                    COALESCE(SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_orders
             FROM orders
             WHERE 1=1{$d2}"
        );
        $stAll->execute($p2);
        $allRow = $stAll->fetch() ?: ['total_orders' => 0, 'gross_revenue' => 0, 'cancelled_orders' => 0];

        $p3 = [];
        $d3 = $this->buildDateFilter('import_date', $fromDate, $toDate, $p3);
        $stImp = $this->pdo->prepare(
            "SELECT COUNT(*) AS import_count, COALESCE(SUM(total_cost), 0) AS import_cost
             FROM import_receipts
             WHERE 1=1{$d3}"
        );
        $stImp->execute($p3);
        $impRow = $stImp->fetch() ?: ['import_count' => 0, 'import_cost' => 0];

        $completedRev = (float)$revRow['completed_revenue'];
        $importCost   = (float)$impRow['import_cost'];

        return [
            'total_orders'      => (int)$allRow['total_orders'],
            'completed_orders'  => (int)$revRow['completed_orders'],
            'cancelled_orders'  => (int)$allRow['cancelled_orders'],
            'gross_revenue'     => (float)$allRow['gross_revenue'],
            'completed_revenue' => $completedRev,
            'import_count'      => (int)$impRow['import_count'],
            'import_cost'       => $importCost,
            'cash_flow'         => $completedRev - $importCost,
            'avg_order_value'   => (int)$revRow['completed_orders'] > 0 ? ($completedRev / (int)$revRow['completed_orders']) : 0,
        ];
    }

    public function getOrdersForExport(?string $fromDate = null, ?string $toDate = null): array {
        $params = [];
        $dateSql = $this->buildDateFilter('o.order_date', $fromDate, $toDate, $params);
        $stmt = $this->pdo->prepare(
            "SELECT o.order_id, o.user_id, u.full_name, u.email, o.receiver_name, o.receiver_phone,
                    o.shipping_address, o.payment_method, o.transaction_code, o.shipping_method, o.shipping_fee, o.total_amount, o.status, o.order_date
             FROM orders o
             LEFT JOIN users u ON o.user_id = u.user_id
             WHERE 1=1{$dateSql}
             ORDER BY o.order_id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
