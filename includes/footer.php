    </main>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="bi bi-journal-richtext"></i> <?= SITE_NAME ?></h5>
                    <p class="text-muted">Chia sẻ kiến thức, kết nối cộng đồng.</p>
                </div>
                <div class="col-md-3">
                    <h6>Liên kết</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?= SITE_URL ?>" class="text-muted">Trang chủ</a></li>
                        <li><a href="<?= SITE_URL ?>/about.php" class="text-muted">Giới thiệu</a></li>
                        <li><a href="<?= SITE_URL ?>/contact.php" class="text-muted">Liên hệ</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h6>Theo dõi</h6>
                    <a href="#" class="text-muted me-2"><i class="bi bi-facebook fs-5"></i></a>
                    <a href="#" class="text-muted me-2"><i class="bi bi-twitter fs-5"></i></a>
                    <a href="#" class="text-muted me-2"><i class="bi bi-instagram fs-5"></i></a>
                    <a href="#" class="text-muted"><i class="bi bi-github fs-5"></i></a>
                </div>
            </div>
            <hr class="my-4" style="border-color: rgba(255,255,255,0.1);">
            <div class="text-center text-muted">
                <small>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</small>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Reply comment toggle
        document.querySelectorAll('.btn-reply').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var replyForm = this.closest('.comment-item').querySelector('.reply-form');
                if (replyForm) {
                    replyForm.classList.toggle('d-none');
                }
            });
        });
    </script>
</body>
</html>
