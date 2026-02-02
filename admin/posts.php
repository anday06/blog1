<?php
/**
 * Admin - Quản lý bài viết
 */
$pageTitle = 'Quản lý bài viết';
require_once __DIR__ . '/../config/functions.php';

if (!isAdmin()) {
    redirect(SITE_URL, 'Bạn không có quyền truy cập.', 'danger');
}

// Xử lý xóa
if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
    if ($stmt->execute([$deleteId])) {
        redirect(SITE_URL . '/admin/posts.php', 'Xóa bài viết thành công!', 'success');
    }
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Tìm kiếm
$search = $_GET['search'] ?? '';
$searchWhere = '';
$params = [];

if (!empty($search)) {
    $searchWhere = " WHERE p.title LIKE ?";
    $params[] = '%' . $search . '%';
}

// Đếm
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM posts p" . $searchWhere);
$stmtCount->execute($params);
$total = $stmtCount->fetchColumn();
$totalPages = ceil($total / $perPage);

// Lấy bài viết
$sql = "SELECT p.*, u.fullname as author_name, c.name as category_name,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
        FROM posts p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN categories c ON p.category_id = c.id
        $searchWhere
        ORDER BY p.created_at DESC
        LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();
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
                    <a class="nav-link active" href="<?= SITE_URL ?>/admin/posts.php">
                        <i class="bi bi-file-text"></i> Bài viết
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/admin/users.php">
                        <i class="bi bi-people"></i> Người dùng
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/admin/comments.php">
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
                    <h4 class="mb-0"><i class="bi bi-file-text"></i> Quản lý bài viết</h4>
                </header>
                
                <div class="p-4">
                    <?= displayFlashMessage() ?>
                    
                    <!-- Search & Actions -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <form method="GET" class="d-flex">
                                        <input type="text" class="form-control me-2" name="search" 
                                               value="<?= e($search) ?>" placeholder="Tìm theo tiêu đề...">
                                        <button class="btn btn-primary">Tìm</button>
                                    </form>
                                </div>
                                <div class="col-md-6 text-end">
                                    <a href="<?= SITE_URL ?>/post-create.php" class="btn btn-success">
                                        <i class="bi bi-plus-lg"></i> Thêm bài viết
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Posts Table -->
                    <div class="card">
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Tiêu đề</th>
                                        <th>Tác giả</th>
                                        <th>Danh mục</th>
                                        <th class="text-center">Views</th>
                                        <th class="text-center">Comments</th>
                                        <th>Ngày đăng</th>
                                        <th>Trạng thái</th>
                                        <th class="text-center">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($posts)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">Không có bài viết nào</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($posts as $post): ?>
                                    <tr>
                                        <td><?= $post['id'] ?></td>
                                        <td>
                                            <a href="<?= SITE_URL ?>/post.php?slug=<?= e($post['slug']) ?>" 
                                               class="text-decoration-none" target="_blank">
                                                <?= e(mb_substr($post['title'], 0, 50)) ?>...
                                            </a>
                                        </td>
                                        <td><?= e($post['author_name']) ?></td>
                                        <td>
                                            <?php if ($post['category_name']): ?>
                                            <span class="badge bg-info"><?= e($post['category_name']) ?></span>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center"><?= number_format($post['views']) ?></td>
                                        <td class="text-center"><?= $post['comment_count'] ?></td>
                                        <td><?= formatDate($post['created_at']) ?></td>
                                        <td>
                                            <?php if ($post['status'] === 'published'): ?>
                                            <span class="badge bg-success">Published</span>
                                            <?php else: ?>
                                            <span class="badge bg-warning">Draft</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="<?= SITE_URL ?>/post-edit.php?id=<?= $post['id'] ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="?delete=<?= $post['id'] ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Bạn có chắc muốn xóa bài viết này?');">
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
