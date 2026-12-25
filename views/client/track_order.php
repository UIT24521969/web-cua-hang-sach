<?php
$order      = $order ?? null;
$items      = $items ?? [];
$errorMsg   = $errorMsg ?? '';
$searchCode = trim($_GET['code'] ?? $_GET['id'] ?? '');

$steps = [
    'Pending'    => ['step' => 1, 'label' => 'Chờ xác nhận',    'icon' => '📝', 'desc' => 'Đơn hàng đã được tiếp nhận và đang chờ cửa hàng xác nhận.'],
    'Processing' => ['step' => 2, 'label' => 'Đang đóng gói',   'icon' => '📦', 'desc' => 'Nhân viên kho đang kiểm tra và đóng gói sách cẩn thận.'],
    'Shipping'   => ['step' => 3, 'label' => 'Đang giao hàng',  'icon' => '🚚', 'desc' => 'Đơn vị vận chuyển đang trên đường giao sách đến bạn.'],
    'Completed'  => ['step' => 4, 'label' => 'Giao thành công', 'icon' => '✅', 'desc' => 'Đơn hàng đã hoàn tất. Cảm ơn bạn đã ủng hộ Smart Bookstore!'],
];

$status      = $order['status'] ?? 'Pending';
$isCancelled = ($status === 'Cancelled');
$currentStep = $steps[$status]['step'] ?? 1;
?>

<div class="page-head">
    <h2 class="page-title">🚚 Theo Dõi Hành Trình Đơn Hàng</h2>
    <div style="display: flex; gap: 10px;">
        <?php if (is_logged_in()): ?>
            <a href="index.php?action=my-orders" class="btn btn-primary btn-sm">📦 Đơn hàng của tôi</a>
        <?php endif; ?>
        <a href="index.php" class="btn btn-outline btn-sm">← Trang chủ</a>
    </div>
</div>

<div class="card" style="margin-bottom: 20px;">
    <div class="card-body">
        <form action="index.php" method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="hidden" name="action" value="track-order">
            <input type="text" name="code" class="form-control" style="flex: 1; min-width: 240px;"
                   value="<?= e($searchCode) ?>" placeholder="Nhập mã đơn hàng (ví dụ: DH1 hoặc 1)..." required>
            <button type="submit" class="btn btn-navy">🔍 Tra cứu vận đơn</button>
        </form>
    </div>
</div>

<?php if ($errorMsg !== ''): ?>
    <div class="flash flash-error"><span>⚠️ <?= e($errorMsg) ?></span></div>
<?php elseif ($order): ?>
    <div class="card">
        <div class="card-body">
            <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 12px; padding-bottom: 16px; border-bottom: 1px solid #e2e8f0;">
                <div>
                    <div class="text-muted" style="font-size: 12px;">MÃ VẬN ĐƠN</div>
                    <h3 style="margin: 2px 0 0; font-size: 24px;">#DH<?= (int)$order['order_id'] ?></h3>
                    <div class="text-muted" style="font-size: 13px; margin-top: 4px;">Ngày đặt: <?= e($order['order_date']) ?></div>
                </div>
                <div class="text-right">
                    <div style="font-size: 14px;">Người nhận: <strong><?= e($order['receiver_name'] ?: ($order['full_name'] ?? 'Khách hàng')) ?></strong></div>
                    <div class="text-muted" style="font-size: 13px;">SĐT: <?= e($order['receiver_phone'] ?: ($order['user_phone'] ?? 'Chưa cập nhật')) ?></div>
                    <div class="text-muted" style="font-size: 13px;">Địa chỉ: <?= e($order['shipping_address'] ?: ($order['user_address'] ?? 'Chưa cập nhật')) ?></div>
                    <a href="index.php?action=invoice&id=<?= (int)$order['order_id'] ?>" class="btn btn-outline btn-sm" style="margin-top: 8px;">🖨️ In hóa đơn</a>
                </div>
            </div>

            <?php if ($isCancelled): ?>
                <div class="flash flash-error" style="margin: 20px 0; justify-content: center;">
                    <span>❌ Đơn hàng #DH<?= (int)$order['order_id'] ?> đã bị hủy và số lượng sách đã được hoàn trả lại kho.</span>
                </div>
            <?php else: ?>
                <div class="stepper">
                    <?php foreach ($steps as $info):
                        $n = $info['step'];
                        $cls = ($n < $currentStep) ? 'done' : (($n === $currentStep) ? 'active' : '');
                    ?>
                        <div class="step-item <?= $cls ?>">
                            <div class="step-icon"><?= $info['icon'] ?></div>
                            <div style="font-weight: 700; font-size: 14px;"><?= e($info['label']) ?></div>
                            <div style="font-size: 11.5px; color: #0284c7; font-weight: 600; margin-top: 2px;">
                                <?= $n < $currentStep ? '✓ Hoàn thành' : ($n === $currentStep ? '● Hiện tại' : 'Chờ xử lý') ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="flash flash-info" style="margin-bottom: 20px;">
                    <span><strong>Trạng thái hiện tại (<?= e($steps[$status]['label']) ?>):</strong> <?= e($steps[$status]['desc']) ?></span>
                </div>
            <?php endif; ?>

            <h4 style="margin: 0 0 10px;">📚 Chi tiết kiện hàng</h4>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tên sách</th>
                            <th class="text-center">Số lượng</th>
                            <th class="text-right">Đơn giá</th>
                            <th class="text-right">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td><strong><?= e($it['title'] ?? ('Sách #' . $it['book_id'])) ?></strong></td>
                                <td class="text-center">x<?= (int)$it['quantity'] ?></td>
                                <td class="text-right"><?= format_vnd($it['unit_price']) ?></td>
                                <td class="text-right"><strong><?= format_vnd($it['unit_price'] * $it['quantity']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php
                        $ordSubtotal = 0.0;
                        foreach ($items as $it) {
                            $ordSubtotal += (float)$it['unit_price'] * (int)$it['quantity'];
                        }
                        $ordShipFee = (float)($order['shipping_fee'] ?? 0);
                        $ordDiscount = (float)($order['discount_amount'] ?? 0);
                        ?>
                        <tr>
                            <td colspan="3" class="text-right text-muted">Tạm tính:</td>
                            <td class="text-right"><?= format_vnd($ordSubtotal) ?></td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-right text-muted">Phí vận chuyển (<?= e(shipping_method_label($order['shipping_method'] ?? 'standard')) ?>):</td>
                            <td class="text-right"><?= $ordShipFee > 0 ? format_vnd($ordShipFee) : '<span style="color:#16a34a;font-weight:600;">Miễn phí</span>' ?></td>
                        </tr>
                        <?php if ($ordDiscount > 0): ?>
                            <tr>
                                <td colspan="3" class="text-right" style="color: #16a34a;">Giảm giá<?= !empty($order['coupon_code']) ? ' (' . e($order['coupon_code']) . ')' : '' ?>:</td>
                                <td class="text-right" style="color: #16a34a;"><strong>-<?= format_vnd($ordDiscount) ?></strong></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td colspan="3" class="text-right"><strong>Tổng thanh toán:</strong></td>
                            <td class="text-right"><strong class="text-danger" style="font-size: 17px;"><?= format_vnd($order['total_amount']) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
