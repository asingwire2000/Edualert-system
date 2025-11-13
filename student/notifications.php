<?php
require_once '../config/config.php';
requireRole('student');

$page_title = 'Notifications';
$announcementModel = new Announcement();

// Mark notification as read if requested
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    $announcementModel->markAsRead($_SESSION['user_id'], $_GET['read']);
    redirect('notifications.php');
}

// Mark all as read if requested
if (isset($_GET['mark_all_read'])) {
    $announcements = $announcementModel->getAllAnnouncements($_SESSION['user_id'], 'student');
    foreach ($announcements as $announcement) {
        $announcementModel->markAsRead($_SESSION['user_id'], $announcement['id']);
    }
    redirect('notifications.php');
}

// Get all announcements for this student using the new method
$announcements = $announcementModel->getStudentNotifications($_SESSION['user_id'], 50);
$unread_count = $announcementModel->getUnreadCount($_SESSION['user_id']);

// Separate read and unread notifications
$unread_announcements = [];
$read_announcements = [];

$database = new Database();
$conn = $database->getConnection();

foreach ($announcements as $announcement) {
    $stmt = $conn->prepare("SELECT id FROM notification_reads WHERE user_id = ? AND announcement_id = ?");
    $stmt->execute([$_SESSION['user_id'], $announcement['id']]);
    $is_read = $stmt->rowCount() > 0;
    
    if ($is_read) {
        $read_announcements[] = $announcement;
    } else {
        $unread_announcements[] = $announcement;
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Notifications</h1>
            <p class="text-muted mb-0">
                <?php echo $unread_count; ?> unread notification<?php echo $unread_count != 1 ? 's' : ''; ?>
            </p>
        </div>
        <?php if ($unread_count > 0): ?>
        <a href="?mark_all_read=1" class="btn btn-outline-primary">
            <i class="fas fa-check-double me-2"></i>Mark All as Read
        </a>
        <?php endif; ?>
    </div>
    
    <?php if (empty($announcements)): ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-bell fa-4x text-muted mb-4"></i>
                <h5 class="text-muted">No notifications yet</h5>
                <p class="text-muted">You'll receive notifications here when your lecturers post announcements.</p>
            </div>
        </div>
    <?php else: ?>
        <!-- Unread Notifications -->
        <?php if (!empty($unread_announcements)): ?>
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h6 class="m-0 font-weight-bold">
                    <i class="fas fa-bell me-2"></i>Unread Notifications (<?php echo count($unread_announcements); ?>)
                </h6>
            </div>
            <div class="card-body p-0">
                <?php foreach ($unread_announcements as $announcement): ?>
                <div class="notification-item border-bottom p-3 bg-light">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center mb-2">
                                <h6 class="mb-0 me-2"><?php echo htmlspecialchars($announcement['title']); ?></h6>
                                <span class="badge bg-danger">New</span>
                                <span class="badge bg-<?php 
                                    echo $announcement['priority'] == 'urgent' ? 'danger' : 
                                        ($announcement['priority'] == 'high' ? 'warning' : 
                                        ($announcement['priority'] == 'medium' ? 'info' : 'secondary')); 
                                ?> ms-2">
                                    <?php echo ucfirst($announcement['priority']); ?>
                                </span>
                                <span class="badge bg-info ms-2">
                                    <?php echo ucfirst($announcement['type']); ?>
                                </span>
                            </div>
                            
                            <div class="notification-content mb-2">
                                <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
                            </div>
                            
                            <div class="notification-meta text-muted">
                                <small>
                                    <i class="fas fa-user me-1"></i>
                                    <?php echo htmlspecialchars($announcement['first_name'] . ' ' . $announcement['last_name']); ?>
                                    <?php if ($announcement['course_name']): ?>
                                    • <i class="fas fa-book me-1"></i><?php echo htmlspecialchars($announcement['course_name']); ?>
                                    <?php endif; ?>
                                    • <i class="fas fa-clock me-1"></i><?php echo formatDateTime($announcement['created_at']); ?>
                                </small>
                            </div>
                        </div>
                        <div class="flex-shrink-0 ms-3">
                            <a href="?read=<?php echo $announcement['id']; ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-check me-1"></i>Mark as Read
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Read Notifications -->
        <?php if (!empty($read_announcements)): ?>
        <div class="card">
            <div class="card-header">
                <h6 class="m-0 font-weight-bold">
                    <i class="fas fa-check-circle me-2"></i>Read Notifications (<?php echo count($read_announcements); ?>)
                </h6>
            </div>
            <div class="card-body p-0">
                <?php foreach ($read_announcements as $announcement): ?>
                <div class="notification-item border-bottom p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center mb-2">
                                <h6 class="mb-0 me-2 text-muted"><?php echo htmlspecialchars($announcement['title']); ?></h6>
                                <span class="badge bg-<?php 
                                    echo $announcement['priority'] == 'urgent' ? 'danger' : 
                                        ($announcement['priority'] == 'high' ? 'warning' : 
                                        ($announcement['priority'] == 'medium' ? 'info' : 'secondary')); 
                                ?>">
                                    <?php echo ucfirst($announcement['priority']); ?>
                                </span>
                                <span class="badge bg-info ms-2">
                                    <?php echo ucfirst($announcement['type']); ?>
                                </span>
                            </div>
                            
                            <div class="notification-content mb-2 text-muted">
                                <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
                            </div>
                            
                            <div class="notification-meta text-muted">
                                <small>
                                    <i class="fas fa-user me-1"></i>
                                    <?php echo htmlspecialchars($announcement['first_name'] . ' ' . $announcement['last_name']); ?>
                                    <?php if ($announcement['course_name']): ?>
                                    • <i class="fas fa-book me-1"></i><?php echo htmlspecialchars($announcement['course_name']); ?>
                                    <?php endif; ?>
                                    • <i class="fas fa-clock me-1"></i><?php echo formatDateTime($announcement['created_at']); ?>
                                </small>
                            </div>
                        </div>
                        <div class="flex-shrink-0 ms-3">
                            <i class="fas fa-check-circle text-success"></i>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.notification-item {
    transition: all 0.3s ease;
}

.notification-item:hover {
    background-color: #f8f9fa !important;
}

.notification-content {
    max-height: 200px;
    overflow-y: auto;
}

.bg-light .notification-content {
    color: #495057 !important;
}
</style>

<?php include '../includes/footer.php'; ?>
