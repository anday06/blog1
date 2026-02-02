<?php
/**
 * Trang hiển thị bài viết của user đang đăng nhập
 */
$pageTitle = 'Bài viết của tôi';
require_once __DIR__ . '/includes/header.php';

// Kiểm tra đăng nhập
if (!isLoggedIn()) {
    redirect(SITE_URL . '/login.php', 'Vui lòng đăng nhập.', 'warning');
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * POSTS_PER_PAGE;

// Đếm bài viết
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
$stmtCount->execute([$_SESSION['user_id']]);
$totalPosts = $stmtCount->fetchColumn();
$totalPages = ceil($totalPosts / POSTS_PER_PAGE);

// Lấy bài viết
$sql = "SELECT p.*, c.name as category_name,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
        FROM posts p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.user_id = :user_id
        ORDER BY p.created_at DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt->bindValue(':limit', POSTS_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-file-text"></i> Bài viết của tôi</h2>
        <a href="<?= SITE_URL ?>/post-create.php" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Viết bài mới
        </a>
    </div>
    
    <?php if (empty($posts)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> Bạn chưa có bài viết nào.
        <a href="<?= SITE_URL ?>/post-create.php">Viết bài đầu tiên</a>
    </div>
    <?php else: ?>
    
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tiêu đề</th>
                        <th>Danh mục</th>
                        <th class="text-center">Lượt xem</th>
                        <th class="text-center">Bình luận</th>
                        <th>Ngày đăng</th>
                        <th>Trạng thái</th>
                        <th class="text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $post): ?>
                    <tr>
                        <td>
                            <a href="<?= SITE_URL ?>/post.php?slug=<?= e($post['slug']) ?>" class="text-decoration-none">
                                <?= e($post['title']) ?>
                            </a>
                        </td>
                        <td>
                            <?php if ($post['category_name']): ?>
                            <span class="badge bg-secondary"><?= e($post['category_name']) ?></span>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><?= number_format($post['views']) ?></td>
                        <td class="text-center"><?= $post['comment_count'] ?></td>
                        <td><?= formatDate($post['created_at']) ?></td>
                        <td>
                            <?php if ($post['status'] === 'published'): ?>
                            <span class="badge bg-success">Đã đăng</span>
                            <?php else: ?>
                            <span class="badge bg-warning">Nháp</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <a href="<?= SITE_URL ?>/post-edit.php?id=<?= $post['id'] ?>" 
                               class="btn btn-sm btn-outline-primary" title="Chỉnh sửa">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="<?= SITE_URL ?>/post-delete.php?id=<?= $post['id'] ?>" 
                               class="btn btn-sm btn-outline-danger" title="Xóa"
                               onclick="return confirm('Bạn có chắc muốn xóa bài viết này?');">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="mt-4">
        <?= createPagination($page, $totalPages, SITE_URL . '/my-posts.php') ?>
    </div>
    
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
