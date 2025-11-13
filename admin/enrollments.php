<?php
require_once '../config/config.php';
requireRole('admin');

$page_title = 'Student Enrollments';

// Initialize models with error handling
try {
    $courseModel = new Course();
    $userModel = new User();
    $departmentModel = new Department();
} catch (Exception $e) {
    die("Error initializing models: " . $e->getMessage());
}

$message = '';
$error = '';

// Handle enrollment actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'manual_enroll':
            $student_id = sanitizeInput($_POST['student_id']);
            $course_id = sanitizeInput($_POST['course_id']);
            
            $existing = $courseModel->checkEnrollment($student_id, $course_id);
            if ($existing) {
                $error = 'Student is already enrolled in this course.';
            } else {
                if ($courseModel->enrollStudent($student_id, $course_id)) {
                    $message = 'Student enrolled successfully!';
                } else {
                    $error = 'Failed to enroll student.';
                }
            }
            break;
            
        case 'change_status':
            $enrollment_id = sanitizeInput($_POST['enrollment_id']);
            $new_status = sanitizeInput($_POST['new_status']);
            
            if ($courseModel->updateEnrollmentStatus($enrollment_id, $new_status)) {
                $message = 'Enrollment status updated successfully!';
            } else {
                $error = 'Failed to update enrollment status.';
            }
            break;
            
        case 'remove_enrollment':
            $enrollment_id = sanitizeInput($_POST['enrollment_id']);
            
            if ($courseModel->removeEnrollment($enrollment_id)) {
                $message = 'Enrollment removed successfully!';
            } else {
                $error = 'Failed to remove enrollment.';
            }
            break;
    }
}

// Get filter parameters
$selected_course = isset($_GET['course']) ? (int)$_GET['course'] : 0;
$selected_department = isset($_GET['department']) ? (int)$_GET['department'] : 0;
$selected_status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$selected_year_of_study = isset($_GET['year_of_study']) ? (int)$_GET['year_of_study'] : 0;
$selected_student = isset($_GET['student']) ? (int)$_GET['student'] : 0;

// Get data with error handling
try {
    $all_courses = $courseModel->getAllCourses();
    $all_students = $userModel->getUsersByRole('student');
    $departments = $departmentModel->getAllDepartments();
    
    // Get all enrollments with filtering
    $enrollments = $courseModel->getAllEnrollments($selected_course, $selected_department, $selected_status, $selected_year_of_study, $selected_student);
} catch (Exception $e) {
    $error = "Error loading data: " . $e->getMessage();
    $all_courses = [];
    $all_students = [];
    $departments = [];
    $enrollments = [];
}

// Calculate statistics
$total_enrollments = count($enrollments);
$active_enrollments = count(array_filter($enrollments, function($e) { return $e['status'] == 'active'; }));
$unique_students = count(array_unique(array_column($enrollments, 'student_id')));
$unique_courses = count(array_unique(array_column($enrollments, 'course_id')));

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-users-cog me-2"></i>Student Enrollments
            </h1>
            <p class="text-muted mb-0">Manage student course enrollments and track academic progress</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#enrollModal">
            <i class="fas fa-plus me-2"></i>Manual Enrollment
        </button>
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

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white mb-1">Total Enrollments</h6>
                            <h4 class="mb-0 text-white"><?php echo $total_enrollments; ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-clipboard-list fa-2x"></i>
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
                            <h6 class="text-white mb-1">Active Enrollments</h6>
                            <h4 class="mb-0 text-white"><?php echo $active_enrollments; ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-check-circle fa-2x"></i>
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
                            <h6 class="text-white mb-1">Enrolled Students</h6>
                            <h4 class="mb-0 text-white"><?php echo $unique_students; ?></h4>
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
                            <h6 class="text-white mb-1">Courses with Students</h6>
                            <h4 class="mb-0 text-white"><?php echo $unique_courses; ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-book fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-filter me-2"></i>Filter Enrollments
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Student</label>
                    <select name="student" class="form-select">
                        <option value="">All Students</option>
                        <?php foreach ($all_students as $student): ?>
                        <option value="<?php echo $student['id']; ?>" <?php echo $selected_student == $student['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Course</label>
                    <select name="course" class="form-select">
                        <option value="">All Courses</option>
                        <?php foreach ($all_courses as $course): ?>
                        <option value="<?php echo $course['id']; ?>" <?php echo $selected_course == $course['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($course['name'] . ' (' . $course['code'] . ')'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Year of Study</label>
                    <select name="year_of_study" class="form-select">
                        <option value="">All Years</option>
                        <option value="1" <?php echo $selected_year_of_study == 1 ? 'selected' : ''; ?>>Year 1</option>
                        <option value="2" <?php echo $selected_year_of_study == 2 ? 'selected' : ''; ?>>Year 2</option>
                        <option value="3" <?php echo $selected_year_of_study == 3 ? 'selected' : ''; ?>>Year 3</option>
                        <option value="4" <?php echo $selected_year_of_study == 4 ? 'selected' : ''; ?>>Year 4</option>
                        <option value="5" <?php echo $selected_year_of_study == 5 ? 'selected' : ''; ?>>Year 5</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Department</label>
                    <select name="department" class="form-select">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>" <?php echo $selected_department == $dept['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $selected_status == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $selected_status == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="completed" <?php echo $selected_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="dropped" <?php echo $selected_status == 'dropped' ? 'selected' : ''; ?>>Dropped</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-2"></i>Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Enrollments Table -->
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-list me-2"></i>Student Enrollments
                </h5>
                <div>
                    <button class="btn btn-outline-success btn-sm" onclick="exportEnrollments()">
                        <i class="fas fa-download me-2"></i>Export
                    </button>
                    <button class="btn btn-outline-info btn-sm" onclick="generateReport()">
                        <i class="fas fa-chart-bar me-2"></i>Generate Report
                    </button>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="enrollmentsTable">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Year/Semester</th>
                            <th>Department</th>
                            <th>Credits</th>
                            <th>Enrollment Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($enrollments)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="empty-state">
                                    <i class="fas fa-clipboard-list fa-4x text-muted mb-3"></i>
                                    <h5 class="text-muted">No Enrollments Found</h5>
                                    <?php if ($error): ?>
                                        <p class="text-danger">Error: <?php echo htmlspecialchars($error); ?></p>
                                        <p class="text-muted">Please check your database configuration and ensure all required tables exist.</p>
                                        <a href="update_database.php" class="btn btn-primary">
                                            <i class="fas fa-database me-2"></i>Update Database
                                        </a>
                                    <?php else: ?>
                                        <p class="text-muted">No student enrollments match your current filters.</p>
                                        <div class="mt-3">
                                            <a href="enrollments.php" class="btn btn-outline-primary me-2">
                                                <i class="fas fa-refresh me-2"></i>Clear Filters
                                            </a>
                                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#enrollModal">
                                                <i class="fas fa-plus me-2"></i>Create Enrollment
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($enrollments as $enrollment): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="student-avatar me-3">
                                        <?php echo strtoupper(substr($enrollment['student_first_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <strong><?php echo htmlspecialchars($enrollment['student_first_name'] . ' ' . $enrollment['student_last_name']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($enrollment['student_email']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($enrollment['course_name']); ?></strong>
                                    <br><span class="badge bg-primary"><?php echo htmlspecialchars($enrollment['course_code']); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-warning text-dark">Year <?php echo isset($enrollment['year_of_study']) ? $enrollment['year_of_study'] : '1'; ?></span><br>
                                <small class="text-muted">Semester <?php echo isset($enrollment['semester']) ? $enrollment['semester'] : '1'; ?></small><br>
                                <small class="text-muted"><?php echo htmlspecialchars(isset($enrollment['academic_year']) ? $enrollment['academic_year'] : '2024/2025'); ?></small>
                            </td>
                            <td>
                                <?php if ($enrollment['department_name']): ?>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($enrollment['department_name']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?php echo $enrollment['credits']; ?> credits</span>
                            </td>
                            <td>
                                <small><?php echo formatDate($enrollment['enrollment_date']); ?></small>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $enrollment['status'] == 'active' ? 'success' : 
                                        ($enrollment['status'] == 'completed' ? 'primary' : 'warning'); 
                                ?>">
                                    <?php echo ucfirst($enrollment['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="changeStatus(<?php echo $enrollment['enrollment_id']; ?>, '<?php echo $enrollment['status']; ?>')"
                                            title="Change Status">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-info" 
                                            onclick="viewDetails(<?php echo $enrollment['student_id']; ?>, <?php echo $enrollment['course_id']; ?>)"
                                            title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" 
                                            onclick="removeEnrollment(<?php echo $enrollment['enrollment_id']; ?>)"
                                            title="Remove Enrollment">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Manual Enrollment Modal -->
<div class="modal fade" id="enrollModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Manual Student Enrollment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="manual_enroll">
                    
                    <div class="mb-3">
                        <label class="form-label">Select Student</label>
                        <select name="student_id" class="form-select" required>
                            <option value="">Choose Student</option>
                            <?php foreach ($all_students as $student): ?>
                            <option value="<?php echo $student['id']; ?>">
                                <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name'] . ' (' . $student['email'] . ')'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Select Course</label>
                        <select name="course_id" class="form-select" required>
                            <option value="">Choose Course</option>
                            <?php foreach ($all_courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>">
                                <?php echo htmlspecialchars($course['name'] . ' (' . $course['code'] . ') - ' . $course['credits'] . ' credits'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Enroll Student
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Status Change Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Change Enrollment Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="change_status">
                    <input type="hidden" name="enrollment_id" id="status_enrollment_id">
                    
                    <div class="mb-3">
                        <label class="form-label">New Status</label>
                        <select name="new_status" class="form-select" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Remove Enrollment Modal -->
<div class="modal fade" id="removeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Remove Enrollment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="remove_enrollment">
                    <input type="hidden" name="enrollment_id" id="remove_enrollment_id">
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Warning:</strong> This action will permanently remove the student's enrollment from this course. This cannot be undone.
                    </div>
                    
                    <p>Are you sure you want to remove this enrollment?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash me-2"></i>Remove Enrollment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.student-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 1rem;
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

.btn-group .btn {
    border-radius: 5px !important;
    margin-right: 2px;
}

.empty-state {
    padding: 2rem;
}

.empty-state i {
    opacity: 0.5;
}
</style>

<script>
$(document).ready(function() {
    $('#enrollmentsTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[4, 'desc']] // Sort by enrollment date
    });
});

function changeStatus(enrollmentId, currentStatus) {
    document.getElementById('status_enrollment_id').value = enrollmentId;
    $('#statusModal').modal('show');
}

function viewDetails(studentId, courseId) {
    window.location.href = 'student_enrollments.php?student=' + studentId;
}

function removeEnrollment(enrollmentId) {
    document.getElementById('remove_enrollment_id').value = enrollmentId;
    $('#removeModal').modal('show');
}

function exportEnrollments() {
    // Implement export functionality
    alert('Export enrollments - Coming soon!');
}

function generateReport() {
    // Implement report generation
    alert('Generate report - Coming soon!');
}
</script>

<?php include '../includes/footer.php'; ?>
