<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$category = $_POST['category'] ?? 'other';
$rating = intval($_POST['rating'] ?? 0);
$message = trim($_POST['message'] ?? '');

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Message is required']);
    exit;
}
if ($rating < 0 || $rating > 5) $rating = null;

$stmt = $conn->prepare("INSERT INTO feedback (user_id, category, rating, message) VALUES (?, ?, ?, ?)");
$stmt->bind_param("isis", $user_id, $category, $rating, $message);
if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $stmt->error]);
}
$stmt->close();
?>