<?php $books = $books ?? []; ?>

<div class="page-head">
    <h2 class="page-title">❤️ Danh Sách Sách Yêu Thích (<?= count($books) ?>)</h2>
    <a href="index.php#catalog" class="btn btn-outline btn-sm">← Khám phá thêm sách</a>
</div>

<?php if (empty($books)): ?>
    <div class="card">
        <div class="card-body text-center" style="padding: 56px 20px;">
            <div style="font-size: 46px; margin-bottom: 10px;">💝</div>
            <h3 style="margin: 0 0 8px;">Danh sách yêu thích đang trống</h3>
            <p class="text-muted">Bấm vào biểu tượng trái tim trên bất kỳ cuốn sách nào để lưu lại xem sau.</p>
            <a href="index.php#catalog" class="btn btn-primary btn-lg" style="margin-top: 8px;">Khám phá sách ngay</a>
        </div>
    </div>
<?php else: ?>
    <div class="book-grid">
        <?php foreach ($books as $b):
            $bid = (int)$b['book_id'];
            $stock = (int)$b['stock_qty'];
        ?>
            <div class="book-card">
                <div class="book-thumb">
                    <a href="index.php?action=detail&id=<?= $bid ?>">
                        <img src="<?= e(book_cover_url($b['cover_image'] ?? '')) ?>" alt="<?= e($b['title']) ?>">
                    </a>
                    <?php if (!empty($b['category_name'])): ?>
                        <span class="book-cat-tag"><?= e($b['category_name']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="book-body">
                    <a href="index.php?action=detail&id=<?= $bid ?>" class="book-title"><?= e($b['title']) ?></a>
                    <div class="book-author"><?= e($b['author'] ?? '') ?></div>
                    <div class="book-price"><?= format_vnd($b['price']) ?></div>
                    <div class="book-actions">
                        <?php if ($stock > 0): ?>
                            <button type="button" onclick="ajaxAddToCart(<?= $bid ?>, 1)" class="btn btn-success btn-sm" style="flex: 1;">+ Giỏ hàng</button>
                        <?php else: ?>
                            <span class="btn btn-outline btn-sm btn-disabled" style="flex: 1;">Hết hàng</span>
                        <?php endif; ?>
                        <form action="index.php?action=toggle-wishlist" method="POST" style="margin: 0;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="book_id" value="<?= $bid ?>">
                            <button type="submit" class="btn btn-danger btn-sm" title="Bỏ yêu thích">💔</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
