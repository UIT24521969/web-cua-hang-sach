<?php
$activeAdminTab = $activeAdminTab ?? 'dashboard';
$isOnlyAdmin = is_admin();
?>
<nav class="admin-subnav no-print" aria-label="Menu quản trị">
    <a href="index.php?action=admin" class="<?= $activeAdminTab === 'dashboard' ? 'active' : '' ?>"><i class="fa-solid fa-gauge-high"></i> Tổng quan &amp; Kho</a>
    <a href="index.php?action=admin-reports" class="<?= $activeAdminTab === 'reports' ? 'active' : '' ?>"><i class="fa-solid fa-chart-pie"></i> Báo cáo &amp; Biểu đồ</a>
    <a href="index.php?action=manage-books" class="<?= $activeAdminTab === 'books' ? 'active' : '' ?>"><i class="fa-solid fa-book"></i> Quản lý Sách &amp; Thể loại</a>
    <a href="index.php?action=admin-imports" class="<?= $activeAdminTab === 'imports' ? 'active' : '' ?>"><i class="fa-solid fa-boxes-stacked"></i> Nhập kho, Kiểm kê &amp; NCC</a>
    <a href="index.php?action=admin-orders" class="<?= $activeAdminTab === 'orders' ? 'active' : '' ?>"><i class="fa-solid fa-receipt"></i> Quản lý Đơn hàng</a>
    <?php if ($isOnlyAdmin): ?>
        <a href="index.php?action=admin-users" class="<?= $activeAdminTab === 'users' ? 'active' : '' ?>"><i class="fa-solid fa-users-gear"></i> Tài khoản &amp; Phân quyền</a>
    <?php endif; ?>
</nav>
