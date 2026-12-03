-- Khởi tạo cơ sở dữ liệu
CREATE DATABASE IF NOT EXISTS ql_cuahang_sach CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ql_cuahang_sach;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS import_details;
DROP TABLE IF EXISTS import_receipts;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS order_details;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Bảng Vai trò người dùng (roles)
CREATE TABLE roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Bảng Người dùng (users)
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role_id INT DEFAULT 3,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Bảng Thể loại sách (categories)
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Bảng Sách (books)
CREATE TABLE books (
    book_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(150),
    publisher VARCHAR(150),
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock_qty INT NOT NULL DEFAULT 0,
    isbn VARCHAR(30),
    cover_image VARCHAR(255) DEFAULT 'default_book.jpg',
    category_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Bảng Đơn hàng (orders)
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('Pending', 'Processing', 'Shipping', 'Completed', 'Cancelled') DEFAULT 'Pending',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Bảng Chi tiết đơn hàng (order_details)
CREATE TABLE order_details (
    order_detail_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    book_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(book_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Bảng Nhà cung cấp (suppliers)
CREATE TABLE suppliers (
    supplier_id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Bảng Phiếu nhập kho (import_receipts)
CREATE TABLE import_receipts (
    import_id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT NOT NULL,
    user_id INT NOT NULL,
    import_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    total_cost DECIMAL(10,2) DEFAULT 0.00,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Bảng Chi tiết nhập kho (import_details)
CREATE TABLE import_details (
    import_detail_id INT AUTO_INCREMENT PRIMARY KEY,
    import_id INT NOT NULL,
    book_id INT NOT NULL,
    quantity INT NOT NULL,
    import_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (import_id) REFERENCES import_receipts(import_id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(book_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Vai trò hệ thống
INSERT INTO roles (role_id, role_name) VALUES 
(1, 'Admin'), 
(2, 'Warehouse'), 
(3, 'Customer');

-- Tài khoản mẫu (Mật khẩu mặc định: 123456)
INSERT INTO users (user_id, full_name, email, password, phone, address, role_id) VALUES
(1, 'Quản Trị Viên', 'admin@smartbookstore.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0988123456', '123 Đường Sách, Quận 1, TP.HCM', 1),
(2, 'Khách Hàng Mẫu', 'user@smartbookstore.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0909111222', '456 Nguyễn Trãi, TP.HCM', 3);

-- Thể loại sách
INSERT INTO categories (category_id, category_name, description) VALUES
(1, 'Văn học', 'Tiểu thuyết, truyện ngắn, tác phẩm kinh điển'),
(2, 'Kinh tế', 'Quản trị, tài chính, khởi nghiệp, kỹ năng làm việc'),
(3, 'Công nghệ thông tin', 'Lập trình, AI, mạng máy tính, cơ sở dữ liệu');

-- Sách mẫu
INSERT INTO books (title, author, publisher, price, stock_qty, isbn, cover_image, category_id) VALUES
('Nhà Giả Kim', 'Paulo Coelho', 'NXB Hội Nhà Văn', 79000.00, 50, '978-604-53-1234-1', 'nhagiakim.jpg', 1),
('Đắc Nhân Tâm', 'Dale Carnegie', 'NXB Tổng hợp TP.HCM', 86000.00, 30, '978-604-58-5678-2', 'dacnhantam.jpg', 2),
('Lập Trình Web Với PHP & MySQL', 'Nguyễn Văn A', 'NXB Giáo Dục', 120000.00, 15, '978-604-0-91011-3', 'php_mysql.jpg', 3);

-- Nhà cung cấp mẫu
INSERT INTO suppliers (supplier_id, supplier_name, phone, email, address) VALUES
(1, 'Công ty Phát hành Sách Fahasa', '02838225798', 'contact@fahasa.com', '60-62 Lê Lợi, Quận 1, TP.HCM'),
(2, 'NXB Trẻ', '02839316289', 'hopthu@nxbtre.com.vn', '161B Lý Chính Thắng, Quận 3, TP.HCM');