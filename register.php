<?php
/**
 * Trang đăng ký tài khoản
 */
$pageTitle = 'Đăng ký';
require_once __DIR__ . '/includes/header.php';

// Nếu đã đăng nhập thì chuyển về trang chủ
if (isLoggedIn()) {
    redirect(SITE_URL, 'Bạn đã đăng nhập rồi!', 'info');
}

$errors = [];
$old = [];

// Xử lý form đăng ký
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF
    if (!validateCSRF()) {
        $errors[] = 'Yêu cầu không hợp lệ. Vui lòng thử lại.';
    } else {
        // Lấy và validate dữ liệu
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        $fullname = trim($_POST['fullname'] ?? '');
        
        // Lưu lại dữ liệu cũ để hiển thị
        $old = compact('username', 'email', 'fullname');
        
        // Validate username
        if (empty($username)) {
            $errors[] = 'Vui lòng nhập tên đăng nhập.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $errors[] = 'Tên đăng nhập phải từ 3-50 ký tự.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'Tên đăng nhập chỉ được chứa chữ cái, số và dấu gạch dưới.';
        }
        
        // Validate email
        if (empty($email)) {
            $errors[] = 'Vui lòng nhập email.';
        } elseif (!isValidEmail($email)) {
            $errors[] = 'Email không hợp lệ.';
        }
        
        // Validate password
        if (empty($password)) {
            $errors[] = 'Vui lòng nhập mật khẩu.';
        } elseif (!isValidPassword($password)) {
            $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } elseif ($password !== $password_confirm) {
            $errors[] = 'Mật khẩu xác nhận không khớp.';
        }
        
        // Validate fullname
        if (empty($fullname)) {
            $errors[] = 'Vui lòng nhập họ tên.';
        } elseif (strlen($fullname) > 100) {
            $errors[] = 'Họ tên không được quá 100 ký tự.';
        }
        
        // Kiểm tra username và email đã tồn tại chưa
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $errors[] = 'Tên đăng nhập hoặc email đã được sử dụng.';
            }
        }
        
        // Nếu không có lỗi, tạo tài khoản
        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (username, password, email, fullname, role) VALUES (?, ?, ?, ?, 'user')");
            
            if ($stmt->execute([$username, $hashedPassword, $email, $fullname])) {
                redirect(SITE_URL . '/login.php', 'Đăng ký thành công! Vui lòng đăng nhập.', 'success');
            } else {
                $errors[] = 'Có lỗi xảy ra. Vui lòng thử lại sau.';
            }
        }
    }
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h3 class="text-center mb-4">
                        <i class="bi bi-person-plus text-primary"></i> Đăng ký tài khoản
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
                            <label for="username" class="form-label">Tên đăng nhập <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?= e($old['username'] ?? '') ?>" required 
                                       placeholder="Nhập tên đăng nhập">
                            </div>
                            <div class="form-text">Chỉ chứa chữ cái, số và dấu gạch dưới</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?= e($old['email'] ?? '') ?>" required 
                                       placeholder="Nhập địa chỉ email">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="fullname" class="form-label">Họ và tên <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-card-text"></i></span>
                                <input type="text" class="form-control" id="fullname" name="fullname" 
                                       value="<?= e($old['fullname'] ?? '') ?>" required 
                                       placeholder="Nhập họ và tên đầy đủ">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Mật khẩu <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" 
                                       required placeholder="Nhập mật khẩu (ít nhất 6 ký tự)">
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="password_confirm" class="form-label">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" class="form-control" id="password_confirm" name="password_confirm" 
                                       required placeholder="Nhập lại mật khẩu">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 mb-3">
                            <i class="bi bi-person-plus-fill"></i> Đăng ký
                        </button>
                        
                        <p class="text-center mb-0">
                            Đã có tài khoản? <a href="<?= SITE_URL ?>/login.php">Đăng nhập ngay</a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
