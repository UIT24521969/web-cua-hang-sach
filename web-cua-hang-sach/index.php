<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) session_start();

require_once 'config/db_connect.php';
require_once 'controller/AuthController.php';
require_once 'controller/ProductController.php';
require_once 'controller/AIController.php';

$aiController = new AIController($pdo);
$action = isset($_GET['action']) ? $_GET['action'] : 'home';

$authController = new AuthController($pdo);
$productController = new ProductController($pdo);

// Nếu gọi API cho AI Chat thì chạy trực tiếp, không load khung HTML
if ($action === 'ai-chat') {
    $aiController->chat();
    exit();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Bookstore - Hệ Thống Bán Sách AI</title>
    
    <style>
        html {
            scroll-behavior: smooth;
        }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f8fafc;
        }
       
        .site-header {
            background-color: #0f172a;
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }
        .logo a {
            color: #38bdf8;
            font-size: 24px;
            font-weight: bold;
            text-decoration: none;
        }
        .nav-menu {
            list-style: none;
            display: flex;
            gap: 20px;
            margin: 0;
            padding: 0;
            align-items: center;
        }
        .nav-menu a {
            color: #ffffff;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        .nav-menu a:hover {
            color: #38bdf8;
        }
        .btn-ai {
            background-color: #0284c7;
            padding: 8px 15px;
            border-radius: 6px;
            color: #fff !important;
        }
      
        .site-footer {
            background-color: #0f172a;
            color: #ffffff;
            padding: 40px 0 20px 0;
            margin-top: 50px;
        }
        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 30px;
            padding: 0 20px;
        }
        .footer-col {
            flex: 1;
            min-width: 250px;
        }
        .footer-col h3, .footer-col h4 {
            color: #38bdf8;
            margin-bottom: 15px;
        }
        .footer-col p {
            color: #94a3b8;
            line-height: 1.6;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

    <header class="site-header">
        <div class="nav-container">
            <div class="logo">
                <a href="index.php">SmartBookstore</a>
            </div>
            <ul class="nav-menu">
                <li><a href="index.php">TRANG CHỦ</a></li>
                <li><a href="index.php#products">KHÁM PHÁ</a></li>
                <li><a href="javascript:void(0)" onclick="toggleAIChat()" class="btn-ai">🤖 TRỢ LÝ AI</a></li>
                <li><a href="index.php?action=cart">GIỎ HÀNG</a></li>

                <!-- CHỈ HIỂN THỊ NÚT QUẢN TRỊ KHO KHI LÀ ADMIN (role_id = 1) -->
                <?php if (isset($_SESSION['user']) && (int)($_SESSION['user']['role_id'] ?? 0) === 1): ?>
                    <li><a href="index.php?action=admin">QUẢN TRỊ KHO</a></li>
                <?php endif; ?>

                <li><a href="#contact">LIÊN HỆ</a></li>
                <li><a href="index.php?action=payment">THANH TOÁN</a></li>
            </ul>
        </div>
    </header>

    <main style="min-height: 60vh;">
    <?php
    switch ($action) {
        case 'admin':
        case 'admin-dashboard':
        case 'dashboard':
            require_once 'controller/AdminController.php';
            $adminController = new AdminController($pdo ?? null);
            $adminController->dashboard();
            break;

        case 'admin-restock':
            require_once 'controller/AdminController.php';
            $adminController = new AdminController($pdo ?? null);
            $adminController->quickRestock();
            break;

        case 'admin-reset':
            require_once 'controller/AdminController.php';
            $adminController = new AdminController($pdo ?? null);
            $adminController->resetDemoData();
            break;
        
        case 'register':
            $authController->handleRegister();
            break;
        case 'login':
            $authController->handleLogin();
            break;
        case 'logout':
            $authController->handleLogout();
            break;

        case 'detail':
            $productController->detail();
            break;
        case 'add-to-cart':
            $productController->addToCart();
            break;
        case 'update-cart':
            $productController->updateCart();
            break;
        case 'remove-from-cart':
            $productController->removeFromCart();
            break;
        case 'cart':
            $productController->viewCart();
            break;

        case 'checkout':
            $productController->checkout();
            break;

        case 'payment':
            $productController->payment();
            break;

        default:
            $productController->index();
            break;
    }
    ?>
    </main>

    <footer id="contact" class="site-footer">
        <div class="footer-container">
            <div class="footer-col">
                <h3>Smart Bookstore</h3>
                <p>Hệ thống nhà sách trực tuyến tích hợp Trợ lý AI tư vấn và tìm kiếm sách thông minh hàng đầu.</p>
            </div>
            
            <div class="footer-col">
                <h4>Thông Tin Liên Hệ</h4>
                <p>📍 <strong>Địa chỉ:</strong> 123 Đường Sách, Phường Bến Nghé, Quận 1, TP.HCM</p>
                <p>📞 <strong>Hotline:</strong> 0988 123 456</p>
                <p>✉️ <strong>Email:</strong> contact@smartbookstore.com</p>
            </div>
            
            <div class="footer-col">
                <h4>Thời Gian Phục Vụ</h4>
                <p>🕒 <strong>Cửa hàng:</strong> 08:00 - 21:00 (Thứ 2 - Chủ Nhật)</p>
                <p>🤖 <strong>Trợ lý AI:</strong> Hỗ trợ tư vấn 24/7</p>
            </div>
        </div>

        <hr style="border-color: #334155; max-width: 1200px; margin: 30px auto 20px auto;">
        <p style="text-align: center; color: #64748b; margin: 0;">&copy; <?php echo date('Y'); ?> Smart Bookstore. All rights reserved.</p>
    </footer>

    <script>
        var chatBox = document.getElementById("aiChatBox");
        var chatHeader = document.getElementById("aiChatHeader");

        if (chatBox && chatHeader) {
            makeElementDraggable(chatBox, chatHeader);
        }

        function makeElementDraggable(elmnt, header) {
            var pos1 = 0, pos2 = 0, pos3 = 0, pos4 = 0;
            header.onmousedown = dragMouseDown;

            function dragMouseDown(e) {
                e = e || window.event;
                e.preventDefault();
                pos3 = e.clientX;
                pos4 = e.clientY;
                document.onmouseup = closeDragElement;
                document.onmousemove = elementDrag;
            }

            function elementDrag(e) {
                e = e || window.event;
                e.preventDefault();
                pos1 = pos3 - e.clientX;
                pos2 = pos4 - e.clientY;
                pos3 = e.clientX;
                pos4 = e.clientY;
                elmnt.style.top = (elmnt.offsetTop - pos2) + "px";
                elmnt.style.left = (elmnt.offsetLeft - pos1) + "px";
                elmnt.style.bottom = 'auto';
                elmnt.style.right = 'auto';
            }

            function closeDragElement() {
                document.onmouseup = null;
                document.onmousemove = null;
            }
        }
    </script>
    
</body>
</html>