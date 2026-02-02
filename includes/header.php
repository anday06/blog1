<?php
/**
 * Header template - Được include ở đầu mỗi trang
 */
require_once __DIR__ . '/../config/functions.php';

// Bật output buffering để tránh lỗi "headers already sent"
if (!ob_get_level()) {
    ob_start();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' . SITE_NAME : SITE_NAME ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #4a6cf7;
            --secondary-color: #6c757d;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), #6366f1);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .card {
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.12);
        }
        
        .post-card .card-title a {
            color: #333;
            text-decoration: none;
        }
        
        .post-card .card-title a:hover {
            color: var(--primary-color);
        }
        
        .post-meta {
            font-size: 0.875rem;
            color: var(--secondary-color);
        }
        
        .post-meta i {
            margin-right: 3px;
        }
        
        .tag-badge {
            background-color: #e9ecef;
            color: #495057;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            text-decoration: none;
            margin-right: 5px;
        }
        
        .tag-badge:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .sidebar-widget {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .sidebar-widget h5 {
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        
        .comment-item {
            border-left: 3px solid #e9ecef;
            padding-left: 15px;
            margin-bottom: 15px;
        }
        
        .comment-item.reply {
            margin-left: 30px;
            border-left-color: var(--primary-color);
        }
        
        .comment-item.reply-level-2 {
            margin-left: 60px;
            border-left-color: #28a745;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #3a5bd9;
            border-color: #3a5bd9;
        }
        
        footer {
            background-color: #333;
            color: #fff;
            padding: 30px 0;
            margin-top: 50px;
        }
        
        .admin-sidebar {
            background: white;
            min-height: calc(100vh - 100px);
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .admin-sidebar .nav-link {
            color: #333;
            padding: 12px 20px;
            border-radius: 5px;
            margin: 5px 10px;
        }
        
        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .stats-card {
            background: linear-gradient(135deg, var(--primary-color), #6366f1);
            color: white;
            border-radius: 10px;
            padding: 20px;
        }
        
        .stats-card.green {
            background: linear-gradient(135deg, #28a745, #20c997);
        }
        
        .stats-card.orange {
            background: linear-gradient(135deg, #fd7e14, #ffc107);
        }
        
        .stats-card.red {
            background: linear-gradient(135deg, #dc3545, #e83e8c);
        }
        
        @media (max-width: 768px) {
            .comment-item.reply {
                margin-left: 15px;
            }
            .comment-item.reply-level-2 {
                margin-left: 30px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="<?= SITE_URL ?>">
                <i class="bi bi-journal-richtext"></i> <?= SITE_NAME ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= SITE_URL ?>"><i class="bi bi-house"></i> Trang chủ</a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= SITE_URL ?>/post-create.php"><i class="bi bi-plus-circle"></i> Viết bài</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= SITE_URL ?>/my-posts.php"><i class="bi bi-file-text"></i> Bài của tôi</a>
                    </li>
                    <?php endif; ?>
                    <?php if (isAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= SITE_URL ?>/admin/"><i class="bi bi-gear"></i> Quản trị</a>
                    </li>
                    <?php endif; ?>
                </ul>
                
                <!-- Search Form -->
                <form class="d-flex me-3" action="<?= SITE_URL ?>/search.php" method="GET">
                    <div class="input-group">
                        <input class="form-control" type="search" name="q" placeholder="Tìm kiếm..." 
                               value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>">
                        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
                    </div>
                </form>
                
                <!-- User Menu -->
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" 
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i> <?= e($_SESSION['fullname']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/profile.php">
                                <i class="bi bi-person"></i> Hồ sơ</a></li>
                            <li><a class="dropdown-item" href="<?= SITE_URL ?>/my-posts.php">
                                <i class="bi bi-file-text"></i> Bài viết của tôi</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= SITE_URL ?>/logout.php">
                                <i class="bi bi-box-arrow-right"></i> Đăng xuất</a></li>
                        </ul>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= SITE_URL ?>/login.php"><i class="bi bi-box-arrow-in-right"></i> Đăng nhập</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= SITE_URL ?>/register.php"><i class="bi bi-person-plus"></i> Đăng ký</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Flash Message -->
    <div class="container mt-3">
        <?= displayFlashMessage() ?>
    </div>

    <!-- Main Content -->
    <main class="py-4">
