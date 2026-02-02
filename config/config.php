<?php
/**
 * File cấu hình chính của ứng dụng Blog
 * Chứa các thông số kết nối database và cấu hình chung
 */

// Bật output buffering để tránh lỗi "headers already sent"
ob_start();

// Bắt đầu session nếu chưa có
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cấu hình Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'blog_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Cấu hình ứng dụng
define('SITE_NAME', 'My Blog');
define('SITE_URL', 'http://localhost/ASM1');
define('POSTS_PER_PAGE', 5);
define('COMMENTS_PER_PAGE', 10);

// Cấu hình bảo mật - các thẻ HTML được phép trong nội dung bài viết
define('ALLOWED_TAGS', '<p><br><strong><b><em><i><u><ul><ol><li><a><img><h1><h2><h3><h4><h5><h6><blockquote><pre><code>');

// Kết nối database sử dụng PDO
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("Lỗi kết nối database: " . $e->getMessage());
}

// Timezone
date_default_timezone_set('Asia/Ho_Chi_Minh');
