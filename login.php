<?php
/**
 * Trang đăng nhập
 */
require_once __DIR__ . '/config/functions.php';

// Nếu đã đăng nhập thì chuyển về trang chủ
if (isLoggedIn()) {
    redirect(SITE_URL, 'Bạn đã đăng nhập rồi!', 'info');
}

$errors = [];
$old = [];

// Xử lý form đăng nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF
    if (!validateCSRF()) {
        $errors[] = 'Yêu cầu không hợp lệ. Vui lòng thử lại.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        $old['username'] = $username;
        
        // Validate
        if (empty($username)) {
            $errors[] = 'Vui lòng nhập tên đăng nhập hoặc email.';
        }
        
        if (empty($password)) {
            $errors[] = 'Vui lòng nhập mật khẩu.';
        }
        
        // Nếu không có lỗi validate, kiểm tra đăng nhập
        if (empty($errors)) {
            // Tìm user theo username hoặc email
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Đăng nhập thành công - lưu vào session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['user_role'] = $user['role'];
                
                // Chuyển hướng
                $redirectUrl = $_SESSION['redirect_after_login'] ?? SITE_URL;
                unset($_SESSION['redirect_after_login']);
                
                redirect($redirectUrl, 'Đăng nhập thành công! Chào mừng ' . $user['fullname'], 'success');
            } else {
                $errors[] = 'Tên đăng nhập hoặc mật khẩu không đúng.';
            }
        }
    }
}

// Include header SAU KHI xử lý logic redirect
$pageTitle = 'Đăng nhập';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h3 class="text-center mb-4">
                        <i class="bi bi-box-arrow-in-right text-primary"></i> Đăng nhập
                    </h3>
                    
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
                            <label for="username" class="form-label">Tên đăng nhập hoặc Email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?= e($old['username'] ?? '') ?>" required 
                                       placeholder="Nhập tên đăng nhập hoặc email">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Mật khẩu</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" 
                                       required placeholder="Nhập mật khẩu">
                            </div>
                        </div>
                        
                        <div class="mb-3 d-flex justify-content-between align-items-center">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label class="form-check-label" for="remember">Ghi nhớ đăng nhập</label>
                            </div>
                            <a href="<?= SITE_URL ?>/forgot-password.php" class="text-decoration-none small">Quên mật khẩu?</a>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 mb-3">
                            <i class="bi bi-box-arrow-in-right"></i> Đăng nhập
                        </button>
                        
                        <p class="text-center mb-0">
                            Chưa có tài khoản? <a href="<?= SITE_URL ?>/register.php">Đăng ký ngay</a>
                        </p>
                    </form>
                </div>
            </div>
            
            <!-- Demo account info -->
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title"><i class="bi bi-info-circle"></i> Tài khoản demo</h6>
                    <p class="card-text small mb-1"><strong>Admin:</strong> admin / 123456</p>
                    <p class="card-text small mb-0"><strong>User:</strong> user1 / 123456</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
