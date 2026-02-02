<?php
/**
 * Trang chủ - Hiển thị danh sách bài viết mới nhất với phân trang
 */
$pageTitle = 'Trang chủ';
require_once __DIR__ . '/includes/header.php';

// Lấy trang hiện tại
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * POSTS_PER_PAGE;

// Đếm tổng số bài viết
$stmtCount = $pdo->query("SELECT COUNT(*) FROM posts WHERE status = 'published'");
$totalPosts = $stmtCount->fetchColumn();
$totalPages = ceil($totalPosts / POSTS_PER_PAGE);

// Lấy danh sách bài viết với thông tin tác giả và số comment
$sql = "SELECT p.*, u.fullname as author_name, u.username as author_username,
               c.name as category_name, c.slug as category_slug,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
        FROM posts p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.status = 'published'
        ORDER BY p.created_at DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':limit', POSTS_PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

// Lấy danh sách categories cho sidebar
$categories = getCategories($pdo);

// Lấy bài viết phổ biến
$stmtPopular = $pdo->query("SELECT id, title, slug, views FROM posts WHERE status = 'published' ORDER BY views DESC LIMIT 5");
$popularPosts = $stmtPopular->fetchAll();
?>

<div class="container">
    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <h2 class="mb-4"><i class="bi bi-newspaper"></i> Bài viết mới nhất</h2>
            
            <?php if (empty($posts)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Chưa có bài viết nào.
            </div>
            <?php else: ?>
            
            <?php foreach ($posts as $post): ?>
            <div class="card post-card mb-4">
                <div class="card-body">
                    <!-- Category -->
                    <?php if ($post['category_name']): ?>
                    <a href="<?= SITE_URL ?>/category.php?slug=<?= e($post['category_slug']) ?>" 
                       class="badge bg-primary text-decoration-none mb-2">
                        <?= e($post['category_name']) ?>
                    </a>
                    <?php endif; ?>
                    
                    <!-- Title -->
                    <h4 class="card-title">
                        <a href="<?= SITE_URL ?>/post.php?slug=<?= e($post['slug']) ?>">
                            <?= e($post['title']) ?>
                        </a>
                    </h4>
                    
                    <!-- Meta -->
                    <div class="post-meta mb-3">
                        <span class="me-3">
                            <i class="bi bi-person"></i> <?= e($post['author_name']) ?>
                        </span>
                        <span class="me-3">
                            <i class="bi bi-calendar"></i> <?= formatDate($post['created_at']) ?>
                        </span>
                        <span class="me-3">
                            <i class="bi bi-eye"></i> <?= number_format($post['views']) ?> lượt xem
                        </span>
                        <span>
                            <i class="bi bi-chat"></i> <?= $post['comment_count'] ?> bình luận
                        </span>
                    </div>
                    
                    <!-- Excerpt -->
                    <p class="card-text text-muted">
                        <?= e($post['excerpt'] ?: createExcerpt($post['content'])) ?>
                    </p>
                    
                    <!-- Tags -->
                    <?php if ($post['tags']): ?>
                    <div class="mb-3">
                        <?php foreach (explode(',', $post['tags']) as $tag): ?>
                        <a href="<?= SITE_URL ?>/search.php?tag=<?= e(trim($tag)) ?>" class="tag-badge">
                            #<?= e(trim($tag)) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Read more -->
                    <a href="<?= SITE_URL ?>/post.php?slug=<?= e($post['slug']) ?>" class="btn btn-outline-primary btn-sm">
                        Đọc tiếp <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
            
            <!-- Pagination -->
            <?= createPagination($page, $totalPages, SITE_URL . '/index.php') ?>
            
            <?php endif; ?>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Search Widget -->
            <div class="sidebar-widget">
                <h5><i class="bi bi-search"></i> Tìm kiếm</h5>
                <form action="<?= SITE_URL ?>/search.php" method="GET">
                    <div class="input-group">
                        <input type="text" class="form-control" name="q" placeholder="Nhập từ khóa...">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
                    </div>
                </form>
            </div>
            
            <!-- Categories Widget -->
            <div class="sidebar-widget">
                <h5><i class="bi bi-folder"></i> Danh mục</h5>
                <ul class="list-unstyled">
                    <?php foreach ($categories as $cat): ?>
                    <li class="mb-2">
                        <a href="<?= SITE_URL ?>/category.php?slug=<?= e($cat['slug']) ?>" class="text-decoration-none">
                            <i class="bi bi-chevron-right"></i> <?= e($cat['name']) ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <!-- Popular Posts Widget -->
            <div class="sidebar-widget">
                <h5><i class="bi bi-fire"></i> Bài viết phổ biến</h5>
                <ul class="list-unstyled">
                    <?php foreach ($popularPosts as $popPost): ?>
                    <li class="mb-3 pb-3 border-bottom">
                        <a href="<?= SITE_URL ?>/post.php?slug=<?= e($popPost['slug']) ?>" class="text-decoration-none">
                            <?= e($popPost['title']) ?>
                        </a>
                        <br>
                        <small class="text-muted"><i class="bi bi-eye"></i> <?= number_format($popPost['views']) ?> lượt xem</small>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <!-- Call to Action -->
            <?php if (!isLoggedIn()): ?>
            <div class="sidebar-widget text-center">
                <h5><i class="bi bi-pencil-square"></i> Bạn muốn viết bài?</h5>
                <p class="text-muted">Đăng ký tài khoản để chia sẻ kiến thức của bạn với cộng đồng!</p>
                <a href="<?= SITE_URL ?>/register.php" class="btn btn-primary">Đăng ký ngay</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
