<?php

class Order {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Tạo đơn hàng mới
    public function createOrder($user_id, $total_amount, $cart_items) {
        try {
            $this->pdo->beginTransaction();

            // 1. Chèn vào bảng orders
            $stmt = $this->pdo->prepare("INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'Pending')");
            $stmt->execute([$user_id, $total_amount]);
            $order_id = $this->pdo->lastInsertId();

            // 2. Chèn vào bảng order_details và trừ số lượng tồn kho
            $stmtDetail = $this->pdo->prepare("INSERT INTO order_details (order_id, book_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
            $stmtUpdateStock = $this->pdo->prepare("UPDATE books SET stock_qty = stock_qty - ? WHERE book_id = ?");

            foreach ($cart_items as $book_id => $item) {
                $stmtDetail->execute([$order_id, $book_id, $item['quantity'], $item['price']]);
                $stmtUpdateStock->execute([$item['quantity'], $book_id]);
            }

            $this->pdo->commit();
            return $order_id;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    // Lấy lịch sử đơn hàng của người dùng
    public function getOrdersByUserId($user_id) {
        $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    }
}
?>