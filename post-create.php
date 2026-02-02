<?php
/**
 * Trang tạo bài viết mới
 * - Chỉ user đã đăng nhập mới được truy cập
 */
$pageTitle = 'Viết bài mới';
require_once __DIR__ . '/includes/header.php';

// Kiểm tra đăng nhập
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = SITE_URL . '/post-create.php';
    redirect(SITE_URL . '/login.php', 'Vui lòng đăng nhập để viết bài.', 'warning');
}

$errors = [];
$old = [];

// Lấy danh sách categories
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
        
        $old = compact('title', 'content', 'category_id', 'tags', 'excerpt');
        
        // Validate
        if (empty($title)) {
            $errors[] = 'Vui lòng nhập tiêu đề bài viết.';
        } elseif (strlen($title) > 255) {
            $errors[] = 'Tiêu đề không được quá 255 ký tự.';
        }
        
        if (empty($content)) {
            $errors[] = 'Vui lòng nhập nội dung bài viết.';
        }
        
        // Tạo slug từ tiêu đề
        $slug = createSlug($title);
        
        // Kiểm tra slug trùng
        if (empty($errors)) {
            $stmtCheck = $pdo->prepare("SELECT id FROM posts WHERE slug = ?");
            $stmtCheck->execute([$slug]);
            if ($stmtCheck->fetch()) {
                // Thêm số random vào slug nếu trùng
                $slug .= '-' . time();
            }
        }
        
        // Lọc nội dung HTML
        $content = sanitizeContent($content);
        
        // Tạo excerpt nếu không có
        if (empty($excerpt)) {
            $excerpt = createExcerpt($content);
        }
        
        // Lưu bài viết
        if (empty($errors)) {
            $stmt = $pdo->prepare("INSERT INTO posts (title, slug, content, excerpt, user_id, category_id, tags, status) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, 'published')");
            
            $categoryValue = $category_id > 0 ? $category_id : null;
            
            if ($stmt->execute([$title, $slug, $content, $excerpt, $_SESSION['user_id'], $categoryValue, $tags])) {
                redirect(SITE_URL . '/post.php?slug=' . $slug, 'Đăng bài viết thành công!', 'success');
            } else {
                $errors[] = 'Có lỗi xảy ra. Vui lòng thử lại.';
            }
        }
    }
}
?>

<div class="container">
    <div class="row">
        <div class="col-lg-10 mx-auto">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="bi bi-pencil-square"></i> Viết bài mới</h4>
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
                                   value="<?= e($old['title'] ?? '') ?>" required 
                                   placeholder="Nhập tiêu đề bài viết">
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="category_id" class="form-label">Danh mục</label>
                                <select class="form-select" id="category_id" name="category_id">
                                    <option value="0">-- Chọn danh mục --</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= ($old['category_id'] ?? 0) == $cat['id'] ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="tags" class="form-label">Tags</label>
                                <input type="text" class="form-control" id="tags" name="tags" 
                                       value="<?= e($old['tags'] ?? '') ?>" 
                                       placeholder="php, mysql, web (phân cách bằng dấu phẩy)">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="excerpt" class="form-label">Tóm tắt (để trống sẽ tự động tạo)</label>
                            <textarea class="form-control" id="excerpt" name="excerpt" rows="2" 
                                      placeholder="Mô tả ngắn về bài viết..."><?= e($old['excerpt'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="content" class="form-label">Nội dung <span class="text-danger">*</span></label>
                            <div class="alert alert-info small">
                                <i class="bi bi-info-circle"></i> 
                                Bạn có thể sử dụng các thẻ HTML cơ bản: &lt;p&gt;, &lt;strong&gt;, &lt;em&gt;, &lt;ul&gt;, &lt;ol&gt;, &lt;li&gt;, &lt;h2&gt;-&lt;h6&gt;, &lt;blockquote&gt;, &lt;code&gt;, &lt;img&gt;, &lt;a&gt;
                            </div>
                            <textarea class="form-control" id="content" name="content" rows="15" required 
                                      placeholder="Viết nội dung bài viết của bạn..."><?= e($old['content'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="<?= SITE_URL ?>" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Hủy
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-check-lg"></i> Đăng bài
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
