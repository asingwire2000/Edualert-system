<?php
require_once '../config/config.php';
requireRole('lecturer');

$page_title = 'My Course Assignments';

// Initialize models
$courseModel = new Course();
$userModel = new User();
$timetableModel = new Timetable();

// Get lecturer's assigned courses
$lecturer_courses = $courseModel->getAllCourses($_SESSION['user_id']);
$lecturer_info = $userModel->getUserById($_SESSION['user_id']);

// Get timetable for lecturer's courses
$timetable_entries = [];
foreach ($lecturer_courses as $course) {
    $course_timetable = $timetableModel->getTimetable($_SESSION['user_id'], 'lecturer');
    $timetable_entries = array_merge($timetable_entries, $course_timetable);
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-chalkboard-teacher me-2"></i>My Course Assignments
            </h1>
            <p class="text-muted mb-0">Courses assigned to you by the administrator</p>
        </div>
        <div class="lecturer-info">
            <div class="d-flex align-items-center">
                <div class="lecturer-avatar me-3">
                    <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1)); ?>
                </div>
                <div>
                    <strong><?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></strong>
                    <br><small class="text-muted">Lecturer</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Assignment Summary -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white mb-1">Assigned Courses</h6>
                            <h4 class="mb-0 text-white"><?php echo count($lecturer_courses); ?></h4>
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
                            <h4 class="mb-0 text-white"><?php echo array_sum(array_column($lecturer_courses, 'credits')); ?></h4>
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
                            <h6 class="text-white mb-1">Scheduled Classes</h6>
                            <h4 class="mb-0 text-white"><?php echo count($timetable_entries); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-calendar-alt fa-2x"></i>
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
                                <?php echo count(array_filter($lecturer_courses, function($c) { return $c['is_active']; })); ?>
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

    <?php if (empty($lecturer_courses)): ?>
        <!-- No Assignments -->
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-clipboard-list fa-4x text-muted mb-4"></i>
                <h4 class="text-muted">No Course Assignments</h4>
                <p class="text-muted mb-4">
                    You don't have any courses assigned to you yet. The administrator needs to assign courses to your account.
                </p>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>What to do:</strong> Contact your administrator to get courses assigned to your lecturer account.
                </div>
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- Course Assignments Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-list me-2"></i>Course Assignment Details
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="assignmentsTable">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Department</th>
                                <th>Credits</th>
                                <th>Semester</th>
                                <th>Academic Year</th>
                                <th>Status</th>
                                <th>Assignment Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lecturer_courses as $course): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($course['name']); ?></strong>
                                        <br>
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($course['code']); ?></span>
                                    </div>
                                    <small class="text-muted d-block mt-1">
                                        <?php echo htmlspecialchars(substr($course['description'], 0, 60)); ?>
                                        <?php if (strlen($course['description']) > 60) echo '...'; ?>
                                    </small>
                                </td>
                                <td>
                                    <?php if ($course['department_name']): ?>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($course['department_name']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo $course['credits']; ?> credits</span>
                                </td>
                                <td>
                                    <span class="badge bg-warning text-dark">Semester <?php echo $course['semester']; ?></span>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($course['academic_year']); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $course['is_active'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $course['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php echo formatDate($course['created_at']); ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="courses.php" class="btn btn-sm btn-outline-primary" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="timetable.php?course=<?php echo $course['id']; ?>" class="btn btn-sm btn-outline-info" title="View Schedule">
                                            <i class="fas fa-calendar"></i>
                                        </a>
                                        <a href="announcements.php?course=<?php echo $course['id']; ?>" class="btn btn-sm btn-outline-success" title="Announcements">
                                            <i class="fas fa-bullhorn"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-bolt me-2"></i>Quick Actions
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="courses.php" class="btn btn-outline-primary">
                                <i class="fas fa-book me-2"></i>View All My Courses
                            </a>
                            <a href="timetable.php" class="btn btn-outline-info">
                                <i class="fas fa-calendar-alt me-2"></i>Manage My Timetable
                            </a>
                            <a href="announcements.php" class="btn btn-outline-success">
                                <i class="fas fa-bullhorn me-2"></i>Create Announcement
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-info-circle me-2"></i>Assignment Information
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="small">
                            <p><strong>Assignment Status:</strong> 
                                <span class="text-success">Active Lecturer</span>
                            </p>
                            <p><strong>Total Teaching Load:</strong> 
                                <?php echo array_sum(array_column($lecturer_courses, 'credits')); ?> credits
                            </p>
                            <p><strong>Departments:</strong> 
                                <?php 
                                $departments = array_unique(array_filter(array_column($lecturer_courses, 'department_name')));
                                echo count($departments) . ' department(s)';
                                ?>
                            </p>
                            <p class="mb-0"><strong>Last Updated:</strong> 
                                <?php echo formatDateTime(date('Y-m-d H:i:s')); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.lecturer-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 1.2rem;
}

.stats-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    border-radius: 15px;
    transition: transform 0.3s;
}

.stats-card:hover {
    transform: translateY(-2px);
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

.btn-group .btn {
    border-radius: 5px !important;
    margin-right: 2px;
}
</style>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#assignmentsTable').DataTable({
        responsive: true,
        pageLength: 10,
        order: [[0, 'asc']] // Sort by course name
    });
});
</script>

<?php include '../includes/footer.php'; ?>
