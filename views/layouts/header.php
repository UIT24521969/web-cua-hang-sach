<?php
$pageTitle = $pageTitle ?? 'Smart Bookstore - Nhà Sách Trực Tuyến Thông Minh';
$curUser   = current_user();
$curRole   = user_role();
$cartCount = cart_count();
$wishCount = wishlist_count($pdo ?? null);
$flashes   = get_flashes();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/images/logo.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Lora:ital,wght@0,600;0,700;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="topbar">
    <div class="container topbar-inner">
        <div class="topbar-left">
            <span class="promo-pill"><i class="fa-solid fa-truck-fast"></i> Miễn phí giao hàng đơn từ 250.000 đ &nbsp;•&nbsp; Mã ưu đãi <strong>UIT10</strong> giảm 10%</span>
            <span class="topbar-hide-sm"><i class="fa-solid fa-phone-volume"></i> 0988 123 456</span>
        </div>
        <div class="topbar-right">
            <span class="topbar-hide-sm"><i class="fa-solid fa-graduation-cap"></i> Đồ án IS207 — UIT</span>
            <a href="index.php?action=track-order"><i class="fa-solid fa-truck-fast"></i> Tra cứu đơn hàng</a>
        </div>
    </div>
</div>

<header class="site-header">
    <div class="container navbar">
        <a href="index.php" class="brand" aria-label="Smart Bookstore Trang chủ">
            <img src="assets/images/logo.svg" alt="Smart Bookstore" class="brand-logo-img">
            <span class="brand-text">
                <strong class="brand-wordmark">Smart <span>Bookstore</span></strong>
                <span>TRI THỨC &amp; HỌC TẬP THÔNG MINH</span>
            </span>
        </a>

        <div class="nav-search-wrap">
            <form class="nav-search" action="index.php#catalog" method="GET" autocomplete="off">
                <input type="hidden" name="action" value="home">
                <input type="text" id="liveSearchInput" name="keyword" value="<?= e($_GET['keyword'] ?? '') ?>" placeholder="Tìm tên sách, tác giả, ISBN...">
                <button type="submit" title="Tìm kiếm"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
            <div id="liveSearchDropdown" class="live-search-dd" aria-label="Gợi ý tìm kiếm"></div>
        </div>

        <ul class="nav-links">
            <li><a href="index.php"><i class="fa-solid fa-house"></i> Trang chủ</a></li>
            <li><a href="javascript:void(0)" onclick="toggleAIChat()" class="nav-ai"><i class="fa-solid fa-wand-magic-sparkles"></i> Trợ lý AI</a></li>
            <?php if ($curUser): ?>
                <li>
                    <a href="index.php?action=wishlist" class="nav-wish" title="Sách yêu thích">
                        <i class="fa-solid fa-heart" style="color: #E11D48;"></i>
                        <span class="wish-badge" id="navWishBadge" style="<?= $wishCount > 0 ? '' : 'display:none;' ?>"><?= $wishCount ?></span>
                    </a>
                </li>
            <?php endif; ?>
            <li>
                <a href="index.php?action=cart" class="nav-cart">
                    <i class="fa-solid fa-bag-shopping"></i> Giỏ hàng
                    <span class="cart-badge" id="navCartBadge" style="<?= $cartCount > 0 ? '' : 'display:none;' ?>"><?= $cartCount ?></span>
                </a>
            </li>

            <?php if ($curUser): ?>
                <li><a href="index.php?action=my-orders"><i class="fa-solid fa-box"></i> Đơn hàng</a></li>
            <?php endif; ?>

            <?php if (in_array($curRole, [1, 2], true)): ?>
                <li><a href="index.php?action=admin" class="nav-admin"><i class="fa-solid fa-gauge-high"></i> Quản trị</a></li>
            <?php endif; ?>

            <?php if ($curUser): ?>
                <li class="nav-user-divider">
                    <a href="index.php?action=profile" class="nav-user-chip" title="Hồ sơ cá nhân">
                        <span class="nav-avatar"><?= e(mb_strtoupper(mb_substr($curUser['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
                        <span class="nav-user-name"><?= e($curUser['full_name']) ?></span>
                    </a>
                </li>
                <li><a href="index.php?action=logout" class="nav-logout" title="Đăng xuất"><i class="fa-solid fa-right-from-bracket"></i></a></li>
            <?php else: ?>
                <li class="nav-user-divider"><a href="index.php?action=login" class="nav-login-btn"><i class="fa-regular fa-user"></i> Đăng nhập</a></li>
                <li><a href="index.php?action=register" class="nav-register"><i class="fa-solid fa-user-plus"></i> Đăng ký</a></li>
            <?php endif; ?>
        </ul>
    </div>
</header>

<main class="site-main">
    <div class="container">
        <?php if (!empty($flashes)): ?>
            <div class="flash-stack">
                <?php foreach ($flashes as $fl): ?>
                    <?php $type = in_array($fl['type'], ['success', 'error', 'warning', 'info'], true) ? $fl['type'] : 'info'; ?>
                    <div class="flash flash-<?= e($type) ?>">
                        <span>
                            <?php if ($type === 'success'): ?><i class="fa-solid fa-circle-check"></i>
                            <?php elseif ($type === 'error'): ?><i class="fa-solid fa-circle-exclamation"></i>
                            <?php elseif ($type === 'warning'): ?><i class="fa-solid fa-triangle-exclamation"></i>
                            <?php else: ?><i class="fa-solid fa-circle-info"></i><?php endif; ?>
                            <?= e($fl['message']) ?>
                        </span>
                        <button type="button" class="flash-close" onclick="this.parentElement.remove()">×</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
