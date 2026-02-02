-- =====================================================
-- DATABASE SCHEMA CHO ỨNG DỤNG BLOG PHP
-- Tạo database và các bảng cần thiết
-- =====================================================

-- Tạo database
CREATE DATABASE IF NOT EXISTS blog_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE blog_db;

-- =====================================================
-- BẢNG USERS - Lưu thông tin người dùng
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,  -- Mật khẩu đã mã hóa bằng password_hash()
    email VARCHAR(100) NOT NULL UNIQUE,
    fullname VARCHAR(100) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG CATEGORIES - Danh mục bài viết
-- =====================================================
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG POSTS - Bài viết
-- =====================================================
CREATE TABLE IF NOT EXISTS posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    content TEXT NOT NULL,
    excerpt TEXT,  -- Tóm tắt ngắn
    user_id INT NOT NULL,
    category_id INT,
    tags VARCHAR(255),  -- Tags phân cách bằng dấu phẩy
    views INT DEFAULT 0,
    status ENUM('draft', 'published') DEFAULT 'published',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_slug (slug),
    INDEX idx_user (user_id),
    INDEX idx_category (category_id),
    INDEX idx_created (created_at),
    FULLTEXT idx_search (title, content, tags)  -- Hỗ trợ tìm kiếm full-text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- BẢNG COMMENTS - Bình luận (hỗ trợ phân cấp)
-- parent_id = 0 hoặc NULL nếu là bình luận gốc
-- parent_id = id của comment cha nếu là reply
-- =====================================================
CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    parent_id INT DEFAULT 0,  -- 0 = bình luận gốc, > 0 = reply
    name VARCHAR(100),  -- Tên người bình luận (guest)
    email VARCHAR(100),  -- Email người bình luận (guest)
    content TEXT NOT NULL,
    user_id INT DEFAULT NULL,  -- NULL nếu là guest
    level INT DEFAULT 0,  -- Cấp độ lồng nhau (0, 1, 2)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_post (post_id),
    INDEX idx_parent (parent_id),
    INDEX idx_user (user_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DỮ LIỆU MẪU
-- =====================================================

-- Thêm users mẫu (mật khẩu: 123456 cho tất cả)
-- Mật khẩu đã hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT INTO users (username, password, email, fullname, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@blog.com', 'Quản Trị Viên', 'admin'),
('user1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user1@blog.com', 'Nguyễn Văn A', 'user'),
('user2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user2@blog.com', 'Trần Thị B', 'user'),
('user3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user3@blog.com', 'Lê Văn C', 'user'),
('user4', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user4@blog.com', 'Phạm Thị D', 'user');

-- Thêm categories mẫu
INSERT INTO categories (name, slug) VALUES
('Công nghệ', 'cong-nghe'),
('Lập trình', 'lap-trinh'),
('Đời sống', 'doi-song'),
('Du lịch', 'du-lich'),
('Ẩm thực', 'am-thuc');

-- Thêm posts mẫu (10 bài viết)
INSERT INTO posts (title, slug, content, excerpt, user_id, category_id, tags, views) VALUES
('Hướng dẫn học PHP cơ bản cho người mới bắt đầu', 'huong-dan-hoc-php-co-ban', 
'<h2>Giới thiệu về PHP</h2>
<p>PHP là một ngôn ngữ lập trình kịch bản phía máy chủ (server-side scripting language) được sử dụng rộng rãi để phát triển web. PHP được tạo ra bởi Rasmus Lerdorf vào năm 1994.</p>
<h3>Tại sao nên học PHP?</h3>
<ul>
<li>Dễ học và sử dụng</li>
<li>Cộng đồng lớn và nhiều tài liệu</li>
<li>Miễn phí và mã nguồn mở</li>
<li>Tích hợp tốt với MySQL</li>
</ul>
<p>Hãy bắt đầu với câu lệnh đơn giản nhất: <code>echo "Hello World";</code></p>',
'PHP là ngôn ngữ lập trình web phổ biến nhất. Bài viết này hướng dẫn bạn những kiến thức cơ bản để bắt đầu.', 
1, 2, 'php,lap-trinh,co-ban', 150),

('MySQL và cách thiết kế database hiệu quả', 'mysql-va-cach-thiet-ke-database', 
'<h2>Thiết kế Database là gì?</h2>
<p>Thiết kế database là quá trình tạo ra cấu trúc dữ liệu tối ưu để lưu trữ và quản lý thông tin. Một database được thiết kế tốt sẽ giúp ứng dụng hoạt động nhanh và ổn định.</p>
<h3>Các nguyên tắc cơ bản</h3>
<ol>
<li>Chuẩn hóa dữ liệu (Normalization)</li>
<li>Sử dụng khóa chính và khóa ngoại</li>
<li>Đặt tên có ý nghĩa</li>
<li>Index các trường thường xuyên truy vấn</li>
</ol>',
'Học cách thiết kế database MySQL một cách khoa học và hiệu quả cho các dự án web.', 
2, 2, 'mysql,database,thiet-ke', 89),

('Khám phá Đà Nẵng - Thành phố đáng sống', 'kham-pha-da-nang-thanh-pho-dang-song', 
'<h2>Đà Nẵng - Viên ngọc miền Trung</h2>
<p>Đà Nẵng là thành phố lớn nhất miền Trung Việt Nam, nổi tiếng với bãi biển đẹp, cầu Rồng độc đáo và nền ẩm thực phong phú.</p>
<h3>Các điểm đến không thể bỏ qua</h3>
<ul>
<li>Bán đảo Sơn Trà</li>
<li>Bà Nà Hills</li>
<li>Cầu Vàng</li>
<li>Ngũ Hành Sơn</li>
</ul>
<p><strong>Thời điểm tốt nhất để du lịch:</strong> Từ tháng 2 đến tháng 8</p>',
'Khám phá vẻ đẹp của Đà Nẵng - thành phố biển xinh đẹp với nhiều địa điểm du lịch hấp dẫn.', 
3, 4, 'da-nang,du-lich,bien', 230),

('Công thức nấu Phở Bò Hà Nội chuẩn vị', 'cong-thuc-nau-pho-bo-ha-noi', 
'<h2>Phở - Tinh hoa ẩm thực Việt</h2>
<p>Phở là món ăn truyền thống của Việt Nam, đặc biệt nổi tiếng ở Hà Nội. Để nấu được tô phở ngon đúng vị cần sự tỉ mỉ và kiên nhẫn.</p>
<h3>Nguyên liệu</h3>
<ul>
<li>2kg xương bò</li>
<li>500g thịt bò</li>
<li>Hành, gừng nướng</li>
<li>Gia vị: hoa hồi, quế, đinh hương</li>
</ul>
<h3>Cách nấu</h3>
<p>Ninh xương trong 6-8 tiếng để có nước dùng trong và ngọt tự nhiên...</p>',
'Học cách nấu phở bò Hà Nội thơm ngon, chuẩn vị truyền thống tại nhà.', 
4, 5, 'pho,am-thuc,ha-noi', 456),

('JavaScript ES6 - Những tính năng mới cần biết', 'javascript-es6-tinh-nang-moi', 
'<h2>ECMAScript 6 (ES6)</h2>
<p>ES6 là phiên bản quan trọng của JavaScript, giới thiệu nhiều tính năng mới giúp code ngắn gọn và dễ đọc hơn.</p>
<h3>Các tính năng nổi bật</h3>
<ul>
<li><strong>let và const:</strong> Thay thế var</li>
<li><strong>Arrow functions:</strong> Cú pháp ngắn gọn</li>
<li><strong>Template literals:</strong> Xử lý chuỗi linh hoạt</li>
<li><strong>Destructuring:</strong> Phân rã object và array</li>
<li><strong>Promises:</strong> Xử lý bất đồng bộ</li>
</ul>',
'Tìm hiểu các tính năng mới của JavaScript ES6 giúp lập trình hiệu quả hơn.', 
1, 2, 'javascript,es6,frontend', 178),

('Cách sống lành mạnh trong thời đại số', 'cach-song-lanh-manh-thoi-dai-so', 
'<h2>Cân bằng cuộc sống số</h2>
<p>Trong thời đại công nghệ, việc giữ gìn sức khỏe thể chất và tinh thần trở nên quan trọng hơn bao giờ hết.</p>
<h3>Những thói quen tốt</h3>
<ul>
<li>Hạn chế thời gian sử dụng màn hình</li>
<li>Tập thể dục đều đặn</li>
<li>Ngủ đủ giấc (7-8 tiếng)</li>
<li>Thiền và thư giãn</li>
</ul>
<p><em>Hãy nhớ: Công nghệ nên phục vụ cuộc sống, không phải chi phối nó.</em></p>',
'Những bí quyết sống lành mạnh, cân bằng giữa công việc và cuộc sống trong thời đại số.', 
2, 3, 'suc-khoe,doi-song,can-bang', 92),

('Xu hướng công nghệ 2026', 'xu-huong-cong-nghe-2026', 
'<h2>Công nghệ định hình tương lai</h2>
<p>Năm 2026 hứa hẹn nhiều đột phá công nghệ thú vị sẽ thay đổi cách chúng ta sống và làm việc.</p>
<h3>Top xu hướng</h3>
<ol>
<li><strong>AI và Machine Learning:</strong> Ứng dụng ngày càng rộng rãi</li>
<li><strong>Metaverse:</strong> Thế giới ảo phát triển mạnh</li>
<li><strong>Quantum Computing:</strong> Máy tính lượng tử</li>
<li><strong>Green Tech:</strong> Công nghệ xanh</li>
</ol>',
'Điểm qua những xu hướng công nghệ nổi bật nhất trong năm 2026.', 
3, 1, 'cong-nghe,xu-huong,2026,ai', 312),

('Hướng dẫn tự học lập trình web', 'huong-dan-tu-hoc-lap-trinh-web', 
'<h2>Lộ trình học lập trình web</h2>
<p>Lập trình web là kỹ năng được săn đón trong thị trường việc làm. Dưới đây là lộ trình học tập hiệu quả.</p>
<h3>Giai đoạn 1: Frontend</h3>
<ul>
<li>HTML5 - Cấu trúc trang web</li>
<li>CSS3 - Tạo giao diện đẹp</li>
<li>JavaScript - Tương tác người dùng</li>
</ul>
<h3>Giai đoạn 2: Backend</h3>
<ul>
<li>PHP hoặc Node.js</li>
<li>MySQL hoặc MongoDB</li>
<li>RESTful API</li>
</ul>',
'Lộ trình tự học lập trình web từ cơ bản đến nâng cao cho người mới bắt đầu.', 
4, 2, 'lap-trinh,web,tu-hoc,lo-trinh', 567),

('Review iPhone 16 - Có đáng nâng cấp?', 'review-iphone-16-co-dang-nang-cap', 
'<h2>iPhone 16 - Điểm mới đáng chú ý</h2>
<p>Apple vừa ra mắt iPhone 16 với nhiều cải tiến. Liệu có đáng để nâng cấp từ các phiên bản trước?</p>
<h3>Điểm mạnh</h3>
<ul>
<li>Chip A18 mạnh mẽ hơn</li>
<li>Camera cải tiến đáng kể</li>
<li>Pin trâu hơn 20%</li>
<li>Action Button tiện lợi</li>
</ul>
<h3>Điểm yếu</h3>
<ul>
<li>Giá cao</li>
<li>Thiết kế không thay đổi nhiều</li>
</ul>
<p><strong>Kết luận:</strong> Nên nâng cấp nếu bạn đang dùng iPhone 13 trở về trước.</p>',
'Đánh giá chi tiết iPhone 16 - ưu nhược điểm và có nên nâng cấp hay không.', 
1, 1, 'iphone,apple,review,cong-nghe', 789),

('Bí quyết du lịch Nhật Bản tiết kiệm', 'bi-quyet-du-lich-nhat-ban-tiet-kiem', 
'<h2>Du lịch Nhật Bản không đắt như bạn nghĩ</h2>
<p>Nhiều người nghĩ Nhật Bản là điểm đến đắt đỏ, nhưng với một số mẹo nhỏ, bạn có thể tiết kiệm đáng kể.</p>
<h3>Mẹo tiết kiệm</h3>
<ul>
<li><strong>JR Pass:</strong> Vé tàu không giới hạn</li>
<li><strong>Konbini:</strong> Ăn uống tại cửa hàng tiện lợi</li>
<li><strong>Hostel:</strong> Lưu trú giá rẻ</li>
<li><strong>100 Yen Shop:</strong> Mua sắm tiết kiệm</li>
</ul>
<p>Với khoảng 20-25 triệu VNĐ, bạn có thể có chuyến đi 7 ngày tuyệt vời!</p>',
'Chia sẻ kinh nghiệm du lịch Nhật Bản tiết kiệm chi phí nhưng vẫn trải nghiệm đầy đủ.', 
5, 4, 'nhat-ban,du-lich,tiet-kiem,tips', 445);

-- Thêm comments mẫu (20 bình luận với cấu trúc phân cấp)
-- Bài viết 1
INSERT INTO comments (post_id, parent_id, name, email, content, user_id, level) VALUES
(1, 0, NULL, NULL, 'Bài viết rất hay, cảm ơn tác giả! Mình mới bắt đầu học PHP.', 2, 0),
(1, 1, NULL, NULL, 'Mình cũng vậy, chúng ta cùng học nhé bạn!', 3, 1),
(1, 1, 'Khách vãng lai', 'guest1@email.com', 'Bạn có thể giới thiệu thêm tài liệu học không?', NULL, 1),
(1, 3, NULL, NULL, 'Bạn có thể tham khảo W3Schools và PHP.net nhé!', 1, 2),
(1, 0, NULL, NULL, 'PHP vẫn rất hữu ích cho web development!', 4, 0);

-- Bài viết 2
INSERT INTO comments (post_id, parent_id, name, email, content, user_id, level) VALUES
(2, 0, NULL, NULL, 'Thiết kế database đúng là quan trọng lắm!', 3, 0),
(2, 6, 'Người đọc', 'reader@email.com', 'Bạn có kinh nghiệm gì về normalization không?', NULL, 1),
(2, 0, NULL, NULL, 'Cảm ơn bài viết, rất bổ ích!', 5, 0);

-- Bài viết 3
INSERT INTO comments (post_id, parent_id, name, email, content, user_id, level) VALUES
(3, 0, NULL, NULL, 'Đà Nẵng đẹp lắm, mình vừa đi về!', 2, 0),
(3, 9, NULL, NULL, 'Bạn đi mấy ngày và chi phí khoảng bao nhiêu?', 4, 1),
(3, 10, NULL, NULL, 'Mình đi 4 ngày 3 đêm, khoảng 5 triệu bạn ơi!', 2, 2),
(3, 0, 'Du khách', 'tourist@email.com', 'Cầu Vàng thực sự rất đáng để tham quan!', NULL, 0);

-- Bài viết 4
INSERT INTO comments (post_id, parent_id, name, email, content, user_id, level) VALUES
(4, 0, NULL, NULL, 'Công thức này ngon lắm, mình đã thử!', 5, 0),
(4, 13, 'Đầu bếp nghiệp dư', 'chef@email.com', 'Bạn có bí quyết gì để nước dùng trong không?', NULL, 1),
(4, 0, NULL, NULL, 'Phở Việt Nam là nhất!', 3, 0);

-- Bài viết 5
INSERT INTO comments (post_id, parent_id, name, email, content, user_id, level) VALUES
(5, 0, NULL, NULL, 'ES6 thay đổi cách mình code JavaScript hoàn toàn!', 1, 0),
(5, 16, NULL, NULL, 'Đúng vậy, arrow function tiện lắm!', 2, 1);

-- Bài viết 8
INSERT INTO comments (post_id, parent_id, name, email, content, user_id, level) VALUES
(8, 0, 'Newbie', 'newbie@email.com', 'Lộ trình này rất rõ ràng, cảm ơn!', NULL, 0),
(8, 18, NULL, NULL, 'Chúc bạn học tốt nhé!', 4, 1);

-- Bài viết 10
INSERT INTO comments (post_id, parent_id, name, email, content, user_id, level) VALUES
(10, 0, NULL, NULL, 'Nhật Bản đẹp quá, mình cũng muốn đi!', 5, 0);

-- =====================================================
-- SUMMARY
-- Database: blog_db
-- Tables: users, categories, posts, comments
-- Sample data:
--   - 5 users (1 admin, 4 users) - Password: 123456
--   - 5 categories
--   - 10 posts
--   - 20 comments (with nested replies)
-- =====================================================
