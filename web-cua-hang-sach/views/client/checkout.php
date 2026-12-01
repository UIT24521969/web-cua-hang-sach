<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Xác Nhận Đơn Hàng</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; padding: 30px; }
        .box { background: white; max-width: 500px; margin: 0 auto; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #2c3e50; }
        .info { margin-bottom: 15px; font-size: 14px; line-height: 1.6; }
        button { width: 100%; padding: 12px; background: #e67e22; color: white; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; font-size: 16px; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Xác Nhận Đặt Hàng</h2>
        <div class="info">
            <p><strong>Người nhận:</strong> <?php echo htmlspecialchars($_SESSION['user']['full_name']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['user']['email']); ?></p>
            <p><strong>Tổng tiền đơn hàng:</strong> <span style="color: red; font-weight: bold;"><?php echo number_format($total_amount ?? 0); ?>
        </div>
        <form action="index.php?action=checkout" method="POST">
            <button type="submit">XÁC NHẬN ĐẶT HÀNG</button>
        </form>
    </div>
</body>
</html>