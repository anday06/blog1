<?php
/**
 * Admin - Quản lý bình luận
 */
$pageTitle = 'Quản lý bình luận';
require_once __DIR__ . '/../config/functions.php';

if (!isAdmin()) {
    redirect(SITE_URL, 'Bạn không có quyền truy cập.', 'danger');
}

// Xử lý xóa
if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    
    // Xóa comment và replies (đệ quy)
    function deleteCommentWithReplies($pdo, $commentId) {
        $stmt = $pdo->prepare("SELECT id FROM comments WHERE parent_id = ?");
        $stmt->execute([$commentId]);
        $replies = $stmt->fetchAll();
        
        foreach ($replies as $reply) {
            deleteCommentWithReplies($pdo, $reply['id']);
        }
        
        $stmtDel = $pdo->prepare("DELETE FROM comments WHERE id = ?");
        $stmtDel->execute([$commentId]);
    }
    
    deleteCommentWithReplies($pdo, $deleteId);
    redirect(SITE_URL . '/admin/comments.php', 'Xóa bình luận thành công!', 'success');
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

$search = $_GET['search'] ?? '';
$searchWhere = '';
$params = [];

if (!empty($search)) {
    $searchWhere = " WHERE c.content LIKE ? OR c.name LIKE ? OR c.email LIKE ?";
    $params = ['%'.$search.'%', '%'.$search.'%', '%'.$search.'%'];
}

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM comments c" . $searchWhere);
$stmtCount->execute($params);
$total = $stmtCount->fetchColumn();
$totalPages = ceil($total / $perPage);

$sql = "SELECT c.*, p.title as post_title, p.slug as post_slug, u.fullname as user_fullname
        FROM comments c
        LEFT JOIN posts p ON c.post_id = p.id
        LEFT JOIN users u ON c.user_id = u.id
        $searchWhere
        ORDER BY c.created_at DESC
        LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$comments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .admin-sidebar {
            background: linear-gradient(180deg, #2c3e50, #3498db);
            min-height: 100vh;
            padding-top: 20px;
        }
        .admin-sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            border-radius: 5px;
            margin: 5px 15px;
        }
        .admin-sidebar .nav-link:hover, .admin-sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        .admin-sidebar .nav-link i { margin-right: 10px; }
        .admin-header {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0 admin-sidebar">
                <div class="text-center mb-4">
                    <a href="<?= SITE_URL ?>" class="text-white text-decoration-none">
                        <h4><i class="bi bi-journal-richtext"></i> <?= SITE_NAME ?></h4>
                    </a>
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link" href="<?= SITE_URL ?>/admin/">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/admin/posts.php">
                        <i class="bi bi-file-text"></i> Bài viết
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/admin/users.php">
                        <i class="bi bi-people"></i> Người dùng
                    </a>
                    <a class="nav-link active" href="<?= SITE_URL ?>/admin/comments.php">
                        <i class="bi bi-chat-dots"></i> Bình luận
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/admin/categories.php">
                        <i class="bi bi-folder"></i> Danh mục
                    </a>
                    <hr class="text-white mx-3">
                    <a class="nav-link" href="<?= SITE_URL ?>">
                        <i class="bi bi-house"></i> Về trang chủ
                    </a>
                    <a class="nav-link text-danger" href="<?= SITE_URL ?>/logout.php">
                        <i class="bi bi-box-arrow-right"></i> Đăng xuất
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 px-0">
                <header class="admin-header">
                    <h4 class="mb-0"><i class="bi bi-chat-dots"></i> Quản lý bình luận</h4>
                </header>
                
                <div class="p-4">
                    <?= displayFlashMessage() ?>
                    
                    <!-- Search -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="d-flex">
                                <input type="text" class="form-control me-2" name="search" 
                                       value="<?= e($search) ?>" placeholder="Tìm theo nội dung, tên, email...">
                                <button class="btn btn-primary">Tìm</button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Comments Table -->
                    <div class="card">
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Người bình luận</th>
                                        <th>Nội dung</th>
                                        <th>Bài viết</th>
                                        <th>Loại</th>
                                        <th>Ngày</th>
                                        <th class="text-center">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($comments)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">Không có bình luận nào</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($comments as $comment): ?>
                                    <tr>
                                        <td><?= $comment['id'] ?></td>
                                        <td>
                                            <strong><?= e($comment['user_fullname'] ?: $comment['name'] ?: 'Khách') ?></strong>
                                            <?php if ($comment['user_id']): ?>
                                            <span class="badge bg-info">Member</span>
                                            <?php else: ?>
                                            <span class="badge bg-secondary">Guest</span>
                                            <?php endif; ?>
                                            <?php if ($comment['email']): ?>
                                            <br><small class="text-muted"><?= e($comment['email']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span title="<?= e($comment['content']) ?>">
                                                <?= e(mb_substr($comment['content'], 0, 80)) ?>...
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($comment['post_title']): ?>
                                            <a href="<?= SITE_URL ?>/post.php?slug=<?= e($comment['post_slug']) ?>#comment-<?= $comment['id'] ?>" 
                                               target="_blank" class="text-decoration-none">
                                                <?= e(mb_substr($comment['post_title'], 0, 30)) ?>...
                                            </a>
                                            <?php else: ?>
                                            <span class="text-muted">[Đã xóa]</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($comment['parent_id'] > 0): ?>
                                            <span class="badge bg-warning">Reply</span>
                                            <?php else: ?>
                                            <span class="badge bg-primary">Gốc</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= formatDate($comment['created_at']) ?></td>
                                        <td class="text-center">
                                            <a href="?delete=<?= $comment['id'] ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Xóa bình luận này và tất cả reply?');">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                            </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
