<?php
/**
 * Admin - Quản lý danh mục
 */
$pageTitle = 'Quản lý danh mục';
require_once __DIR__ . '/../config/functions.php';

if (!isAdmin()) {
    redirect(SITE_URL, 'Bạn không có quyền truy cập.', 'danger');
}

$errors = [];
$editCategory = null;

// Xử lý thêm/sửa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF()) {
        $errors[] = 'Yêu cầu không hợp lệ.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        
        if (empty($name)) {
            $errors[] = 'Vui lòng nhập tên danh mục.';
        }
        
        if (empty($errors)) {
            $slug = createSlug($name);
            
            if ($categoryId > 0) {
                // Cập nhật
                $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
                $stmt->execute([$name, $slug, $categoryId]);
                redirect(SITE_URL . '/admin/categories.php', 'Cập nhật danh mục thành công!', 'success');
            } else {
                // Thêm mới
                $stmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
                $stmt->execute([$name, $slug]);
                redirect(SITE_URL . '/admin/categories.php', 'Thêm danh mục thành công!', 'success');
            }
        }
    }
}

// Xử lý xóa
if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$deleteId]);
    redirect(SITE_URL . '/admin/categories.php', 'Xóa danh mục thành công!', 'success');
}

// Lấy thông tin để sửa
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$editId]);
    $editCategory = $stmt->fetch();
}

// Lấy danh sách categories
$stmt = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM posts WHERE category_id = c.id) as post_count 
                     FROM categories c ORDER BY c.name");
$categories = $stmt->fetchAll();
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
                    <a class="nav-link" href="<?= SITE_URL ?>/admin/comments.php">
                        <i class="bi bi-chat-dots"></i> Bình luận
                    </a>
                    <a class="nav-link active" href="<?= SITE_URL ?>/admin/categories.php">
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
                    <h4 class="mb-0"><i class="bi bi-folder"></i> Quản lý danh mục</h4>
                </header>
                
                <div class="p-4">
                    <?= displayFlashMessage() ?>
                    
                    <div class="row">
                        <!-- Form -->
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">
                                        <?= $editCategory ? 'Sửa danh mục' : 'Thêm danh mục' ?>
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($errors)): ?>
                                    <div class="alert alert-danger">
                                        <?php foreach ($errors as $error): ?>
                                        <div><?= e($error) ?></div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <form method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="category_id" value="<?= $editCategory['id'] ?? 0 ?>">
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Tên danh mục</label>
                                            <input type="text" class="form-control" name="name" 
                                                   value="<?= e($editCategory['name'] ?? '') ?>" required>
                                        </div>
                                        
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="bi bi-check"></i> 
                                            <?= $editCategory ? 'Cập nhật' : 'Thêm mới' ?>
                                        </button>
                                        
                                        <?php if ($editCategory): ?>
                                        <a href="<?= SITE_URL ?>/admin/categories.php" class="btn btn-secondary w-100 mt-2">
                                            Hủy
                                        </a>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- List -->
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Danh sách danh mục</h5>
                                </div>
                                <div class="card-body p-0">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>ID</th>
                                                <th>Tên</th>
                                                <th>Slug</th>
                                                <th class="text-center">Số bài viết</th>
                                                <th class="text-center">Thao tác</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($categories)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">
                                                    Chưa có danh mục nào
                                                </td>
                                            </tr>
                                            <?php else: ?>
                                            <?php foreach ($categories as $cat): ?>
                                            <tr>
                                                <td><?= $cat['id'] ?></td>
                                                <td><strong><?= e($cat['name']) ?></strong></td>
                                                <td><code><?= e($cat['slug']) ?></code></td>
                                                <td class="text-center">
                                                    <span class="badge bg-secondary"><?= $cat['post_count'] ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <a href="?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?delete=<?= $cat['id'] ?>" 
                                                       class="btn btn-sm btn-outline-danger"
                                                       onclick="return confirm('Xóa danh mục này? Các bài viết sẽ không còn danh mục.');">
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
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
