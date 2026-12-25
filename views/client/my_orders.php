<?php
$orders          = $orders ?? [];
$orderDetailsMap = $orderDetailsMap ?? [];
?>

<div class="page-head">
    <h2 class="page-title">📦 Lịch Sử Đơn Hàng Của Tôi</h2>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="index.php?action=track-order" class="btn btn-primary btn-sm">🚚 Tra cứu mã vận đơn</a>
        <a href="index.php" class="btn btn-outline btn-sm">← Tiếp tục mua sách</a>
    </div>
</div>

<?php if (empty($orders)): ?>
    <div class="card">
        <div class="card-body text-center" style="padding: 50px 20px;">
            <h3>Bạn chưa có đơn hàng nào</h3>
            <p class="text-muted">Đặt mua ngay những cuốn sách yêu thích tại Smart Bookstore.</p>
            <a href="index.php" class="btn btn-teal">Khám phá sách ngay</a>
        </div>
    </div>
<?php else: ?>
    <div style="display: flex; flex-direction: column; gap: 18px;">
        <?php foreach ($orders as $ord):
            $oid = (int)$ord['order_id'];
            $status = (string)$ord['status'];
            $items = $orderDetailsMap[$oid] ?? [];
            $canCancel = in_array($status, ['Pending', 'Processing'], true);
        ?>
            <div class="card">
                <div class="card-header header-light">
                    <div>
                        <strong style="font-size: 15px;">Mã đơn: #DH<?= $oid ?></strong>
                        <span class="text-muted" style="font-size: 13px; margin-left: 10px;">Ngày đặt: <?= e($ord['order_date']) ?></span>
                        <span class="text-muted" style="font-size: 13px; margin-left: 10px;">• <?= e(payment_method_label($ord['payment_method'] ?? 'COD')) ?></span>
                    </div>
                    <span class="badge <?= e(status_badge_class($status)) ?>"><?= e(status_label($status)) ?></span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($it['title'] ?? ('Sách #' . $it['book_id'])) ?></strong>
                                        <div class="text-muted" style="font-size: 12px;"><?= e($it['author'] ?? '') ?></div>
                                    </td>
                                    <td class="text-center" style="width: 100px;">SL: <strong><?= (int)$it['quantity'] ?></strong></td>
                                    <td class="text-right" style="width: 130px;"><?= format_vnd($it['unit_price']) ?></td>
                                    <td class="text-right" style="width: 140px;"><strong><?= format_vnd($it['unit_price'] * $it['quantity']) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-body" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                        <a href="index.php?action=track-order&id=<?= $oid ?>" class="btn btn-primary btn-sm">🚚 Theo dõi hành trình</a>
                        <a href="index.php?action=invoice&id=<?= $oid ?>" class="btn btn-outline btn-sm">🖨️ In hóa đơn</a>
                        <?php if ($canCancel): ?>
                            <form action="index.php?action=cancel-order" method="POST" style="margin: 0;"
                                  onsubmit="return confirm('Bạn có chắc muốn hủy đơn #DH<?= $oid ?>? Số lượng sách sẽ được hoàn lại kho.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id" value="<?= $oid ?>">
                                <button type="submit" class="btn btn-danger btn-sm">✕ Hủy đơn hàng</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div style="font-size: 15px;">
                        Tổng thanh toán: <strong class="text-danger" style="font-size: 18px;"><?= format_vnd($ord['total_amount']) ?></strong>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
