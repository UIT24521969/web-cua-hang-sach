<?php
$suppliers  = $suppliers ?? [];
$books      = $books ?? [];
$receipts   = $receipts ?? [];
$detailsMap = $detailsMap ?? [];
?>

<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-head">
    <h2 class="page-title">🚚 Quản Lý Nhập Kho &amp; Nhà Cung Cấp</h2>
    <a href="index.php?action=admin-export&type=imports" class="btn btn-success btn-sm">📥 Xuất Excel Phiếu nhập</a>
</div>

<!-- FORM TẠO PHIẾU NHẬP KHO -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header header-teal">
        <h3>📝 Lập Phiếu Nhập Kho Mới</h3>
    </div>
    <div class="card-body">
        <?php if (empty($suppliers) || empty($books)): ?>
            <p class="text-muted">Cần có ít nhất 1 nhà cung cấp và 1 đầu sách để lập phiếu nhập kho.</p>
        <?php else: ?>
            <form action="index.php?action=import-create" method="POST">
                <?= csrf_field() ?>
                <div class="form-group" style="max-width: 420px;">
                    <label for="supplier_id">Chọn Nhà cung cấp *</label>
                    <select id="supplier_id" name="supplier_id" class="form-control" required>
                        <option value="">-- Chọn nhà cung cấp --</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= (int)$s['supplier_id'] ?>"><?= e($s['supplier_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="table-wrap" style="margin-bottom: 14px;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 42%;">Sách nhập</th>
                                <th style="width: 16%;">Số lượng</th>
                                <th style="width: 20%;">Giá nhập (VNĐ)</th>
                                <th class="text-right" style="width: 15%;">Tạm tính</th>
                                <th class="text-center" style="width: 7%;">Xóa</th>
                            </tr>
                        </thead>
                        <tbody id="importRowsBody">
                            <tr>
                                <td>
                                    <select name="book_id[]" class="form-control" required>
                                        <?php foreach ($books as $b): ?>
                                            <option value="<?= (int)$b['book_id'] ?>">#<?= (int)$b['book_id'] ?> - <?= e($b['title']) ?> (Tồn: <?= (int)$b['stock_qty'] ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input type="number" name="quantity[]" value="10" min="1" class="form-control imp-qty" oninput="recalcImportTotal()" required></td>
                                <td><input type="number" name="import_price[]" value="50000" min="0" step="1000" class="form-control imp-price" oninput="recalcImportTotal()" required></td>
                                <td class="text-right imp-sub" style="font-weight: 700;">500.000 đ</td>
                                <td class="text-center"><button type="button" class="btn btn-danger btn-sm" onclick="removeImportRow(this)">✕</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <template id="importBookOptions">
                    <?php foreach ($books as $b): ?>
                        <option value="<?= (int)$b['book_id'] ?>">#<?= (int)$b['book_id'] ?> - <?= e($b['title']) ?> (Tồn: <?= (int)$b['stock_qty'] ?>)</option>
                    <?php endforeach; ?>
                </template>

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <button type="button" class="btn btn-outline" onclick="addImportRow()">+ Thêm dòng sách</button>
                    <div style="display: flex; align-items: center; gap: 16px;">
                        <span>Tổng chi phí phiếu nhập: <strong id="importTotalDisplay" class="text-danger" style="font-size: 19px;">500.000 đ</strong></span>
                        <button type="submit" class="btn btn-primary btn-lg">💾 Lưu phiếu &amp; Cộng kho</button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- LỊCH SỬ PHIẾU NHẬP KHO -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h3>📋 Lịch sử Phiếu nhập kho (<?= count($receipts) ?>)</h3>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã phiếu</th>
                    <th>Nhà cung cấp</th>
                    <th>Người lập</th>
                    <th>Chi tiết sách nhập</th>
                    <th class="text-right">Tổng chi phí</th>
                    <th>Ngày nhập</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($receipts)): ?>
                    <tr><td colspan="6" class="text-center text-muted">Chưa có phiếu nhập kho nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($receipts as $r):
                        $iid = (int)$r['import_id'];
                        $items = $detailsMap[$iid] ?? [];
                    ?>
                        <tr>
                            <td><strong>#PN<?= $iid ?></strong></td>
                            <td><?= e($r['supplier_name'] ?? '—') ?></td>
                            <td><?= e($r['staff_name'] ?? '—') ?></td>
                            <td>
                                <?php foreach ($items as $it): ?>
                                    <div style="font-size: 12.5px;">
                                        • <?= e($it['title'] ?? ('Sách #' . $it['book_id'])) ?>:
                                        <strong>+<?= (int)$it['quantity'] ?></strong> × <?= format_vnd($it['import_price']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                            <td class="text-right"><strong class="text-danger"><?= format_vnd($r['total_cost']) ?></strong></td>
                            <td class="text-muted" style="font-size: 12.5px;"><?= e($r['import_date']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- KIỂM KÊ & CÂN BẰNG TỒN KHO -->
<div class="card" id="audit" style="margin-bottom: 24px;">
    <div class="card-header">
        <h3>📋 Kiểm Kê &amp; Điều Chỉnh Tồn Kho Thực Tế</h3>
    </div>
    <div class="card-body">
        <form action="index.php?action=admin-stock-audit" method="POST" style="margin-bottom: 18px;">
            <?= csrf_field() ?>
            <div class="form-row">
                <div class="form-group" style="grid-column: span 2;">
                    <label>Chọn sách kiểm kê *</label>
                    <select name="book_id" class="form-control" required>
                        <option value="">-- Chọn đầu sách --</option>
                        <?php foreach ($books as $b): ?>
                            <option value="<?= (int)$b['book_id'] ?>">#<?= (int)$b['book_id'] ?> - <?= e($b['title']) ?> (Hệ thống: <?= (int)$b['stock_qty'] ?> cuốn)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tồn thực tế đếm được *</label>
                    <input type="number" name="actual_qty" min="0" class="form-control" required value="0">
                </div>
                <div class="form-group">
                    <label>Ghi chú lý do chênh lệch</label>
                    <input type="text" name="note" class="form-control" placeholder="VD: Hư hỏng, thất lạc, kiểm kê quý...">
                </div>
            </div>
            <button type="submit" class="btn btn-navy">✅ Lưu biên bản kiểm kê</button>
        </form>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Sách</th>
                        <th class="text-center">Hệ thống</th>
                        <th class="text-center">Thực tế</th>
                        <th class="text-center">Chênh lệch</th>
                        <th>Ghi chú</th>
                        <th>Người kiểm</th>
                        <th>Thời gian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($audits)): ?>
                        <tr><td colspan="8" class="text-center text-muted">Chưa có biên bản kiểm kê nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($audits as $a):
                            $diff = (int)$a['diff_qty'];
                            $diffCls = $diff > 0 ? 'text-success' : ($diff < 0 ? 'text-danger' : 'text-muted');
                            $diffTxt = $diff > 0 ? "+{$diff}" : (string)$diff;
                        ?>
                            <tr>
                                <td><strong>#KK<?= (int)$a['audit_id'] ?></strong></td>
                                <td><strong><?= e($a['title']) ?></strong></td>
                                <td class="text-center"><?= (int)$a['system_qty'] ?></td>
                                <td class="text-center"><strong><?= (int)$a['actual_qty'] ?></strong></td>
                                <td class="text-center"><strong class="<?= $diffCls ?>"><?= $diffTxt ?></strong></td>
                                <td class="text-muted" style="font-size: 12.5px;"><?= e($a['note'] ?? '') ?></td>
                                <td><?= e($a['staff_name'] ?? '') ?></td>
                                <td class="text-muted" style="font-size: 12px;"><?= e($a['audited_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- QUẢN LÝ NHÀ CUNG CẤP -->
<div class="card" id="suppliers">
    <div class="card-header header-light">
        <h3>🏢 Quản lý Nhà cung cấp (<?= count($suppliers) ?>)</h3>
    </div>
    <div class="card-body">
        <form action="index.php?action=supplier-save" method="POST" style="margin-bottom: 18px;">
            <?= csrf_field() ?>
            <div class="form-row">
                <div class="form-group">
                    <label>Tên nhà cung cấp *</label>
                    <input type="text" name="supplier_name" class="form-control" required placeholder="VD: NXB Giáo Dục">
                </div>
                <div class="form-group">
                    <label>Số điện thoại</label>
                    <input type="text" name="phone" class="form-control" placeholder="0283...">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" placeholder="contact@nxb.vn">
                </div>
                <div class="form-group">
                    <label>Địa chỉ</label>
                    <input type="text" name="address" class="form-control" placeholder="TP.HCM">
                </div>
            </div>
            <button type="submit" class="btn btn-teal">+ Thêm nhà cung cấp</button>
        </form>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên nhà cung cấp</th>
                        <th>Liên hệ</th>
                        <th>Địa chỉ</th>
                        <th class="text-center">Phiếu nhập</th>
                        <th class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($suppliers as $s): ?>
                        <tr>
                            <td>#<?= (int)$s['supplier_id'] ?></td>
                            <td><strong><?= e($s['supplier_name']) ?></strong></td>
                            <td style="font-size: 12.5px;">
                                <?= e($s['phone'] ?? '') ?>
                                <?php if (!empty($s['email'])): ?><div class="text-muted"><?= e($s['email']) ?></div><?php endif; ?>
                            </td>
                            <td class="text-muted"><?= e($s['address'] ?? '') ?></td>
                            <td class="text-center"><?= (int)$s['receipt_count'] ?></td>
                            <td class="text-center">
                                <form action="index.php?action=supplier-delete" method="POST" style="margin: 0;"
                                      onsubmit="return confirm('Xóa nhà cung cấp <?= e($s['supplier_name']) ?>?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="supplier_id" value="<?= (int)$s['supplier_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
