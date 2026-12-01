<?php
class Book {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Lấy tất cả sách (hoặc lọc theo danh mục)
    public function getAllBooks($category_id = null) {
        if ($category_id) {
            $stmt = $this->pdo->prepare("SELECT b.*, c.category_name FROM books b JOIN categories c ON b.category_id = c.category_id WHERE b.category_id = ? ORDER BY b.book_id DESC");
            $stmt->execute([$category_id]);
        } else {
            $stmt = $this->pdo->prepare("SELECT b.*, c.category_name FROM books b LEFT JOIN categories c ON b.category_id = c.category_id ORDER BY b.book_id DESC");
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }

    // Lấy chi tiết 1 cuốn sách
    public function getBookById($id) {
        $stmt = $this->pdo->prepare("SELECT b.*, c.category_name FROM books b LEFT JOIN categories c ON b.category_id = c.category_id WHERE b.book_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // Lấy tất cả danh mục sách
    public function getCategories() {
        $stmt = $this->pdo->query("SELECT * FROM categories");
        return $stmt->fetchAll();
    }
}
?>