<?php
$totalRevenue    = $totalRevenue ?? 0;
$totalOrders     = $totalOrders ?? 0;
$totalStock      = $totalStock ?? 0;
$totalBooks      = $totalBooks ?? 0;
$alertBooks      = $alertBooks ?? [];
$outOfStockCount = $outOfStockCount ?? 0;
$lowStockCount   = $lowStockCount ?? 0;
$topBooks        = $topBooks ?? [];
$allBooks        = $allBooks ?? [];
?>
<!-- views/admin/dashboard.php -->
<style>
    .admin-wrap {
        max-width: 1200px;
        margin: 35px auto;
        padding: 0 20px;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .admin-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 25px;
    }
    .admin-title {
        color: #0f2b48;
        font-size: 24px;
        font-weight: 700;
        border-left: 5px solid #0284c7;
        padding-left: 14px;
        margin: 0;
    }
    .admin-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .kpi-card {
        background: #ffffff;
        border-radius: 14px;
        padding: 22px;
        box-shadow: 0 4px 18px rgba(15, 43, 72, 0.06);
        border: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .kpi-label {
        color: #64748b;
        font-size: 13px;
        font-weight: 600;
        text-transform: uppercase;
        margin-bottom: 6px;
    }
    .kpi-value {
        font-size: 26px;
        font-weight: 800;
        color: #0f2b48;
    }
    .kpi-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }
    .panel-card {
        background: #ffffff;
        border-radius: 14px;
        box-shadow: 0 4px 18px rgba(15, 43, 72, 0.06);
        border: 1px solid #e2e8f0;
        margin-bottom: 30px;
        overflow: hidden;
    }
    .panel-head {
        padding: 16px 22px;
        background: #0f2b48;
        color: #ffffff;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .panel-head.alert-head {
        background: linear-gradient(135deg, #991b1b, #b91c1c);
    }
    .panel-head h3 {
        margin: 0;
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .admin-table {
        width: 100%;
        border-collapse: collapse;
    }
    .admin-table th {
        background: #f8fafc;
        color: #334155;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    .admin-table td {
        padding: 14px 20px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 14px;
        color: #1e293b;
        vertical-align: middle;
    }
    .row-danger { background-color: #fef2f2; }
    .row-warning { background-color: #fffbeb; }
    .badge-out {
        background: #dc2626;
        color: #fff;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
    }
    .badge-low {
        background: #f59e0b;
        color: #fff;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
    }
    .badge-ok {
        background: #16a34a;
        color: #fff;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .restock-form {
        display: inline-flex;
        gap: 6px;
        align-items: center;
    }
    .restock-input {
        width: 65px;
        padding: 6px 8px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        text-align: center;
        font-weight: 600;
    }
    .btn-restock {
        background: #0284c7;
        color: #fff;
        border: none;
        padding: 7px 12px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-restock:hover { background: #0369a1; }
</style>

<div class="admin-wrap">
    <div class="admin-header">
        <h2 class="admin-title">📊 Dashboard Thống Kê & Quản Trị Kho</h2>
        <div class="admin-actions">
            <a href="index.php?action=admin-export&type=inventory" style="background: #059669; color: #fff; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600;">
                📥 Xuất Excel Tồn Kho
            </a>
            <a href="index.php?action=admin-orders" style="background: #0284c7; color: #fff; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600;">
                📋 Quản lý đơn hàng
            </a>
            <a href="index.php?action=manage-books" style="background: #0f2b48; color: #fff; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600;">
                📚 Quản lý danh mục sách
            </a>
            <a href="index.php?action=admin-reset" onclick="return confirm('Xóa toàn bộ đơn hàng thử nghiệm và đưa tồn kho tất cả sách về 20 cuốn?');" style="background: #dc2626; color: #fff; padding: 10px 16px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600;">
                🔄 Reset dữ liệu
            </a>
        </div>
    </div>

    <?php if (!empty($_SESSION['admin_msg'])): ?>
        <div style="background: #f0fdf4; border: 1px solid #86efac; color: #15803d; padding: 14px 20px; border-radius: 10px; margin-bottom: 20px; font-weight: 600;">
            ✅ <?php echo htmlspecialchars($_SESSION['admin_msg']); unset($_SESSION['admin_msg']); ?>
        </div>
    <?php endif; ?>

    <!-- 4 THẺ CHỈ SỐ TỔNG QUAN (KPI) -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div>
                <div class="kpi-label">Doanh thu hoàn tất</div>
                <div class="kpi-value" style="color: #16a34a;"><?php echo number_format($totalRevenue, 0, ',', '.'); ?> đ</div>
            </div>
            <div class="kpi-icon" style="background: #dcfce7; color: #16a34a;">💰</div>
        </div>

        <div class="kpi-card">
            <div>
                <div class="kpi-label">Đơn hàng thành công</div>
                <div class="kpi-value"><?php echo number_format($totalOrders); ?> đơn</div>
            </div>
            <div class="kpi-icon" style="background: #e0f2fe; color: #0284c7;">🧾</div>
        </div>

        <div class="kpi-card">
            <div>
                <div class="kpi-label">Tổng sách tồn kho</div>
                <div class="kpi-value"><?php echo number_format($totalStock); ?> cuốn</div>
                <div style="font-size: 12px; color: #64748b; margin-top: 3px;">Trên <?php echo $totalBooks; ?> đầu sách</div>
            </div>
            <div class="kpi-icon" style="background: #f1f5f9; color: #0f2b48;">📦</div>
        </div>

        <div class="kpi-card" style="border-color: <?php echo count($alertBooks) > 0 ? '#fca5a5' : '#e2e8f0'; ?>;">
            <div>
                <div class="kpi-label">Cảnh báo tồn kho</div>
                <div class="kpi-value" style="color: #dc2626;"><?php echo count($alertBooks); ?> đầu sách</div>
                <div style="font-size: 12px; color: #b91c1c; margin-top: 3px;">
                    Hết hàng: <strong><?php echo $outOfStockCount; ?></strong> | Sắp hết: <strong><?php echo $lowStockCount; ?></strong>
                </div>
            </div>
            <div class="kpi-icon" style="background: #fee2e2; color: #dc2626;">⚠️</div>
        </div>
    </div>

    <!-- KHUNG NHẬP THÊM SỐ LƯỢNG VÀO KHO NHANH -->
    <div class="panel-card" style="padding: 20px 24px; background: #f8fafc; border: 1px solid #cbd5e1;">
        <form action="index.php?action=admin-restock" method="POST" style="display: flex; flex-wrap: wrap; align-items: center; gap: 15px; margin: 0;">
            <div style="font-weight: 700; color: #0f2b48; font-size: 15px; display: flex; align-items: center; gap: 8px;">
                📦 Nhập thêm số lượng vào kho:
            </div>

            <?php
            if (empty($allBooks)) {
                if (!isset($pdo) && !isset($conn) && !isset($db)) {
                    require 'config/db_connect.php';
                }
                $dbConn = $pdo ?? ($conn ?? ($db ?? null));
                if ($dbConn) {
                    $cols = $dbConn->query("SHOW COLUMNS FROM books")->fetchAll(PDO::FETCH_COLUMN);
                    $idCol = in_array('book_id', $cols) ? 'book_id' : 'id';
                    $sCol = 'stock_qty';
                    foreach (['stock_qty', 'stock', 'stock_quantity', 'quantity', 'inventory', 'so_luong'] as $c) {
                        if (in_array($c, $cols)) { $sCol = $c; break; }
                    }
                    $allBooks = $dbConn->query("SELECT {$idCol} AS book_id, title, {$sCol} AS current_stock FROM books ORDER BY title ASC")->fetchAll(PDO::FETCH_ASSOC);
                }
            }
            ?>

            <select name="book_id" required style="flex: 1; min-width: 260px; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; background: #fff; color: #0f172a;">
                <option value="">-- Chọn cuốn sách cần nhập thêm số lượng --</option>
                <?php foreach ($allBooks as $b): ?>
                    <option value="<?php echo $b['book_id']; ?>">
                        #<?php echo $b['book_id']; ?> - <?php echo htmlspecialchars($b['title']); ?> (Hiện còn: <?php echo (int)$b['current_stock']; ?> cuốn)
                    </option>
                <?php endforeach; ?>
            </select>

            <div style="display: flex; align-items: center; gap: 8px;">
                <label style="font-size: 14px; color: #475569; font-weight: 600;">Số lượng nhập:</label>
                <input type="number" name="add_qty" value="10" min="1" max="1000" required style="width: 85px; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; text-align: center; font-weight: 700; font-size: 14px;">
            </div>

            <button type="submit" style="background: #0284c7; color: #fff; border: none; padding: 10px 22px; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer; white-space: nowrap;">
                ➕ Xác nhận nhập kho
            </button>
        </form>
    </div>

    <!-- BẢNG 1: HỆ THỐNG CẢNH BÁO TỒN KHO & NHẬP HÀNG NHANH -->
    <div class="panel-card">
        <div class="panel-head alert-head">
            <h3>🚨 Cảnh Báo Tồn Kho (Hết hàng & Tồn dưới 5 cuốn)</h3>
            <span style="font-size: 13px; background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 20px;">
                Cần nhập bổ sung: <?php echo count($alertBooks); ?> đầu sách
            </span>
        </div>

        <?php if (empty($alertBooks)): ?>
            <div style="padding: 35px; text-align: center; color: #16a34a; font-weight: 600;">
                🎉 Tuyệt vời! Tất cả đầu sách trong kho đều đang có số lượng ổn định (> 5 cuốn).
            </div>
        <?php else: ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 8%;">Mã</th>
                        <th style="width: 34%;">Tên sách</th>
                        <th style="width: 15%;">Đơn giá</th>
                        <th style="width: 13%; text-align: center;">Tồn hiện tại</th>
                        <th style="width: 12%; text-align: center;">Mức cảnh báo</th>
                        <th style="width: 18%; text-align: right;">Nhập kho nhanh</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alertBooks as $book): 
                        $qty = (int)$book['current_stock'];
                        $isOut = ($qty === 0);
                    ?>
                        <tr class="<?php echo $isOut ? 'row-danger' : 'row-warning'; ?>">
                            <td><strong>#<?php echo $book['book_id']; ?></strong></td>
                            <td>
                                <div style="font-weight: 700; color: #0f172a;"><?php echo htmlspecialchars($book['title']); ?></div>
                                <div style="font-size: 12px; color: #64748b;">Tác giả: <?php echo htmlspecialchars($book['author'] ?? 'Đang cập nhật'); ?></div>
                            </td>
                            <td><?php echo number_format($book['price'], 0, ',', '.'); ?> đ</td>
                            <td style="text-align: center; font-weight: 800; font-size: 16px; color: <?php echo $isOut ? '#dc2626' : '#d97706'; ?>;">
                                <?php echo $qty; ?> cuốn
                            </td>
                            <td style="text-align: center;">
                                <?php if ($isOut): ?>
                                    <span class="badge-out">HẾT HÀNG</span>
                                <?php else: ?>
                                    <span class="badge-low">SẮP HẾT</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <form action="index.php?action=admin-restock" method="POST" class="restock-form">
                                    <input type="hidden" name="book_id" value="<?php echo $book['book_id']; ?>">
                                    <input type="number" name="add_qty" value="20" min="1" max="500" class="restock-input" title="Số lượng nhập thêm">
                                    <button type="submit" class="btn-restock">+ Nhập</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- BẢNG 2: TOP 5 SÁCH BÁN CHẠY & TÌNH TRẠNG KHO -->
    <div class="panel-card">
        <div class="panel-head">
            <h3>🏆 Top 5 Sách Bán Chạy Nhất</h3>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width: 10%;">Hạng</th>
                    <th style="width: 42%;">Tên sách</th>
                    <th style="width: 16%; text-align: right;">Giá bán</th>
                    <th style="width: 16%; text-align: center;">Đã bán</th>
                    <th style="width: 16%; text-align: center;">Tồn kho còn lại</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topBooks as $idx => $item): 
                    $rem = (int)$item['current_stock'];
                ?>
                    <tr>
                        <td><strong>#<?php echo $idx + 1; ?></strong></td>
                        <td style="font-weight: 600;"><?php echo htmlspecialchars($item['title']); ?></td>
                        <td style="text-align: right;"><?php echo number_format($item['price'], 0, ',', '.'); ?> đ</td>
                        <td style="text-align: center; font-weight: 700; color: #0284c7;"><?php echo (int)$item['total_sold']; ?> cuốn</td>
                        <td style="text-align: center;">
                            <?php if ($rem === 0): ?>
                                <span class="badge-out">0 cuốn</span>
                            <?php elseif ($rem <= 5): ?>
                                <span class="badge-low"><?php echo $rem; ?> cuốn</span>
                            <?php else: ?>
                                <span class="badge-ok"><?php echo $rem; ?> cuốn</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>