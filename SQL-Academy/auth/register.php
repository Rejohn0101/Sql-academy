<?php
// auth/register.php
session_start();
require_once '../config/database.php'; // $conn is MySQLi object

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $username  = trim($_POST['username']);
    $email     = trim($_POST['email']);
    $password  = $_POST['password'];

    // Basic validation
    $errors = [];
    if (empty($full_name)) $errors[] = "Full name is required.";
    if (empty($username)) $errors[] = "Username is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";

    if (empty($errors)) {
        // Check if username or email already exists using MySQLi prepared statement
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->fetch_assoc()) {
            $errors[] = "Username or email already taken.";
        } else {
            // Hash password and insert
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'student'; // default role
            $insert = $conn->prepare("INSERT INTO users (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)");
            $insert->bind_param("sssss", $full_name, $username, $email, $password_hash, $role);
            if ($insert->execute()) {
                $_SESSION['success'] = "Registration successful! Please log in.";
                header("Location: ../index.php");
                exit;
            } else {
                $errors[] = "Registration failed. Please try again.";
            }
            $insert->close();
        }
        $stmt->close();
    }

    // If errors, store them in session and redirect back
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header("Location: ../index.php");
    exit;
} else {
    header("Location: ../index.php");
    exit;
}
?>