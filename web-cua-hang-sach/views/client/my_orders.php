<style>
    .orders-wrapper {
        max-width: 1100px;
        margin: 40px auto;
        padding: 0 20px;
        font-family: Arial, sans-serif;
    }
    .orders-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-left: 4px solid #0f766e;
        padding-left: 14px;
        margin-bottom: 24px;
    }
    .orders-header h2 {
        margin: 0;
        color: #0f172a;
        font-size: 22px;
    }
    .alert-ok {
        background: #ecfdf5;
        color: #059669;
        border: 1px solid #a7f3d0;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
    }
    .alert-bad {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
    }
    .order-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        margin-bottom: 20px;
        box-shadow: 0 3px 12px rgba(0, 0, 0, 0.04);
        overflow: hidden;
    }
    .order-card-top {
        background: #f8fafc;
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
    }
    .order-id-tag {
        font-weight: bold;
        color: #0f172a;
        font-size: 15px;
    }
    .order-date {
        color: #64748b;
        font-size: 13px;
        margin-left: 10px;
    }
    .badge-status {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
        text-transform: uppercase;
    }
    .status-completed { background: #dcfce7; color: #15803d; }
    .status-pending { background: #fef9c3; color: #a16207; }
    .status-processing, .status-shipping { background: #e0f2fe; color: #0369a1; }
    .status-cancelled { background: #fee2e2; color: #b91c1c; }

    .order-items-table {
        width: 100%;
        border-collapse: collapse;
    }
    .order-items-table td {
        padding: 12px 20px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 14px;
        color: #334155;
    }
    .order-card-bottom {
        padding: 14px 20px;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        background: #ffffff;
    }
    .order-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }
    .btn-track-order {
        background: #0284c7;
        color: #ffffff;
        padding: 7px 14px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 13px;
        font-weight: bold;
        transition: background 0.2s;
    }
    .btn-track-order:hover {
        background: #0369a1;
    }
    .btn-cancel-order {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
        padding: 6px 14px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 13px;
        font-weight: bold;
    }
    .btn-cancel-order:hover {
        background: #fee2e2;
    }
</style>

<div class="orders-wrapper">
    <div class="orders-header">
        <h2>📦 Lịch Sử Đơn Hàng Của Tôi</h2>
        <div style="display: flex; gap: 14px; align-items: center;">
            <a href="index.php?action=track-order" style="color: #0284c7; text-decoration: none; font-weight: bold; font-size: 14px;">🔍 Tra cứu mã vận đơn</a>
            <a href="index.php" style="color: #0f766e; text-decoration: none; font-weight: bold; font-size: 14px;">← Tiếp tục mua sách</a>
        </div>
    </div>

    <?php if (!empty($_SESSION['order_msg'])): ?>
        <div class="alert-ok">✅ <?= htmlspecialchars($_SESSION['order_msg']) ?></div>
        <?php unset($_SESSION['order_msg']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['order_err'])): ?>
        <div class="alert-bad">⚠️ <?= htmlspecialchars($_SESSION['order_err']) ?></div>
        <?php unset($_SESSION['order_err']); ?>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div style="background: #fff; padding: 50px; text-align: center; border-radius: 12px; border: 1px solid #e2e8f0;">
            <p style="color: #64748b; font-size: 16px; margin-bottom: 18px;">Bạn chưa có đơn hàng nào trên hệ thống.</p>
            <a href="index.php" style="background: #0f766e; color: #fff; padding: 11px 22px; border-radius: 8px; text-decoration: none; font-weight: bold;">Khám phá sách ngay</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <?php
                $oid = (int)$order['order_id'];
                $statusRaw = $order['status'] ?? 'Pending';
                $statusLower = strtolower($statusRaw);
                $statusClass = 'status-' . $statusLower;
                $items = $orderDetailsMap[$oid] ?? [];
            ?>
            <div class="order-card">
                <div class="order-card-top">
                    <div>
                        <span class="order-id-tag">Mã đơn: #DH<?= $oid ?></span>
                        <span class="order-date">Ngày đặt: <?= htmlspecialchars($order['order_date'] ?? '') ?></span>
                    </div>
                    <span class="badge-status <?= htmlspecialchars($statusClass) ?>">
                        <?= htmlspecialchars($statusRaw) ?>
                    </span>
                </div>

                <table class="order-items-table">
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td style="font-weight: bold; color: #0f172a;">
                                    <?= htmlspecialchars($item['title'] ?? ('Sách #' . $item['book_id'])) ?>
                                    <div style="font-weight: normal; font-size: 12px; color: #64748b;">
                                        Tác giả: <?= htmlspecialchars($item['author'] ?? 'Đang cập nhật') ?>
                                    </div>
                                </td>
                                <td style="text-align: center;">SL: <strong><?= (int)$item['quantity'] ?></strong></td>
                                <td style="text-align: right;">Đơn giá: <?= number_format($item['unit_price'], 0, ',', '.') ?> đ</td>
                                <td style="text-align: right; font-weight: bold;">
                                    <?= number_format($item['unit_price'] * $item['quantity'], 0, ',', '.') ?> đ
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="order-card-bottom">
                    <div class="order-actions">
                        <a href="index.php?action=track-order&id=<?= $oid ?>" class="btn-track-order">
                            🚚 Theo dõi hành trình
                        </a>

                        <?php if (in_array($statusLower, ['pending', 'processing'], true)): ?>
                            <a href="index.php?action=cancel-order&id=<?= $oid ?>" class="btn-cancel-order"
                               onclick="return confirm('Bạn có chắc muốn hủy đơn hàng #DH<?= $oid ?>? Số lượng sách sẽ được hoàn lại kho.');">
                                ✕ Hủy đơn hàng
                            </a>
                        <?php elseif ($statusLower === 'cancelled'): ?>
                            <span style="font-size: 12.5px; color: #94a3b8;">Đơn hàng này đã bị hủy</span>
                        <?php endif; ?>
                    </div>

                    <div style="font-size: 15px; color: #0f172a;">
                        Tổng thanh toán: <strong style="color: #dc2626; font-size: 18px;"><?= number_format($order['total_amount'], 0, ',', '.') ?> VNĐ</strong>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>