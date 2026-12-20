<?php
$filters       = $filters ?? [];
$books         = $books ?? [];
$categories    = $categories ?? [];
$publishers    = $publishers ?? [];
$wishlistIds   = $wishlistIds ?? [];
$bestsellers   = $bestsellers ?? [];
$recentReviews = $recentReviews ?? [];
$storeStats    = $storeStats ?? ['total_books' => 0, 'total_categories' => 0, 'total_customers' => 0, 'completed_orders' => 0];
$page          = $page ?? 1;
$totalPages    = $totalPages ?? 1;
$totalBooks    = $totalBooks ?? count($books);
$activeCatId   = (int)($filters['category_id'] ?? 0);
$publisher     = $filters['publisher'] ?? '';
$keyword       = $filters['keyword'] ?? '';
$sort          = $filters['sort'] ?? 'newest';
$minPrice      = $filters['min_price'] ?? '';
$maxPrice      = $filters['max_price'] ?? '';
$isFiltered    = ($keyword !== '' || $activeCatId > 0 || $publisher !== '' || $minPrice !== '' || $maxPrice !== '' || $sort !== 'newest' || $page > 1);

$catIconMap = [
    'Văn học'              => 'fa-feather-pointed',
    'Kinh tế'              => 'fa-chart-line',
    'Công nghệ thông tin'  => 'fa-laptop-code',
    'Kỹ năng sống'         => 'fa-seedling',
    'Thiếu nhi'            => 'fa-rocket',
    'Khoa học - Lịch sử'   => 'fa-earth-asia',
];

$catPhotoMap = [
    'Văn học'              => 'cat_vanhoc.jpg',
    'Kinh tế'              => 'cat_kinhte.jpg',
    'Công nghệ thông tin'  => 'cat_cntt.jpg',
    'Kỹ năng sống'         => 'cat_kynang.jpg',
    'Thiếu nhi'            => 'cat_thieunhi.jpg',
    'Khoa học - Lịch sử'   => 'cat_khoahoc.jpg',
];

$bestsellerIds = array_map(fn($y) => (int)$y['book_id'], array_slice($bestsellers ?: [], 0, 3));
$slide3Books = array_values(array_filter($books, fn($x) => !in_array((int)$x['book_id'], $bestsellerIds, true)));
?>

<!-- EXECUTIVE SPLIT-PHOTO HERO SLIDER -->
<section class="hero-slider" aria-label="Banner nổi bật">
    <!-- SLIDE 1: BRIGHT BOOKSTORE & 3 REAL COVERS -->
    <div class="hero-slide hero-slide-split active">
        <div class="hero-split-left hero-bg-white">
            <span class="hero-tag-light"><i class="fa-solid fa-wand-magic-sparkles"></i> Smart Bookstore • Tủ Sách Tri Thức UIT</span>
            <h1>Mở Trang Sách Mới,<br><span class="hl-blue">Khơi Nguồn Tri Thức</span> Mỗi Ngày</h1>
            <p>Hơn <?= (int)$storeStats['total_books'] ?> đầu sách xuất bản thật từ Văn học, Kinh tế đến Công nghệ thông tin. Giao nhanh 2 giờ, đánh giá minh bạch và theo dõi vận đơn thời gian thực.</p>
            <div class="hero-actions">
                <a href="#catalog" class="btn btn-primary btn-lg"><i class="fa-solid fa-book-open"></i> Khám phá <?= (int)$storeStats['total_books'] ?> đầu sách</a>
                <button type="button" onclick="toggleAIChat()" class="btn btn-hero-ghost btn-lg"><i class="fa-solid fa-wand-magic-sparkles"></i> Hỏi Trợ lý AI</button>
            </div>
            <div class="hero-mini-metrics">
                <span><i class="fa-solid fa-circle-check"></i> <strong><?= (int)$storeStats['total_books'] ?></strong> đầu sách thật</span>
                <span><i class="fa-solid fa-layer-group"></i> <strong><?= (int)$storeStats['total_categories'] ?></strong> chuyên mục</span>
                <span><i class="fa-solid fa-bolt"></i> Giao nhanh <strong>2 giờ</strong></span>
            </div>
        </div>
        <div class="hero-split-right" style="background-image: url('assets/images/hero_study_bright.jpg');">
            <div class="hero-photo-scrim"></div>
            <div class="hero-stage-over-photo">
                <div class="stage-books">
                    <?php foreach (array_slice($bestsellers ?: $books, 0, 3) as $i => $hb): ?>
                        <a href="index.php?action=detail&id=<?= (int)$hb['book_id'] ?>" class="stage-book stage-book-<?= $i ?>" title="<?= e($hb['title']) ?>">
                            <img src="<?= e(book_cover_url($hb['cover_image'] ?? '')) ?>" alt="<?= e($hb['title']) ?>">
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="float-chip float-chip-photo">
                    <span class="chip-dot chip-dot-gold"><i class="fa-solid fa-star"></i></span>
                    <div>
                        <strong><span class="chip-stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></span> 4.9 / 5.0</strong>
                        <span>Từ 20 đánh giá xác thực của độc giả UIT</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SLIDE 2: AI READING ASSISTANT OVER REAL STUDY DESK PHOTO -->
    <div class="hero-slide hero-slide-split">
        <div class="hero-split-left hero-bg-sky">
            <span class="hero-tag-light tag-amber"><i class="fa-solid fa-wand-magic-sparkles"></i> Trợ lý AI Tư vấn Sách 24/7</span>
            <h1>Chưa Biết Đọc Cuốn Nào?<br>Hỏi <span class="hl-blue">Trợ Lý AI</span> Trong 1 Giây</h1>
            <p>Chỉ cần mô tả chủ đề, môn học hoặc ngân sách — AI tra cứu trực tiếp kho sách thực tế và đề xuất ngay những cuốn phù hợp kèm giá bán &amp; số lượng còn lại.</p>
            <div class="hero-actions">
                <button type="button" onclick="toggleAIChat()" class="btn btn-primary btn-lg"><i class="fa-solid fa-comments"></i> Mở khung chat AI</button>
                <button type="button" onclick="quickAskAI('Gợi ý sách lập trình dưới 200k')" class="btn btn-hero-ghost btn-lg"><i class="fa-solid fa-lightbulb"></i> Hỏi thử ngay</button>
            </div>
            <div class="hero-mini-metrics">
                <span><i class="fa-solid fa-book"></i> <strong><?= (int)$storeStats['total_books'] ?></strong> sách sẵn sàng</span>
                <span><i class="fa-solid fa-users"></i> <strong><?= (int)$storeStats['total_customers'] ?>+</strong> độc giả</span>
                <span><i class="fa-solid fa-bag-shopping"></i> <strong><?= (int)$storeStats['completed_orders'] ?>+</strong> đơn hoàn tất</span>
            </div>
        </div>
        <div class="hero-split-right" style="background-image: url('assets/images/hero_ai_study.jpg');">
            <div class="hero-photo-scrim scrim-soft"></div>
            <div class="hero-ai-over-photo">
                <div class="ai-mock-card">
                    <div class="ai-mock-head">
                        <span class="ai-mock-avatar"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                        <div><strong>Smart AI Assistant</strong><span>Đang trực tuyến • Tra cứu kho thực</span></div>
                    </div>
                    <div class="ai-mock-msg user">Gợi ý sách lập trình &amp; thuật toán cho sinh viên UIT?</div>
                    <div class="ai-mock-msg bot">
                        Mình gợi ý 2 cuốn bán chạy nhất trong kho:
                        <div class="ai-mock-picks">
                            <span><i class="fa-solid fa-book"></i> Clean Code — 245.000 đ</span>
                            <span><i class="fa-solid fa-book"></i> CTDL &amp; Giải Thuật — 155.000 đ</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SLIDE 3: STUDENT STUDY COLLECTION OVER GOLDEN READING PHOTO -->
    <div class="hero-slide hero-slide-split">
        <div class="hero-split-left hero-bg-amber">
            <span class="hero-tag-light tag-amber"><i class="fa-solid fa-graduation-cap"></i> Ưu đãi sinh viên • Nhập mã UIT10</span>
            <h1>Tủ Sách Sinh Viên<br>Giá Tốt <span class="hl-amber">Chỉ Từ 25.000 đ</span></h1>
            <p>Từ văn học Việt Nam, kỹ năng sống đến giáo trình lập trình và cơ sở dữ liệu — giúp bạn tích lũy tri thức bền vững mỗi ngày với chi phí hợp lý nhất.</p>
            <div class="hero-actions">
                <a href="index.php?action=home&max_price=100000#catalog" class="btn btn-cta btn-lg"><i class="fa-solid fa-tag"></i> Sách dưới 100.000 đ</a>
                <a href="index.php?action=track-order" class="btn btn-hero-ghost btn-lg"><i class="fa-solid fa-truck-fast"></i> Tra cứu đơn hàng</a>
            </div>
            <div class="hero-mini-metrics">
                <span><i class="fa-solid fa-ticket"></i> Mã <strong>UIT10</strong> giảm 10%</span>
                <span><i class="fa-solid fa-truck-fast"></i> Freeship đơn từ <strong>250k</strong></span>
            </div>
        </div>
        <div class="hero-split-right" style="background-image: url('assets/images/hero_reading_corner.jpg');">
            <div class="hero-photo-scrim scrim-warm"></div>
            <div class="hero-stage-over-photo">
                <div class="stage-books">
                    <?php foreach (array_slice($slide3Books ?: $books, 0, 3) as $i => $hb): ?>
                        <a href="index.php?action=detail&id=<?= (int)$hb['book_id'] ?>" class="stage-book stage-book-<?= $i ?>" title="<?= e($hb['title']) ?>">
                            <img src="<?= e(book_cover_url($hb['cover_image'] ?? '')) ?>" alt="<?= e($hb['title']) ?>">
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="float-chip float-chip-photo">
                    <span class="chip-dot chip-dot-mint"><i class="fa-solid fa-percent"></i></span>
                    <div><strong>Ưu đãi UIT10</strong><span>Giảm thêm 10% cho mọi đơn hàng</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="slider-controls slider-controls-left">
        <button type="button" class="slider-arrow" onclick="moveHeroSlide(-1)" aria-label="Slide trước"><i class="fa-solid fa-chevron-left"></i></button>
        <div class="slider-dots">
            <button type="button" class="slider-dot active" onclick="goHeroSlide(0)" aria-label="Slide 1"></button>
            <button type="button" class="slider-dot" onclick="goHeroSlide(1)" aria-label="Slide 2"></button>
            <button type="button" class="slider-dot" onclick="goHeroSlide(2)" aria-label="Slide 3"></button>
        </div>
        <button type="button" class="slider-arrow" onclick="moveHeroSlide(1)" aria-label="Slide sau"><i class="fa-solid fa-chevron-right"></i></button>
    </div>
</section>

<!-- DẢI 4 CAM KẾT DỊCH VỤ THỐNG NHẤT SÁNG SẠCH -->
<section class="trust-bar reveal" aria-label="Cam kết dịch vụ">
    <div class="trust-item">
        <div class="trust-icon ti-blue"><i class="fa-solid fa-truck-fast"></i></div>
        <div><strong>Giao nhanh 2 giờ</strong><span>Nội thành TP.HCM</span></div>
    </div>
    <div class="trust-item">
        <div class="trust-icon ti-mint"><i class="fa-solid fa-shield-halved"></i></div>
        <div><strong>100% sách chính hãng</strong><span>Nhập trực tiếp từ NXB</span></div>
    </div>
    <div class="trust-item">
        <div class="trust-icon ti-amber"><i class="fa-solid fa-rotate-left"></i></div>
        <div><strong>Đổi trả miễn phí 7 ngày</strong><span>Cam kết chất lượng in ấn</span></div>
    </div>
    <div class="trust-item">
        <div class="trust-icon ti-sky"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
        <div><strong>Trợ lý AI 24/7</strong><span>Gợi ý sách theo nhu cầu</span></div>
    </div>
</section>

<?php if (!$isFiltered && !empty($categories)): ?>
    <!-- DẢI 6 THẺ CHỦ ĐỀ HỌC TẬP -->
    <section class="reveal">
        <div class="section-head" style="margin-top: 4px;">
            <div>
                <h2><span class="sec-accent-bar"></span> Khám Phá Theo Thể Loại</h2>
                <p>Chọn lĩnh vực bạn quan tâm để bắt đầu hành trình đọc hôm nay</p>
            </div>
        </div>
        <div class="category-showcase-grid">
            <?php foreach (array_slice($categories, 0, 6) as $idx => $cat):
                $iconClass = $catIconMap[$cat['category_name']] ?? 'fa-book';
                $photoFile = $catPhotoMap[$cat['category_name']] ?? 'hero_study_bright.jpg';
            ?>
                <a href="index.php?category_id=<?= (int)$cat['category_id'] ?>#catalog" class="cat-tile cat-photo-card">
                    <div class="cat-tile-photo">
                        <img src="assets/images/<?= e($photoFile) ?>" alt="<?= e($cat['category_name']) ?>">
                        <span class="cat-tile-badge"><i class="fa-solid <?= e($iconClass) ?>"></i></span>
                    </div>
                    <div class="cat-tile-info">
                        <strong><?= e($cat['category_name']) ?></strong>
                        <span><?= (int)$cat['book_count'] ?> đầu sách</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (!$isFiltered && !empty($bestsellers)): ?>
    <!-- KHUNG SÁCH BÁN CHẠY ÁNH NẮNG -->
    <section class="bestseller-frame reveal">
        <div class="section-head">
            <div>
                <h2><span class="sec-accent-bar bar-amber"></span> Sách Bán Chạy &amp; Được Yêu Thích</h2>
                <p>Những đầu sách có lượt đặt mua và đánh giá cao nhất tại Smart Bookstore</p>
            </div>
            <a href="index.php?action=home&sort=bestseller#catalog" class="btn btn-outline btn-sm">Xem tất cả <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="book-grid">
            <?php foreach ($bestsellers as $rank => $b):
                $bid = (int)$b['book_id'];
                $stock = (int)$b['stock_qty'];
                $avgRating = round((float)($b['avg_rating'] ?? 0), 1);
                $revCount  = (int)($b['review_count'] ?? 0);
                $liked     = in_array($bid, $wishlistIds, true);
            ?>
                <div class="book-card">
                    <div class="book-thumb">
                        <a href="index.php?action=detail&id=<?= $bid ?>">
                            <img src="<?= e(book_cover_url($b['cover_image'] ?? '')) ?>" alt="<?= e($b['title']) ?>">
                        </a>
                        <span class="book-cat-tag badge-hot"><i class="fa-solid fa-crown"></i> Top <?= $rank + 1 ?></span>
                        <?php if ($stock <= 5 && $stock > 0): ?>
                            <span class="book-stock-tag"><span class="badge badge-low">Còn <?= $stock ?></span></span>
                        <?php endif; ?>
                        <div class="book-float-actions">
                            <button type="button" class="float-icon-btn <?= $liked ? 'liked' : '' ?>" onclick="toggleWishlist(<?= $bid ?>, this)" title="Yêu thích">
                                <i class="<?= $liked ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                            </button>
                            <button type="button" class="float-icon-btn" onclick="openQuickView(<?= $bid ?>)" title="Xem nhanh">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="book-body">
                        <a href="index.php?action=detail&id=<?= $bid ?>" class="book-title"><?= e($b['title']) ?></a>
                        <div class="book-author"><?= e($b['author'] ?? '') ?></div>
                        <div class="book-meta-row">
                            <span><i class="fa-solid fa-star"></i> <?= $revCount > 0 ? "{$avgRating} ({$revCount})" : 'Mới' ?></span>
                            <span class="text-muted">Đã bán <?= (int)$b['total_sold'] ?></span>
                        </div>
                        <div class="book-price"><?= format_vnd($b['price']) ?></div>
                        <div class="book-actions">
                            <a href="index.php?action=detail&id=<?= $bid ?>" class="btn btn-outline btn-sm" style="flex: 1;">Chi tiết</a>
                            <button type="button" onclick="ajaxAddToCart(<?= $bid ?>, 1)" class="btn btn-success btn-sm" style="flex: 1;"><i class="fa-solid fa-cart-plus"></i> Thêm</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- KHO SÁCH & BỘ LỌC -->
<section id="catalog" class="reveal">
    <div class="section-head">
        <div>
            <h2>
                <span class="sec-accent-bar"></span>
                <?= $keyword !== '' ? 'Kết Quả Tìm Kiếm' : 'Kho Sách Smart Bookstore' ?>
            </h2>
            <p>Lọc nhanh theo thể loại, nhà xuất bản, khoảng giá hoặc lượt bán</p>
        </div>
        <span class="text-muted" style="font-size: 13px;">Hiển thị <strong><?= count($books) ?></strong> / <strong><?= (int)$totalBooks ?></strong> sách</span>
    </div>

    <div class="category-pills">
        <a href="index.php#catalog" class="pill <?= $activeCatId === 0 ? 'active' : '' ?>">
            Tất cả <span class="pill-count">(<?= (int)$storeStats['total_books'] ?>)</span>
        </a>
        <?php foreach ($categories as $cat): ?>
            <a href="index.php?category_id=<?= (int)$cat['category_id'] ?>#catalog"
               class="pill <?= $activeCatId === (int)$cat['category_id'] ? 'active' : '' ?>">
                <?= e($cat['category_name']) ?> <span class="pill-count">(<?= (int)$cat['book_count'] ?>)</span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="filter-bar">
        <form action="index.php#catalog" method="GET" class="filter-form">
            <input type="hidden" name="action" value="home">
            <?php if ($activeCatId > 0): ?><input type="hidden" name="category_id" value="<?= $activeCatId ?>"><?php endif; ?>
            <input type="text" name="keyword" class="form-control" style="max-width: 195px;" value="<?= e($keyword) ?>" placeholder="Từ khóa, tác giả, ISBN...">
            <select name="publisher" class="form-control" style="max-width: 175px;">
                <option value="">Tất cả NXB</option>
                <?php foreach ($publishers as $pub): ?>
                    <option value="<?= e($pub) ?>" <?= $publisher === $pub ? 'selected' : '' ?>><?= e($pub) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="min_price" class="form-control" style="max-width: 118px;" value="<?= e($minPrice) ?>" min="0" step="1000" placeholder="Giá từ (đ)">
            <input type="number" name="max_price" class="form-control" style="max-width: 118px;" value="<?= e($maxPrice) ?>" min="0" step="1000" placeholder="Đến (đ)">
            <select name="sort" class="form-control" style="max-width: 155px;">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                <option value="bestseller" <?= $sort === 'bestseller' ? 'selected' : '' ?>>Bán chạy nhất</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá tăng dần</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá giảm dần</option>
            </select>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter"></i> Lọc sách</button>
            <?php if ($isFiltered): ?>
                <a href="index.php#catalog" class="btn btn-outline"><i class="fa-solid fa-xmark"></i> Xóa lọc</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($books)): ?>
        <div class="card">
            <div class="card-body text-center" style="padding: 52px 20px;">
                <div style="font-size: 46px; color: #cbd5e1; margin-bottom: 10px;"><i class="fa-solid fa-book-open"></i></div>
                <h3 style="margin: 0 0 8px;">Không tìm thấy sách phù hợp</h3>
                <p class="text-muted">Hãy thử đổi từ khóa tìm kiếm hoặc bỏ bớt bộ lọc giá.</p>
                <a href="index.php" class="btn btn-primary" style="margin-top: 8px;">Xem toàn bộ sách</a>
            </div>
        </div>
    <?php else: ?>
        <div class="book-grid">
            <?php foreach ($books as $b):
                $bid = (int)$b['book_id'];
                $stock = (int)$b['stock_qty'];
                $avgRating = round((float)($b['avg_rating'] ?? 0), 1);
                $revCount  = (int)($b['review_count'] ?? 0);
                $liked     = in_array($bid, $wishlistIds, true);
            ?>
                <div class="book-card">
                    <div class="book-thumb">
                        <a href="index.php?action=detail&id=<?= $bid ?>">
                            <img src="<?= e(book_cover_url($b['cover_image'] ?? '')) ?>" alt="<?= e($b['title']) ?>">
                        </a>
                        <?php if (!empty($b['category_name'])): ?>
                            <span class="book-cat-tag"><?= e($b['category_name']) ?></span>
                        <?php endif; ?>
                        <span class="book-stock-tag">
                            <?php if ($stock === 0): ?>
                                <span class="badge badge-out">Hết hàng</span>
                            <?php elseif ($stock <= 5): ?>
                                <span class="badge badge-low">Còn <?= $stock ?></span>
                            <?php endif; ?>
                        </span>
                        <div class="book-float-actions">
                            <button type="button" class="float-icon-btn <?= $liked ? 'liked' : '' ?>" onclick="toggleWishlist(<?= $bid ?>, this)" title="Yêu thích">
                                <i class="<?= $liked ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                            </button>
                            <button type="button" class="float-icon-btn" onclick="openQuickView(<?= $bid ?>)" title="Xem nhanh">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="book-body">
                        <a href="index.php?action=detail&id=<?= $bid ?>" class="book-title"><?= e($b['title']) ?></a>
                        <div class="book-author"><?= e($b['author'] ?? 'Đang cập nhật') ?></div>
                        <div class="book-meta-row">
                            <span><i class="fa-solid fa-star"></i> <?= $revCount > 0 ? "{$avgRating} ({$revCount})" : 'Mới' ?></span>
                            <span class="text-muted">Đã bán <?= (int)($b['total_sold'] ?? 0) ?></span>
                        </div>
                        <div class="book-price"><?= format_vnd($b['price']) ?></div>
                        <div class="book-actions">
                            <a href="index.php?action=detail&id=<?= $bid ?>" class="btn btn-outline btn-sm" style="flex: 1;">Chi tiết</a>
                            <?php if ($stock > 0): ?>
                                <button type="button" onclick="ajaxAddToCart(<?= $bid ?>, 1)" class="btn btn-success btn-sm" style="flex: 1;"><i class="fa-solid fa-cart-plus"></i> Thêm</button>
                            <?php else: ?>
                                <span class="btn btn-outline btn-sm btn-disabled" style="flex: 1;">Tạm hết</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php
                $baseQuery = [
                    'action'      => 'home',
                    'category_id' => $activeCatId > 0 ? $activeCatId : null,
                    'publisher'   => $publisher !== '' ? $publisher : null,
                    'keyword'     => $keyword !== '' ? $keyword : null,
                    'min_price'   => $minPrice !== '' ? $minPrice : null,
                    'max_price'   => $maxPrice !== '' ? $maxPrice : null,
                    'sort'        => $sort !== 'newest' ? $sort : null,
                ];
                $buildPageUrl = function (int $p) use ($baseQuery): string {
                    $q = array_filter($baseQuery, fn($v) => $v !== null);
                    $q['page'] = $p;
                    return 'index.php?' . http_build_query($q) . '#catalog';
                };
                ?>
                <?php if ($page > 1): ?>
                    <a href="<?= e($buildPageUrl($page - 1)) ?>" class="page-link"><i class="fa-solid fa-chevron-left"></i></a>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a href="<?= e($buildPageUrl($p)) ?>" class="page-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= e($buildPageUrl($page + 1)) ?>" class="page-link"><i class="fa-solid fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<!-- CẶP BANNER QUẢNG BÁ ẢNH THỰC TẾ CHUYÊN NGHIỆP -->
<section class="promo-grid reveal">
    <div class="promo-card promo-photo promo-blue" style="background-image: url('assets/images/hero_ai_study.jpg');">
        <div class="promo-card-content">
            <span class="promo-kicker kicker-blue"><i class="fa-solid fa-wand-magic-sparkles"></i> TRỢ LÝ HỌC TẬP AI</span>
            <h3>Trợ Lý Tư Vấn Sách Thông Minh</h3>
            <p>Phân tích nhanh nhu cầu học tập, đọc giải trí và gợi ý đầu sách phù hợp nhất ngay trong kho <?= (int)$storeStats['total_books'] ?> cuốn.</p>
            <button type="button" onclick="toggleAIChat()" class="btn btn-white">Trò chuyện cùng AI <i class="fa-solid fa-arrow-right"></i></button>
        </div>
    </div>
    <div class="promo-card promo-photo promo-warm" style="background-image: url('assets/images/hero_bookstore.jpg');">
        <div class="promo-card-content">
            <span class="promo-kicker kicker-amber"><i class="fa-solid fa-tag"></i> ƯU ĐÃI SINH VIÊN</span>
            <h3>Sách Hay Giá Tốt Dưới 100.000 đ</h3>
            <p>Bộ sưu tập văn học kinh điển và sách phát triển bản thân truyền cảm hứng, dễ tiếp cận cho mọi bạn trẻ.</p>
            <a href="index.php?action=home&max_price=100000#catalog" class="btn btn-cta">Khám phá ngay <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </div>
</section>

<!-- ĐÁNH GIÁ NỔI BẬT TỪ ĐỘC GIẢ -->
<?php if (!empty($recentReviews)): ?>
    <section class="reveal">
        <div class="section-head">
            <div>
                <h2><span class="sec-accent-bar bar-amber"></span> Độc Giả Nói Gì Về Smart Bookstore</h2>
                <p>Cảm nhận thực tế từ những sinh viên và độc giả đã đặt mua sách</p>
            </div>
        </div>
        <div class="reviews-showcase">
            <?php foreach ($recentReviews as $rv): ?>
                <div class="review-card">
                    <div class="review-card-top">
                        <div class="review-avatar"><?= e(mb_strtoupper(mb_substr($rv['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
                        <div>
                            <strong style="display: block; font-size: 14px;"><?= e($rv['full_name']) ?></strong>
                            <span class="stars" style="font-size: 13px;"><?= str_repeat('★', (int)$rv['rating']) . str_repeat('☆', 5 - (int)$rv['rating']) ?></span>
                        </div>
                    </div>
                    <p class="review-quote">"<?= e($rv['comment']) ?>"</p>
                    <a href="index.php?action=detail&id=<?= (int)$rv['book_id'] ?>" class="review-book-link">
                        <img src="<?= e(book_cover_url($rv['cover_image'] ?? '')) ?>" alt="<?= e($rv['book_title']) ?>">
                        <span><?= e($rv['book_title']) ?></span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
