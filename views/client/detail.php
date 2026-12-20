<?php
$book         = $book ?? [];
$reviews      = $reviews ?? [];
$relatedBooks = $relatedBooks ?? [];
$stock        = (int)($book['stock_qty'] ?? 0);
$avgRating    = round((float)($book['avg_rating'] ?? 0), 1);
$revCount     = (int)($book['review_count'] ?? 0);
?>

<div style="margin-bottom: 16px; font-size: 13.5px; color: #64748b;">
    <a href="index.php" style="text-decoration: none;">Trang chủ</a> &rsaquo;
    <?php if (!empty($book['category_name'])): ?>
        <a href="index.php?category_id=<?= (int)$book['category_id'] ?>#catalog" style="text-decoration: none;"><?= e($book['category_name']) ?></a> &rsaquo;
    <?php endif; ?>
    <span style="color: #0f172a; font-weight: 600;"><?= e($book['title'] ?? '') ?></span>
</div>

<div class="card" style="margin-bottom: 24px;">
    <div class="card-body">
        <div class="detail-grid">
            <div class="detail-cover">
                <img src="<?= e(book_cover_url($book['cover_image'] ?? '')) ?>" alt="<?= e($book['title'] ?? '') ?>">
            </div>

            <div>
                <?php if (!empty($book['category_name'])): ?>
                    <span class="badge badge-processing" style="margin-bottom: 8px;"><?= e($book['category_name']) ?></span>
                <?php endif; ?>
                <h1 style="margin: 0 0 8px; font-size: 27px; color: #0f172a;"><?= e($book['title'] ?? '') ?></h1>

                <div style="font-size: 14px; color: #475569; display: flex; flex-wrap: wrap; gap: 16px; margin-bottom: 10px;">
                    <span>Tác giả: <strong><?= e($book['author'] ?? 'Đang cập nhật') ?></strong></span>
                    <span>NXB: <strong><?= e($book['publisher'] ?? 'Đang cập nhật') ?></strong></span>
                    <?php if (!empty($book['isbn'])): ?>
                        <span>ISBN: <strong><?= e($book['isbn']) ?></strong></span>
                    <?php endif; ?>
                </div>

                <div style="font-size: 14px; display: flex; align-items: center; gap: 12px; margin-bottom: 6px;">
                    <span class="stars"><?= str_repeat('★', (int)round($avgRating)) . str_repeat('☆', max(0, 5 - (int)round($avgRating))) ?></span>
                    <span class="text-muted"><?= $revCount > 0 ? "{$avgRating}/5 ({$revCount} đánh giá)" : 'Chưa có đánh giá' ?></span>
                    <span class="text-muted">• Đã bán <?= (int)($book['total_sold'] ?? 0) ?></span>
                </div>

                <div class="detail-price"><?= format_vnd($book['price'] ?? 0) ?></div>

                <div style="margin-bottom: 10px;">
                    <?php if ($stock === 0): ?>
                        <span class="badge badge-out">Tạm hết hàng</span>
                    <?php elseif ($stock <= 5): ?>
                        <span class="badge badge-low">Sắp hết — Chỉ còn <?= $stock ?> cuốn</span>
                    <?php else: ?>
                        <span class="badge badge-ok">Còn <?= $stock ?> cuốn trong kho</span>
                    <?php endif; ?>
                </div>

                <div class="detail-desc">
                    <strong>Mô tả nội dung:</strong><br>
                    <?= !empty($book['description']) ? nl2br(e($book['description'])) : 'Chưa có mô tả chi tiết cho đầu sách này.' ?>
                </div>

                <div class="detail-perks">
                    <div class="detail-perk"><i class="fa-solid fa-truck-fast"></i> Giao nhanh 2H nội thành</div>
                    <div class="detail-perk"><i class="fa-solid fa-circle-check"></i> Cam kết sách chính hãng</div>
                    <div class="detail-perk"><i class="fa-solid fa-rotate-left"></i> Đổi trả miễn phí 7 ngày</div>
                </div>

                <?php if ($stock > 0): ?>
                    <form action="index.php?action=add-to-cart" method="POST" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$book['book_id'] ?>">
                        <div class="qty-control">
                            <button type="button" class="qty-btn" onclick="changeQty('detail', -1, <?= $stock ?>)">-</button>
                            <input type="number" id="qty_detail" name="quantity" value="1" min="1" max="<?= $stock ?>" class="qty-input">
                            <button type="button" class="qty-btn" onclick="changeQty('detail', 1, <?= $stock ?>)">+</button>
                        </div>
                        <button type="submit" class="btn btn-success btn-lg"><i class="fa-solid fa-cart-plus"></i> Thêm vào giỏ hàng</button>
                        <button type="button" onclick="toggleWishlist(<?= (int)$book['book_id'] ?>, this)" class="btn btn-outline btn-lg <?= !empty($isLiked) ? 'liked' : '' ?>">
                            <i class="<?= !empty($isLiked) ? 'fa-solid' : 'fa-regular' ?> fa-heart" style="color: #ec4899;"></i>
                        </button>
                        <a href="index.php" class="btn btn-outline btn-lg"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
                    </form>
                <?php else: ?>
                    <div style="display: flex; gap: 12px;">
                        <button type="button" class="btn btn-outline btn-lg btn-disabled" disabled>Tạm hết hàng</button>
                        <a href="index.php" class="btn btn-outline btn-lg">← Quay lại</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ĐÁNH GIÁ & BÌNH LUẬN -->
<div class="card" id="reviews" style="margin-bottom: 26px;">
    <div class="card-header header-light">
        <h3>⭐ Đánh giá từ độc giả (<?= count($reviews) ?>)</h3>
    </div>
    <div class="card-body">
        <?php if (is_logged_in()): ?>
            <form action="index.php?action=add-review" method="POST" style="background: #f8fafc; padding: 18px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 20px;">
                <?= csrf_field() ?>
                <input type="hidden" name="book_id" value="<?= (int)$book['book_id'] ?>">
                <input type="hidden" id="ratingInput" name="rating" value="5">
                <div class="form-group">
                    <label>Chọn số sao đánh giá</label>
                    <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <div class="star-picker" id="starPicker">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <span data-val="<?= $s ?>" class="active" onclick="setStarRating(<?= $s ?>)">★</span>
                            <?php endfor; ?>
                        </div>
                        <span id="ratingLabel" class="text-muted" style="font-size: 13px; font-weight: 600;">5 sao — Tuyệt vời!</span>
                    </div>
                </div>
                <div class="form-group">
                    <label for="comment">Nhận xét của bạn</label>
                    <textarea id="comment" name="comment" class="form-control" placeholder="Chia sẻ cảm nhận về nội dung, chất lượng in ấn..." required></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Gửi đánh giá</button>
            </form>
        <?php else: ?>
            <p class="text-muted" style="margin-top: 0;">
                <a href="index.php?action=login">Đăng nhập</a> để gửi đánh giá cho cuốn sách này.
            </p>
        <?php endif; ?>

        <?php if (empty($reviews)): ?>
            <p class="text-muted">Chưa có nhận xét nào. Hãy là người đầu tiên đánh giá cuốn sách này!</p>
        <?php else: ?>
            <?php foreach ($reviews as $rev): ?>
                <div class="review-item">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <div>
                            <strong><?= e($rev['full_name']) ?></strong>
                            <span class="stars" style="margin-left: 8px;">
                                <?= str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']) ?>
                            </span>
                        </div>
                        <span class="text-muted" style="font-size: 12px;"><?= e($rev['created_at']) ?></span>
                    </div>
                    <p style="margin: 6px 0 0; color: #334155;"><?= nl2br(e($rev['comment'])) ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- SÁCH LIÊN QUAN -->
<?php if (!empty($relatedBooks)): ?>
    <div class="section-head" style="margin-top: 10px;">
        <h2>📖 Sách cùng thể loại</h2>
    </div>
    <div class="book-grid">
        <?php foreach ($relatedBooks as $rb): ?>
            <div class="book-card">
                <div class="book-thumb" style="height: 225px;">
                    <a href="index.php?action=detail&id=<?= (int)$rb['book_id'] ?>">
                        <img src="<?= e(book_cover_url($rb['cover_image'] ?? '')) ?>" alt="<?= e($rb['title']) ?>" style="height: 192px;">
                    </a>
                </div>
                <div class="book-body">
                    <a href="index.php?action=detail&id=<?= (int)$rb['book_id'] ?>" class="book-title"><?= e($rb['title']) ?></a>
                    <div class="book-price"><?= format_vnd($rb['price']) ?></div>
                    <a href="index.php?action=detail&id=<?= (int)$rb['book_id'] ?>" class="btn btn-outline btn-sm btn-block">Xem chi tiết</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
