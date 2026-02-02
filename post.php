<?php
/**
 * Trang chi tiết bài viết
 * - Hiển thị nội dung đầy đủ
 * - Tăng lượt xem tự động
 * - Hiển thị bình luận phân cấp
 */
require_once __DIR__ . '/config/functions.php';

$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    redirect(SITE_URL, 'Bài viết không tồn tại.', 'danger');
}

// Lấy thông tin bài viết
$stmt = $pdo->prepare("SELECT p.*, u.fullname as author_name, u.username as author_username, u.id as author_id,
                              c.name as category_name, c.slug as category_slug
                       FROM posts p
                       LEFT JOIN users u ON p.user_id = u.id
                       LEFT JOIN categories c ON p.category_id = c.id
                       WHERE p.slug = ? AND p.status = 'published'");
$stmt->execute([$slug]);
$post = $stmt->fetch();

if (!$post) {
    redirect(SITE_URL, 'Bài viết không tồn tại.', 'danger');
}

// Tăng lượt xem (sử dụng session để tránh đếm trùng)
$viewKey = 'viewed_post_' . $post['id'];
if (!isset($_SESSION[$viewKey])) {
    $stmtView = $pdo->prepare("UPDATE posts SET views = views + 1 WHERE id = ?");
    $stmtView->execute([$post['id']]);
    $_SESSION[$viewKey] = true;
    $post['views']++;
}

// Lấy bình luận phân cấp
// Đầu tiên lấy tất cả comment của bài viết
$stmtComments = $pdo->prepare("SELECT c.*, u.fullname as user_fullname, u.username as user_username
                               FROM comments c
                               LEFT JOIN users u ON c.user_id = u.id
                               WHERE c.post_id = ?
                               ORDER BY c.created_at DESC");
$stmtComments->execute([$post['id']]);
$allComments = $stmtComments->fetchAll();

/**
 * Hàm đệ quy để sắp xếp bình luận theo cấu trúc cây
 * @param array $comments Danh sách tất cả bình luận
 * @param int $parentId ID của bình luận cha
 * @param int $level Cấp độ hiện tại
 * @return array Bình luận đã sắp xếp
 */
function buildCommentTree($comments, $parentId = 0, $level = 0) {
    $tree = [];
    foreach ($comments as $comment) {
        if ($comment['parent_id'] == $parentId) {
            $comment['level'] = $level;
            $children = buildCommentTree($comments, $comment['id'], $level + 1);
            $comment['children'] = $children;
            $tree[] = $comment;
        }
    }
    return $tree;
}

$commentTree = buildCommentTree($allComments);

/**
 * Hàm đệ quy để hiển thị bình luận
 * @param array $comments Danh sách bình luận
 * @param int $postAuthorId ID của tác giả bài viết
 */
function displayComments($comments, $postAuthorId) {
    global $pdo;
    foreach ($comments as $comment) {
        $levelClass = '';
        if ($comment['level'] == 1) $levelClass = 'reply';
        if ($comment['level'] >= 2) $levelClass = 'reply-level-2';
        
        // Xác định tên hiển thị
        $displayName = $comment['user_fullname'] ?: $comment['name'] ?: 'Khách';
        $isAuthor = ($comment['user_id'] == $postAuthorId);
        
        // Kiểm tra quyền xóa comment
        $canDelete = isAdmin() || 
                    (isLoggedIn() && $_SESSION['user_id'] == $postAuthorId) ||
                    (isLoggedIn() && $_SESSION['user_id'] == $comment['user_id']);
?>
        <div class="comment-item <?= $levelClass ?>" id="comment-<?= $comment['id'] ?>">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <strong>
                        <?= e($displayName) ?>
                        <?php if ($isAuthor): ?>
                        <span class="badge bg-primary">Tác giả</span>
                        <?php endif; ?>
                        <?php if ($comment['user_id'] && !$comment['user_fullname']): ?>
                        <span class="badge bg-secondary">Đã xóa</span>
                        <?php endif; ?>
                    </strong>
                    <small class="text-muted ms-2">
                        <i class="bi bi-clock"></i> <?= formatDate($comment['created_at']) ?>
                    </small>
                </div>
                <div>
                    <?php if ($canDelete): ?>
                    <a href="<?= SITE_URL ?>/comment-delete.php?id=<?= $comment['id'] ?>&post=<?= $_GET['slug'] ?>" 
                       class="btn btn-sm btn-outline-danger"
                       onclick="return confirm('Bạn có chắc muốn xóa bình luận này?');">
                        <i class="bi bi-trash"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <p class="mt-2 mb-2"><?= nl2br(e($comment['content'])) ?></p>
            
            <!-- Nút reply (chỉ cho phép reply đến cấp 2) -->
            <?php if ($comment['level'] < 2): ?>
            <button class="btn btn-sm btn-link text-primary btn-reply p-0" data-comment-id="<?= $comment['id'] ?>">
                <i class="bi bi-reply"></i> Trả lời
            </button>
            
            <!-- Form reply (ẩn mặc định) -->
            <div class="reply-form d-none mt-2">
                <form action="<?= SITE_URL ?>/comment-add.php" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="post_id" value="<?= $_GET['slug'] ?>">
                    <input type="hidden" name="parent_id" value="<?= $comment['id'] ?>">
                    
                    <?php if (!isLoggedIn()): ?>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <input type="text" class="form-control form-control-sm" name="name" placeholder="Tên của bạn" required>
                        </div>
                        <div class="col-md-6">
                            <input type="email" class="form-control form-control-sm" name="email" placeholder="Email">
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-2">
                        <textarea class="form-control form-control-sm" name="content" rows="2" 
                                  placeholder="Viết phản hồi..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary">Gửi phản hồi</button>
                    <button type="button" class="btn btn-sm btn-secondary btn-cancel-reply">Hủy</button>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Hiển thị bình luận con -->
            <?php if (!empty($comment['children'])): ?>
                <?php displayComments($comment['children'], $postAuthorId); ?>
            <?php endif; ?>
        </div>
<?php
    }
}

$pageTitle = $post['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <article class="card">
                <div class="card-body">
                    <!-- Category -->
                    <?php if ($post['category_name']): ?>
                    <a href="<?= SITE_URL ?>/category.php?slug=<?= e($post['category_slug']) ?>" 
                       class="badge bg-primary text-decoration-none mb-3">
                        <?= e($post['category_name']) ?>
                    </a>
                    <?php endif; ?>
                    
                    <!-- Title -->
                    <h1 class="mb-3"><?= e($post['title']) ?></h1>
                    
                    <!-- Meta -->
                    <div class="post-meta mb-4 pb-3 border-bottom">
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
                            <i class="bi bi-chat"></i> <?= count($allComments) ?> bình luận
                        </span>
                    </div>
                    
                    <!-- Content (cho phép HTML đã được lọc) -->
                    <div class="post-content">
                        <?= $post['content'] ?>
                    </div>
                    
                    <!-- Tags -->
                    <?php if ($post['tags']): ?>
                    <div class="mt-4 pt-3 border-top">
                        <strong><i class="bi bi-tags"></i> Tags:</strong>
                        <?php foreach (explode(',', $post['tags']) as $tag): ?>
                        <a href="<?= SITE_URL ?>/search.php?tag=<?= e(trim($tag)) ?>" class="tag-badge">
                            #<?= e(trim($tag)) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Author Actions -->
                    <?php if (isLoggedIn() && ($_SESSION['user_id'] == $post['author_id'] || isAdmin())): ?>
                    <div class="mt-4 pt-3 border-top">
                        <a href="<?= SITE_URL ?>/post-edit.php?id=<?= $post['id'] ?>" class="btn btn-outline-primary">
                            <i class="bi bi-pencil"></i> Chỉnh sửa
                        </a>
                        <a href="<?= SITE_URL ?>/post-delete.php?id=<?= $post['id'] ?>" class="btn btn-outline-danger"
                           onclick="return confirm('Bạn có chắc muốn xóa bài viết này?');">
                            <i class="bi bi-trash"></i> Xóa bài viết
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </article>
            
            <!-- Comments Section -->
            <div class="card mt-4">
                <div class="card-body">
                    <h4 class="mb-4"><i class="bi bi-chat-dots"></i> Bình luận (<?= count($allComments) ?>)</h4>
                    
                    <!-- Comment Form -->
                    <div class="mb-4 pb-4 border-bottom">
                        <h5>Để lại bình luận</h5>
                        <form action="<?= SITE_URL ?>/comment-add.php" method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="post_id" value="<?= e($post['slug']) ?>">
                            <input type="hidden" name="parent_id" value="0">
                            
                            <?php if (!isLoggedIn()): ?>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Tên <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" required placeholder="Nhập tên của bạn">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email" placeholder="Nhập email (không bắt buộc)">
                                </div>
                            </div>
                            <?php else: ?>
                            <p class="text-muted mb-3">
                                Đăng bình luận với tên: <strong><?= e($_SESSION['fullname']) ?></strong>
                            </p>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <label class="form-label">Nội dung <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="content" rows="4" required 
                                          placeholder="Viết bình luận của bạn..."></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send"></i> Gửi bình luận
                            </button>
                        </form>
                    </div>
                    
                    <!-- Comments List -->
                    <div class="comments-list">
                        <?php if (empty($commentTree)): ?>
                        <p class="text-muted text-center">Chưa có bình luận nào. Hãy là người đầu tiên!</p>
                        <?php else: ?>
                            <?php displayComments($commentTree, $post['author_id']); ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Author Info -->
            <div class="sidebar-widget">
                <h5><i class="bi bi-person-circle"></i> Về tác giả</h5>
                <div class="text-center">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" 
                         style="width: 80px; height: 80px; font-size: 2rem;">
                        <?= strtoupper(substr($post['author_name'], 0, 1)) ?>
                    </div>
                    <h6><?= e($post['author_name']) ?></h6>
                    <p class="text-muted small">@<?= e($post['author_username']) ?></p>
                </div>
            </div>
            
            <!-- Related Posts -->
            <?php
            // Lấy bài viết liên quan (cùng category hoặc có tag chung)
            $stmtRelated = $pdo->prepare("SELECT id, title, slug, created_at 
                                          FROM posts 
                                          WHERE id != ? AND status = 'published'
                                          AND (category_id = ? OR tags LIKE ?)
                                          ORDER BY created_at DESC 
                                          LIMIT 5");
            $tagSearch = !empty($post['tags']) ? '%' . explode(',', $post['tags'])[0] . '%' : '';
            $stmtRelated->execute([$post['id'], $post['category_id'], $tagSearch]);
            $relatedPosts = $stmtRelated->fetchAll();
            ?>
            
            <?php if (!empty($relatedPosts)): ?>
            <div class="sidebar-widget">
                <h5><i class="bi bi-link-45deg"></i> Bài viết liên quan</h5>
                <ul class="list-unstyled">
                    <?php foreach ($relatedPosts as $related): ?>
                    <li class="mb-3 pb-2 border-bottom">
                        <a href="<?= SITE_URL ?>/post.php?slug=<?= e($related['slug']) ?>" class="text-decoration-none">
                            <?= e($related['title']) ?>
                        </a>
                        <br>
                        <small class="text-muted"><?= formatDate($related['created_at']) ?></small>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <!-- Share -->
            <div class="sidebar-widget">
                <h5><i class="bi bi-share"></i> Chia sẻ</h5>
                <div class="d-flex gap-2">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode(SITE_URL . '/post.php?slug=' . $post['slug']) ?>" 
                       target="_blank" class="btn btn-outline-primary">
                        <i class="bi bi-facebook"></i>
                    </a>
                    <a href="https://twitter.com/intent/tweet?url=<?= urlencode(SITE_URL . '/post.php?slug=' . $post['slug']) ?>&text=<?= urlencode($post['title']) ?>" 
                       target="_blank" class="btn btn-outline-info">
                        <i class="bi bi-twitter"></i>
                    </a>
                    <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?= urlencode(SITE_URL . '/post.php?slug=' . $post['slug']) ?>" 
                       target="_blank" class="btn btn-outline-secondary">
                        <i class="bi bi-linkedin"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle reply forms
document.querySelectorAll('.btn-reply').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var commentItem = this.closest('.comment-item');
        var replyForm = commentItem.querySelector('.reply-form');
        if (replyForm) {
            replyForm.classList.toggle('d-none');
        }
    });
});

// Cancel reply
document.querySelectorAll('.btn-cancel-reply').forEach(function(btn) {
    btn.addEventListener('click', function() {
        this.closest('.reply-form').classList.add('d-none');
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
