<?php
$cart         = $cart ?? [];
$selectedIds  = isset($selectedIds) && is_array($selectedIds)
    ? array_map('intval', $selectedIds)
    : array_map('intval', array_keys($cart));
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
                    <?= e(payment_method_label($successOrder['payment_method'] ?? 'COD')) ?>
                    <?php if (!empty($successOrder['transaction_code'])): ?>
                        <span class="text-muted">(Mã GD: <strong><?= e($successOrder['transaction_code']) ?></strong>)</span>
                    <?php endif; ?>
                </p>
                <p style="margin: 5px 0;"><strong>Vận chuyển:</strong>
                    <?= e(shipping_method_label($successOrder['shipping_method'] ?? 'standard')) ?>
                    <?php if (!empty($successOrder['shipping_zone'])): ?>
                        <span class="text-muted">— <?= e($successOrder['shipping_zone']) ?></span>
                    <?php endif; ?>
                </p>
                <p style="margin: 5px 0;"><strong>Phí vận chuyển:</strong>
                    <?php if (!empty($successOrder['shipping_fee']) && $successOrder['shipping_fee'] > 0): ?>
                        <?= format_vnd($successOrder['shipping_fee']) ?>
                        <?php if (!empty($successOrder['shipping_discount']) && $successOrder['shipping_discount'] > 0): ?>
                            <span style="color: #16a34a;">(giảm <?= format_vnd($successOrder['shipping_discount']) ?> phí ship)</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <strong style="color: #16a34a;">Miễn phí</strong>
                    <?php endif; ?>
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
            <?php if (!empty($successOrder['remaining_cart_count'])): ?>
                <div class="checkout-keep-note" style="margin: -6px 0 18px; text-align: center;">
                    ℹ️ Còn <strong><?= (int)$successOrder['remaining_cart_count'] ?></strong> cuốn sách chưa thanh toán vẫn được giữ trong giỏ hàng của bạn.
                </div>
            <?php endif; ?>
            <div style="display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;">
                <a href="index.php?action=invoice&id=<?= (int)$successOrder['order_id'] ?>" class="btn btn-navy">🖨️ In hóa đơn</a>
                <a href="index.php?action=track-order&id=<?= (int)$successOrder['order_id'] ?>" class="btn btn-primary">🚚 Theo dõi hành trình</a>
                <a href="index.php?action=my-orders" class="btn btn-teal">📦 Lịch sử đơn hàng</a>
                <?php if (!empty($successOrder['remaining_cart_count'])): ?>
                    <a href="index.php?action=cart" class="btn btn-outline">🛒 Xem giỏ hàng còn lại</a>
                <?php endif; ?>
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

                <?php
                $initAddr = (string)($_POST['shipping_address'] ?? ($curUser['address'] ?? ''));
                $rawShipMethod = (string)($_POST['shipping_method'] ?? 'standard');
                $initShipMethod = in_array($rawShipMethod, Order::ALLOWED_SHIPPING_METHODS, true)
                    ? $rawShipMethod
                    : 'standard';
                $rawShipZone = (string)($_POST['shipping_zone'] ?? '');
                $initZoneOverride = in_array($rawShipZone, Order::ALLOWED_SHIPPING_ZONES, true)
                    ? $rawShipZone
                    : null;
                $initZone = $initZoneOverride ?: Order::detectShippingZone($initAddr);
                ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="shipping_zone">Khu vực giao hàng *</label>
                        <select id="shipping_zone" name="shipping_zone" class="form-control" onchange="window._manualShippingZone=true; updateCheckoutCouponPreview();">
                            <option value="inner_hcm" <?= $initZone === 'inner_hcm' ? 'selected' : '' ?>>Nội thành TP.HCM (cơ bản 15.000 đ)</option>
                            <option value="outer_hcm" <?= $initZone === 'outer_hcm' ? 'selected' : '' ?>>Ngoại thành TP.HCM (cơ bản 22.000 đ)</option>
                            <option value="province" <?= $initZone === 'province' ? 'selected' : '' ?>>Tỉnh / TP khác (cơ bản 30.000 đ)</option>
                        </select>
                        <small class="text-muted" id="shippingZoneHint" style="display: block; margin-top: 3px;">Tự nhận diện theo địa chỉ — bạn có thể chọn lại.</small>
                    </div>
                    <div class="form-group">
                        <label>Gói vận chuyển *</label>
                        <div class="ship-options">
                            <label class="ship-option<?= $initShipMethod === 'standard' ? ' is-active' : '' ?>" data-ship="standard">
                                <input type="radio" name="shipping_method" value="standard" <?= $initShipMethod === 'standard' ? 'checked' : '' ?> onchange="updateCheckoutCouponPreview()">
                                <span>
                                    <strong>Tiêu chuẩn (2–4 ngày)</strong>
                                    <small>Miễn phí đơn từ 250.000 đ</small>
                                </span>
                            </label>
                            <label class="ship-option<?= $initShipMethod === 'express' ? ' is-active' : '' ?>" data-ship="express">
                                <input type="radio" name="shipping_method" value="express" <?= $initShipMethod === 'express' ? 'checked' : '' ?> onchange="updateCheckoutCouponPreview()">
                                <span>
                                    <strong>Giao nhanh (2 giờ / Hỏa tốc)</strong>
                                    <small>+15k nội thành / +20k khu vực khác</small>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="note">Ghi chú cho đơn vị vận chuyển</label>
                    <input type="text" id="note" name="note" class="form-control"
                           placeholder="VD: Giao giờ hành chính, gọi trước khi giao..."
                           value="<?= e($_POST['note'] ?? '') ?>">
                </div>

                <h4 style="margin: 18px 0 10px;">Chọn phương thức thanh toán</h4>
                <?php
                $selectedMethod = strtoupper(trim((string)($_POST['payment_method'] ?? 'COD')));
                $validUiMethods = ['COD', 'QR', 'VISA', 'MASTERCARD', 'MOMO', 'VNPAY', 'ZALOPAY'];
                if (!in_array($selectedMethod, $validUiMethods, true)) {
                    $selectedMethod = 'COD';
                }
                $transferRef = trim((string)($_POST['transfer_ref'] ?? ('SB' . (int)($curUser['user_id'] ?? 0) . date('dHi'))));
                $initialAmount = 0.0;
                foreach ($cart as $bid => $it) {
                    if (in_array((int)$bid, $selectedIds, true)) {
                        $initialAmount += (float)$it['price'] * (int)$it['quantity'];
                    }
                }
                $qrUrl = 'https://img.vietqr.io/image/VCB-0123456789-compact2.png?amount=' . (int)round($initialAmount)
                    . '&addInfo=' . rawurlencode($transferRef)
                    . '&accountName=' . rawurlencode('SMART BOOKSTORE');
                ?>
                <input type="hidden" id="transferRef" name="transfer_ref" value="<?= e($transferRef) ?>">

                <div class="pm-grid">
                    <label class="pm-option<?= $selectedMethod === 'COD' ? ' is-active' : '' ?>" data-pm="COD">
                        <input type="radio" name="payment_method" value="COD" <?= $selectedMethod === 'COD' ? 'checked' : '' ?> onchange="updatePaymentMethodUI()">
                        <span class="pm-icon pm-icon-cod"><i class="fa-solid fa-money-bill-wave"></i></span>
                        <span class="pm-text">
                            <strong>Thanh toán khi nhận hàng (COD)</strong>
                            <small>Trả tiền mặt trực tiếp cho shipper • Chờ xác nhận</small>
                        </span>
                    </label>

                    <label class="pm-option<?= $selectedMethod === 'QR' ? ' is-active' : '' ?>" data-pm="QR">
                        <input type="radio" name="payment_method" value="QR" <?= $selectedMethod === 'QR' ? 'checked' : '' ?> onchange="updatePaymentMethodUI()">
                        <span class="pm-icon pm-icon-qr"><i class="fa-solid fa-qrcode"></i></span>
                        <span class="pm-text">
                            <strong>Quét mã QR (VietQR)</strong>
                            <small>Tự điền số tiền &amp; nội dung bằng App Ngân hàng</small>
                        </span>
                    </label>

                    <label class="pm-option<?= $selectedMethod === 'VISA' ? ' is-active' : '' ?>" data-pm="VISA">
                        <input type="radio" name="payment_method" value="VISA" <?= $selectedMethod === 'VISA' ? 'checked' : '' ?> onchange="updatePaymentMethodUI()">
                        <span class="pm-icon pm-icon-visa"><i class="fa-brands fa-cc-visa"></i></span>
                        <span class="pm-text">
                            <strong>Thẻ quốc tế Visa</strong>
                            <small>Thẻ tín dụng / ghi nợ Visa</small>
                        </span>
                    </label>

                    <label class="pm-option<?= $selectedMethod === 'MASTERCARD' ? ' is-active' : '' ?>" data-pm="MASTERCARD">
                        <input type="radio" name="payment_method" value="MASTERCARD" <?= $selectedMethod === 'MASTERCARD' ? 'checked' : '' ?> onchange="updatePaymentMethodUI()">
                        <span class="pm-icon pm-icon-mc"><i class="fa-brands fa-cc-mastercard"></i></span>
                        <span class="pm-text">
                            <strong>Thẻ quốc tế Mastercard</strong>
                            <small>Thẻ tín dụng / ghi nợ Mastercard</small>
                        </span>
                    </label>

                    <label class="pm-option<?= $selectedMethod === 'MOMO' ? ' is-active' : '' ?>" data-pm="MOMO">
                        <input type="radio" name="payment_method" value="MOMO" <?= $selectedMethod === 'MOMO' ? 'checked' : '' ?> onchange="updatePaymentMethodUI()">
                        <span class="pm-icon pm-icon-momo"><i class="fa-solid fa-wallet"></i></span>
                        <span class="pm-text">
                            <strong>Ví điện tử MoMo</strong>
                            <small>Quét QR hoặc chuyển qua ví MoMo</small>
                        </span>
                    </label>

                    <label class="pm-option<?= $selectedMethod === 'VNPAY' ? ' is-active' : '' ?>" data-pm="VNPAY">
                        <input type="radio" name="payment_method" value="VNPAY" <?= $selectedMethod === 'VNPAY' ? 'checked' : '' ?> onchange="updatePaymentMethodUI()">
                        <span class="pm-icon pm-icon-vnpay"><i class="fa-solid fa-mobile-screen-button"></i></span>
                        <span class="pm-text">
                            <strong>VNPAY / VNPAY-QR</strong>
                            <small>Thanh toán qua ứng dụng VNPAY &amp; ngân hàng liên kết</small>
                        </span>
                    </label>

                    <label class="pm-option pm-option-full<?= $selectedMethod === 'ZALOPAY' ? ' is-active' : '' ?>" data-pm="ZALOPAY">
                        <input type="radio" name="payment_method" value="ZALOPAY" <?= $selectedMethod === 'ZALOPAY' ? 'checked' : '' ?> onchange="updatePaymentMethodUI()">
                        <span class="pm-icon pm-icon-zalo"><i class="fa-solid fa-bolt"></i></span>
                        <span class="pm-text">
                            <strong>Ví ZaloPay</strong>
                            <small>Thanh toán nhanh qua ví điện tử ZaloPay</small>
                        </span>
                    </label>
                </div>

                <!-- KHUNG QUÉT MÃ QR (VietQR) -->
                <div id="qrInfoBox" class="pm-panel pm-panel-qr" style="display: <?= $selectedMethod === 'QR' ? 'block' : 'none' ?>;">
                    <div class="pm-qr-layout">
                        <div class="pm-qr-img-wrap">
                            <img id="vietQrImg" src="<?= e($qrUrl) ?>" alt="Mã VietQR thanh toán Smart Bookstore"
                                 onerror="this.style.display='none'; document.getElementById('vietQrFallback').style.display='flex';">
                            <div id="vietQrFallback" class="pm-qr-fallback" style="display: none;">
                                <i class="fa-solid fa-qrcode" style="font-size: 54px; color: #0284c7;"></i>
                                <span>Không tải được ảnh VietQR (kiểm tra mạng)</span>
                            </div>
                            <div class="pm-qr-caption">VietQR • Napas 247</div>
                        </div>
                        <div class="pm-qr-details">
                            <div class="pm-panel-title"><i class="fa-solid fa-qrcode"></i> Quét mã QR bằng App Ngân hàng</div>
                            <div class="pm-info-row">
                                <span>Ngân hàng:</span>
                                <strong>Vietcombank (VCB)</strong>
                            </div>
                            <div class="pm-info-row">
                                <span>Chủ tài khoản:</span>
                                <strong>SMART BOOKSTORE</strong>
                            </div>
                            <div class="pm-info-row">
                                <span>Số tài khoản:</span>
                                <span>
                                    <strong id="qrAccNum">0123456789</strong>
                                    <button type="button" class="pm-copy-btn" onclick="copyPaymentText('0123456789', this)">Sao chép</button>
                                </span>
                            </div>
                            <div class="pm-info-row">
                                <span>Số tiền:</span>
                                <span>
                                    <strong id="qrAmountDisplay" class="text-danger"><?= format_vnd($initialAmount) ?></strong>
                                    <button type="button" class="pm-copy-btn" onclick="copyPaymentText(String(Math.round(getCheckoutPayableAmount())), this)">Sao chép</button>
                                </span>
                            </div>
                            <div class="pm-info-row">
                                <span>Nội dung CK:</span>
                                <span>
                                    <strong id="qrContentDisplay"><?= e($transferRef) ?></strong>
                                    <button type="button" class="pm-copy-btn" onclick="copyPaymentText('<?= e($transferRef) ?>', this)">Sao chép</button>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KHUNG VÍ ĐIỆN TỬ (MOMO / VNPAY / ZALOPAY) -->
                <div id="walletInfoBox" class="pm-panel pm-panel-wallet" style="display: <?= in_array($selectedMethod, ['MOMO', 'VNPAY', 'ZALOPAY'], true) ? 'block' : 'none' ?>;">
                    <div class="pm-qr-layout">
                        <div class="pm-qr-img-wrap pm-wallet-qr-wrap" id="walletQrWrap" data-wallet="<?= e($selectedMethod) ?>">
                            <div class="pm-wallet-qr-head" id="walletQrHead">MoMo QR</div>
                            <div class="pm-wallet-qr-svg" id="walletQrSvg" role="img" aria-label="Mã QR ví điện tử mô phỏng"></div>
                            <div class="pm-qr-caption" id="walletQrCaption">Quét bằng App MoMo</div>
                            <div class="pm-qr-sim-badge">QR mô phỏng • Demo</div>
                        </div>
                        <div class="pm-qr-details">
                            <div class="pm-panel-title" id="walletPanelTitle">
                                <i class="fa-solid fa-wallet"></i> Hướng dẫn thanh toán ví điện tử
                            </div>
                            <div class="pm-info-row">
                                <span>Ví nhận thanh toán:</span>
                                <strong id="walletNameDisplay">SMART BOOKSTORE</strong>
                            </div>
                            <div class="pm-info-row">
                                <span>SĐT / Mã merchant:</span>
                                <span>
                                    <strong id="walletAccountDisplay">0988 123 456</strong>
                                    <button type="button" class="pm-copy-btn" onclick="copyPaymentText(document.getElementById('walletAccountDisplay').textContent.replace(/\s+/g,''), this)">Sao chép</button>
                                </span>
                            </div>
                            <div class="pm-info-row">
                                <span>Số tiền cần trả:</span>
                                <span>
                                    <strong id="walletAmountDisplay" class="text-danger"><?= format_vnd($initialAmount) ?></strong>
                                    <button type="button" class="pm-copy-btn" onclick="copyPaymentText(String(Math.round(getCheckoutPayableAmount())), this)">Sao chép</button>
                                </span>
                            </div>
                            <div class="pm-info-row">
                                <span>Lời nhắn / Nội dung:</span>
                                <span>
                                    <strong><?= e($transferRef) ?></strong>
                                    <button type="button" class="pm-copy-btn" onclick="copyPaymentText('<?= e($transferRef) ?>', this)">Sao chép</button>
                                </span>
                            </div>
                            <p class="pm-demo-note" style="margin: 10px 0 0;">
                                <i class="fa-solid fa-circle-info"></i> Mã QR này được <strong>mô phỏng theo từng ví</strong> để minh họa đồ án — không trừ tiền thật. Nhập (hoặc bấm điền mẫu) mã giao dịch bên dưới để xác nhận.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Ô NHẬP MÃ GIAO DỊCH DÙNG CHUNG CHO QR & VÍ ĐIỆN TỬ -->
                <div id="transactionCodeGroup" class="pm-panel" style="display: <?= in_array($selectedMethod, ['QR', 'MOMO', 'VNPAY', 'ZALOPAY'], true) ? 'block' : 'none' ?>; margin-top: 10px; background: #fff;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
                            <label for="transaction_code" style="margin-bottom: 0;">Mã giao dịch / Mã tham chiếu *</label>
                            <button type="button" class="pm-copy-btn" onclick="fillDemoTransactionCode()">⚡ Điền mã GD mẫu</button>
                        </div>
                        <input type="text" id="transaction_code" name="transaction_code" class="form-control"
                               placeholder="Ví dụ: FT2612009988"
                               value="<?= e($_POST['transaction_code'] ?? '') ?>">
                        <small class="text-muted" style="display: block; margin-top: 4px;">
                            Sau khi quét mã hoặc thanh toán ví thành công, nhập mã giao dịch để shop đối chiếu và chuyển đơn sang trạng thái <strong>Đang đóng gói</strong>.
                        </small>
                    </div>
                </div>

                <!-- KHUNG THẺ QUỐC TẾ (VISA / MASTERCARD) -->
                <div id="cardInfoBox" class="pm-panel pm-panel-card" style="display: <?= in_array($selectedMethod, ['VISA', 'MASTERCARD'], true) ? 'block' : 'none' ?>;">
                    <div class="pm-panel-title" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                        <span id="cardPanelTitle"><i class="fa-brands fa-cc-visa"></i> Thông tin thẻ quốc tế</span>
                        <span class="pm-card-brands">
                            <i class="fa-brands fa-cc-visa" style="color: #1a1f71; font-size: 26px;"></i>
                            <i class="fa-brands fa-cc-mastercard" style="color: #eb001b; font-size: 26px;"></i>
                        </span>
                    </div>
                    <div class="form-group">
                        <label for="card_holder">Tên chủ thẻ (in hoa, không dấu) *</label>
                        <input type="text" id="card_holder" name="card_holder" class="form-control"
                               placeholder="Ví dụ: NGUYEN HOANG NAM" style="text-transform: uppercase;"
                               autocomplete="cc-name"
                               value="<?= e($_POST['card_holder'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="card_number">Số thẻ *</label>
                        <input type="text" id="card_number" name="card_number" class="form-control"
                               placeholder="XXXX XXXX XXXX XXXX" inputmode="numeric" maxlength="23"
                               autocomplete="off" oninput="formatCardNumber(this)">
                    </div>
                    <div class="form-row">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="card_expiry">Ngày hết hạn (MM/YY) *</label>
                            <input type="text" id="card_expiry" name="card_expiry" class="form-control"
                                   placeholder="08/29" inputmode="numeric" maxlength="5"
                                   autocomplete="off" oninput="formatCardExpiry(this)"
                                   value="<?= e($_POST['card_expiry'] ?? '') ?>">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="card_cvv">Mã bảo mật CVV/CVC *</label>
                            <input type="password" id="card_cvv" name="card_cvv" class="form-control"
                                   placeholder="3 hoặc 4 chữ số" inputmode="numeric" maxlength="4"
                                   autocomplete="off">
                        </div>
                    </div>
                    <p class="pm-demo-note" style="margin: 12px 0 0;">
                        <i class="fa-solid fa-shield-halved"></i> Chế độ mô phỏng đồ án: hệ thống <strong>không lưu</strong> số thẻ đầy đủ hay mã CVV, chỉ lưu 4 số cuối để đối chiếu đơn hàng.
                    </p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header header-light">
                <h3>2. Tóm tắt đơn hàng</h3>
            </div>
            <div class="card-body">
                <?php
                $totalAmount = 0.0;
                $selectedQty = 0;
                $selectedCount = 0;
                $cartCountTotal = count($cart);
                foreach ($cart as $bookId => $item) {
                    if (in_array((int)$bookId, $selectedIds, true)) {
                        $totalAmount += (float)$item['price'] * (int)$item['quantity'];
                        $selectedQty += (int)$item['quantity'];
                        $selectedCount++;
                    }
                }
                $allChecked = $cartCountTotal > 0 && $selectedCount === $cartCountTotal;
                $unselectedCount = max(0, $cartCountTotal - $selectedCount);
                $initShipCalc = Order::calculateShippingFee($totalAmount, $selectedQty, $initAddr, $initShipMethod, $initZone);
                $initFinalTotal = $totalAmount + (float)$initShipCalc['fee'];
                ?>

                <div class="checkout-select-bar">
                    <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 700; font-size: 13.5px;">
                        <input type="checkbox" id="checkoutSelectAll" class="item-check"
                               <?= $allChecked ? 'checked' : '' ?>
                               onchange="toggleAllCheckoutItems(this)">
                        <span>Chọn tất cả</span>
                    </label>
                    <span class="text-muted" style="font-size: 12.5px;">
                        Đã chọn <strong id="checkoutSelectedCount" style="color: #0f172a;"><?= $selectedCount ?></strong>/<?= $cartCountTotal ?> sách
                    </span>
                </div>

                <div id="checkoutItemsList">
                    <?php foreach ($cart as $bookId => $item):
                        $bookId = (int)$bookId;
                        $sub = (float)$item['price'] * (int)$item['quantity'];
                        $isChecked = in_array($bookId, $selectedIds, true);
                    ?>
                        <div class="checkout-item<?= $isChecked ? '' : ' is-unselected' ?>" data-checkout-item="<?= $bookId ?>">
                            <input type="checkbox" id="chk_book_<?= $bookId ?>" name="selected_ids[]" value="<?= $bookId ?>"
                                   class="item-check checkout-item-check"
                                   data-sub="<?= $sub ?>"
                                   data-qty="<?= (int)$item['quantity'] ?>"
                                   <?= $isChecked ? 'checked' : '' ?>
                                   onchange="updateCheckoutSelection()">
                            <label for="chk_book_<?= $bookId ?>" class="checkout-item-label">
                                <img src="<?= e(book_cover_url($item['cover_image'] ?? '')) ?>" alt="<?= e($item['title']) ?>" class="checkout-item-thumb">
                                <div class="checkout-item-info">
                                    <div class="checkout-item-title"><?= e($item['title']) ?></div>
                                    <div class="text-muted" style="font-size: 12.5px;">SL: <?= (int)$item['quantity'] ?> × <?= format_vnd($item['price']) ?></div>
                                </div>
                            </label>
                            <strong class="checkout-item-sub"><?= format_vnd($sub) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="checkoutUnselectedNote" class="checkout-keep-note" style="<?= ($unselectedCount > 0 && $selectedCount > 0) ? '' : 'display:none;' ?>">
                    ℹ️ <span id="checkoutUnselectedNum"><?= $unselectedCount ?></span> sách không chọn sẽ được giữ lại trong giỏ hàng.
                </div>

                <div id="checkoutEmptyWarn" class="checkout-empty-warn" style="<?= $selectedCount === 0 ? '' : 'display:none;' ?>">
                    ⚠️ Vui lòng chọn ít nhất 1 cuốn sách để đặt hàng.
                </div>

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
                    <span class="text-muted">Tạm tính (<span id="checkoutQtyTotal"><?= $selectedQty ?></span> cuốn):</span>
                    <strong id="checkoutSubtotal" data-val="<?= $totalAmount ?>" data-qty="<?= $selectedQty ?>"><?= format_vnd($totalAmount) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 4px; gap: 8px;">
                    <span class="text-muted">Phí vận chuyển:</span>
                    <strong id="checkoutShippingFee" style="<?= $initShipCalc['fee'] <= 0 ? 'color:#16a34a;' : '' ?>">
                        <?= $initShipCalc['fee'] > 0 ? format_vnd($initShipCalc['fee']) : 'Miễn phí' ?>
                    </strong>
                </div>
                <div id="shippingBreakdown" class="ship-breakdown"></div>
                <div id="freeShipProgress" class="ship-free-note" style="display: none;"></div>
                <div id="discountRow" style="display: none; justify-content: space-between; font-size: 14px; color: #16a34a; margin: 6px 0;">
                    <span id="discountLabel">Giảm giá voucher:</span>
                    <strong id="checkoutDiscount">-0 đ</strong>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 19px; font-weight: 800; color: #dc2626; margin: 12px 0 18px; padding-top: 10px; border-top: 2px solid #e2e8f0;">
                    <span>Tổng cộng:</span>
                    <span id="checkoutTotal" data-payable="<?= $initFinalTotal ?>"><?= format_vnd($initFinalTotal) ?></span>
                </div>

                <button type="submit" name="btn_confirm_payment" id="btnConfirmPayment"
                        class="btn btn-primary btn-lg btn-block"
                        <?= $selectedCount === 0 ? 'disabled' : '' ?>>
                    ✅ Xác nhận đặt hàng
                </button>
            </div>
        </div>
    </form>
<?php endif; ?>
