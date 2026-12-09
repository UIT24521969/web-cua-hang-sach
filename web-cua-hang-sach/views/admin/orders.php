<style>
    .admin-orders-wrap {
        max-width: 1200px;
        margin: 35px auto;
        padding: 0 20px;
        font-family: Arial, sans-serif;
    }
    .admin-top-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        border-left: 4px solid #0f766e;
        padding-left: 14px;
        margin-bottom: 22px;
    }
    .admin-top-header h2 {
        margin: 0;
        color: #0f172a;
        font-size: 22px;
    }
    .filter-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 20px;
    }
    .filter-pill {
        padding: 7px 14px;
        border-radius: 20px;
        text-decoration: none;
        font-size: 13px;
        font-weight: bold;
        border: 1px solid #cbd5e1;
        color: #334155;
        background: #ffffff;
    }
    .filter-pill.active, .filter-pill:hover {
        background: #0f172a;
        color: #ffffff;
        border-color: #0f172a;
    }
    .orders-table-card {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.05);
        overflow-x: auto;
    }
    .admin-orders-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 900px;
    }
    .admin-orders-table th {
        background: #0f172a;
        color: #ffffff;
        text-align: left;
        padding: 13px 16px;
        font-size: 13px;
        text-transform: uppercase;
    }
    .admin-orders-table td {
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
        font-size: 13.5px;
        color: #1e293b;
    }
    .status-select {
        padding: 6px 10px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        font-size: 13px;
        font-weight: bold;
        background: #f8fafc;
    }
    .btn-save-status {
        background: #0f766e;
        color: #ffffff;
        border: none;
        padding: 7px 12px;
        border-radius: 6px;
        font-size: 12.5px;
        font-weight: bold;
        cursor: pointer;
    }
    .btn-save-status:hover {
        background: #115e59;
    }
    .btn-delete-order {
        background: #dc2626;
        color: #ffffff;
        border: none;
        padding: 7px 11px;
        border-radius: 6px;
        font-size: 12.5px;
        font-weight: bold;
        cursor: pointer;
    }
    .btn-delete-order:hover {
        background: #b91c1c;
    }
</style>

<div class="admin-orders-wrap">
    <div class="admin-top-header">
        <h2>📋 Quản Lý Đơn Hàng & Trạng Thái Giao Hàng</h2>
        <div style="display: flex; flex-wrap: wrap; gap: 10px;">
            <a href="index.php?action=admin-export&type=orders" style="background: #059669; color: #fff; padding: 9px 16px; border-radius: 8px; text-decoration: none; font-size: 13.5px; font-weight: bold;">
                📥 Xuất Excel Doanh Thu
            </a>
            <a href="index.php?action=admin" style="background: #0f172a; color: #fff; padding: 9px 16px; border-radius: 8px; text-decoration: none; font-size: 13.5px; font-weight: bold;">
                ← Quay lại Dashboard Kho
            </a>
        </div>
    </div>

    <?php if (!empty($_SESSION['admin_order_msg'])): ?>
        <div style="background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 14px;">
            ✅ <?= htmlspecialchars($_SESSION['admin_order_msg']) ?>
        </div>
        <?php unset($_SESSION['admin_order_msg']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['admin_order_err'])): ?>
        <div style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 14px;">
            ⚠️ <?= htmlspecialchars($_SESSION['admin_order_err']) ?>
        </div>
        <?php unset($_SESSION['admin_order_err']); ?>
    <?php endif; ?>

    <!-- Bộ lọc theo trạng thái -->
    <div class="filter-pills">
        <?php $curStatus = $_GET['status'] ?? ''; ?>
        <a href="index.php?action=admin-orders" class="filter-pill <?= $curStatus === '' ? 'active' : '' ?>">Tất cả đơn</a>
        <?php foreach (['Pending', 'Processing', 'Shipping', 'Completed', 'Cancelled'] as $st): ?>
            <a href="index.php?action=admin-orders&status=<?= $st ?>" class="filter-pill <?= $curStatus === $st ? 'active' : '' ?>">
                <?= $st ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="orders-table-card">
        <table class="admin-orders-table">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Chi tiết sách đặt mua</th>
                    <th>Tổng tiền</th>
                    <th>Ngày đặt</th>
                    <th>Cập nhật trạng thái / Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color: #64748b;">
                            Không có đơn hàng nào phù hợp với bộ lọc hiện tại.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <?php
                            $oid = (int)$ord['order_id'];
                            $items = $orderDetailsMap[$oid] ?? [];
                        ?>
                        <tr>
                            <td style="font-weight: bold; color: #0f172a;">#DH<?= $oid ?></td>
                            <td>
                                <strong><?= htmlspecialchars($ord['full_name'] ?? ('User #' . $ord['user_id'])) ?></strong>
                                <div style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($ord['email'] ?? '') ?></div>
                                <?php if (!empty($ord['phone'])): ?>
                                    <div style="font-size: 12px; color: #64748b;">SĐT: <?= htmlspecialchars($ord['phone']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php foreach ($items as $it): ?>
                                    <div style="margin-bottom: 4px;">
                                        • <?= htmlspecialchars($it['title'] ?? ('Sách #' . $it['book_id'])) ?>
                                        <span style="color: #0284c7; font-weight: bold;">(x<?= (int)$it['quantity'] ?>)</span>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                            <td style="font-weight: bold; color: #dc2626;">
                                <?= number_format($ord['total_amount'], 0, ',', '.') ?> đ
                            </td>
                            <td style="color: #64748b; font-size: 12.5px;">
                                <?= htmlspecialchars($ord['order_date'] ?? '') ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <form action="index.php?action=admin-update-order" method="POST" style="display: flex; gap: 6px; align-items: center; margin: 0;">
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <select name="status" class="status-select">
                                            <?php foreach (['Pending', 'Processing', 'Shipping', 'Completed', 'Cancelled'] as $st): ?>
                                                <option value="<?= $st ?>" <?= ($ord['status'] ?? '') === $st ? 'selected' : '' ?>>
                                                    <?= $st ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn-save-status">Lưu</button>
                                    </form>

                                    <form action="index.php?action=admin-delete-order" method="POST" style="margin: 0;" onsubmit="return confirm('Bạn có chắc muốn xóa vĩnh viễn đơn hàng #DH<?= $oid ?>? Số lượng sách (nếu đơn chưa hủy) sẽ được hoàn trả về kho.');">
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <button type="submit" class="btn-delete-order">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>