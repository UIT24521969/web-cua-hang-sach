<?php
$books      = $books ?? [];
$categories = $categories ?? [];
$editBook   = $editBook ?? null;
$keyword    = trim($_GET['keyword'] ?? '');
$catFilter  = (int)($_GET['category_id'] ?? 0);
?>

<?php require __DIR__ . '/_nav.php'; ?>

<div class="page-head">
    <h2 class="page-title">📚 Quản Lý Danh Mục Sách &amp; Thể Loại</h2>
    <a href="index.php?action=admin-export&type=inventory" class="btn btn-success btn-sm">📥 Xuất Excel Tồn kho</a>
</div>

<!-- FORM THÊM / SỬA SÁCH -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header <?= $editBook ? 'header-teal' : '' ?>">
        <h3><?= $editBook ? '✏️ Chỉnh sửa sách #' . (int)$editBook['book_id'] . ': ' . e($editBook['title']) : '➕ Thêm đầu sách mới' ?></h3>
        <?php if ($editBook): ?>
            <a href="index.php?action=manage-books" class="btn btn-outline btn-sm">Hủy chỉnh sửa</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form action="index.php?action=book-save" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="book_id" value="<?= (int)($editBook['book_id'] ?? 0) ?>">

            <div class="form-row">
                <div class="form-group">
                    <label for="title">Tên sách *</label>
                    <input type="text" id="title" name="title" class="form-control" required value="<?= e($editBook['title'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="author">Tác giả</label>
                    <input type="text" id="author" name="author" class="form-control" value="<?= e($editBook['author'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="publisher">Nhà xuất bản</label>
                    <input type="text" id="publisher" name="publisher" class="form-control" value="<?= e($editBook['publisher'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="category_id">Thể loại</label>
                    <select id="category_id" name="category_id" class="form-control">
                        <option value="">-- Chưa phân loại --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['category_id'] ?>"
                                <?= (int)($editBook['category_id'] ?? 0) === (int)$cat['category_id'] ? 'selected' : '' ?>>
                                <?= e($cat['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="price">Giá bán (VNĐ) *</label>
                    <input type="number" id="price" name="price" class="form-control" min="0" step="1000" required value="<?= e($editBook['price'] ?? '0') ?>">
                </div>
                <div class="form-group">
                    <label for="stock_qty">Số lượng tồn kho *</label>
                    <input type="number" id="stock_qty" name="stock_qty" class="form-control" min="0" required value="<?= (int)($editBook['stock_qty'] ?? 10) ?>">
                </div>
                <div class="form-group">
                    <label for="isbn">Mã ISBN</label>
                    <input type="text" id="isbn" name="isbn" class="form-control" placeholder="978-604-..." value="<?= e($editBook['isbn'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="cover_file">Tải lên ảnh bìa (JPG/PNG/WEBP, tối đa 2MB)</label>
                    <input type="file" id="cover_file" name="cover_file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                </div>
                <div class="form-group">
                    <label for="cover_url">Hoặc đường dẫn ảnh URL (tùy chọn)</label>
                    <input type="url" id="cover_url" name="cover_url" class="form-control" placeholder="https://...">
                </div>
            </div>

            <div class="form-group">
                <label for="description">Mô tả sách (cũng được dùng làm ngữ cảnh cho Trợ lý AI)</label>
                <textarea id="description" name="description" class="form-control" placeholder="Giới thiệu ngắn gọn nội dung sách..."><?= e($editBook['description'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary"><?= $editBook ? '💾 Lưu cập nhật' : '➕ Thêm sách mới' ?></button>
        </form>
    </div>
</div>

<!-- DANH SÁCH SÁCH -->
<div class="card" style="margin-bottom: 28px;">
    <div class="card-header header-light">
        <h3>📋 Danh sách sách hiện có (<?= count($books) ?>)</h3>
        <form action="index.php" method="GET" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <input type="hidden" name="action" value="manage-books">
            <input type="text" name="keyword" class="form-control" style="width: 190px;" value="<?= e($keyword) ?>" placeholder="Tìm tên, tác giả, ISBN...">
            <select name="category_id" class="form-control" style="width: 170px;">
                <option value="">Tất cả thể loại</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['category_id'] ?>" <?= $catFilter === (int)$cat['category_id'] ? 'selected' : '' ?>>
                        <?= e($cat['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-navy btn-sm">Lọc</button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Sách</th>
                    <th>Thể loại</th>
                    <th class="text-right">Giá bán</th>
                    <th class="text-center">Tồn kho</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-center">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($books)): ?>
                    <tr><td colspan="7" class="text-center text-muted">Không có sách phù hợp.</td></tr>
                <?php else: ?>
                    <?php foreach ($books as $b):
                        $st = (int)$b['stock_qty'];
                        $isActive = ($b['status'] ?? 'active') === 'active';
                    ?>
                        <tr style="<?= !$isActive ? 'opacity: 0.65; background: #f8fafc;' : '' ?>">
                            <td><strong>#<?= (int)$b['book_id'] ?></strong></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <img src="<?= e(book_cover_url($b['cover_image'] ?? '')) ?>" alt="" style="width: 36px; height: 48px; object-fit: cover; border-radius: 4px;">
                                    <div>
                                        <strong><?= e($b['title']) ?></strong>
                                        <div class="text-muted" style="font-size: 12px;"><?= e($b['author'] ?? '') ?> <?= !empty($b['isbn']) ? '• ' . e($b['isbn']) : '' ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($b['category_name'] ?? 'Chưa phân loại') ?></td>
                            <td class="text-right"><?= format_vnd($b['price']) ?></td>
                            <td class="text-center">
                                <span class="badge <?= $st === 0 ? 'badge-out' : ($st <= 5 ? 'badge-low' : 'badge-ok') ?>"><?= $st ?> cuốn</span>
                            </td>
                            <td class="text-center">
                                <span class="badge <?= $isActive ? 'badge-completed' : 'badge-cancelled' ?>">
                                    <?= $isActive ? 'Đang bán' : 'Ngừng bán' ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <div style="display: inline-flex; gap: 5px; flex-wrap: wrap; justify-content: center;">
                                    <a href="index.php?action=manage-books&edit_id=<?= (int)$b['book_id'] ?>" class="btn btn-primary btn-sm">Sửa</a>
                                    <form action="index.php?action=book-toggle-status" method="POST" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="book_id" value="<?= (int)$b['book_id'] ?>">
                                        <button type="submit" class="btn <?= $isActive ? 'btn-warning' : 'btn-success' ?> btn-sm" title="<?= $isActive ? 'Ngừng kinh doanh' : 'Mở bán lại' ?>">
                                            <?= $isActive ? '⏸️' : '▶️' ?>
                                        </button>
                                    </form>
                                    <form action="index.php?action=book-delete" method="POST" style="margin: 0;"
                                          onsubmit="return confirm('Xóa sách #<?= (int)$b['book_id'] ?> (<?= e($b['title']) ?>)?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="book_id" value="<?= (int)$b['book_id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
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

<!-- QUẢN LÝ THỂ LOẠI -->
<div class="card" id="categories">
    <div class="card-header">
        <h3>🏷️ Quản lý Thể loại sách</h3>
    </div>
    <div class="card-body">
        <form action="index.php?action=category-save" method="POST" style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 18px; align-items: end;">
            <?= csrf_field() ?>
            <div class="form-group" style="margin: 0; flex: 1; min-width: 200px;">
                <label>Tên thể loại mới *</label>
                <input type="text" name="category_name" class="form-control" placeholder="VD: Tâm lý học" required>
            </div>
            <div class="form-group" style="margin: 0; flex: 1.5; min-width: 240px;">
                <label>Mô tả ngắn</label>
                <input type="text" name="description" class="form-control" placeholder="Mô tả về thể loại...">
            </div>
            <button type="submit" class="btn btn-teal">+ Thêm thể loại</button>
        </form>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên thể loại</th>
                        <th>Mô tả</th>
                        <th class="text-center">Số sách</th>
                        <th class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td>#<?= (int)$cat['category_id'] ?></td>
                            <td><strong><?= e($cat['category_name']) ?></strong></td>
                            <td class="text-muted"><?= e($cat['description'] ?? '') ?></td>
                            <td class="text-center"><?= (int)$cat['book_count'] ?></td>
                            <td class="text-center">
                                <form action="index.php?action=category-delete" method="POST" style="margin: 0;"
                                      onsubmit="return confirm('Xóa thể loại <?= e($cat['category_name']) ?>?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="category_id" value="<?= (int)$cat['category_id'] ?>">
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
