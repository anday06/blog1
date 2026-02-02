<?php
/**
 * Trang quản trị - Dashboard
 * Hiển thị thống kê tổng quan
 */
$pageTitle = 'Quản trị';
require_once __DIR__ . '/../config/functions.php';

// Kiểm tra quyền admin
if (!isAdmin()) {
    redirect(SITE_URL, 'Bạn không có quyền truy cập trang này.', 'danger');
}

// Thống kê
$stmtPosts = $pdo->query("SELECT COUNT(*) FROM posts");
$totalPosts = $stmtPosts->fetchColumn();

$stmtUsers = $pdo->query("SELECT COUNT(*) FROM users");
$totalUsers = $stmtUsers->fetchColumn();

$stmtComments = $pdo->query("SELECT COUNT(*) FROM comments");
$totalComments = $stmtComments->fetchColumn();

$stmtViews = $pdo->query("SELECT SUM(views) FROM posts");
$totalViews = $stmtViews->fetchColumn() ?: 0;

// Bài viết mới nhất
$stmtLatestPosts = $pdo->query("SELECT p.*, u.fullname as author_name 
                                FROM posts p 
                                LEFT JOIN users u ON p.user_id = u.id 
                                ORDER BY p.created_at DESC LIMIT 5");
$latestPosts = $stmtLatestPosts->fetchAll();

// Bình luận mới nhất
$stmtLatestComments = $pdo->query("SELECT c.*, p.title as post_title, p.slug as post_slug
                                   FROM comments c 
                                   LEFT JOIN posts p ON c.post_id = p.id 
                                   ORDER BY c.created_at DESC LIMIT 5");
$latestComments = $stmtLatestComments->fetchAll();

// Users mới nhất
$stmtLatestUsers = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
$latestUsers = $stmtLatestUsers->fetchAll();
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
        :root { --primary-color: #4a6cf7; }
        body { background-color: #f8f9fa; }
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
            transition: all 0.3s;
        }
        .admin-sidebar .nav-link:hover, .admin-sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        .admin-sidebar .nav-link i { margin-right: 10px; }
        .stats-card {
            border-radius: 10px;
            padding: 25px;
            color: white;
            transition: transform 0.2s;
        }
        .stats-card:hover { transform: translateY(-5px); }
        .stats-card.blue { background: linear-gradient(135deg, #667eea, #764ba2); }
        .stats-card.green { background: linear-gradient(135deg, #11998e, #38ef7d); }
        .stats-card.orange { background: linear-gradient(135deg, #f093fb, #f5576c); }
        .stats-card.purple { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        .stats-card h3 { font-size: 2.5rem; font-weight: 700; }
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
                    <a class="nav-link active" href="<?= SITE_URL ?>/admin/">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                    <a class="nav-link" href="<?= SITE_URL ?>/admin/posts.php">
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
                <header class="admin-header d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Dashboard</h4>
                    <div>
                        <span class="me-3">Xin chào, <strong><?= e($_SESSION['fullname']) ?></strong></span>
                        <span class="badge bg-primary">Admin</span>
                    </div>
                </header>
                
                <div class="p-4">
                    <?= displayFlashMessage() ?>
                    
                    <!-- Stats Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stats-card blue">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3><?= number_format($totalPosts) ?></h3>
                                        <p class="mb-0">Bài viết</p>
                                    </div>
                                    <i class="bi bi-file-text fs-1"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stats-card green">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3><?= number_format($totalUsers) ?></h3>
                                        <p class="mb-0">Người dùng</p>
                                    </div>
                                    <i class="bi bi-people fs-1"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stats-card orange">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3><?= number_format($totalComments) ?></h3>
                                        <p class="mb-0">Bình luận</p>
                                    </div>
                                    <i class="bi bi-chat-dots fs-1"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stats-card purple">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3><?= number_format($totalViews) ?></h3>
                                        <p class="mb-0">Lượt xem</p>
                                    </div>
                                    <i class="bi bi-eye fs-1"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Latest Posts -->
                        <div class="col-lg-6 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="bi bi-file-text"></i> Bài viết mới nhất</h5>
                                    <a href="<?= SITE_URL ?>/admin/posts.php" class="btn btn-sm btn-primary">Xem tất cả</a>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-hover mb-0">
                                        <tbody>
                                            <?php foreach ($latestPosts as $post): ?>
                                            <tr>
                                                <td>
                                                    <a href="<?= SITE_URL ?>/post.php?slug=<?= e($post['slug']) ?>" class="text-decoration-none">
                                                        <?= e(mb_substr($post['title'], 0, 40)) ?>...
                                                    </a>
                                                    <br>
                                                    <small class="text-muted"><?= e($post['author_name']) ?> - <?= formatDate($post['created_at']) ?></small>
                                                </td>
                                                <td class="text-end">
                                                    <span class="badge bg-secondary"><?= number_format($post['views']) ?> views</span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Latest Comments -->
                        <div class="col-lg-6 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="bi bi-chat-dots"></i> Bình luận mới nhất</h5>
                                    <a href="<?= SITE_URL ?>/admin/comments.php" class="btn btn-sm btn-primary">Xem tất cả</a>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-hover mb-0">
                                        <tbody>
                                            <?php foreach ($latestComments as $comment): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= e($comment['name'] ?: 'User') ?></strong>
                                                    <p class="mb-0 text-muted small"><?= e(mb_substr($comment['content'], 0, 50)) ?>...</p>
                                                    <small class="text-muted">trên "<?= e(mb_substr($comment['post_title'], 0, 30)) ?>..."</small>
                                                </td>
                                                <td class="text-end">
                                                    <small class="text-muted"><?= formatDate($comment['created_at']) ?></small>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Latest Users -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-people"></i> Người dùng mới</h5>
                            <a href="<?= SITE_URL ?>/admin/users.php" class="btn btn-sm btn-primary">Xem tất cả</a>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Username</th>
                                        <th>Họ tên</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Ngày đăng ký</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($latestUsers as $user): ?>
                                    <tr>
                                        <td><?= e($user['username']) ?></td>
                                        <td><?= e($user['fullname']) ?></td>
                                        <td><?= e($user['email']) ?></td>
                                        <td>
                                            <?php if ($user['role'] === 'admin'): ?>
                                            <span class="badge bg-danger">Admin</span>
                                            <?php else: ?>
                                            <span class="badge bg-secondary">User</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= formatDate($user['created_at']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
