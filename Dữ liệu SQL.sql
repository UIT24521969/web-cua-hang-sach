CREATE DATABASE IF NOT EXISTS ql_cuahang_sach
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE ql_cuahang_sach;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS stock_audits;
DROP TABLE IF EXISTS wishlists;
DROP TABLE IF EXISTS reviews;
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

-- 2. Bảng Người dùng (users) — có status hỗ trợ Khóa/Mở khóa
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role_id INT NOT NULL DEFAULT 3,
    status ENUM('active', 'locked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Bảng Thể loại sách (categories)
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Bảng Sách (books) — có description và status (Đang kinh doanh / Ngừng kinh doanh)
CREATE TABLE books (
    book_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(150),
    publisher VARCHAR(150),
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    stock_qty INT NOT NULL DEFAULT 0,
    isbn VARCHAR(30),
    cover_image VARCHAR(255) DEFAULT 'default_book.svg',
    description TEXT,
    category_id INT,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Bảng Đơn hàng (orders) — đầy đủ giao hàng, thanh toán & mã giảm giá
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    receiver_name VARCHAR(100),
    receiver_phone VARCHAR(20),
    shipping_address TEXT,
    payment_method ENUM('COD', 'QR', 'BANKING', 'VISA', 'MASTERCARD', 'MOMO', 'VNPAY', 'ZALOPAY') NOT NULL DEFAULT 'COD',
    transaction_code VARCHAR(100) NULL,
    note TEXT NULL,
    coupon_code VARCHAR(30) NULL,
    discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    shipping_method ENUM('standard', 'express') NOT NULL DEFAULT 'standard',
    shipping_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('Pending', 'Processing', 'Shipping', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Bảng Chi tiết đơn hàng (order_details)
CREATE TABLE order_details (
    order_detail_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    book_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(12,2) NOT NULL,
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
    total_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Bảng Chi tiết nhập kho (import_details)
CREATE TABLE import_details (
    import_detail_id INT AUTO_INCREMENT PRIMARY KEY,
    import_id INT NOT NULL,
    book_id INT NOT NULL,
    quantity INT NOT NULL,
    import_price DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (import_id) REFERENCES import_receipts(import_id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(book_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Bảng Đánh giá & Bình luận sách (reviews)
CREATE TABLE reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Bảng Danh sách yêu thích (wishlists)
CREATE TABLE wishlists (
    wishlist_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_book (user_id, book_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Bảng Lịch sử kiểm kê kho (stock_audits)
CREATE TABLE stock_audits (
    audit_id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    user_id INT NOT NULL,
    system_qty INT NOT NULL,
    actual_qty INT NOT NULL,
    diff_qty INT NOT NULL,
    note VARCHAR(255),
    audited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(book_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DỮ LIỆU MẪU
-- ============================================================================

INSERT INTO roles (role_id, role_name) VALUES
(1, 'Admin'),
(2, 'Warehouse'),
(3, 'Customer');

INSERT INTO users (user_id, full_name, email, password, phone, address, role_id, status, created_at) VALUES
(1, 'Quản Trị Viên', 'admin@smartbookstore.vn', '$2y$10$9ZjsBwrA9.JBznl7rGDOkO8lw1UtlVj.gtTws4gfkgAY/zW/giaTG', '0988123456', '123 Đường Sách, Quận 1, TP.HCM', 1, 'active', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(2, 'Nhân Viên Kho', 'warehouse@smartbookstore.vn', '$2y$10$9ZjsBwrA9.JBznl7rGDOkO8lw1UtlVj.gtTws4gfkgAY/zW/giaTG', '0912345678', 'Kho Trung Tâm, TP. Thủ Đức, TP.HCM', 2, 'active', DATE_SUB(NOW(), INTERVAL 160 DAY)),
(3, 'Nguyễn Hoàng Nam', 'user@smartbookstore.vn', '$2y$10$9ZjsBwrA9.JBznl7rGDOkO8lw1UtlVj.gtTws4gfkgAY/zW/giaTG', '0909111222', '456 Nguyễn Trãi, Quận 5, TP.HCM', 3, 'active', DATE_SUB(NOW(), INTERVAL 140 DAY)),
(4, 'Trần Minh Anh', 'minhanh@gmail.com', '$2y$10$9ZjsBwrA9.JBznl7rGDOkO8lw1UtlVj.gtTws4gfkgAY/zW/giaTG', '0933444555', 'Khu Đô Thị ĐHQG, TP. Thủ Đức, TP.HCM', 3, 'active', DATE_SUB(NOW(), INTERVAL 90 DAY)),
(5, 'Lê Quốc Huy', 'quochuy.uit@gmail.com', '$2y$10$9ZjsBwrA9.JBznl7rGDOkO8lw1UtlVj.gtTws4gfkgAY/zW/giaTG', '0918223344', 'Ký túc xá Khu A, ĐHQG TP.HCM', 3, 'active', DATE_SUB(NOW(), INTERVAL 82 DAY)),
(6, 'Phạm Thảo Vy', 'thaovy.pham@gmail.com', '$2y$10$9ZjsBwrA9.JBznl7rGDOkO8lw1UtlVj.gtTws4gfkgAY/zW/giaTG', '0977334455', '88 Võ Văn Ngân, TP. Thủ Đức, TP.HCM', 3, 'active', DATE_SUB(NOW(), INTERVAL 74 DAY)),
(7, 'Đặng Gia Bảo', 'giabao.dang@gmail.com', '$2y$10$9ZjsBwrA9.JBznl7rGDOkO8lw1UtlVj.gtTws4gfkgAY/zW/giaTG', '0903556677', '210 Điện Biên Phủ, Bình Thạnh, TP.HCM', 3, 'active', DATE_SUB(NOW(), INTERVAL 61 DAY)),
(8, 'Võ Ngọc Hân', 'ngochan.vo@gmail.com', '$2y$10$9ZjsBwrA9.JBznl7rGDOkO8lw1UtlVj.gtTws4gfkgAY/zW/giaTG', '0938667788', '45 Cách Mạng Tháng 8, Quận 3, TP.HCM', 3, 'active', DATE_SUB(NOW(), INTERVAL 48 DAY)),
(9, 'Bùi Tuấn Kiệt', 'tuankiet.bui@gmail.com', '$2y$10$9ZjsBwrA9.JBznl7rGDOkO8lw1UtlVj.gtTws4gfkgAY/zW/giaTG', '0966778899', '12 Nguyễn Văn Cừ, Quận 5, TP.HCM', 3, 'active', DATE_SUB(NOW(), INTERVAL 33 DAY)),
(10, 'Hoàng Đức Thịnh', 'ducthinh.hoang@gmail.com', '$2y$10$9ZjsBwrA9.JBznl7rGDOkO8lw1UtlVj.gtTws4gfkgAY/zW/giaTG', '0944889900', '79 Phan Xích Long, Phú Nhuận, TP.HCM', 3, 'locked', DATE_SUB(NOW(), INTERVAL 21 DAY));

INSERT INTO categories (category_id, category_name, description) VALUES
(1, 'Văn học', 'Tiểu thuyết, truyện ngắn, tác phẩm kinh điển trong và ngoài nước'),
(2, 'Kinh tế', 'Quản trị, tài chính, khởi nghiệp, tư duy kinh doanh hiện đại'),
(3, 'Công nghệ thông tin', 'Lập trình web, AI, cấu trúc dữ liệu, cơ sở dữ liệu và hệ thống'),
(4, 'Kỹ năng sống', 'Phát triển bản thân, thói quen hiệu quả, giao tiếp và tâm lý học'),
(5, 'Thiếu nhi', 'Truyện tranh, truyện cổ tích, sách khám phá sáng tạo cho trẻ em'),
(6, 'Khoa học - Lịch sử', 'Kiến thức vũ trụ, lịch sử nhân loại, khám phá tự nhiên và xã hội');

-- 50 đầu sách đa dạng (1 hết hàng, 4 sắp hết hàng)
INSERT INTO books (book_id, title, author, publisher, price, stock_qty, isbn, cover_image, description, category_id, status, created_at) VALUES
(1, 'Nhà Giả Kim', 'Paulo Coelho', 'NXB Hội Nhà Văn', 79000.00, 45, '978-604-53-1234-1', 'nhagiakim.jpg', 'Cuốn tiểu thuyết truyền cảm hứng về hành trình đi tìm kho báu và lắng nghe tiếng gọi của trái tim từ cậu bé chăn cừu Santiago.', 1, 'active', DATE_SUB(NOW(), INTERVAL 150 DAY)),
(2, 'Đắc Nhân Tâm', 'Dale Carnegie', 'NXB Tổng Hợp TP.HCM', 86000.00, 32, '978-604-58-5678-2', 'dacnhantam.jpg', 'Nghệ thuật thu phục lòng người và giao tiếp ứng xử kinh điển giúp xây dựng mối quan hệ bền vững trong công việc và cuộc sống.', 4, 'active', DATE_SUB(NOW(), INTERVAL 145 DAY)),
(3, 'Lập Trình Web Với PHP & MySQL', 'Nguyễn Văn A', 'NXB Giáo Dục', 125000.00, 28, '978-604-0-91011-3', 'php_mysql.jpg', 'Giáo trình thực hành xây dựng ứng dụng web động theo mô hình MVC với PHP 8, PDO và hệ quản trị cơ sở dữ liệu MySQL.', 3, 'active', DATE_SUB(NOW(), INTERVAL 130 DAY)),
(4, 'Clean Code - Mã Sạch', 'Robert C. Martin', 'NXB Khoa Học & Kỹ Thuật', 245000.00, 4, '978-604-67-2201-4', 'cleancode.jpg', 'Hướng dẫn chi tiết cách viết mã nguồn rõ ràng, dễ đọc, dễ bảo trì và tối ưu kiến trúc phần mềm chuyên nghiệp.', 3, 'active', DATE_SUB(NOW(), INTERVAL 120 DAY)),
(5, 'Cha Giàu Cha Nghèo', 'Robert Kiyosaki', 'NXB Trẻ', 115000.00, 22, '978-604-1-11223-5', 'chagiauchangheo.jpg', 'Tư duy tài chính cá nhân, phân biệt tài sản và tiêu sản, xây dựng nền tảng tự do tài chính bền vững ngay từ khi còn trẻ.', 2, 'active', DATE_SUB(NOW(), INTERVAL 115 DAY)),
(6, 'Atomic Habits - Thay Đổi Tí Hon', 'James Clear', 'NXB Thế Giới', 149000.00, 18, '978-604-77-3344-6', 'atomichabits.jpg', 'Phương pháp khoa học xây dựng thói quen tốt và loại bỏ thói quen xấu thông qua những cải thiện nhỏ mỗi ngày.', 4, 'active', DATE_SUB(NOW(), INTERVAL 110 DAY)),
(7, 'Dế Mèn Phiêu Lưu Ký', 'Tô Hoài', 'NXB Kim Đồng', 65000.00, 60, '978-604-2-44556-7', 'demen.jpg', 'Tác phẩm văn học thiếu nhi bất hủ kể về chuyến phiêu lưu đầy bài học nhân văn và tình bạn của chú Dế Mèn.', 5, 'active', DATE_SUB(NOW(), INTERVAL 100 DAY)),
(8, 'Sapiens - Lược Sử Loài Người', 'Yuval Noah Harari', 'NXB Tri Thức', 219000.00, 2, '978-604-98-6677-8', 'sapiens.jpg', 'Góc nhìn toàn cảnh và sâu sắc về lịch sử tiến hóa của loài người từ thời đồ đá đến kỷ nguyên trí tuệ nhân tạo.', 6, 'active', DATE_SUB(NOW(), INTERVAL 95 DAY)),
(9, 'Khởi Nghiệp Tinh Gọn', 'Eric Ries', 'NXB Lao Động', 139000.00, 15, '978-604-59-7788-9', 'khoinghiep.jpg', 'Phương pháp phát triển sản phẩm nhanh, kiểm chứng giả thuyết thực tế và tối ưu nguồn lực cho các startup công nghệ.', 2, 'active', DATE_SUB(NOW(), INTERVAL 85 DAY)),
(10, 'Mắt Biếc', 'Nguyễn Nhật Ánh', 'NXB Trẻ', 110000.00, 38, '978-604-1-88990-0', 'matbiec.jpg', 'Câu chuyện tình tuổi học trò nhẹ nhàng, sâu lắng và đầy hoài niệm gắn liền với làng Đo Đo thơ mộng.', 1, 'active', DATE_SUB(NOW(), INTERVAL 80 DAY)),
(11, 'Hoàng Tử Bé', 'Antoine de Saint-Exupéry', 'NXB Hội Nhà Văn', 72000.00, 50, '978-604-53-9900-1', 'hoangtube.jpg', 'Tác phẩm kinh điển dành cho cả trẻ em lẫn người lớn về tình yêu, trách nhiệm và những điều đẹp đẽ vô hình.', 5, 'active', DATE_SUB(NOW(), INTERVAL 70 DAY)),
(12, 'Trí Tuệ Nhân Tạo Cơ Bản', 'Trần Quốc Bảo', 'NXB ĐHQG TP.HCM', 165000.00, 0, '978-604-73-1010-2', 'ai_coban.jpg', 'Nhập môn trí tuệ nhân tạo, học máy và xử lý ngôn ngữ tự nhiên kèm ví dụ minh họa ứng dụng thực tế.', 3, 'active', DATE_SUB(NOW(), INTERVAL 60 DAY)),
(13, 'Tôi Thấy Hoa Vàng Trên Cỏ Xanh', 'Nguyễn Nhật Ánh', 'NXB Trẻ', 98000.00, 34, '978-604-1-13013-3', 'hoavang.jpg', 'Ký ức tuổi thơ trong trẻo vùng quê Việt Nam với tình anh em cảm động, rung động đầu đời và những câu chuyện đời thường bình dị.', 1, 'active', DATE_SUB(NOW(), INTERVAL 52 DAY)),
(14, 'Số Đỏ', 'Vũ Trọng Phụng', 'NXB Văn Học', 68000.00, 27, '978-604-95-1401-4', 'sodo.jpg', 'Kiệt tác văn học trào phúng hiện thực Việt Nam đầu thế kỷ XX xoay quanh nhân vật Xuân Tóc Đỏ và xã hội thượng lưu giả tạo.', 1, 'active', DATE_SUB(NOW(), INTERVAL 48 DAY)),
(15, 'Tư Duy Nhanh Và Chậm', 'Daniel Kahneman', 'NXB Thế Giới', 189000.00, 19, '978-604-77-1501-5', 'tuduynhanh.jpg', 'Khám phá hai hệ thống tư duy định hình mọi quyết định của con người trong cuộc sống, công việc và kinh doanh.', 2, 'active', DATE_SUB(NOW(), INTERVAL 42 DAY)),
(16, 'Chiến Lược Đại Dương Xanh', 'W. Chan Kim', 'NXB Tri Thức', 175000.00, 14, '978-604-98-1601-6', 'daiduongxanh.jpg', 'Cách tạo ra không gian thị trường mới không có đối thủ thay vì cạnh tranh khốc liệt trong đại dương đỏ chật chội.', 2, 'active', DATE_SUB(NOW(), INTERVAL 36 DAY)),
(17, 'Cấu Trúc Dữ Liệu & Giải Thuật', 'Lê Minh Hoàng', 'NXB ĐHQG TP.HCM', 155000.00, 24, '978-604-73-1701-7', 'ctdl_gt.jpg', 'Tài liệu nền tảng cho sinh viên CNTT về danh sách liên kết, cây, đồ thị, quy hoạch động và kỹ thuật tối ưu thuật toán.', 3, 'active', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(18, 'Thiết Kế Cơ Sở Dữ Liệu Quan Hệ', 'Nguyễn Thanh Tuấn', 'NXB Giáo Dục', 142000.00, 3, '978-604-0-18018-8', 'csdl_quanhe.jpg', 'Hướng dẫn thiết kế ERD, chuẩn hóa dữ liệu 1NF-BCNF, tối ưu chỉ mục và viết truy vấn SQL hiệu suất cao.', 3, 'active', DATE_SUB(NOW(), INTERVAL 24 DAY)),
(19, 'Đời Ngắn Đừng Ngủ Dài', 'Robin Sharma', 'NXB Trẻ', 75000.00, 42, '978-604-1-19019-9', 'doingan.jpg', '101 bài học ngắn gọn nhưng mạnh mẽ đánh thức tiềm năng, quản lý thời gian và sống trọn vẹn mỗi ngày.', 4, 'active', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(20, 'Lược Sử Thời Gian', 'Stephen Hawking', 'NXB Trẻ', 135000.00, 16, '978-604-1-20020-0', 'luocsuthoigian.jpg', 'Hành trình kỳ diệu giải mã Big Bang, hố đen vũ trụ, thuyết tương đối và nguồn gốc không-thời gian dành cho đại chúng.', 6, 'active', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(21, 'Cây Cam Ngọt Của Tôi', 'José Mauro de Vasconcelos', 'NXB Hội Nhà Văn', 108000.00, 40, '978-604-53-21021-1', 'caycamngot.jpg', 'Câu chuyện cảm động về cậu bé Zezé thông minh, nhạy cảm cùng cây cam ngọt Minguinho tại khu phố nghèo Brazil.', 1, 'active', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(22, 'Cho Tôi Xin Một Vé Đi Tuổi Thơ', 'Nguyễn Nhật Ánh', 'NXB Trẻ', 80000.00, 35, '978-604-1-22022-2', 'chotoixinmotve.jpg', 'Chuyến tàu ngược dòng ký ức trở về tuổi thơ hồn nhiên, tinh nghịch và đầy mơ mộng cùng cu Mùi và những người bạn.', 1, 'active', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(23, 'Rừng Na Uy', 'Haruki Murakami', 'NXB Hội Nhà Văn', 145000.00, 22, '978-604-53-23023-3', 'rungnauy.jpg', 'Tiểu thuyết nổi tiếng của Murakami về tình yêu, mất mát, cô đơn và sự trưởng thành giữa Tokyo thập niên 1960.', 1, 'active', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(24, 'Không Gia Đình', 'Hector Malot', 'NXB Văn Học', 128000.00, 26, '978-604-95-24024-4', 'khonggiadinh.jpg', 'Hành trình gian truân nhưng giàu nghị lực của cậu bé Rémi cùng gánh xiếc cụ Vitalis qua khắp miền quê nước Pháp.', 1, 'active', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(25, 'Trăm Năm Cô Đơn', 'Gabriel García Márquez', 'NXB Văn Học', 168000.00, 18, '978-604-95-25025-5', 'tramnamcodon.jpg', 'Kiệt tác hiện thực huyền ảo kể về bảy thế hệ gia đình Buendía tại thị trấn hư cấu Macondo qua một thế kỷ biến động.', 1, 'active', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(26, 'Tắt Đèn', 'Ngô Tất Tố', 'NXB Văn Học', 62000.00, 44, '978-604-95-26026-6', 'tatden.jpg', 'Tác phẩm hiện thực xuất sắc khắc họa nỗi khổ cùng cực của người nông dân Việt Nam trước cách mạng qua hình tượng chị Dậu.', 1, 'active', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(27, 'Tâm Lý Học Về Tiền', 'Morgan Housel', 'NXB Dân Trí', 169000.00, 30, '978-604-35-27027-7', 'tamlyhoctien.jpg', '19 câu chuyện ngắn gọn chỉ ra cách tâm lý, cảm xúc và thói quen chi phối mọi quyết định tài chính hơn cả công thức toán học.', 2, 'active', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(28, 'Từ Tốt Đến Vĩ Đại', 'Jim Collins', 'NXB Trẻ', 185000.00, 19, '978-604-1-28028-8', 'tutotdenvidai.jpg', 'Nghiên cứu kinh điển giải mã những yếu tố cốt lõi giúp doanh nghiệp bình thường bứt phá trở thành tổ chức vĩ đại bền vững.', 2, 'active', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(29, 'Người Giàu Có Nhất Thành Babylon', 'George S. Clason', 'NXB Tổng Hợp TP.HCM', 98000.00, 36, '978-604-58-29029-9', 'nguoigiauconhatbabylon.jpg', 'Những nguyên tắc tiết kiệm, đầu tư và tích lũy tài sản bất hủ được kể sinh động qua các câu chuyện cổ thành Babylon.', 2, 'active', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(30, 'Nhà Đầu Tư Thông Minh', 'Benjamin Graham', 'NXB Thế Giới', 249000.00, 14, '978-604-77-30030-0', 'nhadaututhongminh.jpg', 'Cuốn sách gối đầu giường về trường phái đầu tư giá trị, biên độ an toàn và quản trị rủi ro trên thị trường chứng khoán.', 2, 'active', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(31, 'Không Đến Một (Zero to One)', 'Peter Thiel', 'NXB Thế Giới', 149000.00, 21, '978-604-77-31031-1', 'khongdenmot.jpg', 'Tư duy đột phá về đổi mới sáng tạo và cách xây dựng những công ty công nghệ độc đáo tạo ra giá trị mới hoàn toàn.', 2, 'active', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(32, 'Nhập Môn Lập Trình Thi Đấu – C/C++', 'Nguyễn Thanh Hùng', 'NXB Thanh Niên', 138000.00, 29, '978-604-38-32032-2', 'lap_trinh_thi_dau.jpg', 'Tài liệu rèn luyện tư duy thuật toán, tối ưu độ phức tạp và kỹ năng giải bài toán lập trình thi đấu bằng C/C++.', 3, 'active', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(33, 'Lập Trình Python', 'Phạm Quang Huy', 'NXB Đại Học Sư Phạm', 165000.00, 25, '978-604-54-33033-3', 'lap_trinh_python.jpg', 'Giáo trình Python từ cơ bản đến nâng cao: cú pháp, hướng đối tượng, xử lý dữ liệu và ứng dụng thực tiễn.', 3, 'active', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(34, 'Clean Architecture - Kiến Trúc Sạch', 'Robert C. Martin', 'NXB Khoa Học & Kỹ Thuật', 255000.00, 12, '978-604-67-34034-4', 'clean_architecture.jpg', 'Nguyên lý thiết kế kiến trúc phần mềm tách lớp, dễ kiểm thử, độc lập với framework và dễ dàng mở rộng lâu dài.', 3, 'active', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(35, 'Giáo Trình Kỹ Thuật Lập Trình C', 'Phạm Văn Ất', 'NXB Bách Khoa Hà Nội', 148000.00, 27, '978-604-99-35035-5', 'ky_thuat_lap_trinh_c.jpg', 'Sách nhập môn lập trình C căn bản và nâng cao với hàng trăm bài tập thực hành con trỏ, mảng, cấu trúc và tập tin.', 3, 'active', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(36, 'Design Patterns - Mẫu Thiết Kế Phần Mềm', 'Tạ Văn Dũng', 'NXB Thanh Niên', 229000.00, 4, '978-604-38-36036-6', 'design_patterns.jpg', 'Tổng hợp 23 mẫu thiết kế hướng đối tượng kinh điển (Singleton, Factory, Observer, MVC...) kèm ví dụ cài đặt thực tế.', 3, 'active', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(37, 'Tuổi Trẻ Đáng Giá Bao Nhiêu', 'Rosie Nguyễn', 'NXB Hội Nhà Văn', 88000.00, 41, '978-604-53-37037-7', 'tuoitredanggia.jpg', 'Cẩm nang truyền cảm hứng cho người trẻ về hành trình tự học, làm việc, du lịch trải nghiệm và khám phá bản thân.', 4, 'active', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(38, 'Quẳng Gánh Lo Đi Và Vui Sống', 'Dale Carnegie', 'NXB Tổng Hợp TP.HCM', 118000.00, 33, '978-604-58-38038-8', 'quangganhlodi.jpg', 'Những phương pháp thực tế giúp xóa bỏ lo âu, giữ tâm trí bình an và tận hưởng cuộc sống tích cực mỗi ngày.', 4, 'active', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(39, 'Hiểu Về Trái Tim', 'Minh Niệm', 'NXB Tổng Hợp TP.HCM', 158000.00, 28, '978-604-58-39039-9', 'hieuvetraitim.jpg', 'Tác phẩm sâu lắng về tâm lý học chữa lành, giúp nhận diện cảm xúc, nuôi dưỡng lòng từ bi và sự bình yên nội tâm.', 4, 'active', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(40, 'Nghệ Thuật Tinh Tế Của Việc Đếch Quan Tâm', 'Mark Manson', 'NXB Lao Động', 115000.00, 24, '978-604-59-40040-0', 'nghethuat_tinh_te.jpg', 'Góc nhìn thẳng thắn, hài hước giúp bạn chọn lọc điều thực sự quan trọng thay vì chạy theo kỳ vọng ảo tưởng.', 4, 'active', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(41, 'Muôn Kiếp Nhân Sinh', 'Nguyên Phong', 'NXB Tổng Hợp TP.HCM', 168000.00, 31, '978-604-58-41041-1', 'muonkiepnhansinh.jpg', 'Những câu chuyện trải nghiệm về luật nhân quả, chu kỳ lịch sử và bài học thức tỉnh tâm thức qua nhiều nền văn minh.', 4, 'active', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(42, 'Harry Potter Và Hòn Đá Phù Thủy', 'J.K. Rowling', 'NXB Trẻ', 150000.00, 37, '978-604-1-42042-2', 'harrypotter1.jpg', 'Tập mở đầu huyền thoại về cậu bé phù thủy Harry Potter cùng tình bạn kỳ diệu tại trường phép thuật Hogwarts.', 5, 'active', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(43, 'Doraemon - Truyện Ngắn Tập 1', 'Fujiko F. Fujio', 'NXB Kim Đồng', 25000.00, 80, '978-604-2-43043-3', 'doraemon1.jpg', 'Tập truyện đầu tiên đầy ắp tiếng cười và tuổi thơ về chú mèo máy Doraemon cùng cậu bạn hậu đậu Nobita.', 5, 'active', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(44, 'Chuyện Con Mèo Dạy Hải Âu Bay', 'Luis Sepúlveda', 'NXB Hội Nhà Văn', 59000.00, 46, '978-604-53-44044-4', 'chuyenconmeo.jpg', 'Câu chuyện ngụ ngôn ấm áp về lời hứa danh dự của mèo mập Zorba khi nuôi nấng và dạy cô bé hải Âu Lucky tập bay.', 5, 'active', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(45, 'Totto-Chan Bên Cửa Sổ', 'Tetsuko Kuroyanagi', 'NXB Hội Nhà Văn', 98000.00, 34, '978-604-53-45045-5', 'tottochan.jpg', 'Hồi ký tuyệt đẹp về cô bé hiếu động Totto-Chan và ngôi trường toa tàu Tomoe đầy tình yêu thương tại Nhật Bản.', 5, 'active', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(46, 'Đất Rừng Phương Nam', 'Đoàn Giỏi', 'NXB Kim Đồng', 85000.00, 39, '978-604-2-46046-6', 'datrungphuongnam.jpg', 'Bức tranh thiên nhiên trù phú và con người hào sảng miền Tây Nam Bộ qua hành trình tìm cha của cậu bé An.', 5, 'active', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(47, 'Homo Deus - Lược Sử Tương Lai', 'Yuval Noah Harari', 'NXB Thế Giới', 229000.00, 17, '978-604-77-47047-7', 'homodeus.jpg', 'Dự báo đầy táo bạo về tương lai nhân loại trước làn sóng công nghệ sinh học, dữ liệu lớn và trí tuệ nhân tạo.', 6, 'active', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(48, 'Súng, Vi Trùng Và Thép', 'Jared Diamond', 'NXB Thế Giới', 239000.00, 15, '978-604-77-48048-8', 'sungvitrungthep.jpg', 'Công trình đoạt giải Pulitzer giải thích vì sao địa lý và sinh học đã định hình số phận phát triển của các nền văn minh.', 6, 'active', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(49, 'Vũ Trụ (Cosmos)', 'Carl Sagan', 'NXB Thế Giới', 195000.00, 13, '978-604-77-49049-9', 'vutru_carlsagan.jpg', 'Bản giao hưởng khoa học vĩ đại đưa độc giả du hành qua hàng tỷ năm tiến hóa của các thiên hà, ngôi sao và sự sống.', 6, 'active', NOW()),
(50, 'Việt Nam Sử Lược', 'Trần Trọng Kim', 'NXB Kim Đồng', 165000.00, 20, '978-604-2-50050-0', 'vietnamsuluoc.jpg', 'Bộ thông sử kinh điển biên soạn cô đọng, mạch lạc về tiến trình lịch sử dân tộc Việt Nam từ thời Hồng Bàng đến cận đại.', 6, 'active', NOW());



-- Bổ sung 100 đầu sách mới (51..150) kèm ảnh bìa SVG trong assets/images/
INSERT INTO books (book_id, title, author, publisher, price, stock_qty, isbn, cover_image, description, category_id, status, created_at) VALUES
(51, 'Chí Phèo', 'Nam Cao', 'NXB Văn Học', 65000.00, 38, '978-604-95-5101-1', 'chi_pheo.svg', 'Tập truyện ngắn hiện thực xuất sắc của Nam Cao khắc họa bi kịch bị tha hóa và khát vọng hoàn lương của người nông dân nghèo trước năm 1945.', 1, 'active', DATE_SUB(NOW(), INTERVAL 100 DAY)),
(52, 'Lão Hạc', 'Nam Cao', 'NXB Văn Học', 58000.00, 42, '978-604-95-5202-2', 'lao_hac.svg', 'Tuyển tập những truyện ngắn bất hủ đầy nhân văn và day dứt của Nam Cao về lòng tự trọng, tình cha con và thân phận con người.', 1, 'active', DATE_SUB(NOW(), INTERVAL 99 DAY)),
(53, 'Vợ Nhặt', 'Kim Lân', 'NXB Kim Đồng', 62000.00, 34, '978-604-2-5303-3', 'vo_nhat.svg', 'Câu chuyện cảm động trong nạn đói năm 1945 tôn vinh tình người ấm áp và niềm tin mãnh liệt vào sự sống giữa nghịch cảnh.', 1, 'active', DATE_SUB(NOW(), INTERVAL 98 DAY)),
(54, 'Vang Bóng Một Thời', 'Nguyễn Tuân', 'NXB Văn Học', 79000.00, 26, '978-604-95-5404-4', 'vang_bong_mot_thoi.svg', 'Tập truyện ngắn tài hoa tái hiện những nét đẹp văn hóa cổ truyền, thú chơi thanh tao và khí chất của người xưa.', 1, 'active', DATE_SUB(NOW(), INTERVAL 97 DAY)),
(55, 'Truyện Kiều', 'Nguyễn Du', 'NXB Văn Học', 95000.00, 45, '978-604-95-5505-5', 'truyen_kieu.svg', 'Kiệt tác thơ Nôm lục bát vĩ đại của văn học Việt Nam về cuộc đời truân chuyên của nàng Thúy Kiều và khát vọng tự do.', 1, 'active', DATE_SUB(NOW(), INTERVAL 96 DAY)),
(56, 'Bến Không Chồng', 'Dương Hướng', 'NXB Hội Nhà Văn', 112000.00, 22, '978-604-53-5606-6', 'ben_khong_chong.svg', 'Tiểu thuyết sâu sắc về đời sống làng quê Bắc Bộ thời hậu chiến, những nỗi đau thầm lặng và khát vọng hạnh phúc giản dị.', 1, 'active', DATE_SUB(NOW(), INTERVAL 95 DAY)),
(57, 'Nỗi Buồn Chiến Tranh', 'Bảo Ninh', 'NXB Trẻ', 125000.00, 29, '978-604-1-5707-7', 'noi_buon_chien_tranh.svg', 'Tác phẩm chiến tranh gây tiếng vang quốc tế với lối viết hồi ức ám ảnh về mất mát, tình yêu và sự hàn gắn sau cuộc chiến.', 1, 'active', DATE_SUB(NOW(), INTERVAL 94 DAY)),
(58, 'Cánh Đồng Bất Tận', 'Nguyễn Ngọc Tư', 'NXB Trẻ', 82000.00, 37, '978-604-1-5808-8', 'canh_dong_bat_tan.svg', 'Tập truyện ngắn đậm chất sông nước miền Tây với giọng văn trầm buồn, nhân hậu và giàu sức gợi về thân phận con người.', 1, 'active', DATE_SUB(NOW(), INTERVAL 93 DAY)),
(59, 'Cô Gái Đến Từ Hôm Qua', 'Nguyễn Nhật Ánh', 'NXB Trẻ', 88000.00, 40, '978-604-1-5909-9', 'co_gai_den_tu_hom_qua.svg', 'Câu chuyện tình tuổi học trò dí dỏm, trong sáng và đầy bất ngờ giữa Thư và cô bạn cùng bàn Việt An.', 1, 'active', DATE_SUB(NOW(), INTERVAL 92 DAY)),
(60, 'Ngày Xưa Có Một Chuyện Tình', 'Nguyễn Nhật Ánh', 'NXB Trẻ', 96000.00, 35, '978-604-1-6010-0', 'ngay_xua_co_mot_chuyen_tinh.svg', 'Chuyện tình tay ba sâu lắng qua ba góc nhìn về tình bạn, sự hy sinh và lựa chọn trưởng thành của tuổi trẻ.', 1, 'active', DATE_SUB(NOW(), INTERVAL 91 DAY)),
(61, 'Hai Số Phận', 'Jeffrey Archer', 'NXB Văn Học', 155000.00, 24, '978-604-95-6111-1', 'hai_so_phan.svg', 'Tiểu thuyết kịch tính xoay quanh cuộc đời đối lập nhưng giao nhau đầy định mệnh của hai người đàn ông sinh cùng ngày.', 1, 'active', DATE_SUB(NOW(), INTERVAL 90 DAY)),
(62, 'Bố Già', 'Mario Puzo', 'NXB Văn Học', 148000.00, 30, '978-604-95-6212-2', 'bo_gia.svg', 'Kiệt tác tiểu thuyết hình sự về gia tộc Corleone, quyền lực, danh dự, lòng trung thành và những nguyên tắc gia đình.', 1, 'active', DATE_SUB(NOW(), INTERVAL 89 DAY)),
(63, 'Giết Con Chim Nhại', 'Harper Lee', 'NXB Văn Học', 132000.00, 28, '978-604-95-6313-3', 'giet_con_chim_nhai.svg', 'Tác phẩm kinh điển về công lý, lòng trắc ẩn và sự dũng cảm chống lại định kiến qua đôi mắt trong trẻo của cô bé Scout.', 1, 'active', DATE_SUB(NOW(), INTERVAL 88 DAY)),
(64, 'Kiêu Hãnh Và Định Kiến', 'Jane Austen', 'NXB Văn Học', 118000.00, 31, '978-604-95-6414-4', 'kieu_hanh_va_dinh_kien.svg', 'Tiểu thuyết lãng mạn bất hủ về Elizabeth Bennet và ngài Darcy giữa xã hội quý tộc Anh thế kỷ XIX tinh tế và sắc sảo.', 1, 'active', DATE_SUB(NOW(), INTERVAL 87 DAY)),
(65, 'Những Người Khốn Khổ', 'Victor Hugo', 'NXB Văn Học', 198000.00, 18, '978-604-95-6515-5', 'nhung_nguoi_khon_kho.svg', 'Bản anh hùng ca đồ sộ về lòng vị tha, công lý xã hội và hành trình cứu rỗi linh hồn của Jean Valjean.', 1, 'active', DATE_SUB(NOW(), INTERVAL 86 DAY)),
(66, 'Kafka Bên Bờ Biển', 'Haruki Murakami', 'NXB Hội Nhà Văn', 162000.00, 20, '978-604-53-6616-6', 'kafka_ben_bo_bien.svg', 'Hành trình kỳ ảo xen lẫn hiện thực huyền bí của cậu thiếu niên Kafka Tamura và ông lão biết trò chuyện với loài mèo.', 1, 'active', DATE_SUB(NOW(), INTERVAL 85 DAY)),
(67, 'Phía Sau Nghi Can X', 'Higashino Keigo', 'NXB Hội Nhà Văn', 129000.00, 33, '978-604-53-6717-7', 'phia_sau_nghi_can_x.svg', 'Tiểu thuyết trinh thám đỉnh cao về cuộc đấu trí nghẹt thở giữa giáo sư toán học Ishigami và nhà vật lý Yukawa.', 1, 'active', DATE_SUB(NOW(), INTERVAL 84 DAY)),
(68, 'Bạch Dạ Hành', 'Higashino Keigo', 'NXB Hội Nhà Văn', 175000.00, 19, '978-604-53-6818-8', 'bach_da_hanh.svg', 'Bí ẩn kéo dài 19 năm đan xen giữa tội ác và tình yêu u tối của Ryoji và Yukiho trong lòng xã hội Nhật Bản hiện đại.', 1, 'active', DATE_SUB(NOW(), INTERVAL 83 DAY)),
(69, 'Tư Duy Của Người Giàu Có', 'T. Harv Eker', 'NXB Trẻ', 105000.00, 28, '978-604-1-6919-9', 'bi_mat_tu_duy_trieu_phu.svg', 'Phân tích 17 quy tắc tư duy tài chính giúp thay đổi niềm tin gốc rễ về tiền bạc để kiến tạo sự thịnh vượng.', 2, 'active', DATE_SUB(NOW(), INTERVAL 82 DAY)),
(70, 'Kinh Tế Học Hài Hước', 'Steven Levitt & Stephen Dubner', 'NXB Trẻ', 129000.00, 25, '978-604-1-7020-0', 'kinh_te_hoc_hai_huoc.svg', 'Giải mã những hiện tượng đời thường bất ngờ dưới lăng kính dữ liệu và động cơ kinh tế đầy dí dỏm.', 2, 'active', DATE_SUB(NOW(), INTERVAL 81 DAY)),
(71, 'Quốc Gia Khởi Nghiệp', 'Dan Senor & Saul Singer', 'NXB Thế Giới', 179000.00, 21, '978-604-77-7121-1', 'quoc_gia_khoi_nghiep.svg', 'Câu chuyện kỳ tích đưa Israel trở thành cường quốc công nghệ và trung tâm startup năng động bậc nhất thế giới.', 2, 'active', DATE_SUB(NOW(), INTERVAL 80 DAY)),
(72, 'Bán Hàng Như Hơi Thở', 'Grant Cardone', 'NXB Lao Động', 142000.00, 19, '978-604-59-7222-2', 'ban_hang_nhu_hoi_tho.svg', 'Kỹ năng thuyết phục, xử lý từ chối và xây dựng quy trình bán hàng bền vững cho cá nhân lẫn doanh nghiệp.', 2, 'active', DATE_SUB(NOW(), INTERVAL 79 DAY)),
(73, 'Tiếp Thị 4.0', 'Philip Kotler', 'NXB Trẻ', 145000.00, 24, '978-604-1-7323-3', 'tiep_thi_4_0.svg', 'Cẩm nang chuyển dịch từ marketing truyền thống sang marketing số lấy hành trình khách hàng làm trung tâm.', 2, 'active', DATE_SUB(NOW(), INTERVAL 78 DAY)),
(74, 'Tất Cả Đều Có Thể Thương Lượng', 'Gavin Kennedy', 'NXB Trẻ', 152000.00, 17, '978-604-1-7424-4', 'tat_ca_deu_co_the_thuong_luong.svg', 'Chiến thuật đàm phán thực chiến giúp đạt thỏa thuận đôi bên cùng có lợi trong kinh doanh và đời sống.', 2, 'active', DATE_SUB(NOW(), INTERVAL 77 DAY)),
(75, 'Nguyên Lý Kinh Tế Học', 'N. Gregory Mankiw', 'NXB Kinh Tế', 285000.00, 16, '978-604-92-7525-5', 'nguyen_ly_kinh_te_hoc.svg', 'Giáo trình kinh tế học nền tảng kinh điển về cung cầu, thị trường, lạm phát và chính sách kinh tế vĩ mô.', 2, 'active', DATE_SUB(NOW(), INTERVAL 76 DAY)),
(76, 'Cỗ Máy Tạo Tiền Bạc', 'Ray Dalio', 'NXB Thế Giới', 219000.00, 14, '978-604-77-7626-6', 'nguyen_tac_ray_dalio.svg', 'Tổng hợp các nguyên tắc quản trị, đầu tư và ra quyết định minh bạch giúp xây dựng tổ chức hiệu suất cao.', 2, 'active', DATE_SUB(NOW(), INTERVAL 75 DAY)),
(77, 'Nghệ Thuật Đầu Tư Dhandho', 'Mohnish Pabrai', 'NXB Thế Giới', 165000.00, 18, '978-604-77-7727-7', 'dau_tu_dhandho.svg', 'Triết lý đầu tư rủi ro thấp lợi nhuận cao được học hỏi từ những doanh nhân tài ba và Warren Buffett.', 2, 'active', DATE_SUB(NOW(), INTERVAL 74 DAY)),
(78, 'Phá Tan Sự Ngụy Biện Của Kinh Tế Học', 'Ha-Joon Chang', 'NXB Trẻ', 159000.00, 15, '978-604-1-7828-8', 'kinh_te_hoc_chang.svg', '23 sự thật ít ai nói rõ về chủ nghĩa tư bản hiện đại, toàn cầu hóa và vai trò của nhà nước trong nền kinh tế.', 2, 'active', DATE_SUB(NOW(), INTERVAL 73 DAY)),
(79, 'Chiếc Lexus Và Cây Ô Liu', 'Thomas L. Friedman', 'NXB Trẻ', 188000.00, 13, '978-604-1-7929-9', 'lexus_va_cay_o_liu.svg', 'Góc nhìn sắc bén về toàn cầu hóa, sự giao thoa giữa công nghệ hiện đại và bản sắc truyền thống dân tộc.', 2, 'active', DATE_SUB(NOW(), INTERVAL 72 DAY)),
(80, 'Thế Giới Phẳng', 'Thomas L. Friedman', 'NXB Trẻ', 210000.00, 19, '978-604-1-8030-0', 'the_gioi_phang.svg', 'Lược sử thế giới thế kỷ XXI khi Internet và chuỗi cung ứng toàn cầu làm phẳng sân chơi kinh doanh quốc tế.', 2, 'active', DATE_SUB(NOW(), INTERVAL 71 DAY)),
(81, 'Xây Dựng Để Trường Tồn', 'Jim Collins & Jerry Porras', 'NXB Trẻ', 192000.00, 20, '978-604-1-8131-1', 'xay_dung_de_truong_ton.svg', 'Nghiên cứu những thói quen thành công bền vững của 18 tập đoàn hàng đầu thế giới qua hàng thập kỷ.', 2, 'active', DATE_SUB(NOW(), INTERVAL 70 DAY)),
(82, 'Lập Kế Hoạch Kinh Doanh Trên Một Trang Giấy', 'Allan Dib', 'NXB Lao Động', 148000.00, 23, '978-604-59-8232-2', 'ke_hoach_kinh_doanh_1_trang.svg', 'Khung chiến lược marketing và kinh doanh gọn nhẹ giúp doanh nghiệp nhỏ tăng trưởng khách hàng nhanh chóng.', 2, 'active', DATE_SUB(NOW(), INTERVAL 69 DAY)),
(83, 'Payback Time - Ngày Đòi Nợ', 'Phil Town', 'NXB Trẻ', 168000.00, 22, '978-604-1-8333-3', 'payback_time.svg', 'Hướng dẫn từng bước định giá cổ phiếu, chọn thời điểm mua vào và đầu tư chứng khoán kỷ luật cho người mới.', 2, 'active', DATE_SUB(NOW(), INTERVAL 68 DAY)),
(84, 'Tư Duy Chiến Lược', 'Avinash Dixit & Barry Nalebuff', 'NXB Trẻ', 176000.00, 12, '978-604-1-8434-4', 'tu_duy_chien_luoc.svg', 'Ứng dụng lý thuyết trò chơi vào kinh doanh, cạnh tranh thị trường và các quyết định quan trọng hàng ngày.', 2, 'active', DATE_SUB(NOW(), INTERVAL 67 DAY)),
(85, 'Con Đường Đi Đến Thành Công Bằng Sự Tử Tế', 'Inamori Kazuo', 'NXB Trẻ', 124000.00, 27, '978-604-1-8535-5', 'su_tu_te_inamori.svg', 'Triết lý quản trị nhân văn của nhà sáng lập Kyocera kết hợp hiệu quả kinh doanh với đạo đức và lòng trắc ẩn.', 2, 'active', DATE_SUB(NOW(), INTERVAL 66 DAY)),
(86, 'JavaScript: Từ Cơ Bản Đến Nâng Cao', 'Phạm Minh Tuấn', 'NXB Khoa Học & Kỹ Thuật', 178000.00, 26, '978-604-67-8636-6', 'javascript_nang_cao.svg', 'Hướng dẫn ES6+, bất đồng bộ Promise/Async-Await, DOM, Fetch API và xây dựng ứng dụng web tương tác hiện đại.', 3, 'active', DATE_SUB(NOW(), INTERVAL 65 DAY)),
(87, 'Học Sâu Với Deep Learning', 'Ian Goodfellow', 'NXB ĐHQG TP.HCM', 295000.00, 10, '978-604-73-8737-7', 'deep_learning.svg', 'Tài liệu chuyên sâu về mạng nơ-ron, CNN, RNN, tối ưu hóa và các ứng dụng thị giác máy tính, xử lý ngôn ngữ.', 3, 'active', DATE_SUB(NOW(), INTERVAL 64 DAY)),
(88, 'Mạng Máy Tính & Giao Thức TCP/IP', 'Nguyễn Hoàng Dũng', 'NXB Giáo Dục', 162000.00, 24, '978-604-0-8838-8', 'mang_may_tinh_tcp_ip.svg', 'Kiến thức cốt lõi về mô hình OSI, TCP/IP, định tuyến, DNS, HTTP/HTTPS và thiết kế hạ tầng mạng doanh nghiệp.', 3, 'active', DATE_SUB(NOW(), INTERVAL 63 DAY)),
(89, 'Hệ Điều Hành Hiện Đại', 'Andrew S. Tanenbaum', 'NXB Khoa Học & Kỹ Thuật', 268000.00, 11, '978-604-67-8939-9', 'he_dieu_hanh_hien_dai.svg', 'Phân tích chuyên sâu về tiến trình, luồng, lập lịch CPU, quản lý bộ nhớ ảo, hệ thống tệp và bảo mật Linux.', 3, 'active', DATE_SUB(NOW(), INTERVAL 62 DAY)),
(90, 'Bảo Mật Ứng Dụng Web (OWASP)', 'Trần Hữu Nghĩa', 'NXB Thanh Niên', 195000.00, 17, '978-604-38-9040-0', 'bao_mat_web_owasp.svg', 'Thực hành phòng chống SQL Injection, XSS, CSRF, SSRF và kiểm thử an toàn thông tin cho hệ thống web hiện đại.', 3, 'active', DATE_SUB(NOW(), INTERVAL 61 DAY)),
(91, 'Docker & Kubernetes Thực Chiến', 'Lê Thành Nam', 'NXB Thanh Niên', 215000.00, 15, '978-604-38-9141-1', 'docker_kubernetes.svg', 'Hướng dẫn đóng gói container, triển khai CI/CD, điều phối microservice và vận hành hệ thống cloud ổn định.', 3, 'active', DATE_SUB(NOW(), INTERVAL 60 DAY)),
(92, 'SQL Toàn Tập & Tối Ưu Truy Vấn', 'Đặng Văn Khôi', 'NXB Giáo Dục', 159000.00, 29, '978-604-0-9242-2', 'sql_toi_uu_truy_van.svg', 'Từ câu lệnh SELECT/JOIN cơ bản đến window function, indexing, execution plan và tinh chỉnh hiệu năng MySQL/PostgreSQL.', 3, 'active', DATE_SUB(NOW(), INTERVAL 59 DAY)),
(93, 'Lập Trình Hướng Đối Tượng Với Java', 'Võ Minh Quân', 'NXB Đại Học Sư Phạm', 172000.00, 23, '978-604-54-9343-3', 'oop_java.svg', 'Nắm vững 4 tính chất OOP, Collections, Streams, xử lý ngoại lệ và xây dựng ứng dụng Spring Boot cơ bản.', 3, 'active', DATE_SUB(NOW(), INTERVAL 58 DAY)),
(94, 'Phát Triển Ứng Dụng React & TypeScript', 'Bùi Đức Anh', 'NXB Khoa Học & Kỹ Thuật', 189000.00, 21, '978-604-67-9444-4', 'react_typescript.svg', 'Xây dựng giao diện SPA chuyên nghiệp với React Hooks, State Management và kiểu dữ liệu an toàn từ TypeScript.', 3, 'active', DATE_SUB(NOW(), INTERVAL 57 DAY)),
(95, 'Refactoring - Tái Cấu Trúc Mã Nguồn', 'Martin Fowler', 'NXB Khoa Học & Kỹ Thuật', 259000.00, 9, '978-604-67-9545-5', 'refactoring_fowler.svg', 'Danh mục kỹ thuật tái cấu trúc mã giúp cải thiện thiết kế phần mềm hiện hữu mà không làm thay đổi hành vi.', 3, 'active', DATE_SUB(NOW(), INTERVAL 56 DAY)),
(96, 'The Pragmatic Programmer - Lập Trình Viên Thực Dụng', 'David Thomas & Andrew Hunt', 'NXB Lao Động', 238000.00, 14, '978-604-59-9646-6', 'pragmatic_programmer.svg', 'Những bài học thực tiễn vượt thời gian giúp nâng tầm tư duy kỹ thuật, tự động hóa và nghề nghiệp phần mềm.', 3, 'active', DATE_SUB(NOW(), INTERVAL 55 DAY)),
(97, 'Thiết Kế Hệ Thống Quy Mô Lớn', 'Alex Xu', 'NXB Thế Giới', 249000.00, 5, '978-604-77-9747-7', 'system_design_alex_xu.svg', 'Minh họa trực quan cách thiết kế hệ thống phân tán chịu tải cao như chat app, feed mạng xã hội, CDN và cache.', 3, 'active', DATE_SUB(NOW(), INTERVAL 54 DAY)),
(98, 'Git & GitHub Làm Việc Nhóm Hiệu Quả', 'Ngô Hải Long', 'NXB Thanh Niên', 119000.00, 34, '978-604-38-9848-8', 'git_github_team.svg', 'Quy trình branch, pull request, xử lý conflict, code review và tự động hóa kiểm thử bằng GitHub Actions.', 3, 'active', DATE_SUB(NOW(), INTERVAL 53 DAY)),
(99, 'Phân Tích Dữ Liệu Với Python & Pandas', 'Trịnh Bảo Ngọc', 'NXB ĐHQG TP.HCM', 184000.00, 20, '978-604-73-9949-9', 'data_analysis_pandas.svg', 'Làm sạch, biến đổi, trực quan hóa dữ liệu thực tế bằng NumPy, Pandas, Matplotlib và báo cáo phân tích kinh doanh.', 3, 'active', DATE_SUB(NOW(), INTERVAL 52 DAY)),
(100, 'Kiểm Thử Phần Mềm Thực Hành', 'Phan Thị Mai', 'NXB Giáo Dục', 148000.00, 22, '978-604-0-10050-0', 'kiem_thu_phan_mem.svg', 'Kỹ thuật viết test case, Unit Test, Integration Test và tự động hóa kiểm thử web với Selenium & Playwright.', 3, 'active', DATE_SUB(NOW(), INTERVAL 51 DAY)),
(101, 'Nhập Môn Linux & Shell Scripting', 'Hoàng Tuấn Vũ', 'NXB Bách Khoa Hà Nội', 135000.00, 28, '978-604-99-10151-1', 'linux_shell_scripting.svg', 'Làm chủ dòng lệnh Linux, phân quyền, quản lý tiến trình, SSH và viết Bash script tự động hóa tác vụ hệ thống.', 3, 'active', DATE_SUB(NOW(), INTERVAL 50 DAY)),
(102, 'Trí Tuệ Nhân Tạo Tạo Sinh & Prompt Engineering', 'Lâm Quốc Đạt', 'NXB ĐHQG TP.HCM', 198000.00, 18, '978-604-73-10252-2', 'ai_tao_sinh_prompt.svg', 'Hướng dẫn ứng dụng mô hình ngôn ngữ lớn (LLM), thiết kế prompt hiệu quả và tích hợp API AI vào sản phẩm web.', 3, 'active', DATE_SUB(NOW(), INTERVAL 49 DAY)),
(103, '7 Thói Quen Để Thành Đạt', 'Stephen R. Covey', 'NXB Tổng Hợp TP.HCM', 165000.00, 31, '978-604-58-10353-3', '7_thoi_quen.svg', 'Hệ thống nguyên tắc phát triển bản thân bền vững từ chủ động, ưu tiên việc quan trọng đến hợp tác cùng thắng.', 4, 'active', DATE_SUB(NOW(), INTERVAL 48 DAY)),
(104, 'Làm Ra Làm, Chơi Ra Chơi (Deep Work)', 'Cal Newport', 'NXB Thế Giới', 139000.00, 25, '978-604-77-10454-4', 'deep_work.svg', 'Chiến lược rèn luyện khả năng tập trung sâu giữa thế giới đầy xao nhãng để tạo ra thành quả học tập vượt trội.', 4, 'active', DATE_SUB(NOW(), INTERVAL 47 DAY)),
(105, 'Khéo Ăn Nói Sẽ Có Được Thiên Hạ', 'Trác Nhã', 'NXB Văn Học', 112000.00, 36, '978-604-95-10555-5', 'kheo_an_noi.svg', 'Bí quyết giao tiếp khéo léo, lắng nghe tinh tế và ứng xử linh hoạt trong công sở, gia đình và xã hội.', 4, 'active', DATE_SUB(NOW(), INTERVAL 46 DAY)),
(106, 'Càng Kỷ Luật Càng Tự Do', 'Ca Tây', 'NXB Thế Giới', 98000.00, 39, '978-604-77-10656-6', 'cang_ky_luat_cang_tu_do.svg', 'Lời khuyên chân thành giúp người trẻ vượt qua trì hoãn, rèn thói quen kỷ luật và làm chủ thời gian của mình.', 4, 'active', DATE_SUB(NOW(), INTERVAL 45 DAY)),
(107, 'Đi Tìm Lẽ Sống', 'Viktor E. Frankl', 'NXB Tổng Hợp TP.HCM', 105000.00, 34, '978-604-58-10757-7', 'di_tim_le_song.svg', 'Tác phẩm tâm lý học sâu sắc về khả năng tìm thấy ý nghĩa cuộc đời ngay cả trong hoàn cảnh khắc nghiệt nhất.', 4, 'active', DATE_SUB(NOW(), INTERVAL 44 DAY)),
(108, 'Sức Mạnh Của Hiện Tại', 'Eckhart Tolle', 'NXB Tổng Hợp TP.HCM', 129000.00, 23, '978-604-58-10858-8', 'suc_manh_cua_hien_tai.svg', 'Hướng dẫn thoát khỏi lo lắng quá khứ và tương lai để thực sự sống trọn vẹn, bình an trong giây phút hiện tại.', 4, 'active', DATE_SUB(NOW(), INTERVAL 43 DAY)),
(109, 'Bí Quyết Học Nhanh Nhớ Lâu', 'Tony Buzan', 'NXB Tổng Hợp TP.HCM', 118000.00, 29, '978-604-58-10959-9', 'hoc_nhanh_nho_lau.svg', 'Phương pháp sơ đồ tư duy Mind Map và kỹ thuật ghi nhớ khoa học giúp sinh viên tiếp thu kiến thức hiệu quả hơn.', 4, 'active', DATE_SUB(NOW(), INTERVAL 42 DAY)),
(110, 'Sống Tối Giản Của Người Nhật', 'Sasaki Fumio', 'NXB Lao Động', 95000.00, 33, '978-604-59-11060-0', 'song_toi_gian.svg', 'Nghệ thuật buông bỏ đồ đạc dư thừa để giảm áp lực, tiết kiệm tài chính và tập trung cho điều thực sự giá trị.', 4, 'active', DATE_SUB(NOW(), INTERVAL 41 DAY)),
(111, 'Ikigai - Bí Mật Sống Trường Thọ Và Hạnh Phúc', 'Héctor García & Francesc Miralles', 'NXB Lao Động', 122000.00, 27, '978-604-59-11161-1', 'ikigai.svg', 'Khám phá triết lý tìm ra lý do để thức dậy mỗi sáng của người dân đảo Okinawa Nhật Bản.', 4, 'active', DATE_SUB(NOW(), INTERVAL 40 DAY)),
(112, 'Đọc Vị Bất Kỳ Ai', 'David J. Lieberman', 'NXB Lao Động', 92000.00, 30, '978-604-59-11262-2', 'doc_vi_bat_ky_ai.svg', 'Kỹ năng quan sát ngôn ngữ cơ thể, giọng điệu và tâm lý hành vi để hiểu rõ đối phương trong giao tiếp.', 4, 'active', DATE_SUB(NOW(), INTERVAL 39 DAY)),
(113, 'Dám Bị Ghét', 'Kishimi Ichiro & Koga Fumitake', 'NXB Nhã Nam', 128000.00, 26, '978-604-53-11363-3', 'dam_bi_ghet.svg', 'Cuộc đối thoại khai sáng dựa trên tâm lý học Adler giúp bạn can đảm sống thật với bản thân và tự do khỏi đánh giá.', 4, 'active', DATE_SUB(NOW(), INTERVAL 38 DAY)),
(114, 'Tâm Lý Học Đám Đông', 'Gustave Le Bon', 'NXB Thế Giới', 99000.00, 24, '978-604-77-11464-4', 'tam_ly_hoc_dam_dong.svg', 'Phân tích kinh điển về cách cảm xúc và niềm tin lan truyền mạnh mẽ, định hình hành vi của tập thể xã hội.', 4, 'active', DATE_SUB(NOW(), INTERVAL 37 DAY)),
(115, 'Một Phút Dành Cho Bản Thân', 'Spencer Johnson', 'NXB Trẻ', 72000.00, 41, '978-604-1-11565-5', 'mot_phut_danh_cho_ban_than.svg', 'Câu chuyện ngắn gọn gợi mở cách chăm sóc sức khỏe tinh thần, giảm căng thẳng và lấy lại cân bằng sống.', 4, 'active', DATE_SUB(NOW(), INTERVAL 36 DAY)),
(116, 'Ai Lấy Miếng Phô Mai Của Tôi', 'Spencer Johnson', 'NXB Tổng Hợp TP.HCM', 68000.00, 44, '978-604-58-11666-6', 'ai_lay_pho_mai.svg', 'Ngụ ngôn hiện đại về cách đón nhận thay đổi một cách linh hoạt, chủ động trong công việc và cuộc sống.', 4, 'active', DATE_SUB(NOW(), INTERVAL 35 DAY)),
(117, 'Trên Đường Băng', 'Tony Buổi Sáng', 'NXB Trẻ', 86000.00, 38, '978-604-1-11767-7', 'tren_duong_bang.svg', 'Tập hợp những bài viết gần gũi, hài hước cổ vũ tinh thần tự lập, học hỏi và vươn ra thế giới của người trẻ Việt.', 4, 'active', DATE_SUB(NOW(), INTERVAL 34 DAY)),
(118, 'Thế Giới Bên Trong Bạn', 'Nguyễn Hữu Trí', 'NXB Trẻ', 115000.00, 28, '978-604-1-11868-8', 'the_gioi_ben_trong.svg', 'Góc nhìn thực tế về nhận diện cảm xúc, vượt qua nỗi sợ thất bại và xây dựng sự tự tin bền vững.', 4, 'active', DATE_SUB(NOW(), INTERVAL 33 DAY)),
(119, 'Harry Potter Và Phòng Chứa Bí Mật', 'J.K. Rowling', 'NXB Trẻ', 155000.00, 28, '978-604-1-11969-9', 'harry_potter_2.svg', 'Năm học thứ hai đầy kịch tính của Harry Potter tại Hogwarts khi những lời thì thầm bí ẩn vọng ra từ bức tường đá.', 5, 'active', DATE_SUB(NOW(), INTERVAL 32 DAY)),
(120, 'Harry Potter Và Tên Tù Nhân Ngục Azkaban', 'J.K. Rowling', 'NXB Trẻ', 165000.00, 25, '978-604-1-12070-0', 'harry_potter_3.svg', 'Bí mật về quá khứ gia đình Potter dần hé lộ cùng cuộc truy đuổi của tên tù nhân nguy hiểm Sirius Black.', 5, 'active', DATE_SUB(NOW(), INTERVAL 31 DAY)),
(121, 'Doraemon - Truyện Ngắn Tập 2', 'Fujiko F. Fujio', 'NXB Kim Đồng', 25000.00, 75, '978-604-2-12171-1', 'doraemon_2.svg', 'Những bảo bối thần kỳ tiếp theo của chú mèo máy Doraemon mang lại vô vàn tình huống dở khóc dở cười cho Nobita.', 5, 'active', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(122, 'Doraemon - Truyện Dài: Nobita Và Lâu Đài Dưới Đáy Biển', 'Fujiko F. Fujio', 'NXB Kim Đồng', 35000.00, 62, '978-604-2-12272-2', 'doraemon_dai_bien.svg', 'Chuyến thám hiểm kỳ thú dưới lòng đại dương sâu thẳm cùng tình bạn cảm động và bài học bảo vệ thiên nhiên.', 5, 'active', DATE_SUB(NOW(), INTERVAL 29 DAY)),
(123, 'Conan - Thám Tử Lừng Danh Tập 1', 'Gosho Aoyama', 'NXB Kim Đồng', 28000.00, 68, '978-604-2-12373-3', 'conan_1.svg', 'Khởi đầu hành trình phá án hấp dẫn của cậu thám tử học đường Shinichi Kudo trong hình hài cậu bé Conan.', 5, 'active', DATE_SUB(NOW(), INTERVAL 28 DAY)),
(124, 'Kính Vạn Hoa Tập 1', 'Nguyễn Nhật Ánh', 'NXB Kim Đồng', 78000.00, 39, '978-604-2-12474-4', 'kinh_van_hoa_1.svg', 'Những trò nghịch ngợm, khám phá và tình bạn đáng yêu của bộ ba Quý Ròm, Tiểu Long và nhỏ Hạnh.', 5, 'active', DATE_SUB(NOW(), INTERVAL 27 DAY)),
(125, 'Charlie Và Nhà Máy Sôcôla', 'Roald Dahl', 'NXB Kim Đồng', 85000.00, 35, '978-604-2-12575-5', 'charlie_socola.svg', 'Chuyến tham quan kỳ diệu tại nhà máy kẹo ngọt của ông Willy Wonka dành cho cậu bé Charlie nhân hậu.', 5, 'active', DATE_SUB(NOW(), INTERVAL 26 DAY)),
(126, 'Matilda - Cô Bé Có Phép Thuật', 'Roald Dahl', 'NXB Kim Đồng', 82000.00, 31, '978-604-2-12676-6', 'matilda.svg', 'Câu chuyện hài hước và ấm áp về cô bé mê đọc sách thông minh phi thường biết bảo vệ lẽ phải và bạn bè.', 5, 'active', DATE_SUB(NOW(), INTERVAL 25 DAY)),
(127, 'Cổ Tích Việt Nam Chọn Lọc', 'Nhiều tác giả', 'NXB Kim Đồng', 75000.00, 48, '978-604-2-12777-7', 'co_tich_viet_nam.svg', 'Tuyển tập các truyện cổ tích quen thuộc như Tấm Cám, Thạch Sanh, Sọ Dừa, Cây Tre Trăm Đốt với tranh minh họa đẹp mắt.', 5, 'active', DATE_SUB(NOW(), INTERVAL 24 DAY)),
(128, 'Truyện Ngụ Ngôn Aesop', 'Aesop', 'NXB Kim Đồng', 62000.00, 46, '978-604-2-12878-8', 'ngu_ngon_aesop.svg', 'Những câu chuyện ngắn giàu bài học đạo đức về lòng trung thực, khiêm tốn và trí thông minh dành cho thiếu nhi.', 5, 'active', DATE_SUB(NOW(), INTERVAL 23 DAY)),
(129, 'Gió Qua Rặng Liễu', 'Kenneth Grahame', 'NXB Kim Đồng', 92000.00, 27, '978-604-2-12979-9', 'gio_qua_rang_lieu.svg', 'Cuộc phiêu lưu tươi vui bên bờ sông của Chuột Nước, Chuột Chũi, Bác Lửng và anh Cóc ham vui.', 5, 'active', DATE_SUB(NOW(), INTERVAL 22 DAY)),
(130, 'Khu Vườn Bí Mật', 'Frances Hodgson Burnett', 'NXB Văn Học', 96000.00, 30, '978-604-95-13080-0', 'khu_vuon_bi_mat.svg', 'Câu chuyện chữa lành tuyệt đẹp về cô bé Mary khám phá khu vườn bị khóa kín và hồi sinh sức sống cho mọi người.', 5, 'active', DATE_SUB(NOW(), INTERVAL 21 DAY)),
(131, 'Anne Tóc Đỏ Dưới Chái Nhà Xanh', 'L. M. Montgomery', 'NXB Hội Nhà Văn', 115000.00, 29, '978-604-53-13181-1', 'anne_toc_do.svg', 'Năng lượng lạc quan, trí tưởng tượng phong phú của cô bé mồ côi Anne tại hòn đảo Hoàng Tử Edward yên bình.', 5, 'active', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(132, 'Alice Ở Xứ Sở Diệu Kỳ', 'Lewis Carroll', 'NXB Kim Đồng', 68000.00, 40, '978-604-2-13282-2', 'alice_dieu_ky.svg', 'Cuộc rơi vào hang thỏ mở ra thế giới kỳ quặc đầy trí tưởng tượng cùng Mèo Cheshire và Thợ Làm Mũ.', 5, 'active', DATE_SUB(NOW(), INTERVAL 19 DAY)),
(133, 'Peter Pan - Cậu Bé Không Bao Giờ Lớn', 'J. M. Barrie', 'NXB Kim Đồng', 74000.00, 36, '978-604-2-13383-3', 'peter_pan.svg', 'Chuyến bay kỳ diệu tới vùng đất Neverland cùng tiên nhỏ Tinker Bell và những trận đấu vui nhộn với Thuyền trưởng Hook.', 5, 'active', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(134, 'Bách Khoa Tri Thức Cho Bé: Khám Phá Thế Giới', 'Nhiều tác giả', 'NXB Kim Đồng', 128000.00, 33, '978-604-2-13484-4', 'bach_khoa_cho_be.svg', 'Sách minh họa sinh động giúp trẻ tìm hiểu động vật, đại dương, khủng long, thời tiết và các phát minh quanh ta.', 5, 'active', DATE_SUB(NOW(), INTERVAL 17 DAY)),
(135, 'Lược Sử Vạn Vật', 'Bill Bryson', 'NXB Trẻ', 225000.00, 17, '978-604-1-13585-5', 'luoc_su_van_vat.svg', 'Hành trình khoa học kỳ thú và dí dỏm từ vụ nổ Big Bang đến sự hình thành sự sống và văn minh con người.', 6, 'active', DATE_SUB(NOW(), INTERVAL 16 DAY)),
(136, '21 Bài Học Cho Thế Kỷ 21', 'Yuval Noah Harari', 'NXB Thế Giới', 198000.00, 21, '978-604-77-13686-6', '21_bai_hoc_the_ky_21.svg', 'Bàn về những thách thức cấp bách của nhân loại hôm nay: AI, tin giả, biến đổi khí hậu và giáo dục tương lai.', 6, 'active', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(137, 'Gen: Lịch Sử Và Tương Lai Của Nhân Loại', 'Siddhartha Mukherjee', 'NXB Trẻ', 245000.00, 12, '978-604-1-13787-7', 'gen_lich_su_tuong_lai.svg', 'Khám phá mã di truyền DNA, lịch sử sinh học phân tử và câu hỏi đạo đức khi con người có thể chỉnh sửa gen.', 6, 'active', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(138, 'Vũ Trụ Trong Vỏ Hạt Dẻ', 'Stephen Hawking', 'NXB Trẻ', 168000.00, 19, '978-604-1-13888-8', 'vu_tru_vo_hat_de.svg', 'Giải thích trực quan thuyết tương đối, cơ học lượng tử, siêu dây và viễn cảnh du hành thời gian.', 6, 'active', DATE_SUB(NOW(), INTERVAL 13 DAY)),
(139, 'Lược Sử Toán Học', 'Richard Mankiewicz', 'NXB Tri Thức', 175000.00, 14, '978-604-98-13989-9', 'luoc_su_toan_hoc.svg', 'Dòng chảy phát triển của các con số, hình học, giải tích và xác suất qua các nền văn minh Đông – Tây.', 6, 'active', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(140, 'Vật Lý Của Những Điều Bất Khả', 'Michio Kaku', 'NXB Thế Giới', 182000.00, 16, '978-604-77-14090-0', 'vat_ly_bat_kha.svg', 'Phân tích khả năng khoa học của tàng hình, dịch chuyển tức thời, động cơ ánh sáng và du hành giữa các vì sao.', 6, 'active', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(141, 'Nguồn Gốc Các Loài', 'Charles Darwin', 'NXB Tri Thức', 215000.00, 11, '978-604-98-14191-1', 'nguon_goc_cac_loai.svg', 'Công trình khoa học kinh điển đặt nền móng cho thuyết tiến hóa bằng chọn lọc tự nhiên của sinh giới.', 6, 'active', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(142, 'Đại Việt Sử Ký Toàn Thư (Tập 1)', 'Ngô Sĩ Liên', 'NXB Văn Học', 239000.00, 15, '978-604-95-14292-2', 'dai_viet_su_ky.svg', 'Bộ quốc sử quý giá bậc nhất ghi chép lịch sử hào hùng của dân tộc Việt Nam qua các triều đại phong kiến.', 6, 'active', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(143, 'Bác Hồ - Con Người Và Phong Cách', 'Nhiều tác giả', 'NXB Chính Trị Quốc Gia', 115000.00, 26, '978-604-57-14393-3', 'bac_ho_phong_cach.svg', 'Những mẩu chuyện chân thực, giản dị về tư tưởng, đạo đức và phong cách làm việc của Chủ tịch Hồ Chí Minh.', 6, 'active', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(144, 'Lịch Sử Văn Minh Thế Giới (Tóm Lược)', 'Will Durant', 'NXB Văn Hóa', 248000.00, 13, '978-604-68-14494-4', 'lich_su_van_minh.svg', 'Bức tranh toàn cảnh về các nền văn minh Ai Cập, Hy Lạp, La Mã, Ấn Độ và Trung Hoa cổ đại.', 6, 'active', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(145, 'Việt Nam Phong Tục', 'Phan Kế Bính', 'NXB Văn Học', 92000.00, 28, '978-604-95-14595-5', 'viet_nam_phong_tuc.svg', 'Tác phẩm khảo cứu đặc sắc về lễ nghi, hội hè, hôn nhân, gia đình và tập quán truyền thống của người Việt.', 6, 'active', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(146, 'Những Cuộc Phiêu Lưu Của Khoa Học', 'Nguyễn Văn Tuấn', 'NXB Trẻ', 142000.00, 20, '978-604-1-14696-6', 'phieu_luu_khoa_hoc.svg', 'Góc nhìn gần gũi về phương pháp nghiên cứu khoa học, tư duy phản biện và đạo đức học thuật thời hiện đại.', 6, 'active', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(147, 'Từ Điển Bằng Hình Về Thiên Văn Học', 'DK Publishing', 'NXB Thế Giới', 195000.00, 18, '978-604-77-14797-7', 'thien_van_hoc_dk.svg', 'Cẩm nang trực quan về Hệ Mặt Trời, các chòm sao, tinh vân, kính thiên văn và sứ mệnh khám phá không gian.', 6, 'active', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(148, 'Bí Mật Của Nước', 'Masaru Emoto', 'NXB Lao Động', 108000.00, 25, '978-604-59-14898-8', 'bi_mat_cua_nuoc.svg', 'Khám phá thú vị về tinh thể nước, vai trò của nước đối với sự sống và ý thức bảo vệ nguồn nước sạch.', 6, 'active', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(149, 'Lược Sử Nghệ Thuật', 'E. H. Gombrich', 'NXB Thế Giới', 265000.00, 4, '978-604-77-14999-9', 'luoc_su_nghe_thuat.svg', 'Hành trình chiêm ngưỡng hội họa và kiến trúc nhân loại từ tranh hang động tiền sử đến nghệ thuật đương đại.', 6, 'active', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(150, 'Khoa Học Dễ Hiểu: Cơ Thể Người', 'DK Publishing', 'NXB Thế Giới', 158000.00, 22, '978-604-77-15000-0', 'co_the_nguoi_dk.svg', 'Giải thích súc tích cơ chế hoạt động của não bộ, tim mạch, hệ miễn dịch và giác quan bằng sơ đồ dễ nhớ.', 6, 'active', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO suppliers (supplier_id, supplier_name, phone, email, address) VALUES
(1, 'Công ty Phát hành Sách Fahasa', '02838225798', 'contact@fahasa.com', '60-62 Lê Lợi, Quận 1, TP.HCM'),
(2, 'NXB Trẻ', '02839316289', 'hopthu@nxbtre.com.vn', '161B Lý Chính Thắng, Quận 3, TP.HCM'),
(3, 'NXB Kim Đồng', '02839390465', 'cskh@nxbkimdong.com.vn', '248 Cống Quỳnh, Quận 1, TP.HCM');

INSERT INTO import_receipts (import_id, supplier_id, user_id, import_date, total_cost) VALUES
(1, 1, 2, DATE_SUB(NOW(), INTERVAL 75 DAY), 3420000.00),
(2, 2, 2, DATE_SUB(NOW(), INTERVAL 40 DAY), 2650000.00),
(3, 3, 1, DATE_SUB(NOW(), INTERVAL 12 DAY), 1820000.00);

INSERT INTO import_details (import_id, book_id, quantity, import_price) VALUES
(1, 1, 30, 50000.00),
(1, 3, 20, 96000.00),
(2, 5, 20, 75000.00),
(2, 10, 15, 76666.67),
(3, 7, 30, 40000.00),
(3, 11, 20, 31000.00);

INSERT INTO orders (order_id, user_id, receiver_name, receiver_phone, shipping_address, payment_method, transaction_code, note, coupon_code, discount_amount, total_amount, status, order_date) VALUES
(1, 3, 'Nguyễn Hoàng Nam', '0909111222', '456 Nguyễn Trãi, Quận 5, TP.HCM', 'COD', NULL, 'Giao giờ hành chính', NULL, 0.00, 244000.00, 'Completed', DATE_SUB(NOW(), INTERVAL 150 DAY)),
(2, 4, 'Trần Minh Anh', '0933444555', 'Khu Đô Thị ĐHQG, TP. Thủ Đức, TP.HCM', 'BANKING', 'FT2607112233', NULL, 'BOOK50K', 50000.00, 320000.00, 'Completed', DATE_SUB(NOW(), INTERVAL 122 DAY)),
(3, 3, 'Nguyễn Hoàng Nam', '0909111222', '456 Nguyễn Trãi, Quận 5, TP.HCM', 'BANKING', 'FT2608998877', 'Bọc sách kỹ giúp mình', 'UIT10', 26400.00, 237600.00, 'Completed', DATE_SUB(NOW(), INTERVAL 92 DAY)),
(4, 4, 'Trần Minh Anh', '0933444555', 'Khu Đô Thị ĐHQG, TP. Thủ Đức, TP.HCM', 'COD', NULL, NULL, NULL, 0.00, 349000.00, 'Completed', DATE_SUB(NOW(), INTERVAL 64 DAY)),
(5, 3, 'Nguyễn Hoàng Nam', '0909111222', '456 Nguyễn Trãi, Quận 5, TP.HCM', 'BANKING', 'FT2610554411', NULL, 'FREESHIP', 25000.00, 225000.00, 'Completed', DATE_SUB(NOW(), INTERVAL 35 DAY)),
(6, 4, 'Trần Minh Anh', '0933444555', 'Khu Đô Thị ĐHQG, TP. Thủ Đức, TP.HCM', 'BANKING', 'FT2611223344', 'Gọi trước khi giao', NULL, 0.00, 438000.00, 'Completed', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(7, 3, 'Nguyễn Hoàng Nam', '0909111222', '456 Nguyễn Trãi, Quận 5, TP.HCM', 'COD', NULL, NULL, NULL, 0.00, 220000.00, 'Shipping', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(8, 4, 'Trần Minh Anh', '0933444555', 'Khu Đô Thị ĐHQG, TP. Thủ Đức, TP.HCM', 'BANKING', 'FT2612001122', NULL, NULL, 0.00, 221000.00, 'Processing', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(9, 3, 'Nguyễn Hoàng Nam', '0909111222', '456 Nguyễn Trãi, Quận 5, TP.HCM', 'COD', NULL, 'Nhận cuối tuần', NULL, 0.00, 158000.00, 'Pending', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(10, 4, 'Trần Minh Anh', '0933444555', 'Khu Đô Thị ĐHQG, TP. Thủ Đức, TP.HCM', 'COD', NULL, 'Đặt nhầm số lượng', NULL, 0.00, 139000.00, 'Cancelled', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(11, 3, 'Nguyễn Hoàng Nam', '0909111222', '456 Nguyễn Trãi, Quận 5, TP.HCM', 'BANKING', 'FT2612445566', NULL, 'UIT10', 29000.00, 261000.00, 'Completed', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(12, 4, 'Trần Minh Anh', '0933444555', 'Khu Đô Thị ĐHQG, TP. Thủ Đức, TP.HCM', 'COD', NULL, 'Giao tại ký túc xá khu B', NULL, 0.00, 233000.00, 'Completed', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(13, 5, 'Lê Quốc Huy', '0918223344', 'Ký túc xá Khu A, ĐHQG TP.HCM', 'COD', NULL, 'Gọi trước 15 phút giúp em', NULL, 0.00, 277000.00, 'Completed', DATE_SUB(NOW(), INTERVAL 42 DAY)),
(14, 6, 'Phạm Thảo Vy', '0977334455', '88 Võ Văn Ngân, TP. Thủ Đức, TP.HCM', 'BANKING', 'FT2611889901', 'Bọc chống sốc giúp shop', 'UIT10', 31000.00, 279000.00, 'Completed', DATE_SUB(NOW(), INTERVAL 28 DAY)),
(15, 7, 'Đặng Gia Bảo', '0903556677', '210 Điện Biên Phủ, Bình Thạnh, TP.HCM', 'BANKING', 'FT2612091122', NULL, NULL, 0.00, 303000.00, 'Shipping', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(16, 8, 'Võ Ngọc Hân', '0938667788', '45 Cách Mạng Tháng 8, Quận 3, TP.HCM', 'COD', NULL, 'Giao giờ hành chính', 'FREESHIP', 25000.00, 221000.00, 'Completed', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(17, 9, 'Bùi Tuấn Kiệt', '0966778899', '12 Nguyễn Văn Cừ, Quận 5, TP.HCM', 'BANKING', 'FT2612554409', NULL, NULL, 0.00, 424000.00, 'Processing', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(18, 5, 'Lê Quốc Huy', '0918223344', 'Ký túc xá Khu A, ĐHQG TP.HCM', 'COD', NULL, 'Giao buổi chiều', NULL, 0.00, 160000.00, 'Pending', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO order_details (order_id, book_id, quantity, unit_price) VALUES
(1, 1, 2, 79000.00),
(1, 2, 1, 86000.00),
(2, 3, 1, 125000.00),
(2, 4, 1, 245000.00),
(3, 5, 1, 115000.00),
(3, 6, 1, 149000.00),
(4, 7, 2, 65000.00),
(4, 8, 1, 219000.00),
(5, 3, 2, 125000.00),
(6, 8, 2, 219000.00),
(7, 10, 2, 110000.00),
(8, 6, 1, 149000.00),
(8, 11, 1, 72000.00),
(9, 1, 2, 79000.00),
(10, 9, 1, 139000.00),
(11, 17, 1, 155000.00),
(11, 20, 1, 135000.00),
(12, 13, 1, 98000.00),
(12, 20, 1, 135000.00),
(13, 21, 1, 108000.00),
(13, 27, 1, 169000.00),
(14, 42, 1, 150000.00),
(14, 22, 2, 80000.00),
(15, 32, 1, 138000.00),
(15, 33, 1, 165000.00),
(16, 37, 1, 88000.00),
(16, 39, 1, 158000.00),
(17, 47, 1, 229000.00),
(17, 49, 1, 195000.00),
(18, 43, 3, 25000.00),
(18, 46, 1, 85000.00);

INSERT INTO reviews (book_id, user_id, rating, comment, created_at) VALUES
(1, 3, 5, 'Sách rất ý nghĩa, đọc nhẹ nhàng nhưng để lại nhiều suy ngẫm sâu sắc.', DATE_SUB(NOW(), INTERVAL 120 DAY)),
(1, 4, 5, 'Bản dịch hay, giấy đẹp, giao hàng rất nhanh!', DATE_SUB(NOW(), INTERVAL 45 DAY)),
(3, 3, 4, 'Nội dung PHP & PDO bám sát thực hành đồ án, dễ hiểu cho sinh viên.', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(4, 4, 5, 'Cuốn sách gối đầu giường của mọi lập trình viên muốn code sạch hơn.', DATE_SUB(NOW(), INTERVAL 60 DAY)),
(6, 3, 5, 'Áp dụng phương pháp 1% mỗi ngày rất hiệu quả cho việc học tập.', DATE_SUB(NOW(), INTERVAL 25 DAY)),
(8, 4, 4, 'Kiến thức đồ sộ, góc nhìn rất mới mẻ về lịch sử nhân loại.', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(13, 4, 5, 'Đọc xong nhớ tuổi thơ vô cùng, giọng văn Nguyễn Nhật Ánh quá ấm áp.', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(15, 3, 5, 'Giúp hiểu rõ các thiên kiến nhận thức khi ra quyết định hằng ngày.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(17, 3, 5, 'Tài liệu cực kỳ hữu ích cho môn CTDL & Giải thuật ở UIT.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(20, 4, 5, 'Vũ trụ học trở nên gần gũi và lôi cuốn kỳ lạ qua ngòi bút Hawking.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(21, 4, 5, 'Đọc mà rơi nước mắt, một tác phẩm thật đẹp về tuổi thơ của Zezé.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(27, 3, 5, 'Góc nhìn tài chính cá nhân thực tế và cực kỳ dễ áp dụng cho sinh viên.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(32, 3, 5, 'Rất sát môn cấu trúc dữ liệu & lập trình thi đấu tại UIT!', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(42, 4, 5, 'Thế giới phép thuật Hogwarts lúc nào đọc lại cũng cuốn hút như lần đầu.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(47, 3, 4, 'Gợi mở nhiều suy ngẫm hay về tương lai trí tuệ nhân tạo và xã hội.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(21, 5, 5, 'Cây Cam Ngọt Của Tôi là cuốn sách chạm tới cảm xúc sâu sắc nhất mình từng đọc.', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(42, 6, 5, 'Đóng gói cực kỳ cẩn thận, sách mới tinh nguyên seal NXB Trẻ!', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(32, 7, 5, 'Bài tập thuật toán phong phú, rất hợp để ôn luyện lập trình thi đấu.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(39, 8, 5, 'Đọc buổi tối thấy lòng dịu lại rất nhiều, giao hàng nhanh đúng hẹn.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(49, 9, 5, 'Ấn bản Vũ Trụ (Cosmos) giấy đẹp, nội dung khai mở tư duy tuyệt vời.', NOW());

INSERT INTO wishlists (user_id, book_id) VALUES
(3, 1),
(3, 17),
(4, 20),
(5, 21),
(6, 42),
(7, 34),
(8, 39);

INSERT INTO stock_audits (book_id, user_id, system_qty, actual_qty, diff_qty, note, audited_at) VALUES
(4, 2, 5, 4, -1, '1 cuốn bị rách nhẹ bìa sau khi kiểm kê kệ CNTT', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(1, 2, 43, 45, 2, 'Bổ sung 2 cuốn tìm thấy tại kho dự phòng', DATE_SUB(NOW(), INTERVAL 6 DAY));
