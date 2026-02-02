<?php
/**
 * Trang hồ sơ cá nhân
 */
$pageTitle = 'Hồ sơ cá nhân';
require_once __DIR__ . '/includes/header.php';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/login.php', 'Vui lòng đăng nhập.', 'warning');
}

// Lấy thông tin user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Đếm bài viết và bình luận
$stmtPosts = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
$stmtPosts->execute([$_SESSION['user_id']]);
$postCount = $stmtPosts->fetchColumn();

$stmtComments = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE user_id = ?");
$stmtComments->execute([$_SESSION['user_id']]);
$commentCount = $stmtComments->fetchColumn();

$errors = [];
$success = '';

// Xử lý cập nhật thông tin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF()) {
        $errors[] = 'Yêu cầu không hợp lệ.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_profile') {
            $fullname = trim($_POST['fullname'] ?? '');
            $email = trim($_POST['email'] ?? '');
            
            if (empty($fullname)) {
                $errors[] = 'Vui lòng nhập họ tên.';
            }
            
            if (empty($email)) {
                $errors[] = 'Vui lòng nhập email.';
            } elseif (!isValidEmail($email)) {
                $errors[] = 'Email không hợp lệ.';
            }
            
            // Kiểm tra email trùng
            if (empty($errors) && $email !== $user['email']) {
                $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmtCheck->execute([$email, $_SESSION['user_id']]);
                if ($stmtCheck->fetch()) {
                    $errors[] = 'Email đã được sử dụng.';
                }
            }
            
            if (empty($errors)) {
                $stmt = $pdo->prepare("UPDATE users SET fullname = ?, email = ? WHERE id = ?");
                $stmt->execute([$fullname, $email, $_SESSION['user_id']]);
                
                $_SESSION['fullname'] = $fullname;
                $_SESSION['email'] = $email;
                
                $success = 'Cập nhật thông tin thành công!';
                $user['fullname'] = $fullname;
                $user['email'] = $email;
            }
            
        } elseif ($action === 'change_password') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            if (empty($currentPassword)) {
                $errors[] = 'Vui lòng nhập mật khẩu hiện tại.';
            } elseif (!password_verify($currentPassword, $user['password'])) {
                $errors[] = 'Mật khẩu hiện tại không đúng.';
            }
            
            if (empty($newPassword)) {
                $errors[] = 'Vui lòng nhập mật khẩu mới.';
            } elseif (!isValidPassword($newPassword)) {
                $errors[] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
            } elseif ($newPassword !== $confirmPassword) {
                $errors[] = 'Mật khẩu xác nhận không khớp.';
            }
            
            if (empty($errors)) {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $_SESSION['user_id']]);
                
                $success = 'Đổi mật khẩu thành công!';
            }
        }
    }
}
?>

<div class="container">
    <div class="row">
        <div class="col-lg-4">
            <!-- Profile Card -->
            <div class="card mb-4">
                <div class="card-body text-center">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" 
                         style="width: 100px; height: 100px; font-size: 3rem;">
                        <?= strtoupper(substr($user['fullname'], 0, 1)) ?>
                    </div>
                    <h4><?= e($user['fullname']) ?></h4>
                    <p class="text-muted">@<?= e($user['username']) ?></p>
                    
                    <?php if ($user['role'] === 'admin'): ?>
                    <span class="badge bg-danger">Admin</span>
                    <?php else: ?>
                    <span class="badge bg-secondary">User</span>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <h5 class="mb-0"><?= $postCount ?></h5>
                            <small class="text-muted">Bài viết</small>
                        </div>
                        <div class="col-6">
                            <h5 class="mb-0"><?= $commentCount ?></h5>
                            <small class="text-muted">Bình luận</small>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <p class="text-muted small mb-0">
                        <i class="bi bi-calendar"></i> Tham gia: <?= formatDate($user['created_at']) ?>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
            <?php endif; ?>
            
            <!-- Update Profile -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-person"></i> Thông tin cá nhân</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="mb-3">
                            <label class="form-label">Tên đăng nhập</label>
                            <input type="text" class="form-control" value="<?= e($user['username']) ?>" disabled>
                            <div class="form-text">Tên đăng nhập không thể thay đổi</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Họ và tên</label>
                            <input type="text" class="form-control" name="fullname" 
                                   value="<?= e($user['fullname']) ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" 
                                   value="<?= e($user['email']) ?>" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check"></i> Cập nhật
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Change Password -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-lock"></i> Đổi mật khẩu</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="mb-3">
                            <label class="form-label">Mật khẩu hiện tại</label>
                            <input type="password" class="form-control" name="current_password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Mật khẩu mới</label>
                            <input type="password" class="form-control" name="new_password" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Xác nhận mật khẩu mới</label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                        
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-key"></i> Đổi mật khẩu
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
