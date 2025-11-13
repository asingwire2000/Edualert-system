<?php
require_once '../config/config.php';
requireRole('student');

$page_title = 'My Enrolled Courses';

// Initialize models
$courseModel = new Course();
$announcementModel = new Announcement();
$timetableModel = new Timetable();

// Get student's enrolled courses
$enrolled_courses = $courseModel->getStudentCourses($_SESSION['user_id']);

// Get course announcements for each course
$course_announcements = [];
foreach ($enrolled_courses as $course) {
    $course_announcements[$course['id']] = $announcementModel->getCourseAnnouncements($course['id'], 3);
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-graduation-cap me-2"></i>My Enrolled Courses
            </h1>
            <p class="text-muted mb-0">Courses you are currently enrolled in</p>
        </div>
        <div>
            <a href="courses.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Browse More Courses
            </a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white mb-1">Enrolled Courses</h6>
                            <h4 class="mb-0 text-white"><?php echo count($enrolled_courses); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-book fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white mb-1">Total Credits</h6>
                            <h4 class="mb-0 text-white"><?php echo array_sum(array_column($enrolled_courses, 'credits')); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-graduation-cap fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white mb-1">Departments</h6>
                            <h4 class="mb-0 text-white">
                                <?php 
                                $departments = array_unique(array_filter(array_column($enrolled_courses, 'department_name')));
                                echo count($departments);
                                ?>
                            </h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-building fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white mb-1">Active Status</h6>
                            <h4 class="mb-0 text-white">
                                <?php echo count(array_filter($enrolled_courses, function($c) { return $c['enrollment_status'] == 'active'; })); ?>
                            </h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($enrolled_courses)): ?>
        <!-- No Enrolled Courses -->
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-graduation-cap fa-4x text-muted mb-4"></i>
                <h4 class="text-muted">No Enrolled Courses</h4>
                <p class="text-muted mb-4">You haven't enrolled in any courses yet. Browse available courses and start your academic journey!</p>
                <a href="courses.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-search me-2"></i>Browse Available Courses
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- Enrolled Courses -->
        <div class="row">
            <?php foreach ($enrolled_courses as $course): ?>
            <div class="col-lg-6 col-xl-4 mb-4">
                <div class="card course-card h-100">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h5 class="mb-1 text-white"><?php echo htmlspecialchars($course['name']); ?></h5>
                                <span class="badge bg-light text-dark"><?php echo htmlspecialchars($course['code']); ?></span>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-success">
                                    <i class="fas fa-check me-1"></i>Enrolled
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">
                            <?php echo htmlspecialchars(substr($course['description'], 0, 100)); ?>
                            <?php if (strlen($course['description']) > 100) echo '...'; ?>
                        </p>
                        
                        <div class="course-details mb-3">
                            <div class="row text-sm">
                                <div class="col-6">
                                    <strong>Department:</strong><br>
                                    <span class="text-muted"><?php echo htmlspecialchars($course['department_name'] ?? 'Not assigned'); ?></span>
                                </div>
                                <div class="col-6">
                                    <strong>Credits:</strong><br>
                                    <span class="badge bg-info"><?php echo $course['credits']; ?> credits</span>
                                </div>
                            </div>
                            <div class="row text-sm mt-2">
                                <div class="col-4">
                                    <strong>Year of Study:</strong><br>
                                    <span class="badge bg-warning text-dark">Year <?php echo $course['year_of_study']; ?></span>
                                </div>
                                <div class="col-4">
                                    <strong>Semester:</strong><br>
                                    <span class="text-muted">Semester <?php echo $course['semester']; ?></span>
                                </div>
                                <div class="col-4">
                                    <strong>Academic Year:</strong><br>
                                    <span class="text-muted"><?php echo htmlspecialchars($course['academic_year']); ?></span>
                                </div>
                            </div>
                            <?php if ($course['lecturer_name']): ?>
                            <div class="row text-sm mt-2">
                                <div class="col-12">
                                    <strong>Lecturer:</strong><br>
                                    <div class="d-flex align-items-center">
                                        <div class="lecturer-avatar me-2">
                                            <?php echo strtoupper(substr($course['first_name'], 0, 1)); ?>
                                        </div>
                                        <span class="text-muted"><?php echo htmlspecialchars($course['lecturer_name']); ?></span>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Recent Announcements -->
                        <?php if (!empty($course_announcements[$course['id']])): ?>
                        <div class="recent-announcements mb-3">
                            <strong class="text-sm">Recent Announcements:</strong>
                            <div class="mt-2">
                                <?php foreach (array_slice($course_announcements[$course['id']], 0, 2) as $announcement): ?>
                                <div class="announcement-item">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-bullhorn text-primary me-2"></i>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars(substr($announcement['title'], 0, 40)); ?>
                                            <?php if (strlen($announcement['title']) > 40) echo '...'; ?>
                                        </small>
                                    </div>
                                    <small class="text-muted ms-4">
                                        <?php echo formatDate($announcement['created_at']); ?>
                                    </small>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <div class="btn-group w-100" role="group">
                            <a href="timetable.php?course=<?php echo $course['id']; ?>" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-calendar"></i> Schedule
                            </a>
                            <a href="notifications.php?course=<?php echo $course['id']; ?>" class="btn btn-outline-info btn-sm">
                                <i class="fas fa-bell"></i> Notifications
                            </a>
                            <button class="btn btn-outline-success btn-sm" onclick="viewCourseDetails(<?php echo $course['id']; ?>)">
                                <i class="fas fa-info-circle"></i> Details
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Academic Summary -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-pie me-2"></i>Academic Summary
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6">
                                <div class="text-center">
                                    <h4 class="text-primary"><?php echo count($enrolled_courses); ?></h4>
                                    <small class="text-muted">Total Courses</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="text-center">
                                    <h4 class="text-success"><?php echo array_sum(array_column($enrolled_courses, 'credits')); ?></h4>
                                    <small class="text-muted">Total Credits</small>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="small">
                            <p><strong>Departments:</strong> 
                                <?php 
                                $departments = array_unique(array_filter(array_column($enrolled_courses, 'department_name')));
                                echo implode(', ', $departments);
                                ?>
                            </p>
                            <p class="mb-0"><strong>Enrollment Status:</strong> 
                                <span class="text-success">Active Student</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-clock me-2"></i>Recent Activity
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="activity-list">
                            <?php 
                            $all_announcements = [];
                            foreach ($course_announcements as $course_id => $announcements) {
                                foreach ($announcements as $announcement) {
                                    $announcement['course_id'] = $course_id;
                                    $all_announcements[] = $announcement;
                                }
                            }
                            usort($all_announcements, function($a, $b) {
                                return strtotime($b['created_at']) - strtotime($a['created_at']);
                            });
                            $recent_announcements = array_slice($all_announcements, 0, 5);
                            ?>
                            
                            <?php if (empty($recent_announcements)): ?>
                                <p class="text-muted text-center">No recent activity</p>
                            <?php else: ?>
                                <?php foreach ($recent_announcements as $announcement): ?>
                                <div class="activity-item d-flex align-items-center mb-2">
                                    <i class="fas fa-bullhorn text-primary me-3"></i>
                                    <div class="flex-grow-1">
                                        <div class="small">
                                            <strong><?php echo htmlspecialchars(substr($announcement['title'], 0, 30)); ?></strong>
                                            <?php if (strlen($announcement['title']) > 30) echo '...'; ?>
                                        </div>
                                        <div class="text-muted small">
                                            <?php echo formatDate($announcement['created_at']); ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.course-card {
    transition: transform 0.3s, box-shadow 0.3s;
    border: none;
    border-radius: 15px;
    overflow: hidden;
}

.course-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}

.course-card .card-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
}

.lecturer-avatar {
    width: 25px;
    height: 25px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 0.75rem;
}

.course-details {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 10px;
}

.recent-announcements {
    background: #e3f2fd;
    padding: 10px;
    border-radius: 8px;
    border-left: 4px solid #2196f3;
}

.announcement-item {
    margin-bottom: 5px;
}

.text-sm {
    font-size: 0.875rem;
}

.stats-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    border-radius: 15px;
}

.card {
    border: none;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
}

.card-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 15px 15px 0 0 !important;
}

.activity-item {
    padding: 8px;
    border-radius: 5px;
    transition: background-color 0.3s;
}

.activity-item:hover {
    background-color: #f8f9fa;
}
</style>

<script>
function viewCourseDetails(courseId) {
    // Implement course details view
    alert('Course details view - Course ID: ' + courseId);
}
</script>

<?php include '../includes/footer.php'; ?>
