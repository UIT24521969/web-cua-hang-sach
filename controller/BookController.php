<?php
require_once __DIR__ . '/../models/Book.php';

class BookController {
    private Book $bookModel;

    public function __construct(PDO $pdo) {
        require_role([1, 2]); // Admin hoặc Nhân viên kho
        $this->bookModel = new Book($pdo);
    }

    public function manage(): void {
        $keyword    = trim($_GET['keyword'] ?? '');
        $categoryId = (int)($_GET['category_id'] ?? 0);
        $editId     = (int)($_GET['edit_id'] ?? 0);

        $books      = $this->bookModel->getAllBooksForAdmin($keyword, $categoryId);
        $categories = $this->bookModel->getCategories();
        $editBook   = $editId > 0 ? $this->bookModel->getBookById($editId) : null;

        $activeAdminTab = 'books';
        $pageTitle = 'Quản lý Sách & Thể loại - Smart Bookstore';
        require __DIR__ . '/../views/layouts/header.php';
        require __DIR__ . '/../views/admin/books_manage.php';
        require __DIR__ . '/../views/layouts/footer.php';
    }

    public function save(): void {
        require_post_csrf('index.php?action=manage-books');

        $bookId      = (int)($_POST['book_id'] ?? 0);
        $title       = trim($_POST['title'] ?? '');
        $author      = trim($_POST['author'] ?? '');
        $publisher   = trim($_POST['publisher'] ?? '');
        $price       = (float)($_POST['price'] ?? 0);
        $stockQty    = max(0, (int)($_POST['stock_qty'] ?? 0));
        $isbn        = trim($_POST['isbn'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categoryId  = (int)($_POST['category_id'] ?? 0);

        if ($title === '' || $price < 0) {
            set_flash('error', 'Tên sách không được để trống và giá bán phải >= 0.');
            redirect('index.php?action=manage-books');
        }

        $existing = $bookId > 0 ? $this->bookModel->getBookById($bookId) : null;
        $coverImage = $existing['cover_image'] ?? 'default_book.svg';

        // Xử lý upload ảnh bìa an toàn nếu có
        if (!empty($_FILES['cover_file']['name']) && $_FILES['cover_file']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = $this->handleCoverUpload($_FILES['cover_file']);
            if ($uploadResult['ok']) {
                $coverImage = $uploadResult['path'];
            } else {
                set_flash('error', $uploadResult['message']);
                redirect($bookId > 0 ? "index.php?action=manage-books&edit_id={$bookId}" : 'index.php?action=manage-books');
            }
        } elseif (!empty($_POST['cover_url'])) {
            $customUrl = trim($_POST['cover_url']);
            if (preg_match('#^https?://#i', $customUrl)) {
                $coverImage = $customUrl;
            }
        }

        $data = [
            'title'       => $title,
            'author'      => $author,
            'publisher'   => $publisher,
            'price'       => $price,
            'stock_qty'   => $stockQty,
            'isbn'        => $isbn,
            'cover_image' => $coverImage,
            'description' => $description,
            'category_id' => $categoryId ?: null,
        ];

        if ($bookId > 0 && $existing) {
            $this->bookModel->updateBook($bookId, $data);
            set_flash('success', "Đã cập nhật sách \"{$title}\" thành công!");
        } else {
            $newId = $this->bookModel->createBook($data);
            set_flash('success', "Đã thêm sách mới #{$newId} \"{$title}\" thành công!");
        }
        redirect('index.php?action=manage-books');
    }

    public function toggleStatus(): void {
        require_post_csrf('index.php?action=manage-books');
        $bookId = (int)($_POST['book_id'] ?? 0);
        $res = $this->bookModel->toggleBookStatus($bookId);
        set_flash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('index.php?action=manage-books');
    }

    public function delete(): void {
        require_post_csrf('index.php?action=manage-books');
        $bookId = (int)($_POST['book_id'] ?? 0);
        if ($bookId <= 0) {
            set_flash('error', 'Mã sách không hợp lệ.');
            redirect('index.php?action=manage-books');
        }
        $res = $this->bookModel->deleteBook($bookId);
        set_flash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('index.php?action=manage-books');
    }

    public function saveCategory(): void {
        require_post_csrf('index.php?action=manage-books');
        $catId = (int)($_POST['category_id'] ?? 0);
        $name  = trim($_POST['category_name'] ?? '');
        $desc  = trim($_POST['description'] ?? '');

        if ($name === '') {
            set_flash('error', 'Tên thể loại không được để trống!');
            redirect('index.php?action=manage-books#categories');
        }

        try {
            if ($catId > 0) {
                $this->bookModel->updateCategory($catId, $name, $desc);
                set_flash('success', "Đã cập nhật thể loại \"{$name}\"!");
            } else {
                $this->bookModel->createCategory($name, $desc);
                set_flash('success', "Đã thêm thể loại mới \"{$name}\"!");
            }
        } catch (PDOException $e) {
            set_flash('error', 'Tên thể loại đã tồn tại hoặc không hợp lệ.');
        }
        redirect('index.php?action=manage-books#categories');
    }

    public function deleteCategory(): void {
        require_post_csrf('index.php?action=manage-books');
        $catId = (int)($_POST['category_id'] ?? 0);
        $res = $this->bookModel->deleteCategory($catId);
        set_flash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('index.php?action=manage-books#categories');
    }

    private function handleCoverUpload(array $file): array {
        $maxBytes = 2 * 1024 * 1024; // 2MB
        if ($file['size'] > $maxBytes) {
            return ['ok' => false, 'message' => 'Ảnh bìa vượt quá dung lượng tối đa 2MB.'];
        }

        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            return ['ok' => false, 'message' => 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WEBP.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mime, $allowedMimes, true)) {
            return ['ok' => false, 'message' => 'Tệp tải lên không phải là ảnh hợp lệ.'];
        }

        $uploadDir = dirname(__DIR__) . '/assets/images/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = 'book_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
            return ['ok' => false, 'message' => 'Không thể lưu tệp ảnh tải lên máy chủ.'];
        }

        return ['ok' => true, 'path' => $filename];
    }
}
