<?php
$fromDate     = $fromDate ?? '';
$toDate       = $toDate ?? '';
$summary      = $summary ?? [];
$revByPeriod  = $revByPeriod ?? [];
$revByCat     = $revByCat ?? [];
$statusDist   = $statusDist ?? [];
$topBooks     = $topBooks ?? [];
$topCustomers = $topCustomers ?? [];
$lowStock     = $lowStock ?? [];

$periodLabels = array_column($revByPeriod, 'period');
$periodValues = array_map('floatval', array_column($revByPeriod, 'revenue'));
$periodOrders = array_map('intval', array_column($revByPeriod, 'order_count'));

$catLabels = array_column($revByCat, 'category_name');
$catValues = array_map('floatval', array_column($revByCat, 'revenue'));

$statusLabels = array_map(fn($r) => status_label($r['status']), $statusDist);
$statusValues = array_map('intval', array_column($statusDist, 'cnt'));
$statusColorMap = [
    'Pending'    => '#f59e0b',
    'Processing' => '#2563eb',
    'Shipping'   => '#0284c7',
    'Completed'  => '#059669',
    'Cancelled'  => '#dc2626',
];
$statusColors = array_map(fn($r) => $statusColorMap[$r['status']] ?? '#64748b', $statusDist);

$exportQuery = http_build_query(array_filter([
    'from_date' => $fromDate,
    'to_date'   => $toDate,
]));
$exportSuffix = $exportQuery ? ('&' . $exportQuery) : '';
?>

<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-head">
    <h2 class="page-title">📈 Báo Cáo Doanh Thu, Nhập Kho &amp; Thống Kê</h2>
    <div class="no-print" style="display: flex; gap: 8px; flex-wrap: wrap;">
        <button type="button" onclick="window.print()" class="btn btn-navy btn-sm">🖨️ In báo cáo (PDF)</button>
        <a href="index.php?action=admin-export&type=orders<?= e($exportSuffix) ?>" class="btn btn-success btn-sm">📥 Xuất CSV Đơn hàng</a>
        <a href="index.php?action=admin-export&type=imports<?= e($exportSuffix) ?>" class="btn btn-teal btn-sm">📥 Xuất CSV Nhập kho</a>
        <a href="index.php?action=admin-export&type=inventory" class="btn btn-outline btn-sm">📥 Xuất CSV Tồn kho</a>
    </div>
</div>

<!-- BỘ LỌC KHOẢNG THỜI GIAN -->
<div class="card no-print" style="margin-bottom: 20px;">
    <div class="card-body">
        <form action="index.php" method="GET" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: end;">
            <input type="hidden" name="action" value="admin-reports">
            <div class="form-group" style="margin: 0; min-width: 170px;">
                <label for="from_date">Từ ngày</label>
                <input type="date" id="from_date" name="from_date" class="form-control" value="<?= e($fromDate) ?>">
            </div>
            <div class="form-group" style="margin: 0; min-width: 170px;">
                <label for="to_date">Đến ngày</label>
                <input type="date" id="to_date" name="to_date" class="form-control" value="<?= e($toDate) ?>">
            </div>
            <button type="submit" class="btn btn-primary">🔍 Lọc báo cáo</button>
            <?php if ($fromDate !== '' || $toDate !== ''): ?>
                <a href="index.php?action=admin-reports" class="btn btn-outline">Xem toàn bộ</a>
            <?php endif; ?>
            <span class="text-muted" style="font-size: 12.5px; margin-left: auto;">
                Kỳ báo cáo: <strong><?= $fromDate ?: 'Từ đầu' ?></strong> → <strong><?= $toDate ?: 'Hiện tại' ?></strong>
            </span>
        </form>
    </div>
</div>

<!-- KPI TÀI CHÍNH -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div>
            <div class="kpi-label">Doanh thu đã hoàn tất</div>
            <div class="kpi-value text-success"><?= format_vnd($summary['completed_revenue'] ?? 0) ?></div>
            <div class="kpi-sub">TB/đơn: <?= format_vnd($summary['avg_order_value'] ?? 0) ?></div>
        </div>
        <div class="kpi-icon" style="background: #ecfdf5; color: #059669;"><i class="fa-solid fa-sack-dollar"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Tổng doanh số (trừ hủy)</div>
            <div class="kpi-value" style="color: #2563eb;"><?= format_vnd($summary['gross_revenue'] ?? 0) ?></div>
            <div class="kpi-sub">Tổng: <?= (int)($summary['total_orders'] ?? 0) ?> đơn | Hủy: <?= (int)($summary['cancelled_orders'] ?? 0) ?></div>
        </div>
        <div class="kpi-icon" style="background: #eff6ff; color: #2563eb;"><i class="fa-solid fa-chart-line"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Chi phí nhập kho</div>
            <div class="kpi-value" style="color: #d97706;"><?= format_vnd($summary['import_cost'] ?? 0) ?></div>
            <div class="kpi-sub">Trên <?= (int)($summary['import_count'] ?? 0) ?> phiếu nhập</div>
        </div>
        <div class="kpi-icon" style="background: #fffbeb; color: #d97706;"><i class="fa-solid fa-boxes-stacked"></i></div>
    </div>

    <div class="kpi-card">
        <div>
            <div class="kpi-label">Chênh lệch Thu - Chi nhập</div>
            <?php $cf = (float)($summary['cash_flow'] ?? 0); ?>
            <div class="kpi-value <?= $cf >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_vnd($cf) ?></div>
            <div class="kpi-sub"><?= $cf >= 0 ? 'Dương dòng tiền' : 'Đang đầu tư tồn kho' ?></div>
        </div>
        <div class="kpi-icon" style="background: #fff7ed; color: #ea580c;"><i class="fa-solid fa-scale-balanced"></i></div>
    </div>
</div>

<!-- BIỂU ĐỒ CHART.JS -->
<div class="charts-grid">
    <div class="card">
        <div class="card-header header-light">
            <h3>📅 Doanh thu &amp; Số đơn theo thời gian</h3>
        </div>
        <div class="card-body">
            <?php if (empty($revByPeriod)): ?>
                <p class="text-muted text-center" style="padding: 60px 0;">Chưa có dữ liệu đơn hàng trong kỳ này.</p>
            <?php else: ?>
                <div class="chart-box"><canvas id="chartRevenuePeriod"></canvas></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header header-light">
            <h3>🏷️ Phân bố trạng thái đơn hàng</h3>
        </div>
        <div class="card-body">
            <?php if (empty($statusDist)): ?>
                <p class="text-muted text-center" style="padding: 60px 0;">Chưa có đơn hàng trong kỳ này.</p>
            <?php else: ?>
                <div class="chart-box"><canvas id="chartOrderStatus"></canvas></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="charts-grid-2">
    <div class="card">
        <div class="card-header header-light">
            <h3>📚 Doanh thu theo thể loại sách</h3>
        </div>
        <div class="card-body">
            <?php if (empty($revByCat)): ?>
                <p class="text-muted text-center" style="padding: 60px 0;">Chưa có dữ liệu bán theo thể loại.</p>
            <?php else: ?>
                <div class="chart-box"><canvas id="chartCategoryRev"></canvas></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header header-light">
            <h3>👑 Top 5 Khách hàng mua nhiều nhất</h3>
        </div>
        <div class="table-wrap">
            <table class="data-table" style="min-width: 420px;">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Khách hàng</th>
                        <th class="text-center">Số đơn</th>
                        <th class="text-right">Tổng chi tiêu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topCustomers)): ?>
                        <tr><td colspan="4" class="text-center text-muted">Chưa có dữ liệu khách hàng.</td></tr>
                    <?php else: ?>
                        <?php foreach ($topCustomers as $i => $c): ?>
                            <tr>
                                <td><strong>#<?= $i + 1 ?></strong></td>
                                <td>
                                    <strong><?= e($c['full_name']) ?></strong>
                                    <div class="text-muted" style="font-size: 12px;"><?= e($c['email']) ?></div>
                                </td>
                                <td class="text-center"><?= (int)$c['order_count'] ?></td>
                                <td class="text-right"><strong><?= format_vnd($c['total_spent']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- BẢNG TOP SÁCH BÁN CHẠY -->
<div class="card" style="margin-bottom: 22px;">
    <div class="card-header">
        <h3>🏆 Bảng xếp hạng Sách bán chạy</h3>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Hạng</th>
                    <th>Tên sách</th>
                    <th>Thể loại</th>
                    <th class="text-center">Số lượng bán</th>
                    <th class="text-right">Doanh thu</th>
                    <th class="text-center">Tồn kho</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topBooks as $i => $b): ?>
                    <tr>
                        <td><strong>#<?= $i + 1 ?></strong></td>
                        <td><strong><?= e($b['title']) ?></strong></td>
                        <td><?= e($b['category_name'] ?? '—') ?></td>
                        <td class="text-center" style="font-weight: 700; color: #2563eb;"><?= (int)$b['total_sold'] ?></td>
                        <td class="text-right"><?= format_vnd($b['total_revenue']) ?></td>
                        <td class="text-center">
                            <span class="badge <?= (int)$b['stock_qty'] === 0 ? 'badge-out' : ((int)$b['stock_qty'] <= 5 ? 'badge-low' : 'badge-ok') ?>">
                                <?= (int)$b['stock_qty'] ?> cuốn
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    var periodLabels = <?= json_encode($periodLabels, JSON_UNESCAPED_UNICODE) ?>;
    var periodValues = <?= json_encode($periodValues) ?>;
    var periodOrders = <?= json_encode($periodOrders) ?>;

    var ctxRev = document.getElementById('chartRevenuePeriod');
    if (ctxRev && periodLabels.length > 0) {
        new Chart(ctxRev, {
            type: 'bar',
            data: {
                labels: periodLabels,
                datasets: [
                    {
                        label: 'Doanh thu (VNĐ)',
                        data: periodValues,
                        backgroundColor: 'rgba(37, 99, 235, 0.85)',
                        borderColor: '#2563eb',
                        borderRadius: 6,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Số đơn hàng',
                        data: periodOrders,
                        type: 'line',
                        borderColor: '#ea580c',
                        backgroundColor: '#ea580c',
                        tension: 0.3,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, position: 'left', ticks: { callback: function (v) { return (v / 1000) + 'k'; } } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { stepSize: 1 } }
                }
            }
        });
    }

    var statusLabels = <?= json_encode($statusLabels, JSON_UNESCAPED_UNICODE) ?>;
    var statusValues = <?= json_encode($statusValues) ?>;
    var statusColors = <?= json_encode($statusColors) ?>;

    var ctxSt = document.getElementById('chartOrderStatus');
    if (ctxSt && statusLabels.length > 0) {
        new Chart(ctxSt, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{ data: statusValues, backgroundColor: statusColors, borderWidth: 2, borderColor: '#fff' }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    var catLabels = <?= json_encode($catLabels, JSON_UNESCAPED_UNICODE) ?>;
    var catValues = <?= json_encode($catValues) ?>;

    var ctxCat = document.getElementById('chartCategoryRev');
    if (ctxCat && catLabels.length > 0) {
        new Chart(ctxCat, {
            type: 'bar',
            data: {
                labels: catLabels,
                datasets: [{
                    label: 'Doanh thu (VNĐ)',
                    data: catValues,
                    backgroundColor: ['#2563eb', '#059669', '#f59e0b', '#0284c7', '#ea580c', '#6366f1'],
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { callback: function (v) { return (v / 1000) + 'k'; } } } }
            }
        });
    }
});
</script>
