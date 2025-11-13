<?php
require_once '../config/config.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Only students can access notification count
if ($_SESSION['role'] !== 'student') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit();
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'count':
        $announcementModel = new Announcement();
        $count = $announcementModel->getUnreadCount($_SESSION['user_id']);
        echo json_encode(['count' => (int)$count]);
        break;
        
    case 'list':
        $announcementModel = new Announcement();
        $announcements = $announcementModel->getAllAnnouncements($_SESSION['user_id'], 'student');
        
        // Add read status to each announcement
        $database = new Database();
        $conn = $database->getConnection();
        
        foreach ($announcements as &$announcement) {
            $stmt = $conn->prepare("SELECT id FROM notification_reads WHERE user_id = ? AND announcement_id = ?");
            $stmt->execute([$_SESSION['user_id'], $announcement['id']]);
            $announcement['is_read'] = $stmt->rowCount() > 0;
        }
        
        echo json_encode(['announcements' => $announcements]);
        break;
        
    case 'mark_read':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $announcement_id = $input['announcement_id'] ?? null;
            
            if ($announcement_id) {
                $announcementModel = new Announcement();
                $success = $announcementModel->markAsRead($_SESSION['user_id'], $announcement_id);
                echo json_encode(['success' => $success]);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Missing announcement_id']);
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        break;
        
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;
}
?>
