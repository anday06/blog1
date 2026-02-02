<?php
/**
 * Trang hiển thị bài viết theo danh mục
 */
require_once __DIR__ . '/config/functions.php';

$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    redirect(SITE_URL, 'Danh mục không tồn tại.', 'danger');
}

// Lấy thông tin category
$stmtCat = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
$stmtCat->execute([$slug]);
$category = $stmtCat->fetch();

if (!$category) {
    redirect(SITE_URL, 'Danh mục không tồn tại.', 'danger');
}

$pageTitle = 'Danh mục: ' . $category['name'];
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * POSTS_PER_PAGE;

// Đếm bài viết
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE status = 'published' AND category_id = ?");
$stmtCount->execute([$category['id']]);
$totalPosts = $stmtCount->fetchColumn();
$totalPages = ceil($totalPosts / POSTS_PER_PAGE);

// Lấy bài viết
$sql = "SELECT p.*, u.fullname as author_name,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
        FROM posts p
        LEFT JOIN users u ON p.user_id = u.id
        WHERE p.status = 'published' AND p.category_id = ?
        ORDER BY p.created_at DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(1, $category['id']);
$stmt->bindValue(':limit', POSTS_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-folder"></i> Danh mục: <?= e($category['name']) ?></h2>
                <span class="badge bg-secondary"><?= $totalPosts ?> bài viết</span>
            </div>
            
            <?php if (empty($posts)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Chưa có bài viết nào trong danh mục này.
            </div>
            <?php else: ?>
            
            <?php foreach ($posts as $post): ?>
            <div class="card post-card mb-4">
                <div class="card-body">
                    <h4 class="card-title">
                        <a href="<?= SITE_URL ?>/post.php?slug=<?= e($post['slug']) ?>">
                            <?= e($post['title']) ?>
                        </a>
                    </h4>
                    
                    <div class="post-meta mb-3">
                        <span class="me-3"><i class="bi bi-person"></i> <?= e($post['author_name']) ?></span>
                        <span class="me-3"><i class="bi bi-calendar"></i> <?= formatDate($post['created_at']) ?></span>
                        <span class="me-3"><i class="bi bi-eye"></i> <?= number_format($post['views']) ?></span>
                        <span><i class="bi bi-chat"></i> <?= $post['comment_count'] ?></span>
                    </div>
                    
                    <p class="card-text text-muted">
                        <?= e($post['excerpt'] ?: createExcerpt($post['content'])) ?>
                    </p>
                    
                    <?php if ($post['tags']): ?>
                    <div class="mb-3">
                        <?php foreach (explode(',', $post['tags']) as $tag): ?>
                        <a href="<?= SITE_URL ?>/search.php?tag=<?= e(trim($tag)) ?>" class="tag-badge">
                            #<?= e(trim($tag)) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <a href="<?= SITE_URL ?>/post.php?slug=<?= e($post['slug']) ?>" class="btn btn-outline-primary btn-sm">
                        Đọc tiếp <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
            
            <!-- Pagination -->
            <?= createPagination($page, $totalPages, SITE_URL . '/category.php?slug=' . $slug) ?>
            
            <?php endif; ?>
            
            <a href="<?= SITE_URL ?>" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Về trang chủ
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
