<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if(!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$event_id = isset($data['event_id']) ? (int)$data['event_id'] : 0;

if($event_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid event ID']);
    exit();
}

$db = new Database();
$conn = $db->connect();

// Check if already favorited
$check_stmt = $conn->prepare("SELECT id FROM favorites WHERE user_id = ? AND event_id = ?");
$check_stmt->execute([$_SESSION['user_id'], $event_id]);
$existing = $check_stmt->fetch();

if($existing) {
    // Remove from favorites
    $delete_stmt = $conn->prepare("DELETE FROM favorites WHERE user_id = ? AND event_id = ?");
    $delete_stmt->execute([$_SESSION['user_id'], $event_id]);
    
    echo json_encode(['success' => true, 'favorited' => false]);
} else {
    // Add to favorites
    $insert_stmt = $conn->prepare("INSERT INTO favorites (user_id, event_id) VALUES (?, ?)");
    $insert_stmt->execute([$_SESSION['user_id'], $event_id]);
    
    echo json_encode(['success' => true, 'favorited' => true]);
}
?>