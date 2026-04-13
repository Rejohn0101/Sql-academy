<?php
// auth/auth_check.php – Include this at the top of protected pages
if (session_status() === PHP_SESSION_NONE) session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../index.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header("Location: ../student/dashboard.php"); // or some error page
        exit;
    }
}

function requireStudent() {
    requireLogin();
    if ($_SESSION['role'] !== 'student') {
        header("Location: ../admin/dashboard.php");
        exit;
    }
}
?>