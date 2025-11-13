<?php
require_once '../config/config.php';
requireRole('lecturer');

$page_title = 'My Courses';

// Initialize models
$courseModel = new Course();
$userModel = new User();
$timetableModel = new Timetable();

$message = '';
$error = '';

// Get lecturer's courses
$lecturer_courses = $courseModel->getAllCourses($_SESSION['user_id']);
$lecturer_timetable = $timetableModel->getTimetable($_SESSION['user_id'], 'lecturer');

// Get students enrolled in lecturer's courses
$enrolled_students = [];
foreach ($lecturer_courses as $course) {
    try {
        $students = $courseModel->getStudentsByCourse($course['id']);
        $enrolled_students[$course['id']] = $students;
    } catch (Exception $e) {
        $enrolled_students[$course['id']] = [];
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">
            <i class="fas fa-book me-2"></i>My Assigned Courses
        </h1>
        <div class="text-muted">
            <i class="fas fa-user-tie me-2"></i>
            <?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Course Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white mb-1">Total Courses</h6>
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
                            <h6 class="text-white mb-1">Total Students</h6>
                            <h4 class="mb-0 text-white"><?php echo array_sum(array_map('count', $enrolled_students)); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-user-graduate fa-2x"></i>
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
                            <h6 class="text-white mb-1">Classes This Week</h6>
                            <h4 class="mb-0 text-white"><?php echo count($lecturer_timetable); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-calendar-alt fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($lecturer_courses)): ?>
        <!-- No Courses Assigned -->
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-book fa-4x text-muted mb-4"></i>
                <h4 class="text-muted">No Courses Assigned</h4>
                <p class="text-muted">You don't have any courses assigned yet. Please contact the administrator to get courses assigned to you.</p>
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- Courses Grid -->
        <div class="row">
            <?php foreach ($lecturer_courses as $course): ?>
            <div class="col-lg-6 col-xl-4 mb-4">
                <div class="card course-card h-100">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h5 class="mb-1"><?php echo htmlspecialchars($course['name']); ?></h5>
                                <span class="badge bg-primary"><?php echo htmlspecialchars($course['code']); ?></span>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-info"><?php echo $course['credits']; ?> Credits</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">
                            <?php echo htmlspecialchars(substr($course['description'], 0, 100)); ?>
                            <?php if (strlen($course['description']) > 100) echo '...'; ?>
                        </p>
                        
                        <div class="course-info mb-3">
                            <div class="row text-sm">
                                <div class="col-6">
                                    <strong>Department:</strong><br>
                                    <span class="text-muted"><?php echo htmlspecialchars($course['department_name'] ?? 'Not assigned'); ?></span>
                                </div>
                                <div class="col-6">
                                    <strong>Semester:</strong><br>
                                    <span class="text-muted">Semester <?php echo $course['semester']; ?></span>
                                </div>
                            </div>
                            <div class="row text-sm mt-2">
                                <div class="col-6">
                                    <strong>Academic Year:</strong><br>
                                    <span class="text-muted"><?php echo htmlspecialchars($course['academic_year']); ?></span>
                                </div>
                                <div class="col-6">
                                    <strong>Status:</strong><br>
                                    <span class="badge bg-<?php echo $course['is_active'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $course['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="students-info mb-3">
                            <strong>Enrolled Students:</strong>
                            <span class="badge bg-warning text-dark">
                                <?php echo count($enrolled_students[$course['id']] ?? []); ?> students
                            </span>
                            
                            <?php if (!empty($enrolled_students[$course['id']])): ?>
                                <div class="mt-2">
                                    <small class="text-muted">Recent students:</small>
                                    <div class="student-avatars mt-1">
                                        <?php 
                                        $students = array_slice($enrolled_students[$course['id']], 0, 5);
                                        foreach ($students as $student): 
                                        ?>
                                            <div class="student-avatar" title="<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>">
                                                <?php echo strtoupper(substr($student['first_name'], 0, 1)); ?>
                                            </div>
                                        <?php endforeach; ?>
                                        <?php if (count($enrolled_students[$course['id']]) > 5): ?>
                                            <div class="student-avatar more">
                                                +<?php echo count($enrolled_students[$course['id']]) - 5; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="btn-group w-100" role="group">
                            <button class="btn btn-outline-primary btn-sm view-students" 
                                    data-course-id="<?php echo $course['id']; ?>"
                                    data-course-name="<?php echo htmlspecialchars($course['name']); ?>">
                                <i class="fas fa-users"></i> Students
                            </button>
                            <a href="timetable.php?course=<?php echo $course['id']; ?>" class="btn btn-outline-info btn-sm">
                                <i class="fas fa-calendar"></i> Schedule
                            </a>
                            <a href="announcements.php?course=<?php echo $course['id']; ?>" class="btn btn-outline-success btn-sm">
                                <i class="fas fa-bullhorn"></i> Announce
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Students Modal -->
<div class="modal fade" id="studentsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Enrolled Students</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="studentsContent">
                    <!-- Students list will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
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

.student-avatars {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}

.student-avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 0.75rem;
    cursor: pointer;
}

.student-avatar.more {
    background: #6c757d;
    font-size: 0.65rem;
}

.course-info {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 10px;
}

.text-sm {
    font-size: 0.875rem;
}

.stats-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    border-radius: 15px;
}
</style>

<script>
$(document).ready(function() {
    // View students modal
    $('.view-students').click(function() {
        const courseId = $(this).data('course-id');
        const courseName = $(this).data('course-name');
        
        $('#studentsModal .modal-title').text('Students in ' + courseName);
        
        // Load students data
        const students = <?php echo json_encode($enrolled_students); ?>[courseId] || [];
        
        let studentsHtml = '';
        if (students.length === 0) {
            studentsHtml = '<p class="text-muted text-center">No students enrolled in this course yet.</p>';
        } else {
            studentsHtml = '<div class="table-responsive"><table class="table table-hover"><thead><tr><th>Name</th><th>Email</th><th>Status</th></tr></thead><tbody>';
            
            students.forEach(function(student) {
                studentsHtml += '<tr>';
                studentsHtml += '<td><div class="d-flex align-items-center">';
                studentsHtml += '<div class="student-avatar me-3">' + student.first_name.charAt(0).toUpperCase() + '</div>';
                studentsHtml += student.first_name + ' ' + student.last_name + '</div></td>';
                studentsHtml += '<td>' + student.email + '</td>';
                studentsHtml += '<td><span class="badge bg-success">Active</span></td>';
                studentsHtml += '</tr>';
            });
            
            studentsHtml += '</tbody></table></div>';
        }
        
        $('#studentsContent').html(studentsHtml);
        $('#studentsModal').modal('show');
    });
});
</script>

<?php include '../includes/footer.php'; ?>
