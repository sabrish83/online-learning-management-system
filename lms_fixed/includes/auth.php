<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isInstructor() {
    return isset($_SESSION['role']) && ($_SESSION['role'] === 'instructor' || $_SESSION['role'] === 'admin');
}

function getCurrentUser() {
    return [
        'id'   => $_SESSION['user_id'] ?? null,
        'name' => $_SESSION['name'] ?? '',
        'role' => $_SESSION['role'] ?? 'student',
        'email'=> $_SESSION['email'] ?? ''
    ];
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>
