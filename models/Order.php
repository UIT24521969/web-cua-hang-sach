<?php

class Order {
    private PDO $pdo;

    public const ALLOWED_STATUSES = ['Pending', 'Processing', 'Shipping', 'Completed', 'Cancelled'];

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Đánh giá mã giảm giá (Voucher) phía server.
     */
    public static function evaluateCoupon(string $rawCode, float $subtotal): array {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return ['valid' => true, 'code' => null, 'discount' => 0.0, 'label' => ''];
        }

        if ($code === 'UIT10') {
            $discount = min(50000.0, round($subtotal * 0.10));
            return ['valid' => true, 'code' => $code, 'discount' => $discount, 'label' => 'Giảm 10% (tối đa 50.000 đ)'];
        }
        if ($code === 'FREESHIP') {
            if ($subtotal < 150000) {
                return ['valid' => false, 'code' => null, 'discount' => 0.0, 'message' => 'Mã FREESHIP chỉ áp dụng cho đơn từ 150.000 đ!'];
            }
            return ['valid' => true, 'code' => $code, 'discount' => 25000.0, 'label' => 'Hỗ trợ phí giao hàng (-25.000 đ)'];
        }
        if ($code === 'BOOK50K') {
            if ($subtotal < 300000) {
                return ['valid' => false, 'code' => null, 'discount' => 0.0, 'message' => 'Mã BOOK50K chỉ áp dụng cho đơn từ 300.000 đ!'];
            }
            return ['valid' => true, 'code' => $code, 'discount' => 50000.0, 'label' => 'Giảm trực tiếp 50.000 đ'];
        }

        return ['valid' => false, 'code' => null, 'discount' => 0.0, 'message' => "Mã giảm giá \"{$code}\" không tồn tại hoặc đã hết hạn!"];
    }

    /**
     * Tạo đơn hàng mới trong 1 transaction duy nhất.
     */
    public function createOrder(int $userId, array $cartItems, array $shippingData): array {
        if (empty($cartItems)) {
            return ['ok' => false, 'message' => 'Giỏ hàng trống!'];
        }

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

            $couponCheck = self::evaluateCoupon((string)($shippingData['coupon_code'] ?? ''), $subtotal);
            if (!$couponCheck['valid']) {
                throw new Exception($couponCheck['message']);
            }
            $discountAmount = (float)$couponCheck['discount'];
            $totalAmount    = max(0.0, $subtotal - $discountAmount);

            $paymentMethod = ($shippingData['payment_method'] ?? 'COD') === 'BANKING' ? 'BANKING' : 'COD';
            $initialStatus = ($paymentMethod === 'BANKING') ? 'Processing' : 'Pending';

            $stmtOrder = $this->pdo->prepare(
                'INSERT INTO orders (user_id, receiver_name, receiver_phone, shipping_address, payment_method, transaction_code, note, coupon_code, discount_amount, total_amount, status)
                 VALUES (:user_id, :receiver_name, :receiver_phone, :shipping_address, :payment_method, :transaction_code, :note, :coupon_code, :discount_amount, :total_amount, :status)'
            );
            $stmtOrder->execute([
                'user_id'          => $userId,
                'receiver_name'    => trim($shippingData['receiver_name'] ?? ''),
                'receiver_phone'   => trim($shippingData['receiver_phone'] ?? ''),
                'shipping_address' => trim($shippingData['shipping_address'] ?? ''),
                'payment_method'   => $paymentMethod,
                'transaction_code' => $paymentMethod === 'BANKING' ? trim($shippingData['transaction_code'] ?? '') : null,
                'note'             => trim($shippingData['note'] ?? '') !== '' ? trim($shippingData['note']) : null,
                'coupon_code'      => $couponCheck['code'],
                'discount_amount'  => $discountAmount,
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
                'ok'              => true,
                'order_id'        => $orderId,
                'subtotal'        => $subtotal,
                'coupon_code'     => $couponCheck['code'],
                'discount_amount' => $discountAmount,
                'total_amount'    => $totalAmount,
                'status'          => $initialStatus,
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
                    o.shipping_address, o.payment_method, o.transaction_code, o.total_amount, o.status, o.order_date
             FROM orders o
             LEFT JOIN users u ON o.user_id = u.user_id
             WHERE 1=1{$dateSql}
             ORDER BY o.order_id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
