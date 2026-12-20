<?php
/**
 * Smart Bookstore — Front Controller (Router MVC)
 * Đồ án Phát triển Ứng dụng Web (IS207 - UIT)
 */
ob_start();
ini_set('display_errors', '1');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/env.php';
loadEnv(__DIR__ . '/.env');
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/config/db_connect.php';
/** @var PDO $pdo */

$action = trim($_GET['action'] ?? 'home');

switch ($action) {
    // --- API TRỢ LÝ AI (JSON) ---
    case 'ai-chat':
        require_once __DIR__ . '/controller/AIController.php';
        (new AIController($pdo))->chat();
        break;

    // --- XÁC THỰC ---
    case 'register':
    case 'handleRegister':
        require_once __DIR__ . '/controller/AuthController.php';
        (new AuthController($pdo))->handleRegister();
        break;
    case 'login':
    case 'handleLogin':
        require_once __DIR__ . '/controller/AuthController.php';
        (new AuthController($pdo))->handleLogin();
        break;
    case 'logout':
        require_once __DIR__ . '/controller/AuthController.php';
        (new AuthController($pdo))->handleLogout();
        break;

    // --- SẢN PHẨM, TÌM KIẾM TỨC THÌ, YÊU THÍCH & ĐÁNH GIÁ ---
    case 'home':
        require_once __DIR__ . '/controller/ProductController.php';
        (new ProductController($pdo))->index();
        break;
    case 'detail':
        require_once __DIR__ . '/controller/ProductController.php';
        (new ProductController($pdo))->detail();
        break;
    case 'search-suggest':
        require_once __DIR__ . '/controller/ProductController.php';
        (new ProductController($pdo))->searchSuggest();
        break;
    case 'quick-view':
        require_once __DIR__ . '/controller/ProductController.php';
        (new ProductController($pdo))->quickView();
        break;
    case 'wishlist':
        require_once __DIR__ . '/controller/ProductController.php';
        (new ProductController($pdo))->wishlist();
        break;
    case 'toggle-wishlist':
        require_once __DIR__ . '/controller/ProductController.php';
        (new ProductController($pdo))->toggleWishlist();
        break;
    case 'add-review':
        require_once __DIR__ . '/controller/ProductController.php';
        (new ProductController($pdo))->submitReview();
        break;

    // --- GIỎ HÀNG, THANH TOÁN & ĐƠN HÀNG ---
    case 'add-to-cart':
        require_once __DIR__ . '/controller/CartController.php';
        (new CartController($pdo))->addToCart();
        break;
    case 'cart':
        require_once __DIR__ . '/controller/CartController.php';
        (new CartController($pdo))->viewCart();
        break;
    case 'update-cart':
        require_once __DIR__ . '/controller/CartController.php';
        (new CartController($pdo))->updateCart();
        break;
    case 'remove-from-cart':
        require_once __DIR__ . '/controller/CartController.php';
        (new CartController($pdo))->removeFromCart();
        break;
    case 'checkout':
    case 'payment':
        require_once __DIR__ . '/controller/CartController.php';
        (new CartController($pdo))->payment();
        break;
    case 'my-orders':
        require_once __DIR__ . '/controller/CartController.php';
        (new CartController($pdo))->myOrders();
        break;
    case 'cancel-order':
        require_once __DIR__ . '/controller/CartController.php';
        (new CartController($pdo))->cancelOrder();
        break;
    case 'track-order':
        require_once __DIR__ . '/controller/CartController.php';
        (new CartController($pdo))->trackOrder();
        break;
    case 'invoice':
        require_once __DIR__ . '/controller/CartController.php';
        (new CartController($pdo))->invoice();
        break;

    // --- HỒ SƠ CÁ NHÂN ---
    case 'profile':
        require_once __DIR__ . '/controller/ProfileController.php';
        (new ProfileController($pdo))->index();
        break;
    case 'profile-update':
        require_once __DIR__ . '/controller/ProfileController.php';
        (new ProfileController($pdo))->update();
        break;
    case 'profile-password':
        require_once __DIR__ . '/controller/ProfileController.php';
        (new ProfileController($pdo))->changePassword();
        break;

    // --- QUẢN TRỊ: DASHBOARD, BÁO CÁO, ĐƠN HÀNG, NGƯỜI DÙNG ---
    case 'admin':
    case 'admin-dashboard':
    case 'dashboard':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->dashboard();
        break;
    case 'admin-restock':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->quickRestock();
        break;
    case 'admin-reports':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->reports();
        break;
    case 'admin-export':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->exportReport();
        break;
    case 'admin-orders':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->manageOrders();
        break;
    case 'admin-update-order':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->updateOrderStatus();
        break;
    case 'admin-delete-order':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->deleteOrder();
        break;
    case 'admin-users':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->manageUsers();
        break;
    case 'admin-update-role':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->updateUserRole();
        break;
    case 'admin-create-user':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->createUser();
        break;
    case 'admin-toggle-user':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->toggleUserStatus();
        break;
    case 'admin-delete-user':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->deleteUser();
        break;
    case 'admin-reset':
        require_once __DIR__ . '/controller/AdminController.php';
        (new AdminController($pdo))->resetDemoData();
        break;

    // --- QUẢN LÝ SÁCH & THỂ LOẠI (CRUD) ---
    case 'manage-books':
        require_once __DIR__ . '/controller/BookController.php';
        (new BookController($pdo))->manage();
        break;
    case 'book-save':
        require_once __DIR__ . '/controller/BookController.php';
        (new BookController($pdo))->save();
        break;
    case 'book-delete':
        require_once __DIR__ . '/controller/BookController.php';
        (new BookController($pdo))->delete();
        break;
    case 'book-toggle-status':
        require_once __DIR__ . '/controller/BookController.php';
        (new BookController($pdo))->toggleStatus();
        break;
    case 'category-save':
        require_once __DIR__ . '/controller/BookController.php';
        (new BookController($pdo))->saveCategory();
        break;
    case 'category-delete':
        require_once __DIR__ . '/controller/BookController.php';
        (new BookController($pdo))->deleteCategory();
        break;

    // --- NHẬP KHO & NHÀ CUNG CẤP ---
    case 'admin-imports':
        require_once __DIR__ . '/controller/ImportController.php';
        (new ImportController($pdo))->index();
        break;
    case 'import-create':
        require_once __DIR__ . '/controller/ImportController.php';
        (new ImportController($pdo))->createReceipt();
        break;
    case 'admin-stock-audit':
        require_once __DIR__ . '/controller/ImportController.php';
        (new ImportController($pdo))->stockAudit();
        break;
    case 'supplier-save':
        require_once __DIR__ . '/controller/ImportController.php';
        (new ImportController($pdo))->saveSupplier();
        break;
    case 'supplier-delete':
        require_once __DIR__ . '/controller/ImportController.php';
        (new ImportController($pdo))->deleteSupplier();
        break;

    // --- MẶC ĐỊNH ---
    default:
        require_once __DIR__ . '/controller/ProductController.php';
        (new ProductController($pdo))->index();
        break;
}
