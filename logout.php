<?php
/**
 * Đăng xuất - Hủy session và chuyển về trang chủ
 */
require_once __DIR__ . '/config/functions.php';

// Hủy tất cả session
session_destroy();

// Chuyển về trang chủ
header("Location: " . SITE_URL . "/login.php");
exit;
