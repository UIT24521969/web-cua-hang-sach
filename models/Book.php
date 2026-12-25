<?php

class Book {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    private function buildFilterWhere(array $filters, array &$params): string {
        $where = ["b.status = 'active'"];

        if (!empty($filters['category_id'])) {
            $where[] = 'b.category_id = :category_id';
            $params['category_id'] = (int)$filters['category_id'];
        }

        if (!empty($filters['publisher'])) {
            $where[] = 'b.publisher = :publisher';
            $params['publisher'] = trim($filters['publisher']);
        }

        if (!empty($filters['keyword'])) {
            $kw = '%' . trim($filters['keyword']) . '%';
            $where[] = '(b.title LIKE :kw1 OR b.author LIKE :kw2 OR b.isbn LIKE :kw3 OR b.publisher LIKE :kw4 OR CAST(b.book_id AS CHAR) = :kwExact)';
            $params['kw1'] = $kw;
            $params['kw2'] = $kw;
            $params['kw3'] = $kw;
            $params['kw4'] = $kw;
            $params['kwExact'] = trim($filters['keyword']);
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
            $where[] = 'b.price >= :min_price';
            $params['min_price'] = (float)$filters['min_price'];
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
            $where[] = 'b.price <= :max_price';
            $params['max_price'] = (float)$filters['max_price'];
        }

        return ' WHERE ' . implode(' AND ', $where);
    }

    public function countFilteredBooks(array $filters = []): int {
        $params = [];
        $whereSql = $this->buildFilterWhere($filters, $params);
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM books b{$whereSql}");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function getFilteredBooks(array $filters = [], int $limit = 8, int $offset = 0): array {
        $params = [];
        $whereSql = $this->buildFilterWhere($filters, $params);

        $sortMap = [
            'newest'     => 'b.book_id DESC',
            'price_asc'  => 'b.price ASC, b.book_id DESC',
            'price_desc' => 'b.price DESC, b.book_id DESC',
            'bestseller' => 'total_sold DESC, b.book_id DESC',
        ];
        $orderBy = $sortMap[$filters['sort'] ?? 'newest'] ?? $sortMap['newest'];

        $sql = "SELECT b.*, c.category_name,
                       COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.book_id = b.book_id), 0) AS avg_rating,
                       (SELECT COUNT(*) FROM reviews r WHERE r.book_id = b.book_id) AS review_count,
                       COALESCE((
                           SELECT SUM(od.quantity)
                           FROM order_details od
                           JOIN orders o ON od.order_id = o.order_id
                           WHERE od.book_id = b.book_id AND o.status != 'Cancelled'
                       ), 0) AS total_sold
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.category_id
                {$whereSql}
                ORDER BY {$orderBy}
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getPublishers(): array {
        return $this->pdo->query(
            "SELECT DISTINCT publisher FROM books WHERE status = 'active' AND publisher IS NOT NULL AND publisher != '' ORDER BY publisher ASC"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function searchSuggest(string $query, int $limit = 6): array {
        $kw = '%' . trim($query) . '%';
        $stmt = $this->pdo->prepare(
            "SELECT b.book_id, b.title, b.author, b.price, b.stock_qty, b.cover_image, c.category_name
             FROM books b
             LEFT JOIN categories c ON b.category_id = c.category_id
             WHERE b.status = 'active' AND (b.title LIKE :kw1 OR b.author LIKE :kw2 OR b.isbn LIKE :kw3)
             ORDER BY b.book_id DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':kw1', $kw);
        $stmt->bindValue(':kw2', $kw);
        $stmt->bindValue(':kw3', $kw);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAllBooksSimple(): array {
        return $this->pdo->query(
            'SELECT b.book_id, b.title, b.author, b.price, b.stock_qty, b.status, c.category_name
             FROM books b
             LEFT JOIN categories c ON b.category_id = c.category_id
             ORDER BY b.title ASC'
        )->fetchAll();
    }

    public function getAllBooksForAdmin(string $keyword = '', int $categoryId = 0): array {
        $where = [];
        $params = [];
        if ($keyword !== '') {
            $kw = '%' . $keyword . '%';
            $where[] = '(b.title LIKE :kw1 OR b.author LIKE :kw2 OR b.isbn LIKE :kw3 OR b.publisher LIKE :kw4)';
            $params['kw1'] = $kw;
            $params['kw2'] = $kw;
            $params['kw3'] = $kw;
            $params['kw4'] = $kw;
        }
        if ($categoryId > 0) {
            $where[] = 'b.category_id = :cid';
            $params['cid'] = $categoryId;
        }
        $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';
        $stmt = $this->pdo->prepare(
            "SELECT b.*, c.category_name
             FROM books b
             LEFT JOIN categories c ON b.category_id = c.category_id
             {$whereSql}
             ORDER BY b.book_id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getBookById(int $id): ?array {
        $stmt = $this->pdo->prepare(
            "SELECT b.*, c.category_name,
                    COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.book_id = b.book_id), 0) AS avg_rating,
                    (SELECT COUNT(*) FROM reviews r WHERE r.book_id = b.book_id) AS review_count,
                    COALESCE((
                        SELECT SUM(od.quantity)
                        FROM order_details od
                        JOIN orders o ON od.order_id = o.order_id
                        WHERE od.book_id = b.book_id AND o.status != 'Cancelled'
                    ), 0) AS total_sold
             FROM books b
             LEFT JOIN categories c ON b.category_id = c.category_id
             WHERE b.book_id = :id
             LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $book = $stmt->fetch();
        return $book ?: null;
    }

    public function getRelatedBooks(?int $categoryId, int $excludeBookId, int $limit = 4): array {
        if ($categoryId) {
            $stmt = $this->pdo->prepare(
                "SELECT b.*, c.category_name
                 FROM books b
                 LEFT JOIN categories c ON b.category_id = c.category_id
                 WHERE b.status = 'active' AND b.category_id = :cid AND b.book_id != :ex
                 ORDER BY b.book_id DESC
                 LIMIT :lim"
            );
            $stmt->bindValue(':cid', $categoryId, PDO::PARAM_INT);
        } else {
            $stmt = $this->pdo->prepare(
                "SELECT b.*, c.category_name
                 FROM books b
                 LEFT JOIN categories c ON b.category_id = c.category_id
                 WHERE b.status = 'active' AND b.book_id != :ex
                 ORDER BY b.book_id DESC
                 LIMIT :lim"
            );
        }
        $stmt->bindValue(':ex', $excludeBookId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function createBook(array $data): int {
        $stmt = $this->pdo->prepare(
            "INSERT INTO books (title, author, publisher, price, stock_qty, isbn, cover_image, description, category_id, status)
             VALUES (:title, :author, :publisher, :price, :stock_qty, :isbn, :cover_image, :description, :category_id, 'active')"
        );
        $stmt->execute([
            'title'       => $data['title'],
            'author'      => $data['author'],
            'publisher'   => $data['publisher'],
            'price'       => (float)$data['price'],
            'stock_qty'   => (int)$data['stock_qty'],
            'isbn'        => $data['isbn'],
            'cover_image' => $data['cover_image'] ?: 'default_book.svg',
            'description' => $data['description'],
            'category_id' => !empty($data['category_id']) ? (int)$data['category_id'] : null,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateBook(int $id, array $data): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE books
             SET title = :title,
                 author = :author,
                 publisher = :publisher,
                 price = :price,
                 stock_qty = :stock_qty,
                 isbn = :isbn,
                 cover_image = :cover_image,
                 description = :description,
                 category_id = :category_id
             WHERE book_id = :id'
        );
        return $stmt->execute([
            'id'          => $id,
            'title'       => $data['title'],
            'author'      => $data['author'],
            'publisher'   => $data['publisher'],
            'price'       => (float)$data['price'],
            'stock_qty'   => (int)$data['stock_qty'],
            'isbn'        => $data['isbn'],
            'cover_image' => $data['cover_image'] ?: 'default_book.svg',
            'description' => $data['description'],
            'category_id' => !empty($data['category_id']) ? (int)$data['category_id'] : null,
        ]);
    }

    public function toggleBookStatus(int $id): array {
        $book = $this->getBookById($id);
        if (!$book) {
            return ['ok' => false, 'message' => 'Không tìm thấy sách.'];
        }
        $newStatus = ($book['status'] ?? 'active') === 'active' ? 'inactive' : 'active';
        $this->pdo->prepare('UPDATE books SET status = :st WHERE book_id = :id')
            ->execute(['st' => $newStatus, 'id' => $id]);
        $msg = $newStatus === 'inactive'
            ? "Đã chuyển sách \"{$book['title']}\" sang trạng thái Ngừng kinh doanh."
            : "Đã mở bán lại sách \"{$book['title']}\"!";
        return ['ok' => true, 'message' => $msg];
    }

    public function deleteBook(int $id): array {
        $c1 = $this->pdo->prepare('SELECT COUNT(*) FROM order_details WHERE book_id = :id');
        $c1->execute(['id' => $id]);
        if ((int)$c1->fetchColumn() > 0) {
            return ['ok' => false, 'message' => "Sách #{$id} đã có trong đơn hàng nên không thể xóa (hãy bấm nút 'Ngừng bán')."];
        }
        $c2 = $this->pdo->prepare('SELECT COUNT(*) FROM import_details WHERE book_id = :id');
        $c2->execute(['id' => $id]);
        if ((int)$c2->fetchColumn() > 0) {
            return ['ok' => false, 'message' => "Sách #{$id} đã có trong phiếu nhập kho nên không thể xóa (hãy bấm nút 'Ngừng bán')."];
        }
        $c3 = $this->pdo->prepare('SELECT COUNT(*) FROM stock_audits WHERE book_id = :id');
        $c3->execute(['id' => $id]);
        if ((int)$c3->fetchColumn() > 0) {
            return ['ok' => false, 'message' => "Sách #{$id} đã có lịch sử kiểm kê nên không thể xóa (hãy bấm nút 'Ngừng bán')."];
        }
        $del = $this->pdo->prepare('DELETE FROM books WHERE book_id = :id');
        $del->execute(['id' => $id]);
        return ['ok' => true, 'message' => "Đã xóa sách #{$id} thành công!"];
    }

    public function addStock(int $bookId, int $addQty): bool {
        $stmt = $this->pdo->prepare('UPDATE books SET stock_qty = stock_qty + :qty WHERE book_id = :id');
        return $stmt->execute(['qty' => $addQty, 'id' => $bookId]);
    }

    /* ==================== STOCK AUDITS (KIỂM KÊ KHO) ==================== */

    public function recordStockAudit(int $bookId, int $userId, int $actualQty, string $note = ''): array {
        if ($bookId <= 0 || $actualQty < 0) {
            return ['ok' => false, 'message' => 'Thông tin kiểm kê không hợp lệ.'];
        }
        try {
            $this->pdo->beginTransaction();
            $st = $this->pdo->prepare('SELECT title, stock_qty FROM books WHERE book_id = :id FOR UPDATE');
            $st->execute(['id' => $bookId]);
            $book = $st->fetch();
            if (!$book) {
                throw new Exception('Không tìm thấy sách.');
            }
            $sysQty = (int)$book['stock_qty'];
            $diff   = $actualQty - $sysQty;

            $this->pdo->prepare('UPDATE books SET stock_qty = :aq WHERE book_id = :id')
                ->execute(['aq' => $actualQty, 'id' => $bookId]);

            $this->pdo->prepare(
                'INSERT INTO stock_audits (book_id, user_id, system_qty, actual_qty, diff_qty, note)
                 VALUES (:bid, :uid, :sq, :aq, :dq, :note)'
            )->execute([
                'bid'  => $bookId,
                'uid'  => $userId,
                'sq'   => $sysQty,
                'aq'   => $actualQty,
                'dq'   => $diff,
                'note' => trim($note) !== '' ? trim($note) : 'Kiểm kê định kỳ',
            ]);

            $this->pdo->commit();
            $diffTxt = $diff > 0 ? "+{$diff}" : (string)$diff;
            return ['ok' => true, 'message' => "Đã kiểm kê \"{$book['title']}\": Hệ thống {$sysQty} → Thực tế {$actualQty} (Chênh lệch: {$diffTxt})."];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function getStockAudits(int $limit = 20): array {
        $stmt = $this->pdo->prepare(
            'SELECT sa.*, b.title, u.full_name AS staff_name
             FROM stock_audits sa
             JOIN books b ON sa.book_id = b.book_id
             JOIN users u ON sa.user_id = u.user_id
             ORDER BY sa.audit_id DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /* ==================== WISHLIST (YÊU THÍCH) ==================== */

    public function getWishlistBookIds(int $userId): array {
        if ($userId <= 0) {
            return [];
        }
        $stmt = $this->pdo->prepare('SELECT book_id FROM wishlists WHERE user_id = :uid');
        $stmt->execute(['uid' => $userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getWishlistBooks(int $userId): array {
        $stmt = $this->pdo->prepare(
            "SELECT b.*, c.category_name, w.created_at AS liked_at,
                    COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.book_id = b.book_id), 0) AS avg_rating,
                    (SELECT COUNT(*) FROM reviews r WHERE r.book_id = b.book_id) AS review_count
             FROM wishlists w
             JOIN books b ON w.book_id = b.book_id
             LEFT JOIN categories c ON b.category_id = c.category_id
             WHERE w.user_id = :uid AND b.status = 'active'
             ORDER BY w.created_at DESC"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function toggleWishlist(int $userId, int $bookId): array {
        $chk = $this->pdo->prepare('SELECT wishlist_id FROM wishlists WHERE user_id = :uid AND book_id = :bid LIMIT 1');
        $chk->execute(['uid' => $userId, 'bid' => $bookId]);
        $existing = $chk->fetchColumn();

        if ($existing) {
            $this->pdo->prepare('DELETE FROM wishlists WHERE wishlist_id = :id')->execute(['id' => (int)$existing]);
            $liked = false;
        } else {
            $this->pdo->prepare('INSERT IGNORE INTO wishlists (user_id, book_id) VALUES (:uid, :bid)')
                ->execute(['uid' => $userId, 'bid' => $bookId]);
            $liked = true;
        }

        $cntStmt = $this->pdo->prepare('SELECT COUNT(*) FROM wishlists WHERE user_id = :uid');
        $cntStmt->execute(['uid' => $userId]);
        $count = (int)$cntStmt->fetchColumn();
        $_SESSION['wishlist_count'] = $count;

        return ['ok' => true, 'liked' => $liked, 'count' => $count];
    }

    /* ==================== CATEGORIES & REVIEWS ==================== */

    public function getCategories(): array {
        return $this->pdo->query(
            "SELECT c.*, COUNT(CASE WHEN b.status = 'active' THEN b.book_id END) AS book_count
             FROM categories c
             LEFT JOIN books b ON c.category_id = b.category_id
             GROUP BY c.category_id
             ORDER BY c.category_name ASC"
        )->fetchAll();
    }

    public function createCategory(string $name, string $desc = ''): bool {
        $stmt = $this->pdo->prepare('INSERT INTO categories (category_name, description) VALUES (:n, :d)');
        return $stmt->execute(['n' => trim($name), 'd' => trim($desc)]);
    }

    public function updateCategory(int $id, string $name, string $desc = ''): bool {
        $stmt = $this->pdo->prepare('UPDATE categories SET category_name = :n, description = :d WHERE category_id = :id');
        return $stmt->execute(['id' => $id, 'n' => trim($name), 'd' => trim($desc)]);
    }

    public function deleteCategory(int $id): array {
        $chk = $this->pdo->prepare('SELECT COUNT(*) FROM books WHERE category_id = :id');
        $chk->execute(['id' => $id]);
        if ((int)$chk->fetchColumn() > 0) {
            return ['ok' => false, 'message' => 'Thể loại này đang có sách trực thuộc. Vui lòng chuyển sách sang thể loại khác trước khi xóa.'];
        }
        $stmt = $this->pdo->prepare('DELETE FROM categories WHERE category_id = :id');
        $stmt->execute(['id' => $id]);
        return ['ok' => true, 'message' => 'Đã xóa thể loại sách thành công!'];
    }

    public function getReviewsByBookId(int $bookId): array {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, u.full_name
             FROM reviews r
             JOIN users u ON r.user_id = u.user_id
             WHERE r.book_id = :id
             ORDER BY r.created_at DESC'
        );
        $stmt->execute(['id' => $bookId]);
        return $stmt->fetchAll();
    }

    public function addReview(int $bookId, int $userId, int $rating, string $comment): bool {
        $rating = max(1, min(5, $rating));
        $stmt = $this->pdo->prepare(
            'INSERT INTO reviews (book_id, user_id, rating, comment) VALUES (:b, :u, :r, :c)'
        );
        return $stmt->execute([
            'b' => $bookId,
            'u' => $userId,
            'r' => $rating,
            'c' => trim($comment),
        ]);
    }

    public function getStoreStats(): array {
        return [
            'total_books'      => (int)$this->pdo->query("SELECT COUNT(*) FROM books WHERE status = 'active'")->fetchColumn(),
            'total_categories' => (int)$this->pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
            'total_customers'  => (int)$this->pdo->query('SELECT COUNT(*) FROM users WHERE role_id = 3')->fetchColumn(),
            'completed_orders' => (int)$this->pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Completed'")->fetchColumn(),
        ];
    }

    public function getFeaturedBestsellers(int $limit = 4): array {
        $stmt = $this->pdo->prepare(
            "SELECT b.*, c.category_name,
                    COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.book_id = b.book_id), 0) AS avg_rating,
                    (SELECT COUNT(*) FROM reviews r WHERE r.book_id = b.book_id) AS review_count,
                    COALESCE((
                        SELECT SUM(od.quantity)
                        FROM order_details od
                        JOIN orders o ON od.order_id = o.order_id
                        WHERE od.book_id = b.book_id AND o.status != 'Cancelled'
                    ), 0) AS total_sold
             FROM books b
             LEFT JOIN categories c ON b.category_id = c.category_id
             WHERE b.status = 'active' AND b.stock_qty > 0
             ORDER BY total_sold DESC, avg_rating DESC, b.book_id DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getRecentReviews(int $limit = 3): array {
        $stmt = $this->pdo->prepare(
            "SELECT r.review_id, r.rating, r.comment, r.created_at,
                    u.full_name,
                    b.book_id, b.title AS book_title, b.cover_image
             FROM reviews r
             JOIN users u ON r.user_id = u.user_id
             JOIN books b ON r.book_id = b.book_id
             WHERE r.rating >= 4 AND b.status = 'active'
             ORDER BY r.created_at DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getInventoryForExport(): array {
        return $this->pdo->query(
            'SELECT b.book_id, b.title, b.author, b.publisher, c.category_name, b.isbn, b.price, b.stock_qty, b.status
             FROM books b
             LEFT JOIN categories c ON b.category_id = c.category_id
             ORDER BY b.stock_qty ASC, b.book_id ASC'
        )->fetchAll();
    }

    public function getBooksForAI(int $limit = 200): array {
        $stmt = $this->pdo->prepare(
            "SELECT b.book_id, b.title, b.author, b.publisher, b.price, b.stock_qty, b.description, c.category_name,
                    COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.book_id = b.book_id), 0) AS avg_rating,
                    (SELECT COUNT(*) FROM reviews r WHERE r.book_id = b.book_id) AS review_count,
                    COALESCE((
                        SELECT SUM(od.quantity)
                        FROM order_details od
                        JOIN orders o ON od.order_id = o.order_id
                        WHERE od.book_id = b.book_id AND o.status != 'Cancelled'
                    ), 0) AS total_sold
             FROM books b
             LEFT JOIN categories c ON b.category_id = c.category_id
             WHERE b.status = 'active'
             ORDER BY b.book_id DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
