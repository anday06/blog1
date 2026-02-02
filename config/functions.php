<?php
/**
 * File chứa các hàm tiện ích dùng chung trong ứng dụng
 */

require_once __DIR__ . '/config.php';

/**
 * Tạo slug từ tiêu đề (chuyển tiếng Việt có dấu thành không dấu)
 * @param string $string Chuỗi cần chuyển đổi
 * @return string Slug đã được tạo
 */
function createSlug($string) {
    // Chuyển tiếng Việt có dấu thành không dấu
    $unicode = [
        'a' => 'á|à|ả|ã|ạ|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ',
        'd' => 'đ',
        'e' => 'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ',
        'i' => 'í|ì|ỉ|ĩ|ị',
        'o' => 'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
        'u' => 'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự',
        'y' => 'ý|ỳ|ỷ|ỹ|ỵ',
        'A' => 'Á|À|Ả|Ã|Ạ|Ă|Ắ|Ằ|Ẳ|Ẵ|Ặ|Â|Ấ|Ầ|Ẩ|Ẫ|Ậ',
        'D' => 'Đ',
        'E' => 'É|È|Ẻ|Ẽ|Ẹ|Ê|Ế|Ề|Ể|Ễ|Ệ',
        'I' => 'Í|Ì|Ỉ|Ĩ|Ị',
        'O' => 'Ó|Ò|Ỏ|Õ|Ọ|Ô|Ố|Ồ|Ổ|Ỗ|Ộ|Ơ|Ớ|Ờ|Ở|Ỡ|Ợ',
        'U' => 'Ú|Ù|Ủ|Ũ|Ụ|Ư|Ứ|Ừ|Ử|Ữ|Ự',
        'Y' => 'Ý|Ỳ|Ỷ|Ỹ|Ỵ',
    ];

    foreach ($unicode as $nonUnicode => $uni) {
        $string = preg_replace("/($uni)/i", $nonUnicode, $string);
    }

    $string = strtolower($string);
    $string = preg_replace('/[^a-z0-9\s-]/', '', $string);
    $string = preg_replace('/[\s-]+/', '-', $string);
    $string = trim($string, '-');

    return $string;
}

/**
 * Lọc và làm sạch input từ người dùng
 * @param string $data Dữ liệu cần lọc
 * @return string Dữ liệu đã được làm sạch
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Hiển thị dữ liệu an toàn (chống XSS)
 * @param string $data Dữ liệu cần hiển thị
 * @return string Dữ liệu an toàn
 */
function e($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Lọc nội dung bài viết, chỉ cho phép các thẻ HTML an toàn
 * @param string $content Nội dung cần lọc
 * @return string Nội dung đã được lọc
 */
function sanitizeContent($content) {
    return strip_tags($content, ALLOWED_TAGS);
}

/**
 * Tạo excerpt (tóm tắt) từ nội dung
 * @param string $content Nội dung đầy đủ
 * @param int $length Độ dài tối đa
 * @return string Tóm tắt
 */
function createExcerpt($content, $length = 200) {
    $content = strip_tags($content);
    if (mb_strlen($content) <= $length) {
        return $content;
    }
    return mb_substr($content, 0, $length) . '...';
}

/**
 * Kiểm tra người dùng đã đăng nhập chưa
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Kiểm tra người dùng có phải admin không
 * @return bool
 */
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Lấy thông tin user hiện tại
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'email' => $_SESSION['email'],
        'fullname' => $_SESSION['fullname'],
        'role' => $_SESSION['user_role']
    ];
}

/**
 * Chuyển hướng với thông báo
 * @param string $url URL đích
 * @param string $message Thông báo
 * @param string $type Loại thông báo (success, danger, warning, info)
 */
function redirect($url, $message = '', $type = 'info') {
    if ($message) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    header("Location: $url");
    exit;
}

/**
 * Hiển thị thông báo flash
 * @return string HTML của thông báo
 */
function displayFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        return "<div class='alert alert-$type alert-dismissible fade show' role='alert'>
                    $message
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                </div>";
    }
    return '';
}

/**
 * Tạo pagination HTML
 * @param int $currentPage Trang hiện tại
 * @param int $totalPages Tổng số trang
 * @param string $baseUrl URL cơ sở
 * @return string HTML pagination
 */
function createPagination($currentPage, $totalPages, $baseUrl) {
    if ($totalPages <= 1) {
        return '';
    }

    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';

    // Previous button
    if ($currentPage > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($currentPage - 1) . '">&laquo; Trước</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&laquo; Trước</span></li>';
    }

    // Page numbers
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=1">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }

    for ($i = $start; $i <= $end; $i++) {
        if ($i == $currentPage) {
            $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a></li>';
        }
    }

    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $totalPages . '">' . $totalPages . '</a></li>';
    }

    // Next button
    if ($currentPage < $totalPages) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($currentPage + 1) . '">Sau &raquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">Sau &raquo;</span></li>';
    }

    $html .= '</ul></nav>';
    return $html;
}

/**
 * Format ngày tháng tiếng Việt
 * @param string $date Ngày cần format
 * @return string Ngày đã format
 */
function formatDate($date) {
    return date('d/m/Y H:i', strtotime($date));
}

/**
 * Validate email
 * @param string $email Email cần kiểm tra
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate độ dài password
 * @param string $password Password cần kiểm tra
 * @return bool
 */
function isValidPassword($password) {
    return strlen($password) >= 6;
}

/**
 * Đếm số bình luận của bài viết
 * @param PDO $pdo
 * @param int $postId
 * @return int
 */
function countComments($pdo, $postId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
    $stmt->execute([$postId]);
    return $stmt->fetchColumn();
}

/**
 * Lấy danh sách categories
 * @param PDO $pdo
 * @return array
 */
function getCategories($pdo) {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    return $stmt->fetchAll();
}

/**
 * Kiểm tra CSRF token
 * @return bool
 */
function validateCSRF() {
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

/**
 * Tạo CSRF token
 * @return string
 */
function generateCSRF() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Hiển thị input hidden CSRF
 * @return string
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . generateCSRF() . '">';
}
