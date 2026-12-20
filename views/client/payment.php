<?php
$cart         = $cart ?? [];
$errorMsg     = $errorMsg ?? '';
$successOrder = $successOrder ?? null;
$curUser      = current_user() ?? [];
?>

<?php if ($successOrder): ?>
    <div class="card" style="max-width: 640px; margin: 20px auto;">
        <div class="card-body text-center" style="padding: 36px 28px;">
            <div style="font-size: 56px; margin-bottom: 10px;">✅</div>
            <h2 style="color: #16a34a; margin: 0 0 8px;">Đặt Hàng Thành Công!</h2>
            <p class="text-muted">
                Mã đơn hàng của bạn là <strong style="color: #0f172a;">#DH<?= (int)$successOrder['order_id'] ?></strong> —
                Trạng thái hiện tại: <span class="badge <?= e(status_badge_class($successOrder['status'])) ?>"><?= e(status_label($successOrder['status'])) ?></span>
            </p>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; text-align: left; margin: 20px 0; font-size: 14px;">
                <p style="margin: 5px 0;"><strong>Người nhận:</strong> <?= e($successOrder['receiver_name']) ?> (<?= e($successOrder['receiver_phone']) ?>)</p>
                <p style="margin: 5px 0;"><strong>Địa chỉ giao hàng:</strong> <?= e($successOrder['shipping_address']) ?></p>
                <p style="margin: 5px 0;"><strong>Phương thức:</strong>
                    <?= $successOrder['payment_method'] === 'BANKING'
                        ? 'Chuyển khoản ngân hàng (Mã GD: ' . e($successOrder['transaction_code']) . ')'
                        : 'Thanh toán khi nhận hàng (COD)' ?>
                </p>
                <p style="margin: 5px 0;"><strong>Tổng thanh toán:</strong>
                    <?php if (!empty($successOrder['discount_amount']) && $successOrder['discount_amount'] > 0): ?>
                        <span class="text-muted" style="text-decoration: line-through; margin-right: 6px;"><?= format_vnd($successOrder['subtotal']) ?></span>
                    <?php endif; ?>
                    <strong class="text-danger"><?= format_vnd($successOrder['total_amount']) ?></strong>
                    <?php if (!empty($successOrder['coupon_code'])): ?>
                        <span class="badge badge-completed" style="margin-left: 6px;">Mã <?= e($successOrder['coupon_code']) ?></span>
                    <?php endif; ?>
                </p>
            </div>
            <div style="display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;">
                <a href="index.php?action=invoice&id=<?= (int)$successOrder['order_id'] ?>" class="btn btn-navy">🖨️ In hóa đơn</a>
                <a href="index.php?action=track-order&id=<?= (int)$successOrder['order_id'] ?>" class="btn btn-primary">🚚 Theo dõi hành trình</a>
                <a href="index.php?action=my-orders" class="btn btn-teal">📦 Lịch sử đơn hàng</a>
                <a href="index.php" class="btn btn-outline">Về trang chủ</a>
            </div>
        </div>
    </div>
<?php elseif (empty($cart)): ?>
    <div class="card">
        <div class="card-body text-center" style="padding: 48px 20px;">
            <h3>Giỏ hàng của bạn đang trống</h3>
            <p class="text-muted">Vui lòng chọn ít nhất một cuốn sách trước khi thanh toán.</p>
            <a href="index.php" class="btn btn-primary">Khám phá sách ngay</a>
        </div>
    </div>
<?php else: ?>
    <div class="page-head">
        <h2 class="page-title">💳 Thanh Toán Đơn Hàng</h2>
        <a href="index.php?action=cart" class="btn btn-outline">← Quay lại giỏ hàng</a>
    </div>

    <?php if ($errorMsg !== ''): ?>
        <div class="flash flash-error" style="margin-bottom: 18px;">
            <span>⚠️ <?= e($errorMsg) ?></span>
        </div>
    <?php endif; ?>

    <form action="index.php?action=payment" method="POST" class="two-col">
        <?= csrf_field() ?>

        <div class="card">
            <div class="card-header header-light">
                <h3>1. Thông tin giao hàng &amp; Phương thức thanh toán</h3>
            </div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <label for="receiver_name">Họ tên người nhận *</label>
                        <input type="text" id="receiver_name" name="receiver_name" class="form-control" required
                               value="<?= e($_POST['receiver_name'] ?? ($curUser['full_name'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="receiver_phone">Số điện thoại liên hệ *</label>
                        <input type="text" id="receiver_phone" name="receiver_phone" class="form-control" required
                               placeholder="Ví dụ: 0909111222"
                               value="<?= e($_POST['receiver_phone'] ?? ($curUser['phone'] ?? '')) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="shipping_address">Địa chỉ giao hàng chi tiết *</label>
                    <textarea id="shipping_address" name="shipping_address" class="form-control" required
                              placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành phố..."><?= e($_POST['shipping_address'] ?? ($curUser['address'] ?? '')) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="note">Ghi chú cho đơn vị vận chuyển</label>
                    <input type="text" id="note" name="note" class="form-control"
                           placeholder="VD: Giao giờ hành chính, gọi trước khi giao..."
                           value="<?= e($_POST['note'] ?? '') ?>">
                </div>

                <h4 style="margin: 18px 0 10px;">Chọn phương thức thanh toán</h4>
                <?php $selectedMethod = $_POST['payment_method'] ?? 'COD'; ?>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <label style="display: flex; align-items: center; gap: 10px; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; cursor: pointer;">
                        <input type="radio" name="payment_method" value="COD" <?= $selectedMethod === 'COD' ? 'checked' : '' ?> onchange="toggleBankInfo(false)">
                        <span>💵 <strong>Thanh toán khi nhận hàng (COD)</strong> — Trạng thái đơn: Chờ xác nhận</span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 10px; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; cursor: pointer;">
                        <input type="radio" name="payment_method" value="BANKING" <?= $selectedMethod === 'BANKING' ? 'checked' : '' ?> onchange="toggleBankInfo(true)">
                        <span>🏦 <strong>Chuyển khoản ngân hàng</strong> — Trạng thái đơn: Đang đóng gói</span>
                    </label>
                </div>

                <div id="bankInfoBox" style="display: none; margin-top: 14px; padding: 14px; background: #f0f9ff; border: 1px dashed #0284c7; border-radius: 8px;">
                    <p style="margin: 0 0 6px; color: #0369a1; font-weight: 700;">Thông tin chuyển khoản:</p>
                    <p style="margin: 2px 0; font-size: 13.5px;">Ngân hàng: <strong>Vietcombank</strong> — STK: <strong>0123456789</strong></p>
                    <p style="margin: 2px 0 10px; font-size: 13.5px;">Chủ tài khoản: <strong>SMART BOOKSTORE</strong></p>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="transaction_code">Mã giao dịch chuyển khoản *</label>
                        <input type="text" id="transaction_code" name="transaction_code" class="form-control"
                               placeholder="Ví dụ: FT2612009988"
                               value="<?= e($_POST['transaction_code'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header header-light">
                <h3>2. Tóm tắt đơn hàng</h3>
            </div>
            <div class="card-body">
                <?php $totalAmount = 0; ?>
                <?php foreach ($cart as $item):
                    $sub = (float)$item['price'] * (int)$item['quantity'];
                    $totalAmount += $sub;
                ?>
                    <div style="display: flex; justify-content: space-between; gap: 10px; padding: 10px 0; border-bottom: 1px solid #f1f5f9;">
                        <div>
                            <div style="font-weight: 600;"><?= e($item['title']) ?></div>
                            <div class="text-muted" style="font-size: 12.5px;">SL: <?= (int)$item['quantity'] ?> × <?= format_vnd($item['price']) ?></div>
                        </div>
                        <strong style="white-space: nowrap;"><?= format_vnd($sub) ?></strong>
                    </div>
                <?php endforeach; ?>

                <div class="form-group" style="margin-top: 14px;">
                    <label for="coupon_code">🎁 Mã giảm giá (Voucher)</label>
                    <input type="text" id="coupon_code" name="coupon_code" class="form-control"
                           placeholder="Nhập mã (VD: UIT10, FREESHIP, BOOK50K)"
                           value="<?= e($_POST['coupon_code'] ?? '') ?>" style="text-transform: uppercase;">
                    <div class="coupon-chips">
                        <button type="button" class="coupon-chip" onclick="applyCouponChip('UIT10')">UIT10 (-10%)</button>
                        <button type="button" class="coupon-chip" onclick="applyCouponChip('FREESHIP')">FREESHIP (-25k / ≥150k)</button>
                        <button type="button" class="coupon-chip" onclick="applyCouponChip('BOOK50K')">BOOK50K (-50k / ≥300k)</button>
                    </div>
                    <div id="couponHint" style="font-size: 12px; margin-top: 5px; font-weight: 600;"></div>
                </div>

                <div style="display: flex; justify-content: space-between; font-size: 14px; margin: 14px 0 6px;">
                    <span class="text-muted">Tạm tính:</span>
                    <strong id="checkoutSubtotal" data-val="<?= $totalAmount ?>"><?= format_vnd($totalAmount) ?></strong>
                </div>
                <div id="discountRow" style="display: none; justify-content: space-between; font-size: 14px; color: #16a34a; margin-bottom: 6px;">
                    <span>Giảm giá voucher:</span>
                    <strong id="checkoutDiscount">-0 đ</strong>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 19px; font-weight: 800; color: #dc2626; margin: 12px 0 18px; padding-top: 10px; border-top: 2px solid #e2e8f0;">
                    <span>Tổng cộng:</span>
                    <span id="checkoutTotal"><?= format_vnd($totalAmount) ?></span>
                </div>

                <button type="submit" name="btn_confirm_payment" class="btn btn-primary btn-lg btn-block">
                    ✅ Xác nhận đặt hàng
                </button>
            </div>
        </div>
    </form>
<?php endif; ?>
