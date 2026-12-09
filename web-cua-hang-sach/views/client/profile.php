<?php
ob_start(); // Bật bộ đệm đầu ra để cho phép gọi header("Location: ...") ở bất kỳ Controller nào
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
            white-space: nowrap;
        }
        .nav-menu {
            list-style: none;
            display: flex;
            gap: 16px;
            margin: 0;
            padding: 0;
            align-items: center;
        }
        .nav-menu a {
            color: #ffffff;
            text-decoration: none;
            font-weight: 500;
            font-size: 13.5px;
            transition: color 0.3s;
            white-space: nowrap;
        }
        .nav-menu a:hover {
            color: #38bdf8;
        }
        .btn-ai {
            background-color: #0284c7;
            padding: 8px 14px;
            border-radius: 6px;
            color: #fff !important;
        }
        .user-badge {
            color: #38bdf8;
            font-weight: 600;
            font-size: 13.5px;
            border-left: 1px solid #334155;
            padding-left: 14px;
            white-space: nowrap;
        }
        .auth-divider-menu {
            border-left: 1px solid #334155;
            padding-left: 14px;
        }
        .btn-register-nav {
            background-color: #0f766e;
            padding: 7px 14px;
            border-radius: 6px;
            color: #ffffff !important;
            font-weight: 600 !important;
        }
        .btn-register-nav:hover {
            background-color: #115e59;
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

                <!-- CHỈ HIỂN THỊ KHI ĐÃ ĐĂNG NHẬP -->
                <?php if (isset($_SESSION['user'])): ?>
                    <li><a href="index.php?action=my-orders" style="color: #34d399; font-weight: 600;">ĐƠN HÀNG</a></li>
                    <li><a href="index.php?action=track-order" style="color: #38bdf8; font-weight: 600;">THEO DÕI ĐƠN</a></li>
                <?php endif; ?>

                <!-- CHỈ HIỂN THỊ CÁC NÚT QUẢN TRỊ KHI LÀ ADMIN (role_id = 1) -->
                <?php if (isset($_SESSION['user']) && (int)($_SESSION['user']['role_id'] ?? 0) === 1): ?>
                    <li><a href="index.php?action=admin" style="color: #fbbf24; font-weight: bold;">QUẢN TRỊ KHO</a></li>
                    <li><a href="index.php?action=admin-orders" style="color: #38bdf8; font-weight: bold;">QL ĐƠN HÀNG</a></li>
                    <li><a href="index.php?action=admin-users" style="color: #c084fc; font-weight: bold;">QL TÀI KHOẢN</a></li>
                <?php endif; ?>

                <li><a href="#contact">LIÊN HỆ</a></li>
                <li><a href="index.php?action=payment">THANH TOÁN</a></li>

                <!-- HIỂN THỊ TRẠNG THÁI TÀI KHOẢN -->
                <?php if (isset($_SESSION['user'])): ?>
                    <li class="user-badge">
                        <a href="index.php?action=profile" title="Hồ sơ cá nhân & Đơn hàng" style="color: #38bdf8; font-weight: 600;">
                            👤 <?= htmlspecialchars($_SESSION['user']['full_name'] ?? $_SESSION['user']['email']) ?>
                        </a>
                    </li>
                    <li>
                        <a href="index.php?action=logout" style="color: #f87171;">ĐĂNG XUẤT</a>
                    </li>
                <?php else: ?>
                    <li class="auth-divider-menu">
                        <a href="index.php?action=login">ĐĂNG NHẬP</a>
                    </li>
                    <li>
                        <a href="index.php?action=register" class="btn-register-nav">ĐĂNG KÝ</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </header>

    <main style="min-height: 60vh;">
    <?php
    switch ($action) {
        // --- KHU VỰC QUẢN TRỊ (ADMIN) ---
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

        case 'admin-orders':
            require_once 'controller/AdminController.php';
            $adminController = new AdminController($pdo ?? null);
            $adminController->manageOrders();
            break;

        case 'admin-update-order':
            require_once 'controller/AdminController.php';
            $adminController = new AdminController($pdo ?? null);
            $adminController->updateOrderStatus();
            break;

        case 'admin-delete-order':
            require_once 'controller/AdminController.php';
            $adminController = new AdminController($pdo ?? null);
            $adminController->deleteOrder();
            break;

        case 'admin-export':
            require_once 'controller/AdminController.php';
            $adminController = new AdminController($pdo ?? null);
            $adminController->exportReport();
            break;

        case 'admin-users':
            require_once 'controller/AdminController.php';
            $adminController = new AdminController($pdo ?? null);
            $adminController->manageUsers();
            break;

        case 'admin-update-role':
            require_once 'controller/AdminController.php';
            $adminController = new AdminController($pdo ?? null);
            $adminController->updateUserRole();
            break;

        case 'admin-delete-user':
            require_once 'controller/AdminController.php';
            $adminController = new AdminController($pdo ?? null);
            $adminController->deleteUser();
            break;
        
        // --- XÁC THỰC TÀI KHOẢN ---
        case 'register':
        case 'handleRegister':
            $authController->handleRegister();
            break;
        case 'login':
        case 'handleLogin':
            $authController->handleLogin();
            break;
        case 'logout':
            $authController->handleLogout();
            break;

        // --- SẢN PHẨM, GIỎ HÀNG & THANH TOÁN ---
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

        // --- LỊCH SỬ ĐƠN HÀNG & HỦY ĐƠN ---
        case 'my-orders':
            $productController->myOrders();
            break;
        case 'cancel-order':
            $productController->cancelOrder();
            break;

        // --- THEO DÕI HÀNH TRÌNH ĐƠN HÀNG (ORDER TRACKING) ---
        case 'track-order':
            $rawCode = trim($_GET['code'] ?? $_GET['id'] ?? '');
            $orderId = (int)preg_replace('/[^0-9]/', '', $rawCode);
            $order = null;
            $items = [];
            $errorMsg = '';

            if ($rawCode !== '' && $orderId <= 0) {
                $errorMsg = "Mã đơn hàng không hợp lệ. Vui lòng nhập số mã đơn (ví dụ: DH1 hoặc 1).";
            } elseif ($orderId > 0 && isset($pdo)) {
                $stmt = $pdo->prepare("
                    SELECT o.*, u.full_name, u.phone, u.address
                    FROM orders o
                    LEFT JOIN users u ON o.user_id = u.user_id
                    WHERE o.order_id = ?
                ");
                $stmt->execute([$orderId]);
                $order = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$order) {
                    $errorMsg = "Không tìm thấy đơn hàng #DH{$orderId} trong hệ thống.";
                } else {
                    $isAdmin = isset($_SESSION['user']) && (int)($_SESSION['user']['role_id'] ?? 0) === 1;
                    $curUid  = (int)($_SESSION['user']['user_id'] ?? 0);
                    if (!$isAdmin && $curUid !== (int)$order['user_id']) {
                        $order = null;
                        $errorMsg = "Bạn không có quyền xem thông tin chi tiết của đơn hàng #DH{$orderId}.";
                    } else {
                        $itemStmt = $pdo->prepare("
                            SELECT od.*, b.title, b.price
                            FROM order_details od
                            LEFT JOIN books b ON od.book_id = b.book_id
                            WHERE od.order_id = ?
                        ");
                        $itemStmt->execute([$orderId]);
                        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
                    }
                }
            }
            require 'views/client/track_order.php';
            break;

        // --- HỒ SƠ CÁ NHÂN & ĐỔI MẬT KHẨU ---
        case 'profile':
            if (!isset($_SESSION['user'])) {
                header("Location: index.php?action=login");
                exit();
            }
            if (isset($pdo)) {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
                $stmt->execute([$_SESSION['user']['user_id']]);
                if ($freshUser = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $_SESSION['user'] = $freshUser;
                }
            }
            require 'views/client/profile.php';
            break;

        case 'profile-update':
            if (!isset($_SESSION['user']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
                header("Location: index.php?action=login");
                exit();
            }
            $uid      = (int)$_SESSION['user']['user_id'];
            $fullName = trim($_POST['full_name'] ?? '');
            $phone    = trim($_POST['phone'] ?? '');
            $address  = trim($_POST['address'] ?? '');

            if ($fullName === '') {
                $_SESSION['profile_err'] = "Họ và tên không được để trống!";
            } elseif (isset($pdo)) {
                $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
                $sets = ["full_name = ?"];
                $params = [$fullName];

                if (in_array('phone', $cols)) {
                    $sets[] = "phone = ?";
                    $params[] = $phone;
                }
                if (in_array('address', $cols)) {
                    $sets[] = "address = ?";
                    $params[] = $address;
                }
                $params[] = $uid;

                $sql = "UPDATE users SET " . implode(', ', $sets) . " WHERE user_id = ?";
                $pdo->prepare($sql)->execute($params);

                $_SESSION['user']['full_name'] = $fullName;
                $_SESSION['user']['phone']     = $phone;
                $_SESSION['user']['address']   = $address;
                $_SESSION['profile_msg']       = "Đã cập nhật thông tin hồ sơ thành công!";
            }
            header("Location: index.php?action=profile");
            exit();

        case 'profile-password':
            if (!isset($_SESSION['user']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
                header("Location: index.php?action=login");
                exit();
            }
            $uid         = (int)$_SESSION['user']['user_id'];
            $currentPass = $_POST['current_password'] ?? '';
            $newPass     = $_POST['new_password'] ?? '';
            $confirmPass = $_POST['confirm_password'] ?? '';

            if (strlen($newPass) < 6) {
                $_SESSION['profile_err'] = "Mật khẩu mới phải có ít nhất 6 ký tự!";
            } elseif ($newPass !== $confirmPass) {
                $_SESSION['profile_err'] = "Mật khẩu xác nhận không khớp!";
            } elseif (isset($pdo)) {
                $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ?");
                $stmt->execute([$uid]);
                $dbPass = $stmt->fetchColumn();

                $isValid = password_verify($currentPass, $dbPass) || ($currentPass === $dbPass);

                if (!$isValid) {
                    $_SESSION['profile_err'] = "Mật khẩu hiện tại không chính xác!";
                } else {
                    $hashed = password_hash($newPass, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?")->execute([$hashed, $uid]);
                    $_SESSION['profile_msg'] = "Đổi mật khẩu thành công!";
                }
            }
            header("Location: index.php?action=profile");
            exit();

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