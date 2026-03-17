<?php
require_once 'auth.php';
$user = getCurrentUser();
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' — ' : '' ?>LearnHub LMS</title>
    <link rel="stylesheet" href="<?= $base_path ?? '' ?>css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="<?= $base_path ?? '' ?>index.php" class="navbar-brand">
            <div class="logo-icon"><i class="fas fa-graduation-cap"></i></div>
            <div class="brand-name">Learn<span>Hub</span></div>
        </a>

        <ul class="nav-links">
            <li><a href="<?= $base_path ?? '' ?>index.php" class="<?= $current_page === 'index' ? 'active' : '' ?>">Home</a></li>
            <li><a href="<?= $base_path ?? '' ?>courses.php" class="<?= $current_page === 'courses' ? 'active' : '' ?>">Courses</a></li>
            <?php if (isLoggedIn()): ?>
            <li><a href="<?= $base_path ?? '' ?>dashboard.php" class="<?= $current_page === 'dashboard' ? 'active' : '' ?>">Dashboard</a></li>
            <?php endif; ?>
            <?php if (isInstructor()): ?>
            <li><a href="<?= $base_path ?? '' ?>instructor.php" class="<?= $current_page === 'instructor' ? 'active' : '' ?>">Teach</a></li>
            <?php endif; ?>
            <?php if (isAdmin()): ?>
            <li><a href="<?= $base_path ?? '' ?>admin.php" class="<?= $current_page === 'admin' ? 'active' : '' ?>">Admin</a></li>
            <?php endif; ?>
        </ul>

        <div class="nav-right">
            <?php if (isLoggedIn()): ?>
            <div class="user-menu">
                <button class="user-btn">
                    <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                    <span class="user-name"><?= htmlspecialchars(explode(' ', $user['name'])[0]) ?></span>
                    <i class="fas fa-chevron-down chevron"></i>
                </button>
                <div class="dropdown-menu">
                    <a href="<?= $base_path ?? '' ?>profile.php"><i class="fas fa-user"></i> My Profile</a>
                    <a href="<?= $base_path ?? '' ?>dashboard.php"><i class="fas fa-th-large"></i> Dashboard</a>
                    <a href="<?= $base_path ?? '' ?>my-courses.php"><i class="fas fa-book-open"></i> My Courses</a>
                    <?php if (isInstructor()): ?>
                    <a href="<?= $base_path ?? '' ?>instructor.php"><i class="fas fa-chalkboard-teacher"></i> Instructor Panel</a>
                    <?php endif; ?>
                    <div class="dropdown-divider"></div>
                    <a href="<?= $base_path ?? '' ?>php/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
            <?php else: ?>
            <a href="<?= $base_path ?? '' ?>login.php" class="btn btn-light btn-sm">Log in</a>
            <a href="<?= $base_path ?? '' ?>register.php" class="btn btn-primary btn-sm">Sign up</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
