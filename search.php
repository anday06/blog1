<?php
/**
 * Trang tìm kiếm bài viết
 * - Tìm theo tiêu đề hoặc tags
 */
$pageTitle = 'Tìm kiếm';
require_once __DIR__ . '/includes/header.php';

$query = trim($_GET['q'] ?? '');
$tag = trim($_GET['tag'] ?? '');
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * POSTS_PER_PAGE;

$posts = [];
$totalPosts = 0;
$searchTerm = '';

if (!empty($query)) {
    $searchTerm = $query;
    // Tìm kiếm theo tiêu đề và nội dung
    $searchQuery = '%' . $query . '%';
    
    // Đếm kết quả
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE status = 'published' AND (title LIKE ? OR content LIKE ? OR tags LIKE ?)");
    $stmtCount->execute([$searchQuery, $searchQuery, $searchQuery]);
    $totalPosts = $stmtCount->fetchColumn();
    
    // Lấy kết quả
    $sql = "SELECT p.*, u.fullname as author_name, c.name as category_name, c.slug as category_slug,
                   (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
            FROM posts p
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.status = 'published' AND (p.title LIKE ? OR p.content LIKE ? OR p.tags LIKE ?)
            ORDER BY p.created_at DESC
            LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, $searchQuery);
    $stmt->bindValue(2, $searchQuery);
    $stmt->bindValue(3, $searchQuery);
    $stmt->bindValue(':limit', POSTS_PER_PAGE, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $posts = $stmt->fetchAll();
    
} elseif (!empty($tag)) {
    $searchTerm = '#' . $tag;
    $tagQuery = '%' . $tag . '%';
    
    // Đếm kết quả
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE status = 'published' AND tags LIKE ?");
    $stmtCount->execute([$tagQuery]);
    $totalPosts = $stmtCount->fetchColumn();
    
    // Lấy kết quả
    $sql = "SELECT p.*, u.fullname as author_name, c.name as category_name, c.slug as category_slug,
                   (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
            FROM posts p
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.status = 'published' AND p.tags LIKE ?
            ORDER BY p.created_at DESC
            LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, $tagQuery);
    $stmt->bindValue(':limit', POSTS_PER_PAGE, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $posts = $stmt->fetchAll();
}

$totalPages = ceil($totalPosts / POSTS_PER_PAGE);
?>

<div class="container">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <!-- Search Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <form action="" method="GET">
                        <div class="input-group input-group-lg">
                            <input type="text" class="form-control" name="q" value="<?= e($query) ?>" 
                                   placeholder="Nhập từ khóa tìm kiếm...">
                            <button class="btn btn-primary" type="submit">
                                <i class="bi bi-search"></i> Tìm kiếm
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <?php if (!empty($searchTerm)): ?>
            <h4 class="mb-4">
                <i class="bi bi-search"></i> Kết quả tìm kiếm cho: "<?= e($searchTerm) ?>"
                <small class="text-muted">(<?= $totalPosts ?> kết quả)</small>
            </h4>
            
            <?php if (empty($posts)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Không tìm thấy bài viết nào phù hợp với từ khóa của bạn.
            </div>
            <?php else: ?>
            
            <?php foreach ($posts as $post): ?>
            <div class="card post-card mb-4">
                <div class="card-body">
                    <?php if ($post['category_name']): ?>
                    <a href="<?= SITE_URL ?>/category.php?slug=<?= e($post['category_slug']) ?>" 
                       class="badge bg-primary text-decoration-none mb-2">
                        <?= e($post['category_name']) ?>
                    </a>
                    <?php endif; ?>
                    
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
                        <?php foreach (explode(',', $post['tags']) as $t): ?>
                        <a href="<?= SITE_URL ?>/search.php?tag=<?= e(trim($t)) ?>" class="tag-badge">
                            #<?= e(trim($t)) ?>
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
            <?php 
            $paginationUrl = SITE_URL . '/search.php?' . (!empty($query) ? 'q=' . urlencode($query) : 'tag=' . urlencode($tag));
            echo createPagination($page, $totalPages, $paginationUrl); 
            ?>
            
            <?php endif; ?>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-search display-1 text-muted"></i>
                <h4 class="mt-3">Nhập từ khóa để tìm kiếm bài viết</h4>
                <p class="text-muted">Bạn có thể tìm theo tiêu đề, nội dung hoặc tags</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
