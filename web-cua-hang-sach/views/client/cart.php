<style>
    .cart-wrapper {
        max-width: 1100px;
        margin: 40px auto;
        padding: 0 20px;
        font-family: Arial, sans-serif;
    }
    .cart-header-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-left: 4px solid #0284c7;
        padding-left: 14px;
        margin-bottom: 20px;
    }
    .cart-header-bar h2 {
        margin: 0;
        color: #0f172a;
        font-size: 22px;
    }
    .btn-clear-all {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
        padding: 8px 14px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 13px;
        font-weight: bold;
    }
    .btn-clear-all:hover {
        background: #fee2e2;
    }
    .alert-msg {
        background: #ecfdf5;
        color: #059669;
        border: 1px solid #a7f3d0;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
    }
    .alert-err {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
    }
    .cart-table-box {
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
        overflow: hidden;
        border: 1px solid #e2e8f0;
    }
    .cart-table {
        width: 100%;
        border-collapse: collapse;
    }
    .cart-table th {
        background: #1e293b;
        color: #ffffff;
        text-align: left;
        padding: 14px 18px;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .cart-table td {
        padding: 16px 18px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #1e293b;
    }
    .book-title {
        font-weight: bold;
        font-size: 15px;
        color: #0f172a;
        margin-bottom: 4px;
    }
    .book-meta {
        font-size: 12.5px;
        color: #64748b;
    }
    .stock-badge {
        display: inline-block;
        background: #e0f2fe;
        color: #0284c7;
        padding: 2px 8px;
        border-radius: 10px;
        font-size: 11.5px;
        font-weight: bold;
        margin-left: 6px;
    }
    .qty-control {
        display: inline-flex;
        align-items: center;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        overflow: hidden;
    }
    .qty-btn {
        background: #f8fafc;
        border: none;
        width: 30px;
        height: 32px;
        cursor: pointer;
        font-weight: bold;
        color: #334155;
    }
    .qty-btn:hover {
        background: #e2e8f0;
    }
    .qty-input {
        width: 44px;
        height: 32px;
        text-align: center;
        border: none;
        border-left: 1px solid #cbd5e1;
        border-right: 1px solid #cbd5e1;
        font-weight: bold;
        font-size: 14px;
    }
    .btn-del-item {
        background: #fee2e2;
        color: #dc2626;
        padding: 6px 12px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 12.5px;
        font-weight: bold;
    }
    .btn-del-item:hover {
        background: #fecaca;
    }
    .cart-bottom-bar {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        margin-top: 24px;
        gap: 16px;
    }
    .btn-continue {
        background: #64748b;
        color: #ffffff;
        padding: 12px 20px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: bold;
        font-size: 14px;
    }
    .btn-update-cart {
        background: #0284c7;
        color: #ffffff;
        padding: 12px 20px;
        border: none;
        border-radius: 8px;
        font-weight: bold;
        font-size: 14px;
        cursor: pointer;
    }
    .checkout-summary-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 20px;
        display: flex;
        align-items: center;
        gap: 20px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
    }
    .total-price {
        font-size: 20px;
        font-weight: bold;
        color: #dc2626;
    }
    .btn-checkout {
        background: #16a34a;
        color: #ffffff;
        padding: 12px 24px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: bold;
        font-size: 14.5px;
    }
    .btn-checkout:hover {
        background: #15803d;
    }
</style>

<div class="cart-wrapper">
    <div class="cart-header-bar">
        <h2>🛒 Giỏ Hàng Của Bạn</h2>
        <?php if (!empty($cart)): ?>
            <a href="index.php?action=remove-from-cart&clear=1" class="btn-clear-all"
               onclick="return confirm('Bạn có chắc muốn xóa toàn bộ giỏ hàng?');">
                🗑️ Xóa tất cả
            </a>
        <?php endif; ?>
    </div>

    <?php if (!empty($_SESSION['cart_msg'])): ?>
        <div class="alert-msg">✅ <?= htmlspecialchars($_SESSION['cart_msg']) ?></div>
        <?php unset($_SESSION['cart_msg']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['cart_err'])): ?>
        <div class="alert-err">⚠️ <?= htmlspecialchars($_SESSION['cart_err']) ?></div>
        <?php unset($_SESSION['cart_err']); ?>
    <?php endif; ?>

    <?php if (empty($cart)): ?>
        <div style="background: #fff; padding: 50px; text-align: center; border-radius: 12px; border: 1px solid #e2e8f0;">
            <p style="font-size: 16px; color: #64748b; margin-bottom: 20px;">Giỏ hàng của bạn hiện đang trống.</p>
            <a href="index.php" class="btn-update-cart" style="text-decoration: none;">← Quay lại chọn sách</a>
        </div>
    <?php else: ?>
        <form action="index.php?action=update-cart" method="POST">
            <div class="cart-table-box">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Tên sách</th>
                            <th>Đơn giá</th>
                            <th style="text-align: center;">Số lượng</th>
                            <th>Thành tiền</th>
                            <th style="text-align: center;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $total = 0; ?>
                        <?php foreach ($cart as $id => $item): ?>
                            <?php
                                $subtotal = $item['price'] * $item['quantity'];
                                $total += $subtotal;
                                $maxStock = $item['stock'] ?? 99;
                            ?>
                            <tr>
                                <td>
                                    <div class="book-title"><?= htmlspecialchars($item['title']) ?></div>
                                    <div class="book-meta">
                                        Tác giả: <?= htmlspecialchars($item['author'] ?? 'Đang cập nhật') ?>
                                        <span class="stock-badge">Còn <?= (int)$maxStock ?> cuốn</span>
                                    </div>
                                </td>
                                <td><?= number_format($item['price'], 0, ',', '.') ?> đ</td>
                                <td style="text-align: center;">
                                    <div class="qty-control">
                                        <button type="button" class="qty-btn" onclick="changeQty(<?= (int)$id ?>, -1, <?= (int)$maxStock ?>)">-</button>
                                        <input type="number" id="qty_<?= (int)$id ?>" name="quantities[<?= (int)$id ?>]"
                                               value="<?= (int)$item['quantity'] ?>" min="1" max="<?= (int)$maxStock ?>" class="qty-input">
                                        <button type="button" class="qty-btn" onclick="changeQty(<?= (int)$id ?>, 1, <?= (int)$maxStock ?>)">+</button>
                                    </div>
                                </td>
                                <td style="font-weight: bold;"><?= number_format($subtotal, 0, ',', '.') ?> đ</td>
                                <td style="text-align: center;">
                                    <a href="index.php?action=remove-from-cart&id=<?= (int)$id ?>" class="btn-del-item">✕ Xóa</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="cart-bottom-bar">
                <div style="display: flex; gap: 12px;">
                    <a href="index.php" class="btn-continue">← Tiếp tục mua sách</a>
                    <button type="submit" class="btn-update-cart">🔄 Cập nhật số lượng</button>
                </div>

                <div class="checkout-summary-card">
                    <div>
                        <div style="font-size: 12px; color: #64748b;">Tổng thanh toán:</div>
                        <div class="total-price"><?= number_format($total, 0, ',', '.') ?> VNĐ</div>
                    </div>
                    <a href="index.php?action=payment" class="btn-checkout">💳 Tiến hành Thanh toán →</a>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
    function changeQty(id, delta, max) {
        const input = document.getElementById('qty_' + id);
        let val = parseInt(input.value) || 1;
        val += delta;
        if (val < 1) val = 1;
        if (val > max) val = max;
        input.value = val;
    }
</script>