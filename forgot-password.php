<?php
/**
 * Trang quên mật khẩu (đơn giản)
 */
$pageTitle = 'Quên mật khẩu';
require_once __DIR__ . '/includes/header.php';

if (isLoggedIn()) {
    redirect(SITE_URL);
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body p-4 text-center">
                    <i class="bi bi-key display-1 text-primary"></i>
                    <h3 class="mt-3 mb-4">Quên mật khẩu?</h3>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <p class="mb-0">Để khôi phục mật khẩu, vui lòng liên hệ quản trị viên qua email:</p>
                        <strong>admin@blog.com</strong>
                    </div>
                    
                    <p class="text-muted small">
                        Quản trị viên sẽ xác minh danh tính và gửi mật khẩu mới cho bạn.
                    </p>
                    
                    <a href="<?= SITE_URL ?>/login.php" class="btn btn-primary">
                        <i class="bi bi-arrow-left"></i> Quay lại đăng nhập
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
