<?php
/**
 * Xóa bài viết
 * - Chỉ tác giả hoặc admin mới được xóa
 */
require_once __DIR__ . '/config/functions.php';

// Kiểm tra đăng nhập
if (!isLoggedIn()) {
    redirect(SITE_URL . '/login.php', 'Vui lòng đăng nhập.', 'warning');
}

$postId = (int)($_GET['id'] ?? 0);

if ($postId <= 0) {
    redirect(SITE_URL, 'Bài viết không tồn tại.', 'danger');
}

// Lấy thông tin bài viết
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->execute([$postId]);
$post = $stmt->fetch();

if (!$post) {
    redirect(SITE_URL, 'Bài viết không tồn tại.', 'danger');
}

// Kiểm tra quyền xóa
if ($post['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
    redirect(SITE_URL, 'Bạn không có quyền xóa bài viết này.', 'danger');
}

// Xóa bài viết (comments sẽ tự động bị xóa do ON DELETE CASCADE)
$stmtDelete = $pdo->prepare("DELETE FROM posts WHERE id = ?");

if ($stmtDelete->execute([$postId])) {
    redirect(SITE_URL, 'Xóa bài viết thành công!', 'success');
} else {
    redirect(SITE_URL, 'Có lỗi xảy ra khi xóa bài viết.', 'danger');
}
