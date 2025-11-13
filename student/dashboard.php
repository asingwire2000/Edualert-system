<?php
require_once '../config/config.php';
requireRole('student');

$page_title = 'Student Dashboard';

// Get student's data
$courseModel = new Course();
$announcementModel = new Announcement();
$timetableModel = new Timetable();

$student_courses = $courseModel->getStudentCourses($_SESSION['user_id']);
$recent_announcements = $announcementModel->getAllAnnouncements($_SESSION['user_id'], 'student');
$recent_announcements = array_slice($recent_announcements, 0, 5);

$unread_count = $announcementModel->getUnreadCount($_SESSION['user_id']);
$weekly_schedule = $timetableModel->getWeeklyTimetable($_SESSION['user_id'], 'student');

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Welcome back, <?php echo $_SESSION['first_name']; ?>!</h1>
            <p class="text-muted mb-0">Student Dashboard</p>
        </div>
        <div class="text-muted">
            <i class="fas fa-calendar me-2"></i>
            <?php echo date('l, F j, Y'); ?>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Enrolled Courses</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo count($student_courses); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-book stats-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Unread Notifications</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo $unread_count; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-bell stats-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Total Announcements</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo count($recent_announcements); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-bullhorn stats-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <?php 
                            $today = date('l');
                            $today_classes = isset($weekly_schedule[$today]) ? count($weekly_schedule[$today]) : 0;
                            ?>
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Today's Classes</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo $today_classes; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-day stats-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php if ($unread_count > 0): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <i class="fas fa-bell me-2"></i>
        You have <strong><?php echo $unread_count; ?></strong> unread notification<?php echo $unread_count > 1 ? 's' : ''; ?>.
        <a href="notifications.php" class="alert-link">View all notifications</a>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Today's Schedule -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-calendar-day me-2"></i>Today's Schedule - <?php echo date('l'); ?>
                    </h6>
                </div>
                <div class="card-body">
                    <?php 
                    $today = date('l');
                    $today_schedule = isset($weekly_schedule[$today]) ? $weekly_schedule[$today] : [];
                    ?>
                    
                    <?php if (empty($today_schedule)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No classes scheduled for today</p>
                            <p class="text-muted">Enjoy your free day!</p>
                        </div>
                    <?php else: ?>
                        <div class="timeline">
                            <?php foreach ($today_schedule as $class): ?>
                            <div class="timeline-item mb-3">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <div class="bg-primary text-white rounded-circle p-2 text-center" style="width: 50px; height: 50px; line-height: 30px;">
                                            <i class="fas fa-clock"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="card border-left-primary">
                                            <div class="card-body py-2">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($class['course_name']); ?></h6>
                                                <p class="text-muted mb-1">
                                                    <i class="fas fa-user me-1"></i>
                                                    <?php echo htmlspecialchars($class['first_name'] . ' ' . $class['last_name']); ?>
                                                </p>
                                                <p class="text-muted mb-1">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo date('g:i A', strtotime($class['start_time'])); ?> - 
                                                    <?php echo date('g:i A', strtotime($class['end_time'])); ?>
                                                </p>
                                                <?php if ($class['room']): ?>
                                                <p class="text-muted mb-0">
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    Room: <?php echo htmlspecialchars($class['room']); ?>
                                                </p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="text-center mt-3">
                        <a href="timetable.php" class="btn btn-primary">
                            <i class="fas fa-calendar me-2"></i>View Full Timetable
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Notifications -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-bell me-2"></i>Recent Notifications
                    </h6>
                    <?php if ($unread_count > 0): ?>
                    <span class="badge bg-danger"><?php echo $unread_count; ?> unread</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_announcements)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-bell fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No notifications yet</p>
                            <p class="text-muted">You'll see announcements from your lecturers here.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_announcements as $announcement): ?>
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1">
                                        <?php echo htmlspecialchars($announcement['title']); ?>
                                        <?php 
                                        // Check if this announcement is unread
                                        $stmt = $database->getConnection()->prepare("SELECT id FROM notification_reads WHERE user_id = ? AND announcement_id = ?");
                                        $stmt->execute([$_SESSION['user_id'], $announcement['id']]);
                                        $is_read = $stmt->rowCount() > 0;
                                        ?>
                                        <?php if (!$is_read): ?>
                                        <span class="badge bg-danger ms-2">New</span>
                                        <?php endif; ?>
                                    </h6>
                                    <p class="text-muted mb-2"><?php echo substr(htmlspecialchars($announcement['content']), 0, 100) . '...'; ?></p>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-<?php 
                                            echo $announcement['priority'] == 'urgent' ? 'danger' : 
                                                ($announcement['priority'] == 'high' ? 'warning' : 
                                                ($announcement['priority'] == 'medium' ? 'info' : 'secondary')); 
                                        ?> me-2">
                                            <?php echo ucfirst($announcement['priority']); ?>
                                        </span>
                                        <span class="badge bg-info me-2">
                                            <?php echo ucfirst($announcement['type']); ?>
                                        </span>
                                        <small class="text-muted">
                                            by <?php echo htmlspecialchars($announcement['first_name'] . ' ' . $announcement['last_name']); ?> • 
                                            <?php echo timeAgo($announcement['created_at']); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <div class="text-center">
                            <a href="notifications.php" class="btn btn-primary">
                                <i class="fas fa-bell me-2"></i>View All Notifications
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- My Courses -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-book me-2"></i>My Courses
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (empty($student_courses)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-book fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No courses enrolled yet</p>
                            <p class="text-muted">Contact the administrator to get enrolled in courses.</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($student_courses as $course): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card h-100 border-left-primary">
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo htmlspecialchars($course['name']); ?></h6>
                                        <p class="card-text">
                                            <strong>Code:</strong> <?php echo htmlspecialchars($course['code']); ?><br>
                                            <strong>Credits:</strong> <?php echo $course['credits']; ?><br>
                                            <strong>Lecturer:</strong> <?php echo htmlspecialchars($course['first_name'] . ' ' . $course['last_name']); ?><br>
                                            <strong>Department:</strong> <?php echo htmlspecialchars($course['department_name']); ?>
                                        </p>
                                        <div class="d-flex justify-content-between">
                                            <span class="badge bg-<?php echo $course['enrollment_status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($course['enrollment_status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-bolt me-2"></i>Quick Actions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <a href="notifications.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-bell fa-2x mb-2 d-block"></i>
                                View Notifications
                                <?php if ($unread_count > 0): ?>
                                <span class="badge bg-danger"><?php echo $unread_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="timetable.php" class="btn btn-outline-success w-100">
                                <i class="fas fa-calendar fa-2x mb-2 d-block"></i>
                                View Timetable
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="courses.php" class="btn btn-outline-info w-100">
                                <i class="fas fa-book fa-2x mb-2 d-block"></i>
                                My Courses
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="../profile.php" class="btn btn-outline-warning w-100">
                                <i class="fas fa-user-cog fa-2x mb-2 d-block"></i>
                                Profile Settings
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.border-left-primary {
    border-left: 4px solid #667eea !important;
}

.timeline-item {
    position: relative;
}

.timeline-item:not(:last-child)::after {
    content: '';
    position: absolute;
    left: 24px;
    top: 50px;
    width: 2px;
    height: calc(100% - 20px);
    background: #e9ecef;
}
</style>

<?php include '../includes/footer.php'; ?>
