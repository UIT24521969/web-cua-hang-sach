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
    payment_method ENUM('COD', 'BANKING') NOT NULL DEFAULT 'COD',
    transaction_code VARCHAR(100) NULL,
    note TEXT NULL,
    coupon_code VARCHAR(30) NULL,
    discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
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
