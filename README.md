# Blog PHP - Ứng dụng Blog đơn giản

Một ứng dụng blog đầy đủ chức năng được xây dựng bằng PHP thuần, sử dụng PDO và MySQL.

## 📋 Tính năng

### Người dùng

- ✅ Đăng ký tài khoản (username, email, password, fullname)
- ✅ Đăng nhập / Đăng xuất (sử dụng session)
- ✅ Quên mật khẩu (hiển thị thông báo liên hệ admin)
- ✅ Cập nhật hồ sơ cá nhân
- ✅ Đổi mật khẩu

### Bài viết

- ✅ Trang chủ hiển thị danh sách bài viết mới nhất với phân trang
- ✅ Chi tiết bài viết với tăng lượt xem tự động
- ✅ Viết bài mới (tiêu đề, nội dung HTML, danh mục, tags)
- ✅ Chỉnh sửa / Xóa bài viết (chỉ tác giả hoặc admin)
- ✅ Tìm kiếm bài viết theo tiêu đề hoặc tags
- ✅ Xem bài viết theo danh mục
- ✅ Tự động tạo slug từ tiêu đề

### Bình luận

- ✅ Bình luận phân cấp (reply tối đa 3 cấp: 0, 1, 2)
- ✅ Guest có thể bình luận (nhập tên, email)
- ✅ User đã đăng nhập tự động điền thông tin
- ✅ Admin và tác giả bài viết có thể xóa bình luận
- ✅ Hiển thị theo cấu trúc cây

### Phân quyền

- 🔓 **Guest**: Xem bài viết và bình luận
- 👤 **User**: Viết bài, chỉnh sửa/xóa bài của mình, bình luận
- 👑 **Admin**: Quản lý tất cả bài viết, bình luận, người dùng

### Admin Panel

- ✅ Dashboard thống kê (bài viết, người dùng, bình luận, lượt xem)
- ✅ Quản lý bài viết
- ✅ Quản lý người dùng (thay đổi role, xóa user)
- ✅ Quản lý bình luận (xóa spam)
- ✅ Quản lý danh mục

### Bảo mật

- ✅ Mã hóa mật khẩu với `password_hash()` và `password_verify()`
- ✅ Validate dữ liệu đầu vào server-side
- ✅ Chống XSS với `htmlspecialchars()`
- ✅ CSRF Token protection
- ✅ Lọc thẻ HTML nguy hiểm trong nội dung bài viết

## 🛠️ Yêu cầu hệ thống

- PHP 7.4 trở lên
- MySQL 5.7 trở lên
- Apache/Nginx web server
- XAMPP, WAMP, LAMP hoặc môi trường tương tự

## 📁 Cấu trúc thư mục

```
ASM1/
├── admin/                  # Trang quản trị
│   ├── index.php          # Dashboard
│   ├── posts.php          # Quản lý bài viết
│   ├── users.php          # Quản lý người dùng
│   ├── comments.php       # Quản lý bình luận
│   └── categories.php     # Quản lý danh mục
├── config/
│   ├── config.php         # Cấu hình database
│   └── functions.php      # Các hàm tiện ích
├── database/
│   └── blog_db.sql        # File SQL tạo database
├── includes/
│   ├── header.php         # Header template
│   └── footer.php         # Footer template
├── index.php              # Trang chủ
├── login.php              # Đăng nhập
├── logout.php             # Đăng xuất
├── register.php           # Đăng ký
├── forgot-password.php    # Quên mật khẩu
├── profile.php            # Hồ sơ cá nhân
├── post.php               # Chi tiết bài viết
├── post-create.php        # Tạo bài viết
├── post-edit.php          # Sửa bài viết
├── post-delete.php        # Xóa bài viết
├── my-posts.php           # Bài viết của tôi
├── comment-add.php        # Thêm bình luận
├── comment-delete.php     # Xóa bình luận
├── category.php           # Bài viết theo danh mục
├── search.php             # Tìm kiếm
└── README.md              # File hướng dẫn
```

## 🚀 Hướng dẫn cài đặt

### Bước 1: Clone hoặc tải source code

Đặt thư mục `ASM1` vào thư mục web server của bạn (ví dụ: `htdocs` cho XAMPP).

### Bước 2: Tạo Database

1. Mở phpMyAdmin hoặc MySQL client
2. Tạo database mới tên `blog_db`
3. Import file `database/blog_db.sql` vào database

```sql
-- Hoặc chạy lệnh sau trong terminal:
mysql -u root -p blog_db < database/blog_db.sql
```

### Bước 3: Cấu hình kết nối Database

Mở file `config/config.php` và chỉnh sửa thông số:

```php
define('DB_HOST', 'localhost');     // Host database
define('DB_NAME', 'blog_db');       // Tên database
define('DB_USER', 'root');          // Username MySQL
define('DB_PASS', '');              // Password MySQL (để trống nếu không có)

define('SITE_URL', 'http://localhost/ASM1');  // URL của website
```

### Bước 4: Khởi động server và truy cập

1. Khởi động Apache và MySQL (nếu dùng XAMPP)
2. Truy cập: `http://localhost/ASM1`

## 👥 Tài khoản mẫu

Mật khẩu tất cả tài khoản đều là: **123456**

| Username | Email          | Role  | Mật khẩu |
| -------- | -------------- | ----- | -------- |
| admin    | admin@blog.com | Admin | 123456   |
| user1    | user1@blog.com | User  | 123456   |
| user2    | user2@blog.com | User  | 123456   |
| user3    | user3@blog.com | User  | 123456   |
| user4    | user4@blog.com | User  | 123456   |

## 📊 Database Schema

### Bảng `users`

```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- username (VARCHAR 50, UNIQUE)
- password (VARCHAR 255) -- Mã hóa bcrypt
- email (VARCHAR 100, UNIQUE)
- fullname (VARCHAR 100)
- role (ENUM: 'user', 'admin')
- created_at (TIMESTAMP)
```

### Bảng `categories`

```sql
- id (INT, PRIMARY KEY)
- name (VARCHAR 100)
- slug (VARCHAR 100, UNIQUE)
- created_at (TIMESTAMP)
```

### Bảng `posts`

```sql
- id (INT, PRIMARY KEY)
- title (VARCHAR 255)
- slug (VARCHAR 255, UNIQUE)
- content (TEXT)
- excerpt (TEXT)
- user_id (INT, FOREIGN KEY -> users.id)
- category_id (INT, FOREIGN KEY -> categories.id)
- tags (VARCHAR 255)
- views (INT, DEFAULT 0)
- status (ENUM: 'draft', 'published')
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
```

### Bảng `comments`

```sql
- id (INT, PRIMARY KEY)
- post_id (INT, FOREIGN KEY -> posts.id)
- parent_id (INT, DEFAULT 0) -- 0 = comment gốc
- name (VARCHAR 100) -- Cho guest
- email (VARCHAR 100) -- Cho guest
- content (TEXT)
- user_id (INT, FOREIGN KEY -> users.id, NULL nếu guest)
- level (INT, DEFAULT 0) -- Cấp độ lồng (0, 1, 2)
- created_at (TIMESTAMP)
```

## 🔧 Cấu hình nâng cao

### Thay đổi số bài viết mỗi trang

Trong `config/config.php`:

```php
define('POSTS_PER_PAGE', 5);
define('COMMENTS_PER_PAGE', 10);
```

### Thẻ HTML được phép trong bài viết

```php
define('ALLOWED_TAGS', '<p><br><strong><b><em><i><u><ul><ol><li><a><img><h1><h2><h3><h4><h5><h6><blockquote><pre><code>');
```

## 📝 Ghi chú về bình luận phân cấp

Hệ thống sử dụng thuật toán đệ quy để xây dựng cây bình luận:

1. Lấy tất cả comment của bài viết
2. Xây dựng cây với `buildCommentTree()`:
   - Comment gốc có `parent_id = 0`
   - Reply có `parent_id = id_comment_cha`
   - `level` xác định độ sâu (tối đa 2)
3. Hiển thị đệ quy với CSS indent khác nhau

## 🎨 Giao diện

- Responsive design với Bootstrap 5
- Icon với Bootstrap Icons
- Gradient colors cho admin panel
- Card-based layout cho bài viết

## 📄 License

MIT License - Tự do sử dụng cho mục đích học tập.

---

**Tác giả:** Student  
**Version:** 1.0.0  
**Ngày tạo:** February 2026
