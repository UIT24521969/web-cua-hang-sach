<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($book['title'] ?? 'Chi Tiết Sách'); ?></title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f7fa; padding: 40px; margin: 0; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 35px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); display: flex; gap: 40px; align-items: flex-start; }
        
        .book-cover { width: 280px; flex-shrink: 0; }
        .book-cover img { width: 100%; height: 380px; object-fit: cover; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
        
        .book-details { flex: 1; }
        .book-title { font-size: 26px; font-weight: bold; color: #1e293b; margin-bottom: 12px; line-height: 1.3; }
        
        .meta-info { font-size: 14px; color: #64748b; margin-bottom: 8px; }
        .meta-info strong { color: #334155; }
        
        .price { font-size: 24px; color: #e11d48; font-weight: bold; margin: 15px 0 20px 0; }
        
        /* PHẦN MÔ TẢ ĐẶT ĐÚNG VỊ TRÍ */
        .description-box { background: #f8fafc; border-left: 4px solid #0284c7; padding: 15px; border-radius: 0 8px 8px 0; margin-bottom: 25px; font-size: 14px; color: #334155; line-height: 1.6; }
        .description-box h3 { font-size: 15px; margin-bottom: 6px; color: #0284c7; text-transform: uppercase; }

        .btn-group { display: flex; gap: 12px; }
        .btn { padding: 12px 24px; font-size: 14px; font-weight: bold; text-decoration: none; border-radius: 6px; display: inline-block; transition: 0.2s; }
        .btn-back { background: #64748b; color: white; }
        .btn-back:hover { background: #475569; }
        .btn-add { background: #16a34a; color: white; }
        .btn-add:hover { background: #15803d; }
    </style>
</head>
<body>

    <div class="container">
        <!-- 1. BÌA SÁCH BÊN TRÁI -->
        <div class="book-cover">
            <img src="<?php echo !empty($book['cover_image']) ? htmlspecialchars($book['cover_image']) : 'https://via.placeholder.com/280x380'; ?>" alt="<?php echo htmlspecialchars($book['title'] ?? ''); ?>">
        </div>

        <!-- 2. THÔNG TIN & MÔ TẢ BÊN PHẢI -->
        <div class="book-details">
            <h1 class="book-title"><?php echo htmlspecialchars($book['title'] ?? 'Chưa cập nhật tên'); ?></h1>
            
            <div class="meta-info"><strong>Tác giả:</strong> <?php echo htmlspecialchars($book['author'] ?? 'Đang cập nhật'); ?></div>
            <div class="meta-info"><strong>Thể loại:</strong> <?php echo htmlspecialchars($book['category_name'] ?? 'Chưa phân loại'); ?></div>
            <div class="meta-info"><strong>Tình trạng:</strong> Còn <?php echo htmlspecialchars($book['stock_qty'] ?? 0); ?> cuốn trong kho</div>
            
            <div class="price"><?php echo number_format($book['price'] ?? 0); ?> VNĐ</div>

            <!-- VỊ TRÍ HIỂN THỊ MÔ TẢ -->
            <div class="description-box">
                <h3>Mô tả sản phẩm:</h3>
                <p><?php echo !empty($book['description']) ? nl2br(htmlspecialchars($book['description'])) : 'Chưa có thông tin mô tả chi tiết cho sản phẩm này.'; ?></p>
            </div>

            <!-- NÚT BẤM -->
            <div class="btn-group">
                <a href="index.php" class="btn btn-back">Quay Lại</a>
                <a href="index.php?action=add-to-cart&id=<?php echo $book['book_id'] ?? 0; ?>" class="btn btn-add">Thêm Vào Giỏ Hàng</a>
            </div>
        </div>
    </div>

</body>
</html>