<?php
/**
 * Admin - Quản lý người dùng
 */
$pageTitle = 'Quản lý người dùng';
require_once __DIR__ . '/../config/functions.php';

if (!isAdmin()) {
    redirect(SITE_URL, 'Bạn không có quyền truy cập.', 'danger');
}

// Xử lý thay đổi role
if (isset($_GET['toggle_role'])) {
    $userId = (int)$_GET['toggle_role'];
    if ($userId != $_SESSION['user_id']) { // Không cho phép tự thay đổi role
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if ($user) {
            $newRole = $user['role'] === 'admin' ? 'user' : 'admin';
            $stmtUpdate = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmtUpdate->execute([$newRole, $userId]);
            redirect(SITE_URL . '/admin/users.php', 'Cập nhật quyền thành công!', 'success');
        }
    } else {
        redirect(SITE_URL . '/admin/users.php', 'Không thể thay đổi quyền của chính mình!', 'danger');
    }
}

// Xử lý xóa user
if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    if ($deleteId != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        if ($stmt->execute([$deleteId])) {
            redirect(SITE_URL . '/admin/users.php', 'Xóa người dùng thành công!', 'success');
        }
    } else {
        redirect(SITE_URL . '/admin/users.php', 'Không thể xóa chính mình!', 'danger');
    }
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$search = $_GET['search'] ?? '';
$searchWhere = '';
$params = [];

if (!empty($search)) {
    $searchWhere = " WHERE username LIKE ? OR email LIKE ? OR fullname LIKE ?";
    $params = ['%'.$search.'%', '%'.$search.'%', '%'.$search.'%'];
}

$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM users" . $searchWhere);
$stmtCount->execute($params);
$total = $stmtCount->fetchColumn();
$totalPages = ceil($total / $perPage);

$sql = "SELECT u.*, 
               (SELECT COUNT(*) FROM posts WHERE user_id = u.id) as post_count,
               (SELECT COUNT(*) FROM comments WHERE user_id = u.id) as comment_count
        FROM users u $searchWhere ORDER BY u.created_at DESC LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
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
                    <a class="nav-link active" href="<?= SITE_URL ?>/admin/users.php">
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
                    <h4 class="mb-0"><i class="bi bi-people"></i> Quản lý người dùng</h4>
                </header>
                
                <div class="p-4">
                    <?= displayFlashMessage() ?>
                    
                    <!-- Search -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="d-flex">
                                <input type="text" class="form-control me-2" name="search" 
                                       value="<?= e($search) ?>" placeholder="Tìm theo username, email, họ tên...">
                                <button class="btn btn-primary">Tìm</button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Users Table -->
                    <div class="card">
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Họ tên</th>
                                        <th>Email</th>
                                        <th class="text-center">Bài viết</th>
                                        <th class="text-center">Bình luận</th>
                                        <th>Role</th>
                                        <th>Ngày đăng ký</th>
                                        <th class="text-center">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?= $user['id'] ?></td>
                                        <td>
                                            <strong><?= e($user['username']) ?></strong>
                                            <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                            <span class="badge bg-info">Bạn</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e($user['fullname']) ?></td>
                                        <td><?= e($user['email']) ?></td>
                                        <td class="text-center"><?= $user['post_count'] ?></td>
                                        <td class="text-center"><?= $user['comment_count'] ?></td>
                                        <td>
                                            <?php if ($user['role'] === 'admin'): ?>
                                            <span class="badge bg-danger">Admin</span>
                                            <?php else: ?>
                                            <span class="badge bg-secondary">User</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= formatDate($user['created_at']) ?></td>
                                        <td class="text-center">
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <a href="?toggle_role=<?= $user['id'] ?>" 
                                               class="btn btn-sm btn-outline-warning"
                                               title="<?= $user['role'] === 'admin' ? 'Hạ quyền' : 'Nâng quyền Admin' ?>"
                                               onclick="return confirm('Bạn có chắc muốn thay đổi quyền?');">
                                                <i class="bi bi-arrow-repeat"></i>
                                            </a>
                                            <a href="?delete=<?= $user['id'] ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Xóa user sẽ xóa cả bài viết của họ. Tiếp tục?');">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                            <?php else: ?>
                                            <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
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
