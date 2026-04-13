<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id']) || $_SESSION['admin_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = intval($_GET['user_id'] ?? 0);
if ($user_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit;
}

$sql = "SELECT 
            c.challenge_id,
            c.title,
            c.description,
            c.difficulty,
            cp.completed,
            cp.completed_at
        FROM challenges c
        LEFT JOIN challenge_progress cp ON c.challenge_id = cp.challenge_id AND cp.user_id = ?
        ORDER BY FIELD(c.difficulty, 'easy','medium','hard'), c.challenge_id";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$challenges = [];
while ($row = $result->fetch_assoc()) {
    $challenges[] = [
        'title' => $row['title'],
        'description' => $row['description'],
        'difficulty' => $row['difficulty'],
        'completed' => (bool)$row['completed'],
        'completed_at' => $row['completed_at']
    ];
}
$stmt->close();

echo json_encode(['success' => true, 'challenges' => $challenges]);
?>