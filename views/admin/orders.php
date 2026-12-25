<?php
$orders          = $orders ?? [];
$orderDetailsMap = $orderDetailsMap ?? [];
$curStatus       = trim($_GET['status'] ?? '');
$keyword         = trim($_GET['keyword'] ?? '');
$statuses        = Order::ALLOWED_STATUSES;
?>

<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-head">
    <h2 class="page-title">🧾 Quản Lý Đơn Hàng &amp; Trạng Thái Giao Hàng</h2>
    <a href="index.php?action=admin-export&type=orders" class="btn btn-success btn-sm">📥 Xuất Excel Đơn hàng</a>
</div>

<div class="filter-bar">
    <div class="category-pills" style="margin: 0;">
        <a href="index.php?action=admin-orders" class="pill <?= $curStatus === '' ? 'active' : '' ?>">Tất cả</a>
        <?php foreach ($statuses as $st): ?>
            <a href="index.php?action=admin-orders&status=<?= e($st) ?>" class="pill <?= $curStatus === $st ? 'active' : '' ?>">
                <?= e(status_label($st)) ?>
            </a>
        <?php endforeach; ?>
    </div>
    <form action="index.php" method="GET" style="display: flex; gap: 8px;">
        <input type="hidden" name="action" value="admin-orders">
        <?php if ($curStatus !== ''): ?><input type="hidden" name="status" value="<?= e($curStatus) ?>"><?php endif; ?>
        <input type="text" name="keyword" class="form-control" style="width: 210px;" value="<?= e($keyword) ?>" placeholder="Tìm mã đơn, tên, SĐT...">
        <button type="submit" class="btn btn-navy btn-sm">Tìm</button>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng &amp; Giao hàng</th>
                    <th>Chi tiết sách</th>
                    <th class="text-right">Tổng tiền</th>
                    <th>Ngày đặt</th>
                    <th>Cập nhật trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="6" class="text-center text-muted" style="padding: 36px;">Không có đơn hàng nào phù hợp.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord):
                        $oid = (int)$ord['order_id'];
                        $items = $orderDetailsMap[$oid] ?? [];
                    ?>
                        <tr>
                            <td>
                                <strong>#DH<?= $oid ?></strong>
                                <div style="margin-top: 4px;"><span class="badge <?= e(status_badge_class($ord['status'])) ?>"><?= e(status_label($ord['status'])) ?></span></div>
                                <div class="text-muted" style="font-size: 11.5px; margin-top: 4px;"><?= e(payment_method_label($ord['payment_method'] ?? 'COD')) ?></div>
                            </td>
                            <td style="font-size: 12.5px;">
                                <strong><?= e($ord['receiver_name'] ?: ($ord['full_name'] ?? 'User #' . $ord['user_id'])) ?></strong>
                                <div class="text-muted"><?= e($ord['email'] ?? '') ?></div>
                                <?php if (!empty($ord['receiver_phone']) || !empty($ord['user_phone'])): ?>
                                    <div>📞 <?= e($ord['receiver_phone'] ?: $ord['user_phone']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($ord['shipping_address'])): ?>
                                    <div class="text-muted">📍 <?= e($ord['shipping_address']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($ord['transaction_code'])): ?>
                                    <div style="color: #0369a1;">Mã GD: <strong><?= e($ord['transaction_code']) ?></strong></div>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 12.5px;">
                                <?php foreach ($items as $it): ?>
                                    <div>• <?= e($it['title'] ?? ('Sách #' . $it['book_id'])) ?> <strong style="color: #0284c7;">(×<?= (int)$it['quantity'] ?>)</strong></div>
                                <?php endforeach; ?>
                            </td>
                            <td class="text-right"><strong class="text-danger"><?= format_vnd($ord['total_amount']) ?></strong></td>
                            <td class="text-muted" style="font-size: 12px; white-space: nowrap;"><?= e($ord['order_date']) ?></td>
                            <td>
                                <div style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                    <form action="index.php?action=admin-update-order" method="POST" style="display: flex; gap: 6px; margin: 0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <select name="status" class="form-control" style="padding: 5px 8px; width: auto;">
                                            <?php foreach ($statuses as $st): ?>
                                                <option value="<?= e($st) ?>" <?= $ord['status'] === $st ? 'selected' : '' ?>><?= e(status_label($st)) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-teal btn-sm">Lưu</button>
                                    </form>
                                    <a href="index.php?action=invoice&id=<?= $oid ?>" class="btn btn-outline btn-sm" title="In hóa đơn">🖨️</a>
                                    <?php if (is_admin()): ?>
                                        <form action="index.php?action=admin-delete-order" method="POST" style="margin: 0;"
                                              onsubmit="return confirm('Xóa vĩnh viễn đơn hàng #DH<?= $oid ?>?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="order_id" value="<?= $oid ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
