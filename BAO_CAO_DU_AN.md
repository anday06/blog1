# BÁO CÁO ĐỒ ÁN
# ỨNG DỤNG BLOG PHP - ASM1

---

## THÔNG TIN CHUNG

- **Tên dự án:** Ứng dụng Blog PHP
- **Ngôn ngữ lập trình:** PHP 7.4+
- **Cơ sở dữ liệu:** MySQL 5.7+
- **Framework CSS:** Bootstrap 5.3
- **Môi trường phát triển:** Laragon (Apache, MySQL, PHP)

---

## CHƯƠNG 1: GIỚI THIỆU

### 1.1. Mục tiêu dự án

Dự án ASM1 được xây dựng nhằm mục đích tạo ra một ứng dụng blog hoàn chỉnh sử dụng PHP thuần (không framework). Ứng dụng cho phép người dùng đăng ký tài khoản, đăng bài viết, bình luận và tương tác với cộng đồng.

### 1.2. Phạm vi dự án

- Hệ thống quản lý người dùng với phân quyền (User/Admin)
- Hệ thống quản lý bài viết với đầy đủ CRUD operations
- Hệ thống bình luận phân cấp (nested comments)
- Trang quản trị (Admin Panel) với dashboard thống kê
- Tìm kiếm bài viết theo tiêu đề và tags

### 1.3. Đối tượng sử dụng

| Đối tượng | Quyền hạn |
|-----------|-----------|
| **Guest (Khách)** | Xem bài viết, xem bình luận, đăng ký tài khoản |
| **User (Người dùng)** | Đăng nhập, viết bài, chỉnh sửa/xóa bài của mình, bình luận |
| **Admin (Quản trị viên)** | Toàn quyền quản lý bài viết, người dùng, bình luận, danh mục |

---

## CHƯƠNG 2: PHÂN TÍCH VÀ THIẾT KẾ

### 2.1. Cấu trúc thư mục dự án

```
ASM1/
├── admin/                      # Module quản trị
│   ├── index.php              # Dashboard thống kê
│   ├── posts.php              # Quản lý bài viết
│   ├── users.php              # Quản lý người dùng
│   ├── comments.php           # Quản lý bình luận
│   └── categories.php         # Quản lý danh mục
├── config/                     # Cấu hình hệ thống
│   ├── config.php             # Kết nối database & cấu hình chung
│   └── functions.php          # Các hàm tiện ích
├── database/
│   └── blog_db.sql            # Script tạo database
├── includes/                   # Template dùng chung
│   ├── header.php             # Header template
│   └── footer.php             # Footer template
├── index.php                   # Trang chủ
├── login.php                   # Đăng nhập
├── logout.php                  # Đăng xuất
├── register.php                # Đăng ký
├── forgot-password.php         # Quên mật khẩu
├── profile.php                 # Hồ sơ cá nhân
├── post.php                    # Chi tiết bài viết
├── post-create.php             # Tạo bài viết mới
├── post-edit.php               # Chỉnh sửa bài viết
├── post-delete.php             # Xóa bài viết
├── my-posts.php                # Bài viết của tôi
├── comment-add.php             # Thêm bình luận
├── comment-delete.php          # Xóa bình luận
├── category.php                # Bài viết theo danh mục
└── search.php                  # Tìm kiếm
```

### 2.2. Thiết kế cơ sở dữ liệu

#### 2.2.1. Sơ đồ quan hệ thực thể (ERD)

Hệ thống sử dụng 4 bảng chính với các mối quan hệ sau:

```
┌─────────────┐       ┌─────────────┐       ┌─────────────┐
│   USERS     │       │    POSTS    │       │ CATEGORIES  │
├─────────────┤       ├─────────────┤       ├─────────────┤
│ id (PK)     │──┐    │ id (PK)     │   ┌──│ id (PK)     │
│ username    │  │    │ title       │   │  │ name        │
│ password    │  │    │ slug        │   │  │ slug        │
│ email       │  └───>│ user_id(FK) │   │  │ created_at  │
│ fullname    │       │ category_id │<──┘  └─────────────┘
│ role        │       │ content     │
│ created_at  │       │ tags        │       ┌─────────────┐
└─────────────┘       │ views       │       │  COMMENTS   │
                      │ status      │       ├─────────────┤
                      │ created_at  │<──────│ post_id(FK) │
                      └─────────────┘       │ user_id(FK) │
                                            │ parent_id   │
                                            │ content     │
                                            │ level       │
                                            └─────────────┘
```

#### 2.2.2. Mô tả chi tiết các bảng

**Bảng USERS (Người dùng)**
| Trường | Kiểu dữ liệu | Mô tả |
|--------|--------------|-------|
| id | INT (PK, AI) | Mã người dùng |
| username | VARCHAR(50) | Tên đăng nhập (unique) |
| password | VARCHAR(255) | Mật khẩu đã mã hóa |
| email | VARCHAR(100) | Email (unique) |
| fullname | VARCHAR(100) | Họ tên đầy đủ |
| role | ENUM('user','admin') | Vai trò người dùng |
| created_at | TIMESTAMP | Ngày tạo tài khoản |

**Bảng POSTS (Bài viết)**
| Trường | Kiểu dữ liệu | Mô tả |
|--------|--------------|-------|
| id | INT (PK, AI) | Mã bài viết |
| title | VARCHAR(255) | Tiêu đề bài viết |
| slug | VARCHAR(255) | Đường dẫn thân thiện (unique) |
| content | TEXT | Nội dung HTML |
| excerpt | TEXT | Tóm tắt ngắn |
| user_id | INT (FK) | Mã tác giả |
| category_id | INT (FK) | Mã danh mục |
| tags | VARCHAR(255) | Thẻ tags, phân cách bằng dấu phẩy |
| views | INT | Lượt xem |
| status | ENUM('draft','published') | Trạng thái bài viết |
| created_at | TIMESTAMP | Ngày tạo |
| updated_at | TIMESTAMP | Ngày cập nhật |

**Bảng CATEGORIES (Danh mục)**
| Trường | Kiểu dữ liệu | Mô tả |
|--------|--------------|-------|
| id | INT (PK, AI) | Mã danh mục |
| name | VARCHAR(100) | Tên danh mục |
| slug | VARCHAR(100) | Đường dẫn thân thiện |
| created_at | TIMESTAMP | Ngày tạo |

**Bảng COMMENTS (Bình luận)**
| Trường | Kiểu dữ liệu | Mô tả |
|--------|--------------|-------|
| id | INT (PK, AI) | Mã bình luận |
| post_id | INT (FK) | Mã bài viết |
| parent_id | INT | Mã bình luận cha (0 = gốc) |
| name | VARCHAR(100) | Tên người bình luận (guest) |
| email | VARCHAR(100) | Email (guest) |
| content | TEXT | Nội dung bình luận |
| user_id | INT (FK) | Mã user (NULL nếu là guest) |
| level | INT | Cấp độ lồng (0, 1, 2) |
| created_at | TIMESTAMP | Ngày tạo |

---

## CHƯƠNG 3: CÁC CHỨC NĂNG CHÍNH

### 3.1. Quản lý người dùng

#### 3.1.1. Đăng ký tài khoản
- Validate dữ liệu đầu vào (username, email, password)
- Kiểm tra trùng lặp username và email
- Mã hóa mật khẩu sử dụng `password_hash()` với thuật toán BCRYPT
- Tự động đăng nhập sau khi đăng ký thành công

#### 3.1.2. Đăng nhập
- Cho phép đăng nhập bằng username hoặc email
- Xác thực mật khẩu với `password_verify()`
- Lưu thông tin session: user_id, username, email, fullname, role
- Hỗ trợ redirect về trang trước đó sau khi đăng nhập

#### 3.1.3. Quản lý hồ sơ
- Cập nhật thông tin cá nhân (fullname, email)
- Thay đổi mật khẩu (yêu cầu nhập mật khẩu cũ)

### 3.2. Quản lý bài viết

#### 3.2.1. Tạo bài viết mới
- Tiêu đề, nội dung (hỗ trợ HTML), danh mục, tags
- Tự động tạo slug từ tiêu đề (hỗ trợ tiếng Việt không dấu)
- Tự động tạo excerpt từ nội dung
- Lọc HTML nguy hiểm, chỉ cho phép các thẻ an toàn

#### 3.2.2. Chỉnh sửa bài viết
- Chỉ tác giả hoặc admin mới được chỉnh sửa
- Cập nhật tự động updated_at

#### 3.2.3. Xóa bài viết
- Xác nhận trước khi xóa
- Cascade delete các comments liên quan

#### 3.2.4. Hiển thị bài viết
- Phân trang (5 bài/trang mặc định)
- Tăng lượt xem tự động khi xem chi tiết
- Hiển thị thông tin tác giả, danh mục, số comments

### 3.3. Hệ thống bình luận

#### 3.3.1. Đặc điểm
- Hỗ trợ bình luận phân cấp (nested comments) tối đa 3 cấp
- Guest có thể bình luận (nhập tên, email)
- User đã đăng nhập tự động điền thông tin
- Hiển thị theo cấu trúc cây

#### 3.3.2. Phân quyền xóa comment
- Admin: xóa tất cả comments
- Tác giả bài viết: xóa comments trong bài của mình
- Người bình luận: xóa comment của chính mình

### 3.4. Trang quản trị (Admin Panel)

#### 3.4.1. Dashboard
- Thống kê tổng quan: số bài viết, người dùng, bình luận, lượt xem
- Danh sách 5 bài viết mới nhất
- Danh sách 5 bình luận mới nhất
- Danh sách 5 người dùng mới nhất

#### 3.4.2. Quản lý bài viết
- Xem danh sách tất cả bài viết
- Chỉnh sửa, xóa bài viết

#### 3.4.3. Quản lý người dùng
- Xem danh sách users
- Thay đổi role (user <-> admin)
- Xóa user (không thể xóa chính mình)

#### 3.4.4. Quản lý danh mục
- Thêm, sửa, xóa danh mục
- Hiển thị số bài viết trong mỗi danh mục

---

## CHƯƠNG 4: BẢO MẬT

### 4.1. Các biện pháp bảo mật đã triển khai

| Lỗ hổng | Biện pháp phòng chống |
|---------|----------------------|
| **SQL Injection** | Sử dụng PDO Prepared Statements với tham số hóa truy vấn |
| **XSS (Cross-Site Scripting)** | Escape output với `htmlspecialchars()`, lọc HTML input |
| **CSRF (Cross-Site Request Forgery)** | Token CSRF cho tất cả form POST |
| **Password Attack** | Mã hóa bcrypt với `password_hash()`, salt tự động |
| **Session Hijacking** | Session regeneration, secure session handling |

### 4.2. Ví dụ code bảo mật

**Chống SQL Injection:**
```php
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
```

**Chống XSS:**
```php
function e($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
echo e($userInput);
```

**CSRF Protection:**
```php
// Tạo token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Validate token
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    die('Invalid CSRF token');
}
```

---

## CHƯƠNG 5: CÔNG NGHỆ SỬ DỤNG

### 5.1. Back-end

| Công nghệ | Mục đích |
|-----------|----------|
| **PHP 7.4+** | Ngôn ngữ lập trình chính |
| **PDO (PHP Data Objects)** | Kết nối và tương tác database |
| **MySQL 5.7+** | Hệ quản trị cơ sở dữ liệu |
| **Session** | Quản lý phiên đăng nhập |

### 5.2. Front-end

| Công nghệ | Mục đích |
|-----------|----------|
| **Bootstrap 5.3** | Framework CSS responsive |
| **Bootstrap Icons** | Icon library |
| **HTML5** | Cấu trúc trang |
| **CSS3** | Tùy chỉnh giao diện |

### 5.3. Môi trường phát triển

| Công cụ | Phiên bản |
|---------|-----------|
| **Laragon** | Môi trường phát triển local |
| **Apache** | Web server |
| **VS Code** | Code editor |

---

## CHƯƠNG 6: HƯỚNG DẪN CÀI ĐẶT

### 6.1. Yêu cầu hệ thống
- PHP 7.4 trở lên
- MySQL 5.7 trở lên
- Apache hoặc Nginx web server
- XAMPP, WAMP, Laragon hoặc môi trường tương tự

### 6.2. Các bước cài đặt

**Bước 1:** Clone hoặc tải source code vào thư mục web (htdocs, www)

**Bước 2:** Tạo database
```sql
CREATE DATABASE blog_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

**Bước 3:** Import file SQL
```
Import file: database/blog_db.sql
```

**Bước 4:** Cấu hình kết nối database
```php
// File: config/config.php
define('DB_HOST', 'localhost');
define('DB_NAME', 'blog_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

**Bước 5:** Truy cập ứng dụng
```
http://localhost/ASM1
```

### 6.3. Tài khoản mặc định

| Loại | Username | Password | Role |
|------|----------|----------|------|
| Admin | admin | 123456 | admin |
| User | user1 | 123456 | user |
| User | user2 | 123456 | user |

---

## CHƯƠNG 7: KẾT LUẬN

### 7.1. Kết quả đạt được

Dự án đã hoàn thành các mục tiêu đề ra:
- ✅ Xây dựng ứng dụng blog hoàn chỉnh với PHP thuần
- ✅ Triển khai đầy đủ chức năng CRUD cho bài viết
- ✅ Hệ thống bình luận phân cấp hoạt động tốt
- ✅ Phân quyền người dùng rõ ràng (Guest/User/Admin)
- ✅ Trang quản trị với dashboard thống kê
- ✅ Áp dụng các biện pháp bảo mật cơ bản

### 7.2. Hạn chế

- Chưa có chức năng upload hình ảnh
- Chưa tích hợp WYSIWYG editor
- Chưa có chức năng thông báo real-time
- Chưa có API cho mobile app

### 7.3. Hướng phát triển

- Tích hợp CKEditor hoặc TinyMCE cho soạn thảo nội dung
- Thêm chức năng upload và quản lý media
- Xây dựng RESTful API
- Tích hợp OAuth (Google, Facebook login)
- Thêm hệ thống cache để tối ưu hiệu năng
- Responsive hoàn chỉnh cho mobile

---

## PHỤ LỤC: DANH SÁCH CÁC HÀM TIỆN ÍCH

| Hàm | Mô tả |
|-----|-------|
| `createSlug($string)` | Tạo URL slug từ tiêu đề (hỗ trợ tiếng Việt) |
| `sanitizeInput($data)` | Lọc và làm sạch input |
| `e($data)` | Escape output chống XSS |
| `sanitizeContent($content)` | Lọc HTML nguy hiểm |
| `createExcerpt($content, $length)` | Tạo tóm tắt từ nội dung |
| `isLoggedIn()` | Kiểm tra đăng nhập |
| `isAdmin()` | Kiểm tra quyền admin |
| `getCurrentUser()` | Lấy thông tin user hiện tại |
| `redirect($url, $message, $type)` | Chuyển hướng với thông báo |
| `displayFlashMessage()` | Hiển thị thông báo flash |
| `createPagination(...)` | Tạo phân trang HTML |
| `formatDate($date)` | Format ngày tiếng Việt |
| `validateCSRF()` | Kiểm tra CSRF token |
| `generateCSRF()` | Tạo CSRF token |
| `csrfField()` | Hiển thị input hidden CSRF |
| `getCategories($pdo)` | Lấy danh sách danh mục |
| `countComments($pdo, $postId)` | Đếm số bình luận |

---

**Ngày hoàn thành báo cáo:** 02/02/2026

---
