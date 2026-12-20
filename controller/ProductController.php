<?php
require_once __DIR__ . '/../models/Book.php';

class ProductController {
    private Book $bookModel;

    public function __construct(PDO $pdo) {
        $this->bookModel = new Book($pdo);
    }

    public function index(): void {
        $filters = [
            'category_id' => isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null,
            'publisher'   => trim($_GET['publisher'] ?? ''),
            'keyword'     => trim($_GET['keyword'] ?? ''),
            'min_price'   => trim($_GET['min_price'] ?? ''),
            'max_price'   => trim($_GET['max_price'] ?? ''),
            'sort'        => trim($_GET['sort'] ?? 'newest'),
        ];

        $perPage = 12;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $totalBooks = $this->bookModel->countFilteredBooks($filters);
        $totalPages = max(1, (int)ceil($totalBooks / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $books         = $this->bookModel->getFilteredBooks($filters, $perPage, $offset);
        $categories    = $this->bookModel->getCategories();
        $publishers    = $this->bookModel->getPublishers();
        $storeStats    = $this->bookModel->getStoreStats();
        $bestsellers   = $this->bookModel->getFeaturedBestsellers(4);
        $recentReviews = $this->bookModel->getRecentReviews(3);
        $wishlistIds   = is_logged_in() ? $this->bookModel->getWishlistBookIds((int)current_user()['user_id']) : [];
        if (is_logged_in()) {
            $_SESSION['wishlist_count'] = count($wishlistIds);
        }

        $pageTitle = 'Smart Bookstore - Nhà Sách Trực Tuyến Thông Minh';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/client/home.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function detail(): void {
        $id = (int)($_GET['id'] ?? 0);
        $book = $this->bookModel->getBookById($id);
        if (!$book) {
            set_flash('warning', 'Không tìm thấy cuốn sách bạn yêu cầu.');
            redirect('index.php');
        }

        $reviews = $this->bookModel->getReviewsByBookId($id);
        $relatedBooks = $this->bookModel->getRelatedBooks(
            $book['category_id'] !== null ? (int)$book['category_id'] : null,
            $id,
            4
        );
        $wishlistIds = is_logged_in() ? $this->bookModel->getWishlistBookIds((int)current_user()['user_id']) : [];
        $isLiked = in_array($id, $wishlistIds, true);

        $pageTitle = $book['title'] . ' - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/client/detail.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function searchSuggest(): void {
        if (ob_get_length()) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        $q = trim($_GET['q'] ?? '');
        if (mb_strlen($q, 'UTF-8') < 1) {
            echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $rows = $this->bookModel->searchSuggest($q, 6);
        $items = array_map(function ($b) {
            return [
                'book_id'   => (int)$b['book_id'],
                'title'     => $b['title'],
                'author'    => $b['author'] ?? '',
                'price'     => (float)$b['price'],
                'price_fmt' => format_vnd($b['price']),
                'stock_qty' => (int)$b['stock_qty'],
                'cover_url' => book_cover_url($b['cover_image'] ?? ''),
                'category'  => $b['category_name'] ?? '',
            ];
        }, $rows);
        echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function quickView(): void {
        if (ob_get_length()) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        $id = (int)($_GET['id'] ?? 0);
        $b = $this->bookModel->getBookById($id);
        if (!$b) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Không tìm thấy sách.'], JSON_UNESCAPED_UNICODE);
            exit();
        }
        echo json_encode([
            'ok'           => true,
            'book_id'      => (int)$b['book_id'],
            'title'        => $b['title'],
            'author'       => $b['author'] ?? 'Đang cập nhật',
            'publisher'    => $b['publisher'] ?? 'Đang cập nhật',
            'isbn'         => $b['isbn'] ?? '',
            'category'     => $b['category_name'] ?? 'Chưa phân loại',
            'price_fmt'    => format_vnd($b['price']),
            'stock_qty'    => (int)$b['stock_qty'],
            'avg_rating'   => round((float)($b['avg_rating'] ?? 0), 1),
            'review_count' => (int)($b['review_count'] ?? 0),
            'description'  => $b['description'] ?? 'Chưa có mô tả chi tiết.',
            'cover_url'    => book_cover_url($b['cover_image'] ?? ''),
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function wishlist(): void {
        require_login('Vui lòng đăng nhập để xem danh sách sách yêu thích.');
        $uid = (int)current_user()['user_id'];
        $books = $this->bookModel->getWishlistBooks($uid);
        $_SESSION['wishlist_count'] = count($books);

        $pageTitle = 'Sách yêu thích - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/client/wishlist.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function toggleWishlist(): void {
        $isJson = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
            || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

        if (!is_logged_in()) {
            if ($isJson) {
                if (ob_get_length()) ob_clean();
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(401);
                echo json_encode(['ok' => false, 'require_login' => true, 'message' => 'Vui lòng đăng nhập để lưu sách yêu thích!'], JSON_UNESCAPED_UNICODE);
                exit();
            }
            require_login();
        }

        if ($isJson) {
            if (ob_get_length()) ob_clean();
            header('Content-Type: application/json; charset=utf-8');
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'message' => 'Phiên làm việc không hợp lệ (CSRF).'], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $bookId = (int)($_POST['book_id'] ?? 0);
            if ($bookId <= 0 || !$this->bookModel->getBookById($bookId)) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'message' => 'Không tìm thấy sách.'], JSON_UNESCAPED_UNICODE);
                exit();
            }
            $res = $this->bookModel->toggleWishlist((int)current_user()['user_id'], $bookId);
            $res['message'] = $res['liked'] ? 'Đã thêm vào danh sách Yêu thích!' : 'Đã bỏ khỏi danh sách Yêu thích.';
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit();
        }

        require_post_csrf('index.php?action=wishlist');
        $bookId = (int)($_POST['book_id'] ?? 0);
        if ($bookId > 0) {
            $res = $this->bookModel->toggleWishlist((int)current_user()['user_id'], $bookId);
            set_flash('success', $res['liked'] ? 'Đã thêm vào danh sách Yêu thích!' : 'Đã bỏ khỏi danh sách Yêu thích.');
        }
        redirect($_SERVER['HTTP_REFERER'] ?? 'index.php?action=wishlist');
    }

    public function submitReview(): void {
        require_login('Vui lòng đăng nhập để gửi đánh giá sách.');
        $bookId = (int)($_POST['book_id'] ?? 0);
        require_post_csrf($bookId > 0 ? "index.php?action=detail&id={$bookId}" : 'index.php');

        $rating  = (int)($_POST['rating'] ?? 5);
        $comment = trim($_POST['comment'] ?? '');

        if ($bookId <= 0 || !$this->bookModel->getBookById($bookId)) {
            set_flash('error', 'Sách không tồn tại.');
            redirect('index.php');
        }
        if ($comment === '') {
            set_flash('warning', 'Vui lòng nhập nội dung nhận xét trước khi gửi.');
            redirect("index.php?action=detail&id={$bookId}#reviews");
        }

        $this->bookModel->addReview($bookId, (int)current_user()['user_id'], $rating, $comment);
        set_flash('success', 'Cảm ơn bạn đã gửi đánh giá cho cuốn sách!');
        redirect("index.php?action=detail&id={$bookId}#reviews");
    }
}
