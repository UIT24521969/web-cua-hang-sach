<?php
$order = $order ?? [];
$items = $items ?? [];
$oid   = (int)($order['order_id'] ?? 0);
$subtotal = 0;
foreach ($items as $it) {
    $subtotal += (float)$it['unit_price'] * (int)$it['quantity'];
}
$discount = (float)($order['discount_amount'] ?? 0);
?>

<div class="page-head no-print">
    <h2 class="page-title">🧾 Hóa Đơn Bán Hàng #DH<?= $oid ?></h2>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <button type="button" onclick="window.print()" class="btn btn-navy">🖨️ In hóa đơn / Lưu PDF</button>
        <a href="javascript:history.back()" class="btn btn-outline">← Quay lại</a>
    </div>
</div>

<div class="invoice-sheet">
    <div class="invoice-top">
        <div style="display: flex; align-items: center; gap: 12px;">
            <img src="assets/images/logo.svg" alt="Smart Bookstore" class="brand-logo-img">
            <div>
                <h1 style="margin: 0; font-size: 22px; color: #0f172a;">SMART BOOKSTORE</h1>
                <div class="text-muted" style="font-size: 13px; margin-top: 2px;">
                    123 Đường Sách, Quận 1, TP.HCM<br>
                    Hotline: 0988 123 456 • Email: contact@smartbookstore.vn
                </div>
            </div>
        </div>
        <div class="text-right">
            <div style="font-size: 18px; font-weight: 800; color: #0284c7;">HÓA ĐƠN BÁN HÀNG</div>
            <div style="font-size: 14px; margin-top: 4px;">Mã đơn: <strong>#DH<?= $oid ?></strong></div>
            <div class="text-muted" style="font-size: 13px;">Ngày đặt: <?= e($order['order_date'] ?? '') ?></div>
            <div style="margin-top: 6px;"><span class="badge <?= e(status_badge_class($order['status'] ?? 'Pending')) ?>"><?= e(status_label($order['status'] ?? 'Pending')) ?></span></div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 22px; font-size: 13.5px;">
        <div style="background: #f8fafc; padding: 14px; border-radius: 8px;">
            <strong style="display: block; margin-bottom: 4px; color: #0f172a;">Thông tin khách hàng</strong>
            <div>Người nhận: <strong><?= e($order['receiver_name'] ?: ($order['full_name'] ?? '')) ?></strong></div>
            <div>SĐT: <?= e($order['receiver_phone'] ?: ($order['user_phone'] ?? '—')) ?></div>
            <div>Địa chỉ: <?= e($order['shipping_address'] ?: ($order['user_address'] ?? '—')) ?></div>
        </div>
        <div style="background: #f8fafc; padding: 14px; border-radius: 8px;">
            <strong style="display: block; margin-bottom: 4px; color: #0f172a;">Thông tin thanh toán</strong>
            <div>Phương thức: <strong><?= e(payment_method_label($order['payment_method'] ?? 'COD')) ?></strong></div>
            <?php if (!empty($order['transaction_code'])): ?>
                <div>Mã giao dịch: <strong><?= e($order['transaction_code']) ?></strong></div>
            <?php endif; ?>
            <?php if (!empty($order['coupon_code'])): ?>
                <div>Mã giảm giá: <span class="badge badge-completed"><?= e($order['coupon_code']) ?></span></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tên sách</th>
                    <th class="text-center">SL</th>
                    <th class="text-right">Đơn giá</th>
                    <th class="text-right">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $it): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <strong><?= e($it['title'] ?? ('Sách #' . $it['book_id'])) ?></strong>
                            <div class="text-muted" style="font-size: 12px;"><?= e($it['author'] ?? '') ?></div>
                        </td>
                        <td class="text-center"><?= (int)$it['quantity'] ?></td>
                        <td class="text-right"><?= format_vnd($it['unit_price']) ?></td>
                        <td class="text-right"><strong><?= format_vnd($it['unit_price'] * $it['quantity']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top: 20px; margin-left: auto; max-width: 320px; font-size: 14px;">
        <div style="display: flex; justify-content: space-between; padding: 5px 0;">
            <span class="text-muted">Tạm tính:</span>
            <span><?= format_vnd($subtotal) ?></span>
        </div>
        <div style="display: flex; justify-content: space-between; padding: 5px 0;">
            <span class="text-muted">Phí vận chuyển (<?= e(shipping_method_label($order['shipping_method'] ?? 'standard')) ?>):</span>
            <span><?= ((float)($order['shipping_fee'] ?? 0) > 0) ? format_vnd($order['shipping_fee']) : '<span style="color:#16a34a;font-weight:600;">Miễn phí</span>' ?></span>
        </div>
        <?php if ($discount > 0): ?>
            <div style="display: flex; justify-content: space-between; padding: 5px 0; color: #16a34a;">
                <span>Giảm giá (<?= e($order['coupon_code'] ?? '') ?>):</span>
                <strong>-<?= format_vnd($discount) ?></strong>
            </div>
        <?php endif; ?>
        <div style="display: flex; justify-content: space-between; padding: 10px 0 0; margin-top: 6px; border-top: 2px solid #0f172a; font-size: 18px; color: #dc2626;">
            <strong>Tổng cộng:</strong>
            <strong><?= format_vnd($order['total_amount']) ?></strong>
        </div>
    </div>

    <div style="margin-top: 32px; text-align: center; font-size: 12.5px; color: #64748b; border-top: 1px dashed #cbd5e1; padding-top: 14px;">
        Cảm ơn quý khách đã mua sắm tại Smart Bookstore! Mọi thắc mắc xin liên hệ hotline 0988 123 456.
    </div>
</div>
