<?php
/**
 * Trang chỉnh sửa bài viết
 * - Chỉ tác giả hoặc admin mới được chỉnh sửa
 */
require_once __DIR__ . '/config/functions.php';

// Kiểm tra đăng nhập
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    redirect(SITE_URL . '/login.php', 'Vui lòng đăng nhập.', 'warning');
}

$postId = (int)($_GET['id'] ?? 0);

if ($postId <= 0) {
    redirect(SITE_URL, 'Bài viết không tồn tại.', 'danger');
}

// Lấy thông tin bài viết
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->execute([$postId]);
$post = $stmt->fetch();

if (!$post) {
    redirect(SITE_URL, 'Bài viết không tồn tại.', 'danger');
}

// Kiểm tra quyền chỉnh sửa
if ($post['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
    redirect(SITE_URL, 'Bạn không có quyền chỉnh sửa bài viết này.', 'danger');
}

$pageTitle = 'Chỉnh sửa: ' . $post['title'];
$errors = [];
$categories = getCategories($pdo);

// Xử lý form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF()) {
        $errors[] = 'Yêu cầu không hợp lệ.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $content = $_POST['content'] ?? '';
        $category_id = (int)($_POST['category_id'] ?? 0);
        $tags = trim($_POST['tags'] ?? '');
        $excerpt = trim($_POST['excerpt'] ?? '');
        
        // Validate
        if (empty($title)) {
            $errors[] = 'Vui lòng nhập tiêu đề bài viết.';
        } elseif (strlen($title) > 255) {
            $errors[] = 'Tiêu đề không được quá 255 ký tự.';
        }
        
        if (empty($content)) {
            $errors[] = 'Vui lòng nhập nội dung bài viết.';
        }
        
        // Tạo slug mới nếu tiêu đề thay đổi
        $slug = $post['slug'];
        if ($title !== $post['title']) {
            $slug = createSlug($title);
            
            // Kiểm tra slug trùng
            $stmtCheck = $pdo->prepare("SELECT id FROM posts WHERE slug = ? AND id != ?");
            $stmtCheck->execute([$slug, $postId]);
            if ($stmtCheck->fetch()) {
                $slug .= '-' . time();
            }
        }
        
        // Lọc nội dung HTML
        $content = sanitizeContent($content);
        
        // Tạo excerpt nếu không có
        if (empty($excerpt)) {
            $excerpt = createExcerpt($content);
        }
        
        // Cập nhật bài viết
        if (empty($errors)) {
            $stmt = $pdo->prepare("UPDATE posts SET title = ?, slug = ?, content = ?, excerpt = ?, category_id = ?, tags = ? WHERE id = ?");
            
            $categoryValue = $category_id > 0 ? $category_id : null;
            
            if ($stmt->execute([$title, $slug, $content, $excerpt, $categoryValue, $tags, $postId])) {
                redirect(SITE_URL . '/post.php?slug=' . $slug, 'Cập nhật bài viết thành công!', 'success');
            } else {
                $errors[] = 'Có lỗi xảy ra. Vui lòng thử lại.';
            }
        }
        
        // Cập nhật lại $post để hiển thị
        $post['title'] = $title;
        $post['content'] = $content;
        $post['category_id'] = $category_id;
        $post['tags'] = $tags;
        $post['excerpt'] = $excerpt;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row">
        <div class="col-lg-10 mx-auto">
            <div class="card">
                <div class="card-header bg-warning">
                    <h4 class="mb-0"><i class="bi bi-pencil"></i> Chỉnh sửa bài viết</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <?= csrfField() ?>
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Tiêu đề <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-lg" id="title" name="title" 
                                   value="<?= e($post['title']) ?>" required>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="category_id" class="form-label">Danh mục</label>
                                <select class="form-select" id="category_id" name="category_id">
                                    <option value="0">-- Chọn danh mục --</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $post['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="tags" class="form-label">Tags</label>
                                <input type="text" class="form-control" id="tags" name="tags" 
                                       value="<?= e($post['tags']) ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="excerpt" class="form-label">Tóm tắt</label>
                            <textarea class="form-control" id="excerpt" name="excerpt" rows="2"><?= e($post['excerpt']) ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="content" class="form-label">Nội dung <span class="text-danger">*</span></label>
                            <div class="alert alert-info small">
                                <i class="bi bi-info-circle"></i> 
                                Bạn có thể sử dụng các thẻ HTML cơ bản.
                            </div>
                            <textarea class="form-control" id="content" name="content" rows="15" required><?= e($post['content']) ?></textarea>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="<?= SITE_URL ?>/post.php?slug=<?= e($post['slug']) ?>" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Hủy
                            </a>
                            <button type="submit" class="btn btn-warning btn-lg">
                                <i class="bi bi-check-lg"></i> Cập nhật
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
