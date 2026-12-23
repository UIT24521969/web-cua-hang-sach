# Smart Bookstore – Website quản lý cửa hàng sách

Đồ án môn **Phát triển ứng dụng Web (IS207)**, lớp IS207.R13, Trường Đại học Công nghệ Thông tin, ĐHQG-HCM.

Website bán sách trực tuyến kết hợp quản lý kho, đơn hàng và tài khoản, viết bằng PHP thuần theo mô hình MVC và MySQL/MariaDB.

> **Chạy nhanh:** chép thư mục dự án vào `C:\xampp\htdocs\web-cua-hang-sach` → bật Apache và MySQL → import file `Dữ liệu SQL.sql` bằng phpMyAdmin → mở <http://localhost/web-cua-hang-sach/> → đăng nhập bằng [tài khoản demo](#8-tài-khoản-trải-nghiệm).

## Mục lục

1. [Giới thiệu đồ án](#1-giới-thiệu-đồ-án)
2. [Thông tin nhóm](#2-thông-tin-nhóm)
3. [Tổng quan chức năng](#3-tổng-quan-chức-năng)
4. [Công nghệ sử dụng](#4-công-nghệ-sử-dụng)
5. [Kiến trúc hệ thống](#5-kiến-trúc-hệ-thống)
6. [Cơ sở dữ liệu](#6-cơ-sở-dữ-liệu)
7. [Hướng dẫn cài đặt và chạy website](#7-hướng-dẫn-cài-đặt-và-chạy-website)
8. [Tài khoản trải nghiệm](#8-tài-khoản-trải-nghiệm)
9. [Hướng dẫn kiểm tra chức năng](#9-hướng-dẫn-kiểm-tra-chức-năng)
10. [Hình ảnh minh họa](#10-hình-ảnh-minh-họa)
11. [Hạn chế và hướng phát triển](#11-hạn-chế-và-hướng-phát-triển)
12. [Liên kết dự án](#12-liên-kết-dự-án)

---

## 1. Giới thiệu đồ án

- **Tên đề tài:** Xây dựng Website quản lý cửa hàng sách
- **Tên hiển thị trên website:** Smart Bookstore
- **Môn học:** Phát triển ứng dụng Web (IS207)

**Bài toán thực tế.** Nhiều cửa hàng sách vừa và nhỏ còn quản lý thủ công: số liệu dễ nhầm lẫn, khó biết tồn kho ngay lúc cần, đơn hàng và phiếu nhập nằm rời rạc.

**Mục tiêu.**

- Nghiệp vụ: đưa việc nhập sách, bán sách, kiểm kê, theo dõi tồn kho và thống kê doanh thu lên cùng một hệ thống.
- Kỹ thuật: xây dựng ứng dụng web có đăng nhập, phân quyền theo vai trò, băm mật khẩu và truy vấn cơ sở dữ liệu an toàn.

**Phạm vi.** Hệ thống phục vụ một cửa hàng, gồm hai phần dùng chung cơ sở dữ liệu:

- Trang bán hàng cho khách: tìm sách, giỏ hàng, đặt hàng, theo dõi đơn, trợ lý tư vấn sách.
- Trang quản trị cho Admin và nhân viên kho: sách, thể loại, nhập kho, kiểm kê, đơn hàng, báo cáo, tài khoản.

Hệ thống không kết nối cổng thanh toán hay đơn vị vận chuyển thật.

## 2. Thông tin nhóm

| MSSV | Họ và tên | Phần phụ trách trong báo cáo |
| :---: | --- | --- |
| 24521969 | Lê Nguyễn Phương Uyên | Lý do chọn đề tài; yêu cầu chức năng |
| 24521979 | Lê Nguyễn Thanh Vân | Mục tiêu đồ án; yêu cầu phi chức năng |
| 24520519 | Vũ Thị Hiếu | Phạm vi: xác thực và tài khoản, phân quyền, danh mục và sản phẩm sách; đối tượng sử dụng |
| 24520383 | Ngô Vương Duy | Phạm vi: nhập – xuất – kiểm kê, đơn hàng và khách hàng, trợ lý AI; giới hạn hệ thống |

Phân công được ghi theo tài liệu chia việc của nhóm, áp dụng cho nội dung chương 1 và chương 2 của báo cáo.

## 3. Tổng quan chức năng

**Vai trò trong hệ thống**

| Vai trò | `role_id` | Quyền chính |
| --- | :---: | --- |
| Khách chưa đăng nhập | – | Xem, tìm sách; thêm vào giỏ; hỏi trợ lý AI |
| Khách hàng (Customer) | 3 | Đặt hàng, theo dõi và hủy đơn, đánh giá, yêu thích, hồ sơ cá nhân |
| Nhân viên kho (Warehouse) | 2 | Trang quản trị: sách, thể loại, nhập kho, kiểm kê, đơn hàng, báo cáo |
| Quản trị viên (Admin) | 1 | Toàn bộ quyền của nhân viên kho, thêm quản lý tài khoản, xóa đơn hàng, đặt lại dữ liệu demo |

**Trạng thái từng chức năng** (theo mã nguồn và kết quả chạy thử nêu ở [mục 9](#9-hướng-dẫn-kiểm-tra-chức-năng))

| Nhóm | Chức năng | Vai trò | Trạng thái |
| --- | --- | --- | --- |
| Tài khoản | Đăng ký, đăng nhập, đăng xuất, chặn tài khoản bị khóa | Tất cả | Đã hoàn thiện |
| Tài khoản | Sửa hồ sơ, đổi mật khẩu | Đã đăng nhập | Đã hoàn thiện |
| Sách | Tìm theo tên, tác giả, ISBN, NXB; lọc thể loại, NXB, giá; sắp xếp; phân trang | Tất cả | Đã hoàn thiện |
| Sách | Gợi ý khi gõ, xem nhanh | Tất cả | Đã hoàn thiện |
| Sách | Đánh giá 1–5 sao, bình luận | Đã đăng nhập | Đã hoàn thiện |
| Sách | Danh sách yêu thích | Đã đăng nhập | Đã hoàn thiện |
| Mua hàng | Giỏ hàng: thêm không cần tải lại trang, sửa số lượng, xóa | Tất cả | Đã hoàn thiện |
| Mua hàng | Đặt hàng COD, mã giảm giá, tự trừ tồn kho | Đã đăng nhập | Đã hoàn thiện |
| Mua hàng | Chuyển khoản ngân hàng | Đã đăng nhập | Triển khai một phần: khách tự nhập mã giao dịch, hệ thống lưu lại, chưa đối soát với ngân hàng và chưa có mã QR |
| Mua hàng | Lịch sử, theo dõi 4 bước, hủy đơn có hoàn kho, in hóa đơn | Chủ đơn hàng | Đã hoàn thiện |
| Quản trị | Dashboard, cảnh báo tồn kho ≤ 5, nhập nhanh | Admin, Kho | Đã hoàn thiện |
| Quản trị | Thêm, sửa, xóa, ngừng bán sách; tải ảnh bìa | Admin, Kho | Đã hoàn thiện |
| Quản trị | Thể loại, nhà cung cấp | Admin, Kho | Triển khai một phần: thêm và xóa được, chưa có giao diện sửa |
| Quản trị | Phiếu nhập kho, tự cộng tồn kho | Admin, Kho | Đã hoàn thiện, một phiếu nhập được nhiều đầu sách |
| Quản trị | Kiểm kê, lưu lịch sử chênh lệch | Admin, Kho | Đã hoàn thiện |
| Quản trị | Lọc đơn, cập nhật trạng thái đơn | Admin, Kho | Đã hoàn thiện |
| Quản trị | Báo cáo doanh thu, biểu đồ, xuất CSV | Admin, Kho | Triển khai một phần: bảng sách bán chạy còn sai số ([mục 11.1](#111-hạn-chế)) |
| Quản trị | Tạo, khóa, xóa tài khoản; đổi vai trò | Admin | Đã hoàn thiện |
| Trợ lý AI | Gợi ý theo dữ liệu sách trong CSDL, không cần API key | Tất cả | Đã hoàn thiện ở mức cơ bản, một số câu trả lời chưa đúng ([mục 11.1](#111-hạn-chế)) |
| Trợ lý AI | Trả lời bằng Google Gemini | Tất cả | Cần kiểm thử thêm: đã có mã gọi API, chưa chạy thử với API key |
| – | Cổng thanh toán, vận chuyển, email, quên mật khẩu, vai trò nhân viên bán hàng | – | Chưa triển khai |

**Mã giảm giá có sẵn**

| Mã | Ưu đãi | Điều kiện |
| --- | --- | --- |
| `UIT10` | Giảm 10%, tối đa 50.000 đ | Không |
| `FREESHIP` | Giảm 25.000 đ | Đơn từ 150.000 đ |
| `BOOK50K` | Giảm 50.000 đ | Đơn từ 300.000 đ |

## 4. Công nghệ sử dụng

| Thành phần | Công nghệ |
| --- | --- |
| Frontend | HTML5, CSS3, JavaScript thuần (Fetch API) |
| Backend | PHP thuần, hướng đối tượng, không dùng framework |
| Database | MySQL/MariaDB, truy cập qua PDO |
| Thư viện nạp từ CDN | Chart.js 4.4.4, Font Awesome 6.5.2, Google Fonts |
| Dịch vụ ngoài (tùy chọn) | Google Gemini API, gọi bằng cURL |
| Công cụ | XAMPP, phpMyAdmin, Git/GitHub |

Dự án không dùng Composer hay npm nên **không cần cài thêm thư viện**. Cần có Internet để hiển thị biểu tượng, phông chữ và biểu đồ.

**Kiến thức môn học được áp dụng**

- Xử lý form GET/POST, session, chuyển hướng và thông báo sau thao tác.
- PHP hướng đối tượng, tổ chức mã theo Model – View – Controller.
- Prepared statement chống SQL Injection; transaction và khóa dòng (`SELECT ... FOR UPDATE`) khi đặt hàng.
- `password_hash()` / `password_verify()` cho mật khẩu, CSRF token cho form, `htmlspecialchars()` chống XSS.
- Phân quyền theo vai trò, kiểm tra ở phía máy chủ.
- Ajax: JavaScript gọi API trả JSON cho tìm kiếm, xem nhanh, giỏ hàng, yêu thích và trợ lý AI.
- Kiểm tra dung lượng, phần mở rộng và kiểu MIME khi tải ảnh lên.

## 5. Kiến trúc hệ thống

Mọi yêu cầu đi qua `index.php` (Front Controller). File này đọc tham số `action` trên URL rồi gọi controller tương ứng.

```mermaid
flowchart LR
    U["Trình duyệt"] -->|"index.php?action=..."| R["index.php<br/>Front Controller"]
    R --> C["controller/<br/>Kiểm tra quyền, xử lý yêu cầu"]
    C --> M["models/<br/>Truy vấn PDO"]
    M --> D[("MySQL<br/>ql_cuahang_sach")]
    C --> V["views/<br/>Giao diện HTML"]
    V --> U
    C -.->|"nếu có API key"| G["Google Gemini API"]
```

**Cấu trúc thư mục**

```text
web-cua-hang-sach/
├── index.php               # Điểm vào duy nhất, định tuyến theo ?action=
├── Dữ liệu SQL.sql         # Tạo CSDL, 12 bảng và dữ liệu mẫu
├── .env                    # Cấu hình kết nối CSDL và Gemini
├── .env.example            # Mẫu cấu hình
├── config/
│   ├── db_connect.php      # Kết nối CSDL bằng PDO
│   ├── env.php             # Đọc file .env
│   └── helpers.php         # CSRF, phân quyền, định dạng, thông báo
├── controller/             # Auth, Product, Cart, Profile, Book, Import, Admin, AI
├── models/                 # User, Book, Order, Import
├── views/
│   ├── layouts/            # Header, footer, khung chat AI
│   ├── client/             # Trang dành cho khách hàng
│   └── admin/              # Trang quản trị
└── assets/
    ├── css/style.css
    ├── js/main.js          # Giỏ hàng, chat AI, tìm kiếm, banner, form
    └── images/             # Logo, banner, ảnh bìa sách
```

`views/payment.php` và `views/client/checkout.php` là giao diện cũ, không còn được gọi. Trang thanh toán đang dùng là `views/client/payment.php`.

**Vòng đời đơn hàng**

```mermaid
stateDiagram-v2
    [*] --> Pending: Đặt hàng COD
    [*] --> Processing: Chuyển khoản
    Pending --> Processing: Xác nhận
    Processing --> Shipping: Giao hàng
    Shipping --> Completed: Hoàn thành
    Pending --> Cancelled: Hủy, hoàn kho
    Processing --> Cancelled: Hủy, hoàn kho
    Completed --> [*]
    Cancelled --> [*]
```

Sơ đồ thể hiện quy trình thông thường. Khách chỉ hủy được đơn ở trạng thái *Chờ xác nhận* hoặc *Đang đóng gói*. Admin và nhân viên kho có thể chọn trạng thái bất kỳ, trừ việc mở lại đơn đã hủy.

## 6. Cơ sở dữ liệu

- **Tên CSDL:** `ql_cuahang_sach` (mã hóa `utf8mb4`)
- **File cần import:** `Dữ liệu SQL.sql`. Trên GitHub, file nằm ở thư mục gốc của dự án; trong bộ bài nộp, file nằm ở thư mục `database`

| Bảng | Nội dung |
| --- | --- |
| `roles` | 3 vai trò |
| `users` | Tài khoản, vai trò, trạng thái khóa |
| `categories` | Thể loại sách |
| `books` | Sách, giá, tồn kho, ảnh bìa, trạng thái kinh doanh |
| `orders`, `order_details` | Đơn hàng và chi tiết đơn |
| `suppliers` | Nhà cung cấp |
| `import_receipts`, `import_details` | Phiếu nhập kho và chi tiết phiếu |
| `reviews` | Đánh giá sách |
| `wishlists` | Sách yêu thích |
| `stock_audits` | Lịch sử kiểm kê |

```mermaid
erDiagram
    roles ||--o{ users : "phân quyền"
    users ||--o{ orders : "đặt"
    users ||--o{ reviews : "viết"
    users ||--o{ wishlists : "lưu"
    users ||--o{ import_receipts : "lập"
    users ||--o{ stock_audits : "kiểm kê"
    categories |o--o{ books : "phân loại"
    books ||--o{ order_details : "được bán"
    books ||--o{ import_details : "được nhập"
    books ||--o{ reviews : "được đánh giá"
    books ||--o{ wishlists : "được lưu"
    books ||--o{ stock_audits : "được kiểm kê"
    orders ||--|{ order_details : "gồm"
    suppliers ||--o{ import_receipts : "cung cấp"
    import_receipts ||--|{ import_details : "gồm"
```

**Dữ liệu mẫu:** 10 tài khoản, 6 thể loại, 50 đầu sách, 18 đơn hàng, 3 nhà cung cấp, 3 phiếu nhập, 20 đánh giá, 7 mục yêu thích và 2 lần kiểm kê. Ngày tháng được tính lùi từ lúc import nên báo cáo luôn có số liệu gần đây.

> **Cảnh báo:** file SQL xóa 12 bảng cùng tên rồi tạo lại. Import lần nữa sẽ đưa dữ liệu về ban đầu và mất các thay đổi đã thực hiện.

Cách import ở [bước 4](#bước-4-tạo-và-import-cơ-sở-dữ-liệu), cấu hình kết nối ở [bước 5](#bước-5-cấu-hình-kết-nối-chỉ-khi-cần).

## 7. Hướng dẫn cài đặt và chạy website

Hướng dẫn dành cho Windows và XAMPP. Nếu XAMPP nằm ở ổ khác, thay `C:\xampp` bằng đường dẫn thực tế, ví dụ `D:\xampp`.

### Bước 1. Chuẩn bị phần mềm

| Phần mềm | Yêu cầu |
| --- | --- |
| [XAMPP](https://www.apachefriends.org/download.html) | Bản có PHP 8.x (mã nguồn cần tối thiểu PHP 7.4) |
| Trình duyệt | Chrome, Edge hoặc Firefox bản mới |
| Git | Không bắt buộc |

### Bước 2. Lấy mã nguồn và đặt đúng thư mục

**Cách 1 – Tải ZIP:**

1. Mở <https://github.com/UIT24521969/web-cua-hang-sach>, chọn **Code → Download ZIP**.
2. Giải nén, đổi tên thư mục `web-cua-hang-sach-main` thành `web-cua-hang-sach`.
3. Chép thư mục vào `C:\xampp\htdocs\`.

**Cách 2 – Dùng Git:**

```bash
cd C:\xampp\htdocs
git clone https://github.com/UIT24521969/web-cua-hang-sach.git
```

Kiểm tra: file `C:\xampp\htdocs\web-cua-hang-sach\index.php` phải tồn tại. Nếu thấy `web-cua-hang-sach\web-cua-hang-sach\index.php` thì thư mục đang bị lồng, cần đưa ra ngoài một cấp.

### Bước 3. Khởi động web server

Mở **XAMPP Control Panel**, bấm **Start** ở dòng **Apache** và **MySQL**. Cả hai phải chuyển sang nền xanh.

### Bước 4. Tạo và import cơ sở dữ liệu

1. Mở <http://localhost/phpmyadmin>.
2. Ở trang chủ phpMyAdmin, chọn thẻ **Import** (Nhập). Không cần tạo CSDL trước vì file SQL tự tạo.
3. Bấm **Choose File**, chọn `Dữ liệu SQL.sql` (vị trí ở [mục 6](#6-cơ-sở-dữ-liệu)).
4. Giữ bảng mã `utf-8`, kéo xuống cuối trang và bấm **Import** (hoặc **Go**).
5. Kiểm tra: cột bên trái có CSDL `ql_cuahang_sach` với 12 bảng, bảng `books` có 50 dòng.

### Bước 5. Cấu hình kết nối (chỉ khi cần)

Repository đã có sẵn file `.env` cho XAMPP mặc định (`root`, không mật khẩu, cổng 3306), nên thường **bỏ qua bước này**.

Nếu MySQL có mật khẩu, đổi cổng hoặc muốn dùng Gemini, sửa file `.env` ở thư mục gốc dự án, cùng cấp với `index.php`. Nếu không thấy file này, chép `.env.example` thành `.env`.

```ini
DB_HOST=localhost
DB_NAME=ql_cuahang_sach
DB_USER=root
DB_PASS=
GEMINI_API_KEY=
```

- **MySQL chạy cổng khác**, ví dụ 3307: đặt `DB_HOST="127.0.0.1;port=3307"`.
- **`GEMINI_API_KEY`** không bắt buộc. Để trống thì trợ lý dùng bộ gợi ý nội bộ. Không đưa key thật lên GitHub.

### Bước 6. Mở website

| Trang | Địa chỉ |
| --- | --- |
| Trang chủ | <http://localhost/web-cua-hang-sach/> |
| Đăng nhập | <http://localhost/web-cua-hang-sach/index.php?action=login> |
| Quản trị (cần đăng nhập Admin hoặc Kho) | <http://localhost/web-cua-hang-sach/index.php?action=admin> |

Nếu đặt tên thư mục khác, thay `web-cua-hang-sach` trong địa chỉ bằng tên đó.

### Lỗi thường gặp

| Hiện tượng | Cách xử lý |
| --- | --- |
| Trang "Không thể kết nối Cơ sở dữ liệu MySQL" | Kiểm tra MySQL đã Start và đã import file SQL. Vị trí file SQL xem ở [mục 6](#6-cơ-sở-dữ-liệu) |
| `Unknown database 'ql_cuahang_sach'` | Chưa import, làm lại bước 4 |
| `Access denied for user 'root'` | MySQL có mật khẩu, khai báo `DB_PASS` trong `.env` |
| Apache không Start được | Cổng 80 đang bị chiếm. Đổi `Listen 80` thành `Listen 8080` trong `httpd.conf`, rồi mở `http://localhost:8080/web-cua-hang-sach/` |
| `404 Not Found` | Sai tên thư mục hoặc thư mục bị lồng, xem lại bước 2 |
| Tiếng Việt bị lỗi phông sau khi import | Import lại bằng phpMyAdmin với bảng mã `utf-8`. Nếu dùng dòng lệnh, thêm `--default-character-set=utf8mb4` |
| Không thấy biểu tượng hoặc biểu đồ | Kiểm tra kết nối Internet, vì các thư viện này nạp từ CDN |
| Giao diện cũ hoặc nút bấm không phản hồi | Nhấn `Ctrl + F5` để tải lại toàn bộ trang |
| Một số sách hiện ảnh bìa mặc định | Repository thiếu 14 file ảnh ([mục 11.1](#111-hạn-chế)), không ảnh hưởng chức năng |

## 8. Tài khoản trải nghiệm

Các tài khoản sau có sẵn trong dữ liệu mẫu và cũng được ghi trên trang đăng nhập.

| Vai trò | Email | Mật khẩu |
| --- | --- | :---: |
| Admin | `admin@smartbookstore.vn` | `123456` |
| Nhân viên kho | `warehouse@smartbookstore.vn` | `123456` |
| Khách hàng | `user@smartbookstore.vn` | `123456` |
| Khách hàng bị khóa (để thử chặn đăng nhập) | `ducthinh.hoang@gmail.com` | `123456` |

Trên trang đăng nhập, bấm vào một tài khoản demo để tự điền email và mật khẩu.

## 9. Hướng dẫn kiểm tra chức năng

Nên làm theo thứ tự dưới đây trên dữ liệu vừa import để kết quả khớp với cột cuối.

| STT | Chức năng | Vai trò | Các bước thao tác | Kết quả mong đợi |
| :---: | --- | --- | --- | --- |
| 1 | Tìm và lọc sách | Khách | Gõ `nha` vào ô tìm kiếm để xem gợi ý; tìm `PHP`; sau đó chọn thể loại và sắp xếp theo giá | Hiện danh sách gợi ý; tìm `PHP` ra "Lập Trình Web Với PHP & MySQL"; danh sách đổi theo bộ lọc |
| 2 | Xem nhanh | Khách | Ở thẻ sách trên trang chủ, bấm biểu tượng con mắt | Cửa sổ hiện thông tin sách, giá và tồn kho |
| 3 | Trợ lý AI | Khách | Bấm nút tròn ở góc phải dưới → chọn gợi ý **Lập trình** | Trợ lý trả về các sách lập trình giá dưới 200.000 đ |
| 4 | Chặn truy cập | Khách | Mở `index.php?action=admin` khi chưa đăng nhập | Chuyển về trang đăng nhập |
| 5 | Đăng ký | Khách | **Đăng ký** → nhập họ tên, email mới, mật khẩu từ 6 ký tự | Báo thành công, chuyển sang trang đăng nhập |
| 6 | Tài khoản bị khóa | Khách | Đăng nhập bằng `ducthinh.hoang@gmail.com` | Báo tài khoản đã bị tạm khóa |
| 7 | Thêm vào giỏ | Khách hàng | Đăng nhập `user@smartbookstore.vn` → mở trang chi tiết "Nhà Giả Kim" (`index.php?action=detail&id=1`) → nhập số lượng 2 → **Thêm vào giỏ hàng** | Giỏ có 2 cuốn, tổng 158.000 đ |
| 8 | Đặt hàng COD, mã giảm giá | Khách hàng | **Tiến hành thanh toán** → giữ COD → nhập mã `UIT10` → **Xác nhận đặt hàng** | Đơn #DH19, tổng 142.200 đ, trạng thái *Chờ xác nhận*; tồn kho "Nhà Giả Kim" từ 45 còn 43 |
| 9 | Theo dõi, in hóa đơn | Khách hàng | Ở trang đặt hàng thành công, chọn **Theo dõi hành trình**, rồi **In hóa đơn** | Hiện tiến trình 4 bước và hóa đơn |
| 10 | Bảo vệ đơn của người khác | Khách hàng | Tra cứu mã `DH2` | Báo không có quyền xem |
| 11 | Hủy đơn | Khách hàng | **Đơn hàng** → hủy đơn #DH19 | Trạng thái *Đã hủy*, tồn kho trở lại 45 |
| 12 | Yêu thích | Khách hàng | Bấm biểu tượng trái tim ở một cuốn sách, rồi mở trang yêu thích | Số trên thanh menu tăng, sách có trong danh sách |
| 13 | Thanh toán chuyển khoản | Khách hàng | Thêm một cuốn vào giỏ → thanh toán → chọn **Chuyển khoản ngân hàng** → nhập mã giao dịch bất kỳ → xác nhận | Đơn ở trạng thái *Đang đóng gói*, có lưu mã giao dịch |
| 14 | Đánh giá sách | Khách hàng | Mở trang chi tiết một cuốn → chọn 4 sao → nhập nhận xét → **Gửi đánh giá** | Đánh giá 4 sao mới xuất hiện |
| 15 | Hồ sơ | Khách hàng | Bấm tên người dùng → sửa số điện thoại → lưu | Báo cập nhật thành công |
| 16 | Phân quyền nhân viên kho | Kho | Đăng xuất, đăng nhập `warehouse@smartbookstore.vn`; mở `index.php?action=admin-users` | Có 5 mục quản trị; trang tài khoản bị từ chối |
| 17 | Nhập kho | Kho | **Nhập kho, Kiểm kê & NCC** → chọn nhà cung cấp → chọn sách, số lượng → **+ Thêm dòng sách** để nhập thêm đầu sách → **Lưu phiếu & Cộng kho** | Tạo phiếu #PN4, tồn kho từng sách tăng đúng số lượng nhập |
| 18 | Kiểm kê | Kho | Cùng trang, chọn sách, nhập số lượng thực tế và ghi chú → lưu | Tồn kho theo số thực tế, lịch sử ghi chênh lệch |
| 19 | Dashboard | Admin | Đăng nhập `admin@smartbookstore.vn` | Hiện doanh thu, đơn hàng, tồn kho và cảnh báo sách sắp hết |
| 20 | Quản lý sách | Admin | **Quản lý Sách & Thể loại** → thêm sách kèm ảnh → **Sửa** → ngừng bán → **Xóa** | Mỗi thao tác có thông báo. Sách đã có giao dịch, ví dụ #1, không xóa được |
| 21 | Xử lý đơn hàng | Admin | **Quản lý Đơn hàng** → đổi một đơn *Chờ xác nhận* sang *Đang giao hàng* → **Lưu** | Trạng thái được cập nhật; đơn đã hủy không mở lại được |
| 22 | Báo cáo | Admin | **Báo cáo & Biểu đồ** → lọc theo ngày → xuất CSV | Hiện 3 biểu đồ; file CSV mở được bằng Excel |
| 23 | Quản lý tài khoản | Admin | **Tài khoản & Phân quyền** → tạo tài khoản → đổi vai trò → khóa → xóa | Mỗi thao tác có thông báo |

Nút **Reset dữ liệu demo** ở Dashboard (chỉ Admin) xóa toàn bộ đơn hàng và đặt tồn kho mọi sách về 20. Để lấy lại đơn hàng mẫu, cần import lại file SQL.

**Môi trường đã chạy thử.** Nhóm chức năng trên được chạy thử ngày 23/12/2026 với commit 6002756, dùng PHP 8.3 và MariaDB 10.11 trên Linux, trình duyệt Chromium. Chưa thử: Windows/XAMPP, mở file CSV bằng Excel và Gemini với API key thật.

## 10. Hình ảnh minh họa

Repository chưa có ảnh chụp màn hình website. Dưới đây là một số hình ảnh được website sử dụng.

| Ảnh nền trang đăng nhập | Bìa "Nhà Giả Kim" | Bìa "Clean Code" |
| :---: | :---: | :---: |
| <img src="assets/images/hero_bookstore.jpg" alt="Ảnh nền trang đăng nhập" height="180"> | <img src="assets/images/nhagiakim.jpg" alt="Bìa sách Nhà Giả Kim" height="180"> | <img src="assets/images/cleancode.jpg" alt="Bìa sách Clean Code" height="180"> |

## 11. Hạn chế và hướng phát triển

### 11.1. Hạn chế

- **Sách bán chạy:** bảng ở Dashboard và Báo cáo vẫn cộng cả đơn đã hủy và không đổi theo bộ lọc ngày. Các số liệu doanh thu khác không bị ảnh hưởng.
- **Trợ lý AI:** khi không dùng Gemini, trợ lý so khớp theo từ khóa. Ví dụ, "Gợi ý sách dưới 100k" có thể trả về sách giá cao hơn.
- **Ảnh bìa:** repository thiếu 14 file ảnh, gồm sách #8, 14, 15, 23, 25, 26, 27, 28, 37, 38, 45, 48, 49 và 50. Website tự thay bằng ảnh mặc định.
- **Thanh toán:** chuyển khoản chỉ lưu mã giao dịch do khách nhập, chưa có mã QR và chưa đối soát với ngân hàng.
- **Tồn kho:** nhập nhanh ở Dashboard và sửa số lượng trong form sách không tạo phiếu nhập hay lịch sử kiểm kê.
- **Phí giao hàng:** website có dòng quảng bá miễn phí giao hàng nhưng chưa tính phí giao hàng.
- Chưa có quên mật khẩu, xác thực email và sửa thể loại, nhà cung cấp trên giao diện.

### 11.2. Hướng phát triển

- Sửa thống kê sách bán chạy, cải thiện bộ gợi ý nội bộ và kiểm thử trợ lý AI với Gemini.
- Thêm vai trò nhân viên bán hàng và tách quyền chi tiết hơn.
- Tách tác giả, nhà xuất bản thành danh mục riêng; bổ sung phiếu xuất kho.
- Tích hợp cổng thanh toán, đơn vị vận chuyển và email thông báo.

## 12. Liên kết dự án

- **Mã nguồn:** <https://github.com/UIT24521969/web-cua-hang-sach>
- **Chạy website:** trên localhost theo [mục 7](#7-hướng-dẫn-cài-đặt-và-chạy-website)
