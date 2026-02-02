<?php
/**
 * Xóa bình luận
 * - Chỉ admin hoặc tác giả bài viết mới được xóa
 */
require_once __DIR__ . '/config/functions.php';

// Kiểm tra đăng nhập
if (!isLoggedIn()) {
    redirect(SITE_URL . '/login.php', 'Vui lòng đăng nhập.', 'warning');
}

$commentId = (int)($_GET['id'] ?? 0);
$postSlug = $_GET['post'] ?? '';

if ($commentId <= 0) {
    redirect(SITE_URL, 'Bình luận không tồn tại.', 'danger');
}

$redirectUrl = !empty($postSlug) ? SITE_URL . '/post.php?slug=' . $postSlug : SITE_URL;

// Lấy thông tin bình luận
$stmt = $pdo->prepare("SELECT c.*, p.user_id as post_author_id 
                       FROM comments c 
                       JOIN posts p ON c.post_id = p.id 
                       WHERE c.id = ?");
$stmt->execute([$commentId]);
$comment = $stmt->fetch();

if (!$comment) {
    redirect($redirectUrl, 'Bình luận không tồn tại.', 'danger');
}

// Kiểm tra quyền xóa
// Admin, tác giả bài viết, hoặc người viết comment đều có thể xóa
$canDelete = isAdmin() || 
             $_SESSION['user_id'] == $comment['post_author_id'] ||
             $_SESSION['user_id'] == $comment['user_id'];

if (!$canDelete) {
    redirect($redirectUrl, 'Bạn không có quyền xóa bình luận này.', 'danger');
}

// Xóa bình luận và tất cả các reply của nó (đệ quy)
function deleteCommentWithReplies($pdo, $commentId) {
    // Tìm tất cả reply của comment này
    $stmt = $pdo->prepare("SELECT id FROM comments WHERE parent_id = ?");
    $stmt->execute([$commentId]);
    $replies = $stmt->fetchAll();
    
    // Đệ quy xóa các reply
    foreach ($replies as $reply) {
        deleteCommentWithReplies($pdo, $reply['id']);
    }
    
    // Xóa comment hiện tại
    $stmtDel = $pdo->prepare("DELETE FROM comments WHERE id = ?");
    $stmtDel->execute([$commentId]);
}

deleteCommentWithReplies($pdo, $commentId);

redirect($redirectUrl, 'Xóa bình luận thành công!', 'success');
