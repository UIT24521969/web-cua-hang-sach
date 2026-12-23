# Smart Bookstore — Đồ án Phát triển Ứng dụng Web (IS207 - UIT)

Hệ thống quản lý & bán sách trực tuyến **Smart Bookstore** xây dựng bằng **PHP 8.2 + PDO + MySQL** theo kiến trúc **MVC**, tích hợp **Trợ lý AI tư vấn sách**, **Báo cáo & Biểu đồ Chart.js**, **Xuất báo cáo CSV (Excel UTF-8 BOM) / In PDF**, **Quản lý Nhập kho – Kiểm kê – Nhà cung cấp**, **Đánh giá sao**, **Danh sách yêu thích (Wishlist)**, **Mã giảm giá (Voucher)**, **Hóa đơn A4** và **Phân quyền RBAC 3 vai trò**.

---

## 1. Cấu trúc thư mục nộp bài (`d:\Phát triển web\`)

| Đường dẫn | Mô tả |
| :--- | :--- |
| `Đồ án.docx` | Báo cáo Word hoàn chỉnh (Chương 1–5, 22 sơ đồ UML gốc, 20 ảnh giao diện mới nhất, đồng bộ CSDL 12 bảng & toàn bộ quy trình thực tế) |
| `database\Dữ liệu SQL.sql` | Tệp SQL khởi tạo **12 bảng CSDL**, **50 đầu sách bìa thật**, **10 tài khoản**, **18 đơn hàng**, **20 đánh giá**, **7 wishlist**, **2 biên bản kiểm kê** |
| `source\web-cua-hang-sach\` | Toàn bộ mã nguồn PHP MVC (`index.php`, `config/`, `models/`, `controller/`, `views/`, `assets/`, `.env.example`, `.gitignore`, `README.md`) |

---

## 2. Hướng dẫn cài đặt & chạy trên XAMPP

1. Sao chép thư mục `source\web-cua-hang-sach` vào `C:\xampp\htdocs\`.
2. Mở **XAMPP Control Panel**, nhấn **Start** cho **Apache** và **MySQL**.
3. Mở **phpMyAdmin** (`http://localhost/phpmyadmin` hoặc `http://localhost:8080/phpmyadmin` nếu IIS chiếm cổng 80) và import tệp:
   ```
   database/Dữ liệu SQL.sql
   ```
4. Sao chép `.env.example` thành `.env` (mặc định đã cấu hình cho XAMPP cục bộ):
   ```env
   DB_HOST=localhost
   DB_NAME=ql_cuahang_sach
   DB_USER=root
   DB_PASS=
   GEMINI_API_KEY=
   ```
   > **Lưu ý bảo mật:** Không đưa khóa API thật lên kho mã công khai. Khi để trống `GEMINI_API_KEY`, Trợ lý AI vẫn hoạt động đầy đủ nhờ bộ gợi ý thông minh cục bộ truy vấn trực tiếp kho **50 đầu sách** từ MySQL.
5. Truy cập ứng dụng tại **`http://localhost/web-cua-hang-sach/`** (hoặc **`http://localhost:8080/web-cua-hang-sach/`** nếu Apache cấu hình cổng `8080`). Nhấn **`Ctrl + F5`** để tải lại giao diện mới nhất.

---

## 3. Danh sách tài khoản mẫu (Mật khẩu chung: `123456`)

| Vai trò | Họ và tên | Email | Trạng thái |
| :--- | :--- | :--- | :--- |
| **Admin** (`role_id = 1`) | Quản Trị Viên | `admin@smartbookstore.vn` | Hoạt động |
| **Warehouse** (`role_id = 2`) | Nhân Viên Kho | `warehouse@smartbookstore.vn` | Hoạt động |
| **Customer** (`role_id = 3`) | Nguyễn Hoàng Nam | `user@smartbookstore.vn` | Hoạt động |
| **Customer** (`role_id = 3`) | Trần Minh Anh | `minhanh@gmail.com` | Hoạt động |
| **Customer** (`role_id = 3`) | Lê Quốc Huy | `quochuy.uit@gmail.com` | Hoạt động |
| **Customer** (`role_id = 3`) | Phạm Thảo Vy | `thaovy.pham@gmail.com` | Hoạt động |
| **Customer** (`role_id = 3`) | Đặng Gia Bảo | `giabao.dang@gmail.com` | Hoạt động |
| **Customer** (`role_id = 3`) | Võ Ngọc Hân | `ngochan.vo@gmail.com` | Hoạt động |
| **Customer** (`role_id = 3`) | Bùi Tuấn Kiệt | `tuankiet.bui@gmail.com` | Hoạt động |
| **Customer** (`role_id = 3`) | Hoàng Đức Thịnh | `ducthinh.hoang@gmail.com` | Đã khóa *(demo RBAC)* |

---

## 4. Tổng hợp chức năng đã hoàn thiện

### Phân hệ Khách hàng (12 nhóm chức năng)
- Đăng ký / Đăng nhập (mã hóa Bcrypt, bảo vệ CSRF Token), Hồ sơ cá nhân & Đổi mật khẩu.
- Trang chủ **Sunlit Modern Study** (Hero chia đôi ảnh thực tế + khung xem trước AI, 6 thẻ danh mục ảnh thật, top sách bán chạy).
- Danh mục **50 đầu sách thật** (bìa xuất bản thực tế, phân trang 12 sách/trang).
- Tìm kiếm gợi ý tức thì (**Live Search**) & lọc đa tiêu chí (thể loại, NXB, khoảng giá, sắp xếp).
- Xem nhanh (**Quick View Modal**), Chi tiết sách & Sách liên quan.
- Danh sách yêu thích (**Wishlist**) & Đánh giá 1–5 sao tương tác (**Reviews**).
- Giỏ hàng AJAX kèm thông báo Toast, đồng bộ giới hạn tồn kho `stock_qty`.
- Mã giảm giá (**Voucher**: `UIT10`, `FREESHIP`, `BOOK50K`).
- Thanh toán **COD / Chuyển khoản VietQR**, thực thi **PDO Transaction (`SELECT ... FOR UPDATE`)** trừ tồn kho nguyên tử đúng 1 lần.
- Hóa đơn in A4 (`?action=invoice`), Lịch sử đơn hàng, Hủy đơn (tự động hoàn kho) & Theo dõi hành trình 4 bước (`?action=track-order`).
- **Trợ lý AI tư vấn sách 24/7** (`?action=ai-chat`) đọc ngữ cảnh kho 50 sách thực tế.

### Phân hệ Quản trị & Kho — RBAC 3 vai trò (6 nhóm chức năng)
- **Dashboard KPI** (`?action=admin`): Doanh thu, đơn hàng, tổng tồn kho, cảnh báo sách hết/sắp hết (`stock_qty <= 5`) và nhập nhanh tồn kho.
- **Báo cáo & Biểu đồ Chart.js** (`?action=admin-reports`): Lọc theo khoảng ngày, 3 biểu đồ tương tác, Top khách hàng/sách bán chạy, xuất CSV UTF-8 BOM & In PDF.
- **Quản lý Sách & Thể loại** (`?action=manage-books`): CRUD đầy đủ, tải ảnh bìa an toàn (JPG/PNG/WEBP ≤ 2MB), ngừng kinh doanh/mở bán lại (`active`/`inactive`).
- **Nhập kho, Nhà cung cấp & Kiểm kê** (`?action=admin-imports`, `?action=admin-stock-audit`): Phiếu nhập nhiều dòng tự cộng tồn kho, lưu biên bản kiểm kê lệch thừa/thiếu (`stock_audits`).
- **Quản lý Đơn hàng** (`?action=admin-orders`): Xem chi tiết, lọc trạng thái, duyệt vòng đời đơn hàng (tự hoàn kho khi hủy).
- **Tài khoản & Phân quyền** (`?action=admin-users`, chỉ Admin): Tạo tài khoản, gán vai trò `1/2/3`, khóa/mở khóa tài khoản.

---

## 5. Tài khoản & bảo mật
- Mọi biểu mẫu gửi dữ liệu (`POST`) đều xác thực **CSRF Token**.
- Dữ liệu hiển thị thoát mã HTML bằng hàm `e()` phòng chống **XSS**.
- Toàn bộ truy vấn dùng **PDO Prepared Statements** phòng chống **SQL Injection**.
- Khóa API & thông tin DB tách riêng trong `.env` (không đưa vào mã nguồn).
