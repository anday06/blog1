<?php
/**
 * Xử lý thêm bình luận mới
 * - Hỗ trợ cả guest và user đã đăng nhập
 * - Hỗ trợ reply (bình luận phân cấp)
 */
require_once __DIR__ . '/config/functions.php';

// Chỉ xử lý POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(SITE_URL);
}

// Validate CSRF
if (!validateCSRF()) {
    redirect(SITE_URL, 'Yêu cầu không hợp lệ.', 'danger');
}

// Lấy dữ liệu
$postSlug = $_POST['post_id'] ?? '';
$parentId = (int)($_POST['parent_id'] ?? 0);
$content = trim($_POST['content'] ?? '');
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');

// Validate bài viết
if (empty($postSlug)) {
    redirect(SITE_URL, 'Bài viết không tồn tại.', 'danger');
}

// Lấy thông tin bài viết
$stmt = $pdo->prepare("SELECT id FROM posts WHERE slug = ? AND status = 'published'");
$stmt->execute([$postSlug]);
$post = $stmt->fetch();

if (!$post) {
    redirect(SITE_URL, 'Bài viết không tồn tại.', 'danger');
}

$postId = $post['id'];
$redirectUrl = SITE_URL . '/post.php?slug=' . $postSlug;

// Validate nội dung
if (empty($content)) {
    redirect($redirectUrl, 'Vui lòng nhập nội dung bình luận.', 'danger');
}

if (strlen($content) > 2000) {
    redirect($redirectUrl, 'Nội dung bình luận không được quá 2000 ký tự.', 'danger');
}

// Nếu là guest, validate tên
if (!isLoggedIn()) {
    if (empty($name)) {
        redirect($redirectUrl, 'Vui lòng nhập tên của bạn.', 'danger');
    }
    if (strlen($name) > 100) {
        redirect($redirectUrl, 'Tên không được quá 100 ký tự.', 'danger');
    }
    if (!empty($email) && !isValidEmail($email)) {
        redirect($redirectUrl, 'Email không hợp lệ.', 'danger');
    }
}

// Xác định level của comment
$level = 0;
if ($parentId > 0) {
    // Kiểm tra parent comment có tồn tại không
    $stmtParent = $pdo->prepare("SELECT level FROM comments WHERE id = ? AND post_id = ?");
    $stmtParent->execute([$parentId, $postId]);
    $parentComment = $stmtParent->fetch();
    
    if (!$parentComment) {
        redirect($redirectUrl, 'Bình luận cha không tồn tại.', 'danger');
    }
    
    // Giới hạn 3 cấp (0, 1, 2)
    $level = min($parentComment['level'] + 1, 2);
}

// Chuẩn bị dữ liệu
$userId = isLoggedIn() ? $_SESSION['user_id'] : null;
$guestName = isLoggedIn() ? null : sanitizeInput($name);
$guestEmail = isLoggedIn() ? null : sanitizeInput($email);
$content = sanitizeInput($content);

// Thêm bình luận
$stmt = $pdo->prepare("INSERT INTO comments (post_id, parent_id, name, email, content, user_id, level) VALUES (?, ?, ?, ?, ?, ?, ?)");

if ($stmt->execute([$postId, $parentId, $guestName, $guestEmail, $content, $userId, $level])) {
    $commentId = $pdo->lastInsertId();
    redirect($redirectUrl . '#comment-' . $commentId, 'Bình luận của bạn đã được đăng!', 'success');
} else {
    redirect($redirectUrl, 'Có lỗi xảy ra. Vui lòng thử lại.', 'danger');
}
