<?php
require_once '../config/config.php';
requireRole('lecturer');

$page_title = 'Lecturer Dashboard';

// Get lecturer's data
$courseModel = new Course();
$announcementModel = new Announcement();
$timetableModel = new Timetable();

$lecturer_courses = $courseModel->getAllCourses($_SESSION['user_id']);
$recent_announcements = $announcementModel->getAllAnnouncements($_SESSION['user_id'], 'lecturer');
$recent_announcements = array_slice($recent_announcements, 0, 5);

$announcement_stats = $announcementModel->getAnnouncementStats($_SESSION['user_id']);
$weekly_schedule = $timetableModel->getWeeklyTimetable($_SESSION['user_id'], 'lecturer');

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Welcome back, <?php echo $_SESSION['first_name']; ?>!</h1>
            <p class="text-muted mb-0">Lecturer Dashboard</p>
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
                            <div class="text-xs font-weight-bold text-uppercase mb-1">My Courses</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo count($lecturer_courses); ?></div>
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
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Total Announcements</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo $announcement_stats['total_announcements']; ?></div>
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
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Published</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo $announcement_stats['published_count']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle stats-icon"></i>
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
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Drafts</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo $announcement_stats['draft_count']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-edit stats-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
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
        
        <!-- Recent Announcements -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-bullhorn me-2"></i>Recent Announcements
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_announcements)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No announcements yet</p>
                            <a href="announcements.php?action=add" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Create First Announcement
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_announcements as $announcement): ?>
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($announcement['title']); ?></h6>
                                    <p class="text-muted mb-2"><?php echo substr(htmlspecialchars($announcement['content']), 0, 100) . '...'; ?></p>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-<?php 
                                            echo $announcement['priority'] == 'urgent' ? 'danger' : 
                                                ($announcement['priority'] == 'high' ? 'warning' : 
                                                ($announcement['priority'] == 'medium' ? 'info' : 'secondary')); 
                                        ?> me-2">
                                            <?php echo ucfirst($announcement['priority']); ?>
                                        </span>
                                        <span class="badge bg-<?php echo $announcement['is_published'] ? 'success' : 'secondary'; ?> me-2">
                                            <?php echo $announcement['is_published'] ? 'Published' : 'Draft'; ?>
                                        </span>
                                        <small class="text-muted"><?php echo timeAgo($announcement['created_at']); ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <div class="text-center">
                            <a href="announcements.php" class="btn btn-primary">
                                <i class="fas fa-eye me-2"></i>View All Announcements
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
                    <?php if (empty($lecturer_courses)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-book fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No courses assigned yet</p>
                            <p class="text-muted">Contact the administrator to get courses assigned to you.</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($lecturer_courses as $course): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card h-100 border-left-primary">
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo htmlspecialchars($course['name']); ?></h6>
                                        <p class="card-text">
                                            <strong>Code:</strong> <?php echo htmlspecialchars($course['code']); ?><br>
                                            <strong>Credits:</strong> <?php echo $course['credits']; ?><br>
                                            <strong>Department:</strong> <?php echo htmlspecialchars($course['department_name']); ?>
                                        </p>
                                        <div class="d-flex justify-content-between">
                                            <a href="courses.php?view=<?php echo $course['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye me-1"></i>View
                                            </a>
                                            <a href="announcements.php?course=<?php echo $course['id']; ?>" class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-bullhorn me-1"></i>Announce
                                            </a>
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
                            <a href="announcements.php?action=add" class="btn btn-outline-primary w-100">
                                <i class="fas fa-bullhorn fa-2x mb-2 d-block"></i>
                                Create Announcement
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="timetable.php?action=add" class="btn btn-outline-success w-100">
                                <i class="fas fa-calendar-plus fa-2x mb-2 d-block"></i>
                                Add Timetable Entry
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="students.php" class="btn btn-outline-info w-100">
                                <i class="fas fa-user-graduate fa-2x mb-2 d-block"></i>
                                View My Students
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="courses.php" class="btn btn-outline-warning w-100">
                                <i class="fas fa-book fa-2x mb-2 d-block"></i>
                                Manage Courses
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
