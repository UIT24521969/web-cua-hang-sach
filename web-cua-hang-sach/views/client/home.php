<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Bookstore Solution - Hệ Thống Quản Lý Cửa Hàng Sách Thông Minh</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        html { scroll-behavior: smooth; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f5f7fa; color: #333; }

        /* 1. TOP BAR */
        .top-bar { background: #0b1a30; color: #a2b4c7; padding: 6px 40px; font-size: 13px; display: flex; justify-content: space-between; align-items: center; }
        .top-bar-left span { margin-right: 20px; }
        .top-bar-left i { margin-right: 6px; }
        .top-bar-right { display: flex; align-items: center; gap: 15px; }
        .top-bar-right a { color: #a2b4c7; text-decoration: none; display: flex; align-items: center; gap: 5px; }
        .top-bar-right a:hover { color: #fff; }
        
        .search-box { display: flex; background: #fff; border-radius: 4px; overflow: hidden; margin-left: 10px; }
        .search-box input { border: none; padding: 4px 10px; font-size: 13px; outline: none; width: 190px; color: #0f172a; }
        .search-box button { background: #0088cc; border: none; color: white; padding: 4px 10px; cursor: pointer; transition: 0.2s; }
        .search-box button:hover { background: #026aa7; }

        /* 2. MAIN HEADER */
        header.hero-header { background: linear-gradient(135deg, #0b1d3a 0%, #102a52 50%, #0d2345 100%); color: white; padding: 15px 40px 35px 40px; }
        .hero-header .nav-container { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; max-width: 100%; padding: 0; }
        
        .logo-brand { display: flex; align-items: center; gap: 12px; }
        .logo-brand i { font-size: 32px; color: #00d2ff; }
        .logo-text h2 { font-size: 20px; font-weight: 700; line-height: 1.1; color: #fff; }
        .logo-text span { font-size: 11px; text-transform: uppercase; color: #7f9ebc; letter-spacing: 1.5px; }

        .main-nav { display: flex; align-items: center; gap: 15px; list-style: none; }
        .main-nav li a { color: #c0d3e7; text-decoration: none; font-size: 13px; font-weight: 700; text-transform: uppercase; padding: 6px 10px; transition: 0.3s; }
        .main-nav li a:hover, .main-nav li.active a { color: #ffffff; }
        
        .dropdown { position: relative; display: inline-block; }
        .dropdown-menu { display: none; position: absolute; background-color: #0b1d3a; min-width: 180px; box-shadow: 0px 8px 16px rgba(0,0,0,0.3); z-index: 10; border-radius: 4px; overflow: hidden; }
        .dropdown-menu a { color: #c0d3e7; padding: 10px 15px; text-decoration: none; display: block; font-size: 12px; text-transform: none; }
        .dropdown-menu a:hover { background-color: #163666; color: #fff; }
        .dropdown:hover .dropdown-menu { display: block; }

        .btn-ai-nav { background: rgba(0, 210, 255, 0.15); border: 1px solid #00d2ff; color: #00d2ff !important; border-radius: 4px; padding: 6px 14px !important; }
        .btn-ai-nav:hover { background: #00d2ff !important; color: #0b1d3a !important; }

        /* HERO TITLE BANNER */
        .hero-title { text-align: center; padding: 10px 0 20px 0; }
        .hero-title h1 { font-size: 32px; font-weight: 800; letter-spacing: 1px; color: #ffffff; margin-bottom: 8px; text-transform: uppercase; }
        .hero-title p { color: #9bb7d4; font-size: 15px; }

        /* 3. BREADCRUMBS */
        .breadcrumb-bar { background: #e9ecef; padding: 10px 40px; font-size: 13px; color: #6c757d; }
        .breadcrumb-bar a { color: #0088cc; text-decoration: none; margin: 0 5px; }

        /* 4. MAIN CONTENT CONTAINER */
        .main-container { max-width: 1200px; margin: 25px auto; padding: 0 20px; display: grid; grid-template-columns: 1fr 280px; gap: 20px; }

        /* BANNER IMAGE & OVERLAY WIDGETS */
        .banner-section { position: relative; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); height: 350px; margin-bottom: 30px; }
        .banner-img { width: 100%; height: 100%; object-fit: cover; }
        
        .overlay-card-left { position: absolute; bottom: 20px; left: 20px; background: rgba(255, 255, 255, 0.95); padding: 15px 20px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); }
        .overlay-card-left h4 { font-size: 11px; text-transform: uppercase; color: #666; margin-bottom: 8px; font-weight: 700; }
        .stats-grid { display: flex; gap: 20px; text-align: center; }
        .stat-item .num { font-size: 22px; font-weight: 800; }
        .stat-item .label { font-size: 11px; color: #555; }
        .color-green { color: #27ae60; }
        .color-blue { color: #2980b9; }
        .color-orange { color: #e67e22; }

        .overlay-card-right { position: absolute; bottom: 20px; right: 20px; background: rgba(255, 255, 255, 0.95); padding: 12px 15px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); width: 220px; }
        .overlay-card-right h4 { font-size: 10px; text-transform: uppercase; color: #666; margin-bottom: 8px; text-align: center; }
        .chart-placeholder { width: 100%; height: 50px; display: flex; align-items: flex-end; gap: 4px; }
        .bar { background: #3498db; width: 100%; border-radius: 2px 2px 0 0; }

        /* DANH SÁCH SẢN PHẨM */
        .section-title { font-size: 20px; font-weight: 700; color: #2c3e50; margin-bottom: 15px; border-bottom: 2px solid #0088cc; padding-bottom: 8px; }
        .book-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; }
        .book-card { background: white; border-radius: 8px; padding: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); text-align: center; display: flex; flex-direction: column; justify-content: space-between; }
        .book-card img { width: 100%; height: 180px; object-fit: cover; border-radius: 4px; margin-bottom: 10px; }
        .book-title { font-size: 14px; font-weight: bold; color: #2c3e50; margin-bottom: 5px; height: 38px; overflow: hidden; }
        .book-price { font-size: 15px; color: #e74c3c; font-weight: bold; margin-bottom: 10px; }
        .btn-group { display: flex; gap: 5px; flex-direction: column; }
        .btn-card { padding: 8px; font-size: 12px; font-weight: bold; text-decoration: none; border-radius: 4px; text-align: center; }
        .btn-detail { background: #ecf0f1; color: #2c3e50; }
        .btn-add-cart { background: #27ae60; color: white; }

        /* RIGHT SIDEBAR */
        .sidebar { display: flex; flex-direction: column; gap: 15px; }
        .ai-banner-card { background: linear-gradient(135deg, #16528e 0%, #0c2b4d 100%); color: white; padding: 20px; border-radius: 8px; text-align: center; }
        .ai-banner-card i { font-size: 40px; color: #00d2ff; margin-bottom: 10px; }
        .ai-banner-card h3 { font-size: 16px; margin-bottom: 5px; }
        .ai-banner-card p { font-size: 12px; color: #a2c2e2; margin-bottom: 15px; }
        .btn-start-ai { background: white; color: #0c2b4d; border: none; padding: 8px 0; width: 100%; border-radius: 4px; font-weight: 700; cursor: pointer; }

        .support-card { background: white; border-radius: 8px; padding: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        .support-card h4 { font-size: 13px; margin-bottom: 12px; border-bottom: 1px solid #eee; padding-bottom: 8px; }
        .support-info { font-size: 12px; color: #555; line-height: 1.8; margin-bottom: 15px; }

        /* FLOATING AI CHAT BOT WIDGET */
        .floating-ai-widget { position: fixed; bottom: 20px; right: 20px; z-index: 999; display: flex; flex-direction: column; align-items: flex-end; }
        .ai-chat-popover { background: linear-gradient(135deg, #1b3860 0%, #0d213d 100%); color: white; width: 300px; height: 380px; border-radius: 12px; padding: 15px; box-shadow: 0 8px 25px rgba(0,0,0,0.3); margin-bottom: 10px; border: 1px solid rgba(0,210,255,0.3); flex-direction: column; }
        .chat-toggle-btn { width: 45px; height: 45px; background: #0088cc; color: white; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 20px; cursor: pointer; margin-left: auto; box-shadow: 0 4px 12px rgba(0, 136, 204, 0.4); }
    </style>
</head>
<body>

    <!-- 1. TOP BAR -->
    <div class="top-bar">
        <div class="top-bar-left">
            <span><i class="fa-regular fa-envelope"></i> contact@smartbookstore.vn</span>
            <span><i class="fa-solid fa-phone"></i> 0988 123 456</span>
        </div>
        <div class="top-bar-right">
            <?php if (isset($_SESSION['user'])): ?>
                <a href="index.php?action=profile" title="Hồ sơ cá nhân & Đơn hàng">
                    <i class="fa-solid fa-user"></i> <strong><?php echo htmlspecialchars($_SESSION['user']['full_name']); ?></strong>
                </a>
                <a href="index.php?action=logout"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</a>
            <?php else: ?>
                <a href="index.php?action=login"><i class="fa-solid fa-right-to-bracket"></i> Đăng nhập</a>
                <span>|</span>
                <a href="index.php?action=register"><i class="fa-solid fa-user-plus"></i> Đăng ký</a>
            <?php endif; ?>
            
            <!-- THANH TÌM KIẾM -->
            <form class="search-box" action="index.php" method="GET">
                <input type="hidden" name="action" value="home">
                <input type="text" name="keyword" value="<?php echo htmlspecialchars($_GET['keyword'] ?? ''); ?>" placeholder="Book Search/ISBN...">
                <button type="submit" title="Tìm kiếm sách"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
        </div>
    </div>

    <!-- 2. MAIN HEADER -->
    <header class="hero-header">
        <div class="nav-container">
            <div class="logo-brand">
                <i class="fa-solid fa-book-open-reader"></i>
                <div class="logo-text">
                    <h2>Smart<br>Bookstore</h2>
                    <span>Solution</span>
                </div>
            </div>
            <ul class="main-nav">
                <li class="active"><a href="index.php">Trang Chủ</a></li>
                <li class="dropdown">
                    <a href="#products">Khám Phá <i class="fa-solid fa-chevron-down" style="font-size: 10px;"></i></a>
                    <div class="dropdown-menu">
                        <a href="index.php">Tất cả sản phẩm</a>
                        <?php if (!empty($categories)): ?>
                            <?php foreach ($categories as $cat): ?>
                                <a href="index.php?category_id=<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['category_name']); ?></a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </li>
                <li><a href="#" class="btn-ai-nav" onclick="toggleAIChat(); return false;"><i class="fa-solid fa-robot"></i> Trợ Lý AI</a></li>
                <li><a href="index.php?action=cart">Giỏ Hàng</a></li>
                <li><a href="index.php?action=payment">Thanh Toán</a></li>

                <!-- CHỈ HIỂN THỊ KHI TÀI KHOẢN LÀ ADMIN (role_id = 1) -->
                <?php if (isset($_SESSION['user']) && (int)($_SESSION['user']['role_id'] ?? 0) === 1): ?>
                    <li><a href="index.php?action=admin">Quản Trị Kho</a></li>
                    <li><a href="index.php?action=admin">Báo Cáo</a></li>
                <?php endif; ?>

                <!-- NÚT LIÊN HỆ TRỎ TỚI FOOTER #contact TRONG index.php -->
                <li><a href="#contact">Liên Hệ</a></li>
            </ul>
        </div>

        <div class="hero-title">
            <h1>Hệ Thống Quản Lý Cửa Hàng Sách Thông Minh</h1>
            <p>Tích hợp AI, Tối ưu hóa quy trình, Nâng cao trải nghiệm</p>
        </div>
    </header>

    <!-- 3. BREADCRUMBS -->
    <div class="breadcrumb-bar">
        <i class="fa-solid fa-house"></i> + <a href="index.php">Trang chủ</a> &gt; <span>Tổng quan</span>
    </div>

    <!-- 4. MAIN CONTENT AREA -->
    <div class="main-container">
        
        <!-- LEFT CONTENT: BANNER & PRODUCTS -->
        <div class="content-left" id="products">
            <div class="banner-section">
                <img class="banner-img" src="https://images.unsplash.com/photo-1507842217343-583bb7270b66?q=80&w=1200&auto=format&fit=crop" alt="Smart Bookstore Library">
                
                <div class="overlay-card-left">
                    <h4>QUẢN TRỊ KHO</h4>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="num color-green">5</div>
                            <div class="label">Đơn Nhập Mới</div>
                        </div>
                        <div class="stat-item">
                            <div class="num color-blue">3</div>
                            <div class="label">Đơn Xuất</div>
                        </div>
                        <div class="stat-item">
                            <div class="num color-orange">10</div>
                            <div class="label">Sách Sắp Hết Hàng</div>
                        </div>
                    </div>
                </div>

                <div class="overlay-card-right">
                    <h4>BÁO CÁO DOANH THU HÔM NAY</h4>
                    <div class="chart-placeholder">
                        <div class="bar" style="height: 35%;"></div>
                        <div class="bar" style="height: 55%;"></div>
                        <div class="bar" style="height: 40%;"></div>
                        <div class="bar" style="height: 75%;"></div>
                        <div class="bar" style="height: 60%;"></div>
                        <div class="bar" style="height: 90%;"></div>
                    </div>
                </div>
            </div>

            <!-- THÔNG BÁO KẾT QUẢ TÌM KIẾM -->
            <?php if (!empty($_GET['keyword'])): ?>
                <div style="background: #e0f2fe; border: 1px solid #bae6fd; color: #0369a1; padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; font-size: 14px;">
                    <span>
                        <i class="fa-solid fa-magnifying-glass"></i> Kết quả tìm kiếm cho từ khóa: <strong>"<?php echo htmlspecialchars($_GET['keyword']); ?>"</strong> 
                        (Tìm thấy <strong><?php echo count($books ?? []); ?></strong> cuốn sách)
                    </span>
                    <a href="index.php" style="background: #0088cc; color: #fff; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold;">
                        ✕ Xóa lọc
                    </a>
                </div>
            <?php endif; ?>

            <!-- DANH SÁCH SÁCH TỪ DATABASE -->
            <h2 class="section-title">
                <?php echo !empty($_GET['keyword']) ? '🔍 Kết Quả Tìm Kiếm' : '📚 Danh Sách Sách Nổi Bật'; ?>
            </h2>
            <div class="book-grid">
                <?php if (!empty($books)): ?>
                    <?php foreach ($books as $b): ?>
                        <div class="book-card">
                            <img src="<?php echo !empty($b['cover_image']) ? htmlspecialchars($b['cover_image']) : 'https://via.placeholder.com/150'; ?>" alt="<?php echo htmlspecialchars($b['title']); ?>">
                            <div class="book-title"><?php echo htmlspecialchars($b['title']); ?></div>
                            <div class="book-price"><?php echo number_format($b['price']); ?> VNĐ</div>
                            <div class="btn-group">
                                <a href="index.php?action=detail&id=<?php echo $b['book_id']; ?>" class="btn-card btn-detail">Xem Chi Tiết</a>
                                <a href="index.php?action=add-to-cart&id=<?php echo $b['book_id']; ?>" class="btn-card btn-add-cart"><i class="fa-solid fa-cart-shopping"></i> Thêm Vào Giỏ</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="grid-column: 1 / -1; color: #64748b; padding: 20px; background: #fff; border-radius: 8px; text-align: center;">
                        Không tìm thấy cuốn sách nào phù hợp với yêu cầu của bạn.
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT SIDEBAR -->
        <div class="sidebar">
            <div class="ai-banner-card">
                <i class="fa-solid fa-robot"></i>
                <h3>TRỢ LÝ SÁCH AI</h3>
                <p>Tra cứu, gợi ý, tư vấn</p>
                <button class="btn-start-ai" onclick="toggleAIChat()">BẮT ĐẦU NGAY</button>
            </div>

            <div class="support-card">
                <h4><i class="fa-solid fa-users"></i> HỖ TRỢ KHÁCH HÀNG</h4>
                <div class="support-info">
                    <div><i class="fa-solid fa-phone"></i> Điện thoại: <strong>024 3999 888</strong></div>
                    <div><i class="fa-solid fa-headset"></i> Hotline: <strong>0988 123 456</strong></div>
                    <div><i class="fa-regular fa-envelope"></i> Email: contact@smartbookstore.vn</div>
                </div>
            </div>
        </div>

    </div>

    <!-- FLOATING AI CHATBOT WIDGET -->
    <div class="floating-ai-widget">
        <div class="ai-chat-popover" id="aiChatBox" style="display: none;">
            <div style="font-weight: bold; padding-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.2); display: flex; justify-content: space-between; align-items: center;">
                <span>🤖 Trợ Lý Tư Vấn Sách AI</span>
                <span onclick="toggleAIChat()" style="cursor: pointer; font-size: 16px; padding: 0 4px;">×</span>
            </div>
            
            <!-- Khung chứa tin nhắn -->
            <div id="chatLogs" style="flex: 1; overflow-y: auto; padding: 10px 0; font-size: 13px; display: flex; flex-direction: column; gap: 8px;">
                <div style="background: rgba(255,255,255,0.15); padding: 8px; border-radius: 6px;">
                    Trợ lý AI: "Chào bạn! Tôi có thể giúp bạn tìm cuốn sách nào hôm nay?"
                </div>
            </div>

            <!-- Khung nhập câu hỏi -->
            <div style="display: flex; gap: 5px; margin-top: 5px;">
                <input type="text" id="userQuery" onkeypress="if(event.key === 'Enter') sendAIChat()" placeholder="Hỏi AI tư vấn sách..." style="flex: 1; padding: 6px; border-radius: 4px; border: none; font-size: 12px; outline: none; color: #0f172a;">
                <button onclick="sendAIChat()" style="background: #00d2ff; color: #0b1d3a; border: none; padding: 6px 10px; border-radius: 4px; font-weight: bold; cursor: pointer;">Gửi</button>
            </div>
        </div>
        
        <div class="chat-toggle-btn" onclick="toggleAIChat()" title="Mở Trợ lý AI">
            <i class="fa-solid fa-robot"></i>
        </div>
    </div>

    <script>
    function toggleAIChat() {
        const box = document.getElementById('aiChatBox');
        box.style.display = (box.style.display === 'none' || box.style.display === '') ? 'flex' : 'none';
    }

    function sendAIChat() {
        const input = document.getElementById('userQuery');
        const logs = document.getElementById('chatLogs');
        const message = input.value.trim();

        if (!message) return;

        // Hiển thị tin nhắn của User
        logs.innerHTML += `<div style="background: #0088cc; padding: 8px; border-radius: 6px; align-self: flex-end; color: white;">${message}</div>`;
        input.value = '';
        logs.scrollTop = logs.scrollHeight;

        // Hiển thị trạng thái đang chờ
        const loadingId = 'loading-' + Date.now();
        logs.innerHTML += `<div id="${loadingId}" style="background: rgba(255,255,255,0.15); padding: 8px; border-radius: 6px;">AI đang suy nghĩ...</div>`;
        logs.scrollTop = logs.scrollHeight;

        // Gửi AJAX tới Controller
        fetch('index.php?action=ai-chat', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: message })
        })
        .then(res => res.json())
        .then(data => {
            document.getElementById(loadingId).remove();
            logs.innerHTML += `<div style="background: rgba(255,255,255,0.15); padding: 8px; border-radius: 6px;"><strong>Trợ lý AI:</strong> ${data.reply}</div>`;
            logs.scrollTop = logs.scrollHeight;
        })
        .catch(err => {
            document.getElementById(loadingId).remove();
            logs.innerHTML += `<div style="background: rgba(255,0,0,0.2); padding: 8px; border-radius: 6px;">Lỗi kết nối AI!</div>`;
        });
    }
    </script>

</body>
</html>