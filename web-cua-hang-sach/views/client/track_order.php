<?php
$order = $order ?? null;
$items = $items ?? [];
$searchCode = trim($_GET['code'] ?? $_GET['id'] ?? '');

// Định nghĩa 4 bước tiến trình vận chuyển chuẩn
$steps = [
    'Pending'    => ['step' => 1, 'label' => 'Chờ xác nhận',   'icon' => '📝', 'desc' => 'Đơn hàng đã được tiếp nhận và đang chờ cửa hàng xác nhận.'],
    'Processing' => ['step' => 2, 'label' => 'Đang đóng gói',  'icon' => '📦', 'desc' => 'Nhân viên kho đang kiểm tra và đóng gói sách cẩn thận.'],
    'Shipping'   => ['step' => 3, 'label' => 'Đang giao hàng', 'icon' => '🚚', 'desc' => 'Đơn vị vận chuyển đang trên đường giao sách đến bạn.'],
    'Completed'  => ['step' => 4, 'label' => 'Giao thành công','icon' => '✅', 'desc' => 'Đơn hàng đã được giao thành công. Cảm ơn bạn đã mua sách!'],
];

$status = $order['status'] ?? 'Pending';
$isCancelled = ($status === 'Cancelled');
$currentStep = $steps[$status]['step'] ?? 1;
?>

<style>
    .track-wrap {
        max-width: 920px;
        margin: 40px auto;
        padding: 0 20px;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .track-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        border-left: 5px solid #0284c7;
        padding-left: 15px;
        margin-bottom: 24px;
    }
    .track-header h2 {
        margin: 0;
        color: #0b1d3a;
        font-size: 24px;
    }
    .track-search-card {
        background: #ffffff;
        padding: 22px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 16px rgba(11, 29, 58, 0.05);
        margin-bottom: 25px;
    }
    .track-search-form {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .track-search-form input {
        flex: 1;
        min-width: 240px;
        padding: 11px 15px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 14.5px;
        outline: none;
    }
    .track-search-form input:focus {
        border-color: #0284c7;
    }
    .track-search-form button {
        background: #0b1d3a;
        color: #ffffff;
        border: none;
        padding: 11px 22px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 14px;
        cursor: pointer;
    }
    .track-search-form button:hover {
        background: #1e3a5f;
    }
    .track-card {
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 18px rgba(11, 29, 58, 0.06);
        padding: 28px;
    }
    /* Thanh tiến trình Stepper */
    .stepper {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
        margin: 30px 0;
        position: relative;
    }
    @media (max-width: 680px) {
        .stepper { grid-template-columns: 1fr; }
    }
    .step-item {
        text-align: center;
        position: relative;
        padding: 14px 10px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        transition: all 0.25s;
    }
    .step-item.done {
        background: #f0f9ff;
        border-color: #7dd3fc;
    }
    .step-item.active {
        background: #e0f2fe;
        border: 2px solid #0284c7;
        box-shadow: 0 4px 12px rgba(2, 132, 199, 0.15);
    }
    .step-icon {
        width: 44px;
        height: 44px;
        margin: 0 auto 8px auto;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        background: #e2e8f0;
        color: #64748b;
    }
    .step-item.done .step-icon,
    .step-item.active .step-icon {
        background: #0284c7;
        color: #ffffff;
    }
    .step-title {
        font-weight: 700;
        font-size: 14px;
        color: #0f172a;
        margin-bottom: 4px;
    }
    .step-status-tag {
        font-size: 11.5px;
        font-weight: 600;
        color: #0284c7;
    }
    .order-items-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 18px;
    }
    .order-items-table th {
        background: #0b1d3a;
        color: #ffffff;
        padding: 11px 14px;
        text-align: left;
        font-size: 13px;
    }
    .order-items-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 14px;
    }
</style>

<div class="track-wrap">
    <div class="track-header">
        <h2>🚚 Theo Dõi Hành Trình Đơn Hàng</h2>
        <div style="display: flex; gap: 10px;">
            <?php if (isset($_SESSION['user'])): ?>
                <a href="index.php?action=my-orders" style="background: #0284c7; color: #fff; padding: 9px 15px; border-radius: 8px; text-decoration: none; font-size: 13.5px; font-weight: 700;">
                    📦 Đơn hàng của tôi
                </a>
            <?php endif; ?>
            <a href="index.php" style="background: #f1f5f9; color: #0f172a; padding: 9px 15px; border-radius: 8px; text-decoration: none; font-size: 13.5px; font-weight: 700; border: 1px solid #cbd5e1;">
                ← Trang chủ
            </a>
        </div>
    </div>

    <!-- Khung nhập mã đơn hàng để tra cứu -->
    <div class="track-search-card">
        <form class="track-search-form" action="index.php" method="GET">
            <input type="hidden" name="action" value="track-order">
            <input type="text" name="code" value="<?= htmlspecialchars($searchCode) ?>" placeholder="Nhập mã đơn hàng cần theo dõi (ví dụ: DH1 hoặc 1)..." required>
            <button type="submit">🔍 Tra cứu vận đơn</button>
        </form>
    </div>

    <?php if (!empty($errorMsg)): ?>
        <div style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 10px; font-weight: 600;">
            ⚠️ <?= htmlspecialchars($errorMsg) ?>
        </div>
    <?php elseif ($order): ?>
        <div class="track-card">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; padding-bottom: 16px; border-bottom: 1px solid #e2e8f0;">
                <div>
                    <span style="font-size: 13px; color: #64748b;">MÃ VẬN ĐƠN</span>
                    <h3 style="margin: 2px 0 0 0; font-size: 22px; color: #0b1d3a;">#DH<?= (int)$order['order_id'] ?></h3>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 13px; color: #64748b;">Ngày đặt hàng: <strong><?= htmlspecialchars($order['order_date'] ?? '') ?></strong></div>
                    <div style="font-size: 14px; color: #0f172a; margin-top: 4px;">
                        Người nhận: <strong><?= htmlspecialchars($order['full_name'] ?? 'Khách hàng') ?></strong>
                        <?php if (!empty($order['phone'])): ?>
                            — SĐT: <strong><?= htmlspecialchars($order['phone']) ?></strong>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if ($isCancelled): ?>
                <div style="background: #fef2f2; border: 1px solid #fca5a5; color: #b91c1c; padding: 18px; border-radius: 10px; margin: 22px 0; text-align: center;">
                    <div style="font-size: 24px; margin-bottom: 6px;">❌</div>
                    <strong style="font-size: 16px;">Đơn hàng #DH<?= (int)$order['order_id'] ?> đã bị hủy</strong>
                    <p style="margin: 6px 0 0 0; font-size: 13.5px;">Số lượng sách trong đơn đã được hệ thống hoàn trả lại kho.</p>
                </div>
            <?php else: ?>
                <!-- Thanh tiến trình 4 bước -->
                <div class="stepper">
                    <?php foreach ($steps as $key => $info):
                        $stepNum = $info['step'];
                        $cls = ($stepNum < $currentStep) ? 'done' : (($stepNum === $currentStep) ? 'active' : '');
                    ?>
                        <div class="step-item <?= $cls ?>">
                            <div class="step-icon"><?= $info['icon'] ?></div>
                            <div class="step-title"><?= $info['label'] ?></div>
                            <div class="step-status-tag">
                                <?php
                                    if ($stepNum < $currentStep) echo '✓ Hoàn thành';
                                    elseif ($stepNum === $currentStep) echo '● Đang xử lý';
                                    else echo 'Chờ xử lý';
                                ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Mô tả chi tiết trạng thái hiện tại -->
                <div style="background: #f0f9ff; border-left: 4px solid #0284c7; padding: 14px 18px; border-radius: 8px; color: #0c4a6e; font-size: 14px; margin-bottom: 22px;">
                    <strong>Trạng thái hiện tại (<?= $steps[$status]['label'] ?>):</strong>
                    <?= $steps[$status]['desc'] ?>
                </div>
            <?php endif; ?>

            <!-- Danh sách sản phẩm trong đơn -->
            <h4 style="margin: 0 0 10px 0; color: #0b1d3a; font-size: 16px;">📚 Chi tiết kiện hàng</h4>
            <table class="order-items-table">
                <thead>
                    <tr>
                        <th>Tên sách</th>
                        <th style="text-align: center;">Số lượng</th>
                        <th style="text-align: right;">Đơn giá</th>
                        <th style="text-align: right;">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it):
                        $qty = (int)$it['quantity'];
                        $price = (float)($it['unit_price'] ?? $it['price'] ?? 0);
                    ?>
                        <tr>
                            <td style="font-weight: 600;"><?= htmlspecialchars($it['title'] ?? ('Sách #' . $it['book_id'])) ?></td>
                            <td style="text-align: center;">x<?= $qty ?></td>
                            <td style="text-align: right;"><?= number_format($price, 0, ',', '.') ?> đ</td>
                            <td style="text-align: right; font-weight: 700;"><?= number_format($qty * $price, 0, ',', '.') ?> đ</td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="3" style="text-align: right; font-weight: 700; font-size: 15px;">Tổng thanh toán:</td>
                        <td style="text-align: right; font-weight: 800; font-size: 16px; color: #dc2626;">
                            <?= number_format((float)$order['total_amount'], 0, ',', '.') ?> đ
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>