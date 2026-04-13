<?php
// auth/login.php
session_start();
require_once '../config/database.php'; // $conn is MySQLi object

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_email = trim($_POST['username_email']);
    $password       = $_POST['password'];

    $errors = [];
    if (empty($username_email) || empty($password)) {
        $errors[] = "Both fields are required.";
    } else {
        // Fetch user by username or email using MySQLi prepared statement
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username_email, $username_email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Password correct – set session
            $_SESSION['user_id']    = $user['user_id'];
            $_SESSION['username']   = $user['username'];
            $_SESSION['full_name']  = $user['full_name'];
            $_SESSION['role']       = $user['role'];

            // Redirect based on role
            if ($user['role'] === 'admin') {
                header("Location: ../admin/dashboard.php");
            } else {
                header("Location: ../student/dashboard.php");
            }
            exit;
        } else {
            $errors[] = "Invalid username/email or password.";
        }
        $stmt->close();
    }

    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header("Location: ../index.php");
    exit;
} else {
    header("Location: ../index.php");
    exit;
}
?>