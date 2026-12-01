<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giỏ Hàng Của Bạn</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f7fa; padding: 20px; }
        .container { max-width: 900px; background: white; padding: 25px; margin: 0 auto; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border-bottom: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #2c3e50; color: white; }
        .total { text-align: right; font-size: 18px; font-weight: bold; margin-bottom: 20px; }
        .btn { padding: 10px 20px; background: #27ae60; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; }
        .btn-back { background: #7f8c8d; }
    </style>
</head>
<body>
    <div class="container">
        <h2>🛒 Giỏ Hàng Của Bạn</h2>
        <?php if (!empty($cart)): ?>
            <table>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Giá</th>
                    <th>Số lượng</th>
                    <th>Thành tiền</th>
                </tr>
                <?php 
                $total = 0;
                foreach ($cart as $id => $item): 
                    $subtotal = $item['price'] * $item['quantity'];
                    $total += $subtotal;
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['title']); ?></td>
                    <td><?php echo number_format($item['price']); ?> VNĐ</td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo number_format($subtotal); ?> VNĐ</td>
                </tr>
                <?php endforeach; ?>
            </table>
            <div class="total">Tổng cộng: <span style="color: #e74c3c;"><?php echo number_format($total); ?> VNĐ</span></div>
            <a href="index.php" class="btn btn-back">Tiếp tục mua hàng</a>
            <a href="index.php?action=checkout" class="btn">Tiến hành thanh toán</a>
        <?php else: ?>
            <p>Giỏ hàng của bạn đang trống.</p>
            <a href="index.php" class="btn btn-back">Quay lại trang chủ</a>
        <?php endif; ?>
    </div>
</body>
</html>

<div style="text-align: right; margin-top: 25px;">
    <a href="index.php" style="padding: 12px 20px; background: #64748b; color: #fff; text-decoration: none; border-radius: 8px; margin-right: 10px;">
        ← Tiếp tục chọn sách
    </a>
    <a href="index.php?action=payment" style="padding: 12px 28px; background: #0284c7; color: #fff; text-decoration: none; border-radius: 8px; font-weight: bold;">
        💳 Tiến hành Thanh toán →
    </a>
</div>

<!-- views/client/cart.php -->
<style>
    .cart-container {
        max-width: 1150px;
        margin: 40px auto;
        padding: 0 20px;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .cart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
    }
    .cart-title {
        color: #0f2b48;
        margin: 0;
        font-size: 24px;
        font-weight: 700;
        border-left: 5px solid #0284c7;
        padding-left: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .btn-clear-all {
        color: #dc2626;
        background: #fef2f2;
        border: 1px solid #fecaca;
        padding: 8px 16px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.2s;
    }
    .btn-clear-all:hover {
        background: #fee2e2;
        border-color: #f87171;
    }
    .cart-card {
        background: #ffffff;
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(15, 43, 72, 0.06);
        overflow: hidden;
        border: 1px solid #e2e8f0;
    }
    .cart-table {
        width: 100%;
        border-collapse: collapse;
    }
    .cart-table thead {
        background: #0f2b48;
        color: #ffffff;
    }
    .cart-table th {
        padding: 16px 20px;
        font-weight: 600;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .cart-table td {
        padding: 18px 20px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    .cart-table tr:last-child td {
        border-bottom: none;
    }
    .cart-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .book-title {
        font-weight: 700;
        color: #0f172a;
        font-size: 16px;
        margin-bottom: 4px;
    }
    .book-meta {
        font-size: 13px;
        color: #64748b;
    }
    .stock-badge {
        display: inline-block;
        background: #e0f2fe;
        color: #0369a1;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
        margin-left: 6px;
    }
    .qty-control {
        display: inline-flex;
        align-items: center;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        overflow: hidden;
        background: #fff;
    }
    .qty-btn {
        width: 32px;
        height: 34px;
        border: none;
        background: #f1f5f9;
        color: #0f2b48;
        font-weight: bold;
        font-size: 16px;
        cursor: pointer;
        transition: 0.2s;
    }
    .qty-btn:hover {
        background: #e2e8f0;
    }
    .qty-input {
        width: 48px;
        height: 34px;
        border: none;
        border-left: 1px solid #cbd5e1;
        border-right: 1px solid #cbd5e1;
        text-align: center;
        font-weight: 700;
        color: #0f172a;
        font-size: 14px;
    }
    .qty-input:focus {
        outline: none;
    }
    /* Ẩn mũi tên mặc định của input number */
    .qty-input::-webkit-outer-spin-button,
    .qty-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .btn-remove {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        background: #fee2e2;
        color: #dc2626;
        padding: 7px 14px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
        transition: 0.2s;
    }
    .btn-remove:hover {
        background: #fecaca;
    }
    .cart-footer {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        margin-top: 25px;
        gap: 20px;
    }
    .action-group {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
    }
    .btn-back {
        padding: 12px 22px;
        background: #64748b;
        color: #fff;
        text-decoration: none;
        border-radius: 10px;
        font-weight: 600;
        font-size: 14px;
        transition: 0.2s;
    }
    .btn-back:hover {
        background: #475569;
    }
    .btn-update {
        padding: 12px 22px;
        background: #0284c7;
        color: #fff;
        border: none;
        border-radius: 10px;
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
        transition: 0.2s;
    }
    .btn-update:hover {
        background: #0369a1;
    }
    .checkout-box {
        display: flex;
        align-items: center;
        gap: 25px;
        background: #ffffff;
        padding: 18px 28px;
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(15, 43, 72, 0.08);
        border: 1px solid #e2e8f0;
    }
    .total-label {
        color: #64748b;
        font-size: 13px;
        margin-bottom: 2px;
    }
    .total-price {
        font-size: 24px;
        font-weight: 800;
        color: #dc2626;
    }
    .btn-checkout {
        padding: 14px 30px;
        background: linear-gradient(135deg, #16a34a, #15803d);
        color: #fff;
        text-decoration: none;
        border-radius: 10px;
        font-size: 16px;
        font-weight: 700;
        box-shadow: 0 4px 12px rgba(22, 163, 74, 0.25);
        transition: 0.2s;
        white-space: nowrap;
    }
    .btn-checkout:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(22, 163, 74, 0.35);
    }
</style>

<div class="cart-container">
    <div class="cart-header">
        <h2 class="cart-title">🛒 Giỏ Hàng Của Bạn</h2>
        <?php if (!empty($_SESSION['cart'])): ?>
            <a href="index.php?action=remove-from-cart&clear=1"
               onclick="return confirm('Bạn có chắc muốn xóa toàn bộ sách trong giỏ hàng?');"
               class="btn-clear-all">
                🗑️ Xóa tất cả
            </a>
        <?php endif; ?>
    </div>

    <!-- THÔNG BÁO THAO TÁC -->
    <?php if (!empty($_SESSION['cart_msg'])): ?>
        <div style="background: #f0fdf4; border: 1px solid #86efac; color: #15803d; padding: 14px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: 500;">
            ✅ <?php echo htmlspecialchars($_SESSION['cart_msg']); unset($_SESSION['cart_msg']); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['cart_err'])): ?>
        <div style="background: #fef2f2; border: 1px solid #fca5a5; color: #b91c1c; padding: 14px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: 500;">
            ⚠️ <?php echo htmlspecialchars($_SESSION['cart_err']); unset($_SESSION['cart_err']); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($_SESSION['cart'])): ?>
        <div class="cart-card" style="padding: 60px 20px; text-align: center;">
            <div style="font-size: 56px; margin-bottom: 12px;">📚</div>
            <h3 style="color: #1e293b; margin: 0 0 8px 0;">Giỏ hàng của bạn đang trống</h3>
            <p style="color: #64748b; margin-bottom: 25px;">Hãy khám phá kho sách phong phú của SmartBookstore và chọn cho mình những cuốn sách hay nhé!</p>
            <a href="index.php" style="display: inline-block; background: #0284c7; color: #fff; padding: 12px 28px; text-decoration: none; border-radius: 10px; font-weight: 600;">
                ← Khám phá sách ngay
            </a>
        </div>
    <?php else: ?>
        <form action="index.php?action=update-cart" method="POST">
            <div class="cart-card">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th style="text-align: left; width: 42%;">Tên sách</th>
                            <th style="text-align: right; width: 15%;">Đơn giá</th>
                            <th style="text-align: center; width: 18%;">Số lượng</th>
                            <th style="text-align: right; width: 15%;">Thành tiền</th>
                            <th style="text-align: center; width: 10%;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $totalAmount = 0;
                        foreach ($_SESSION['cart'] as $bookId => $item):
                            $price = (float)($item['price'] ?? 0);
                            $qty   = (int)($item['quantity'] ?? 1);
                            $stock = (int)($item['stock'] ?? 99);
                            $subtotal = $price * $qty;
                            $totalAmount += $subtotal;
                        ?>
                            <tr>
                                <td>
                                    <div class="book-title"><?php echo htmlspecialchars($item['title'] ?? 'Sách'); ?></div>
                                    <div class="book-meta">
                                        Tác giả: <?php echo htmlspecialchars($item['author'] ?? 'Đang cập nhật'); ?>
                                        <span class="stock-badge">Còn <?php echo $stock; ?> cuốn</span>
                                    </div>
                                </td>
                                <td style="text-align: right; color: #334155; font-weight: 500; white-space: nowrap;">
                                    <?php echo number_format($price, 0, ',', '.'); ?> đ
                                </td>
                                <td style="text-align: center;">
                                    <div class="qty-control">
                                        <button type="button" class="qty-btn" onclick="changeQty(<?php echo $bookId; ?>, -1, <?php echo $stock; ?>)">−</button>
                                        <input type="number"
                                               id="qty-<?php echo $bookId; ?>"
                                               class="qty-input"
                                               name="quantities[<?php echo $bookId; ?>]"
                                               value="<?php echo $qty; ?>"
                                               min="1"
                                               max="<?php echo $stock; ?>">
                                        <button type="button" class="qty-btn" onclick="changeQty(<?php echo $bookId; ?>, 1, <?php echo $stock; ?>)">+</button>
                                    </div>
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #0f2b48; font-size: 16px; white-space: nowrap;">
                                    <?php echo number_format($subtotal, 0, ',', '.'); ?> đ
                                </td>
                                <td style="text-align: center;">
                                    <a href="index.php?action=remove-from-cart&id=<?php echo $bookId; ?>"
                                       onclick="return confirm('Xóa cuốn sách này khỏi giỏ hàng?');"
                                       class="btn-remove">
                                        ✖ Xóa
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="cart-footer">
                <div class="action-group">
                    <a href="index.php" class="btn-back">← Tiếp tục mua sách</a>
                    <button type="submit" class="btn-update">🔄 Cập nhật số lượng</button>
                </div>

                <div class="checkout-box">
                    <div>
                        <div class="total-label">Tổng thanh toán:</div>
                        <div class="total-price"><?php echo number_format($totalAmount, 0, ',', '.'); ?> VNĐ</div>
                    </div>
                    <a href="index.php?action=payment" class="btn-checkout">
                        💳 Tiến hành Thanh toán →
                    </a>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
function changeQty(bookId, delta, maxStock) {
    const input = document.getElementById('qty-' + bookId);
    if (!input) return;
    let current = parseInt(input.value) || 1;
    let next = current + delta;
    if (next < 1) next = 1;
    if (next > maxStock) next = maxStock;
    input.value = next;
}
</script>