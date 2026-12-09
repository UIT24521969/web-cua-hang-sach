<!-- views/payment.php -->
<div style="max-width: 1050px; margin: 40px auto; padding: 0 20px;">
    <h2 style="color: #0f172a; margin-bottom: 20px; border-left: 5px solid #0284c7; padding-left: 15px;">
        💳 Thanh Toán Đơn Hàng (Checkout & Payment)
    </h2>

    <!-- HIỂN THỊ CẢNH BÁO LỖI NẾU RẼ NHÁNH [Thông tin thiếu / Thanh toán lỗi] -->
    <?php if (!empty($errorMsg)): ?>
        <div style="background: #fef2f2; border: 1px solid #ef4444; color: #b91c1c; padding: 15px 20px; border-radius: 8px; margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
            <span style="font-size: 20px;">⚠️</span>
            <div>
                <strong>Lỗi xác nhận thanh toán:</strong> <?php echo htmlspecialchars($errorMsg); ?>
            </div>
        </div>
    <?php endif; ?>

    <form action="index.php?action=payment" method="POST" style="display: flex; flex-wrap: wrap; gap: 30px;">
        <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($orderId ?? ''); ?>">

        <!-- CỘT TRÁI: NHẬP ĐỊA CHỈ NHẬN HÀNG & CHỌN PHƯƠNG THỨC THANH TOÁN -->
        <div style="flex: 1.4; min-width: 320px; background: #ffffff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.06);">
            <h3 style="color: #0f2b48; margin-top: 0; margin-bottom: 20px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
                1. Địa Chỉ Nhận Hàng
            </h3>

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-weight: bold; margin-bottom: 6px; color: #334155;">Họ tên người nhận *</label>
                <input type="text" name="receiver_name" placeholder="Nhập họ và tên người nhận..."
                       value="<?php echo htmlspecialchars($_POST['receiver_name'] ?? ($_SESSION['user']['fullname'] ?? '')); ?>"
                       style="width: 100%; padding: 11px; border: 1px solid #cbd5e1; border-radius: 8px; box-sizing: border-box;">
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; font-weight: bold; margin-bottom: 6px; color: #334155;">Số điện thoại liên hệ *</label>
                <input type="text" name="receiver_phone" placeholder="Ví dụ: 0988 123 456"
                       value="<?php echo htmlspecialchars($_POST['receiver_phone'] ?? ''); ?>"
                       style="width: 100%; padding: 11px; border: 1px solid #cbd5e1; border-radius: 8px; box-sizing: border-box;">
            </div>

            <div style="margin-bottom: 25px;">
                <label style="display: block; font-weight: bold; margin-bottom: 6px; color: #334155;">Địa chỉ giao hàng chi tiết *</label>
                <textarea name="shipping_address" rows="3" placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành phố..."
                          style="width: 100%; padding: 11px; border: 1px solid #cbd5e1; border-radius: 8px; box-sizing: border-box;"><?php echo htmlspecialchars($_POST['shipping_address'] ?? ''); ?></textarea>
            </div>

            <h3 style="color: #0f2b48; margin-bottom: 15px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
                2. Chọn Phương Thức Thanh Toán
            </h3>

            <div style="display: flex; flex-direction: column; gap: 12px;">
                <label style="display: flex; align-items: center; gap: 10px; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; cursor: pointer;">
                    <input type="radio" name="payment_method" value="COD" <?php echo (($_POST['payment_method'] ?? 'COD') === 'COD') ? 'checked' : ''; ?> onchange="toggleBankInfo(false)">
                    <span>💵 <strong>Thanh toán tiền mặt khi nhận hàng (COD)</strong></span>
                </label>

                <label style="display: flex; align-items: center; gap: 10px; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; cursor: pointer;">
                    <input type="radio" name="payment_method" value="BANKING" <?php echo (($_POST['payment_method'] ?? '') === 'BANKING') ? 'checked' : ''; ?> onchange="toggleBankInfo(true)">
                    <span>🏦 <strong>Chuyển khoản Ngân hàng / Ví điện tử</strong></span>
                </label>
            </div>

            <div id="bankInfoBox" style="display: none; margin-top: 15px; padding: 15px; background: #f0f9ff; border: 1px dashed #0284c7; border-radius: 8px;">
                <p style="margin: 0 0 6px 0; color: #0369a1; font-weight: bold;">Thông tin chuyển khoản thanh toán:</p>
                <p style="margin: 3px 0; font-size: 14px;">Ngân hàng: <strong>Vietcombank</strong> – STK: <strong>0123456789</strong></p>
                <p style="margin: 3px 0; font-size: 14px;">Chủ tài khoản: <strong>SMART BOOKSTORE</strong></p>
                <div style="margin-top: 10px;">
                    <label style="display: block; font-size: 13px; font-weight: bold; color: #0f2b48; margin-bottom: 4px;">Mã giao dịch chuyển khoản (nhập để xác nhận) *</label>
                    <input type="text" name="transaction_code" placeholder="Ví dụ: FT2633012345"
                           value="<?php echo htmlspecialchars($_POST['transaction_code'] ?? ''); ?>"
                           style="width: 100%; padding: 8px 10px; border: 1px solid #7dd3fc; border-radius: 6px; box-sizing: border-box;">
                </div>
            </div>
        </div>

        <!-- CỘT PHẢI: CHI TIẾT THANH TOÁN & NÚT XÁC NHẬN -->
        <div style="flex: 1; min-width: 300px; background: #ffffff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.06); height: fit-content;">
            <h3 style="color: #0f2b48; margin-top: 0; margin-bottom: 20px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
                🧾 Chi Tiết Thanh Toán
            </h3>

            <?php
            $totalAmount = 0;
            if (!empty($_SESSION['cart'])):
                foreach ($_SESSION['cart'] as $item):
                    $sub = $item['price'] * $item['quantity'];
                    $totalAmount += $sub;
            ?>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f1f5f9;">
                    <div>
                        <div style="font-weight: bold; color: #1e293b;"><?php echo htmlspecialchars($item['title']); ?></div>
                        <div style="font-size: 13px; color: #64748b;">SL: <?php echo $item['quantity']; ?> x <?php echo number_format($item['price'], 0, ',', '.'); ?> đ</div>
                    </div>
                    <div style="font-weight: bold; color: #0f2b48;"><?php echo number_format($sub, 0, ',', '.'); ?> đ</div>
                </div>
            <?php
                endforeach;
            endif;
            ?>

            <div style="margin-top: 20px; padding-top: 15px; border-top: 2px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; font-size: 19px; font-weight: bold; color: #dc2626;">
                    <span>Tổng cần thanh toán:</span>
                    <span><?php echo number_format($totalAmount, 0, ',', '.'); ?> VNĐ</span>
                </div>
            </div>

            <button type="submit" name="btn_confirm_payment"
                    style="width: 100%; margin-top: 25px; padding: 15px; background: #0284c7; color: #ffffff; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer;">
                💳 Xác Nhận Thanh Toán
            </button>

            <a href="index.php?action=cart" style="display: block; text-align: center; margin-top: 15px; color: #64748b; text-decoration: none; font-size: 14px;">
                ← Quay lại giỏ hàng
            </a>
        </div>
    </form>
</div>

<script>
function toggleBankInfo(show) {
    document.getElementById('bankInfoBox').style.display = show ? 'block' : 'none';
}
// Giữ trạng thái hiển thị khung chuyển khoản nếu form reload do báo lỗi
window.onload = function() {
    var bankingRadio = document.querySelector('input[name="payment_method"][value="BANKING"]');
    if (bankingRadio && bankingRadio.checked) {
        toggleBankInfo(true);
    }
};
</script>