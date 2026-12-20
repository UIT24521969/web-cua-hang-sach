<?php
$kpis            = $kpis ?? [];
$alertBooks      = $alertBooks ?? [];
$topBooks        = $topBooks ?? [];
$allBooks        = $allBooks ?? [];
$outOfStockCount = $outOfStockCount ?? 0;
$lowStockCount   = $lowStockCount ?? 0;
?>

<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-head">
    <h2 class="page-title"><i class="fa-solid fa-gauge-high" style="color: var(--primary);"></i> Dashboard Thống Kê &amp; Quản Trị Kho</h2>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="index.php?action=admin-export&type=inventory" class="btn btn-success btn-sm"><i class="fa-solid fa-file-excel"></i> Xuất Excel Tồn kho</a>
        <a href="index.php?action=admin-reports" class="btn btn-outline btn-sm"><i class="fa-solid fa-chart-pie"></i> Xem Báo cáo chi tiết</a>
        <?php if (is_admin()): ?>
            <form action="index.php?action=admin-reset" method="POST" style="margin: 0;"
                  onsubmit="return confirm('Xóa toàn bộ đơn hàng thử nghiệm và đặt tồn kho tất cả sách về 20 cuốn?');">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-rotate"></i> Reset dữ liệu demo</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Doanh thu hoàn tất</div>
            <div class="kpi-value text-success"><?= format_vnd($kpis['total_revenue'] ?? 0) ?></div>
            <div class="kpi-sub">Chi phí nhập kho: <?= format_vnd($kpis['total_import'] ?? 0) ?></div>
        </div>
        <div class="kpi-icon" style="background: #ecfdf5; color: #059669;"><i class="fa-solid fa-sack-dollar"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Đơn hàng thành công</div>
            <div class="kpi-value"><?= (int)($kpis['total_orders'] ?? 0) ?> đơn</div>
            <div class="kpi-sub">Đang chờ xử lý: <?= (int)($kpis['pending_orders'] ?? 0) ?> đơn</div>
        </div>
        <div class="kpi-icon" style="background: #eff6ff; color: #2563eb;"><i class="fa-solid fa-receipt"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Tổng sách tồn kho</div>
            <div class="kpi-value"><?= number_format((int)($kpis['total_stock'] ?? 0)) ?> cuốn</div>
            <div class="kpi-sub">Trên <?= (int)($kpis['total_books'] ?? 0) ?> đầu sách</div>
        </div>
        <div class="kpi-icon" style="background: #fffbeb; color: #d97706;"><i class="fa-solid fa-boxes-stacked"></i></div>
    </div>

    <div class="kpi-card" style="<?= count($alertBooks) > 0 ? 'border-color: #fecaca;' : '' ?>">
        <div>
            <div class="kpi-label">Cảnh báo tồn kho</div>
            <div class="kpi-value text-danger"><?= count($alertBooks) ?> đầu sách</div>
            <div class="kpi-sub">Hết hàng: <strong><?= $outOfStockCount ?></strong> | Sắp hết: <strong><?= $lowStockCount ?></strong></div>
        </div>
        <div class="kpi-icon" style="background: #fef2f2; color: #dc2626;"><i class="fa-solid fa-triangle-exclamation"></i></div>
    </div>
</div>

<!-- NHẬP NHANH SỐ LƯỢNG VÀO KHO -->
<div class="card" style="margin-bottom: 22px;">
    <div class="card-body" style="background: #f8fafc;">
        <form action="index.php?action=admin-restock" method="POST" style="display: flex; flex-wrap: wrap; align-items: center; gap: 12px;">
            <?= csrf_field() ?>
            <strong style="color: var(--navy);"><i class="fa-solid fa-box-open"></i> Nhập nhanh tồn kho:</strong>
            <select name="book_id" class="form-control" style="flex: 1; min-width: 240px;" required>
                <option value="">-- Chọn cuốn sách cần cộng số lượng --</option>
                <?php foreach ($allBooks as $b): ?>
                    <option value="<?= (int)$b['book_id'] ?>">
                        #<?= (int)$b['book_id'] ?> - <?= e($b['title']) ?> (Hiện còn: <?= (int)$b['stock_qty'] ?> cuốn)
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="add_qty" value="10" min="1" max="5000" class="form-control" style="width: 100px; text-align: center; font-weight: 700;" required>
            <button type="submit" class="btn btn-primary">+ Xác nhận nhập</button>
            <a href="index.php?action=admin-imports" class="btn btn-outline btn-sm">Lập phiếu nhập đầy đủ →</a>
        </form>
    </div>
</div>

<!-- BẢNG CẢNH BÁO TỒN KHO -->
<div class="card" style="margin-bottom: 22px;">
    <div class="card-header header-danger">
        <h3><i class="fa-solid fa-triangle-exclamation"></i> Cảnh Báo Tồn Kho (Hết hàng &amp; Tồn ≤ 5 cuốn)</h3>
        <span class="badge" style="background: rgba(255,255,255,0.2); color: #fff;"><?= count($alertBooks) ?> đầu sách cần nhập</span>
    </div>
    <?php if (empty($alertBooks)): ?>
        <div class="card-body text-center text-success">
            <strong>🎉 Tuyệt vời! Tất cả đầu sách đều đang có tồn kho ổn định (&gt; 5 cuốn).</strong>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Tên sách</th>
                        <th class="text-right">Giá bán</th>
                        <th class="text-center">Tồn hiện tại</th>
                        <th class="text-center">Mức cảnh báo</th>
                        <th class="text-right">Nhập nhanh</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alertBooks as $book):
                        $qty = (int)$book['stock_qty'];
                        $isOut = ($qty === 0);
                    ?>
                        <tr class="<?= $isOut ? 'row-danger' : 'row-warning' ?>">
                            <td><strong>#<?= (int)$book['book_id'] ?></strong></td>
                            <td>
                                <strong><?= e($book['title']) ?></strong>
                                <div class="text-muted" style="font-size: 12px;"><?= e($book['author'] ?? '') ?></div>
                            </td>
                            <td class="text-right"><?= format_vnd($book['price']) ?></td>
                            <td class="text-center" style="font-weight: 800; color: <?= $isOut ? '#dc2626' : '#d97706' ?>;"><?= $qty ?> cuốn</td>
                            <td class="text-center">
                                <span class="badge <?= $isOut ? 'badge-out' : 'badge-low' ?>"><?= $isOut ? 'HẾT HÀNG' : 'SẮP HẾT' ?></span>
                            </td>
                            <td class="text-right">
                                <form action="index.php?action=admin-restock" method="POST" style="display: inline-flex; gap: 6px; align-items: center;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="book_id" value="<?= (int)$book['book_id'] ?>">
                                    <input type="number" name="add_qty" value="20" min="1" max="500" class="form-control" style="width: 72px; padding: 5px 6px; text-align: center;">
                                    <button type="submit" class="btn btn-primary btn-sm">+ Nhập</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- TOP 5 SÁCH BÁN CHẠY -->
<div class="card">
    <div class="card-header">
        <h3>🏆 Top 5 Sách Bán Chạy Nhất (Không tính đơn đã hủy)</h3>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Hạng</th>
                    <th>Tên sách</th>
                    <th class="text-right">Giá bán</th>
                    <th class="text-center">Đã bán</th>
                    <th class="text-right">Doanh thu</th>
                    <th class="text-center">Tồn còn lại</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topBooks as $idx => $item):
                    $rem = (int)$item['stock_qty'];
                ?>
                    <tr>
                        <td><strong>#<?= $idx + 1 ?></strong></td>
                        <td><strong><?= e($item['title']) ?></strong></td>
                        <td class="text-right"><?= format_vnd($item['price']) ?></td>
                        <td class="text-center" style="font-weight: 700; color: #0284c7;"><?= (int)$item['total_sold'] ?> cuốn</td>
                        <td class="text-right"><?= format_vnd($item['total_revenue']) ?></td>
                        <td class="text-center">
                            <span class="badge <?= $rem === 0 ? 'badge-out' : ($rem <= 5 ? 'badge-low' : 'badge-ok') ?>"><?= $rem ?> cuốn</span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
