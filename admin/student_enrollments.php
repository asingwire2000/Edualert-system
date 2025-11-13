<?php
require_once '../config/config.php';
requireRole('admin');

$page_title = 'Student Enrollment Overview';

// Initialize models
$courseModel = new Course();
$userModel = new User();
$departmentModel = new Department();

$message = '';
$error = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'bulk_enroll':
            $student_ids = $_POST['student_ids'] ?? [];
            $course_id = sanitizeInput($_POST['bulk_course_id']);
            $success_count = 0;
            $error_count = 0;
            
            foreach ($student_ids as $student_id) {
                $student_id = sanitizeInput($student_id);
                $existing = $courseModel->checkEnrollment($student_id, $course_id);
                if (!$existing) {
                    if ($courseModel->enrollStudent($student_id, $course_id)) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                }
            }
            
            if ($success_count > 0) {
                $message = "Successfully enrolled $success_count students.";
                if ($error_count > 0) {
                    $message .= " $error_count enrollments failed.";
                }
            } else {
                $error = 'No students were enrolled. They may already be enrolled in this course.';
            }
            break;
    }
}

// Get filter parameters
$selected_year_of_study = isset($_GET['year_of_study']) ? (int)$_GET['year_of_study'] : 0;
$selected_department = isset($_GET['department']) ? (int)$_GET['department'] : 0;
$selected_student = isset($_GET['student']) ? (int)$_GET['student'] : 0;

// Get all data
$all_students = $userModel->getUsersByRole('student');
$all_courses = $courseModel->getAllCourses();
$departments = $departmentModel->getAllDepartments();

// Get enrollment statistics
$enrollment_stats = $courseModel->getEnrollmentStatistics();

// Get student enrollment details
$student_enrollments = [];
foreach ($all_students as $student) {
    $student_courses = $courseModel->getStudentCourses($student['id']);
    $student['enrolled_courses'] = $student_courses;
    $student['total_credits'] = array_sum(array_column($student_courses, 'credits'));
    $student['enrollment_count'] = count($student_courses);
    $student_enrollments[] = $student;
}

// Filter students based on criteria
$filtered_students = array_filter($student_enrollments, function($student) use ($selected_year_of_study, $selected_department, $selected_student) {
    if ($selected_student && $student['id'] != $selected_student) return false;
    
    if ($selected_year_of_study || $selected_department) {
        $has_matching_course = false;
        foreach ($student['enrolled_courses'] as $course) {
            $year_match = !$selected_year_of_study || $course['year_of_study'] == $selected_year_of_study;
            $dept_match = !$selected_department || $course['department_id'] == $selected_department;
            if ($year_match && $dept_match) {
                $has_matching_course = true;
                break;
            }
        }
        return $has_matching_course;
    }
    
    return true;
});

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-user-graduate me-2"></i>Student Enrollment Overview
            </h1>
            <p class="text-muted mb-0">Comprehensive view of all student course enrollments</p>
        </div>
        <div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bulkEnrollModal">
                <i class="fas fa-users me-2"></i>Bulk Enrollment
            </button>
            <a href="enrollments.php" class="btn btn-outline-primary">
                <i class="fas fa-list me-2"></i>Detailed Enrollments
            </a>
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

    <!-- Enrollment Statistics -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white mb-1">Total Students</h6>
                            <h4 class="mb-0 text-white"><?php echo count($all_students); ?></h4>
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
                            <h6 class="text-white mb-1">Enrolled Students</h6>
                            <h4 class="mb-0 text-white">
                                <?php echo count(array_filter($student_enrollments, function($s) { return $s['enrollment_count'] > 0; })); ?>
                            </h4>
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
                            <h6 class="text-white mb-1">Total Enrollments</h6>
                            <h4 class="mb-0 text-white">
                                <?php echo array_sum(array_column($student_enrollments, 'enrollment_count')); ?>
                            </h4>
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
                            <h6 class="text-white mb-1">Avg Courses/Student</h6>
                            <h4 class="mb-0 text-white">
                                <?php 
                                $enrolled_students = array_filter($student_enrollments, function($s) { return $s['enrollment_count'] > 0; });
                                echo count($enrolled_students) > 0 ? round(array_sum(array_column($enrolled_students, 'enrollment_count')) / count($enrolled_students), 1) : 0;
                                ?>
                            </h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-chart-line fa-2x"></i>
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
                <i class="fas fa-filter me-2"></i>Filter Students
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Specific Student</label>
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
                <div class="col-md-4">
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

    <!-- Student Enrollments Overview -->
    <div class="row">
        <?php if (empty($filtered_students)): ?>
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-user-graduate fa-4x text-muted mb-4"></i>
                        <h4 class="text-muted">No Students Found</h4>
                        <p class="text-muted">No students match your current filter criteria.</p>
                        <a href="student_enrollments.php" class="btn btn-primary">
                            <i class="fas fa-refresh me-2"></i>Clear Filters
                        </a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($filtered_students as $student): ?>
            <div class="col-lg-6 col-xl-4 mb-4">
                <div class="card student-card h-100">
                    <div class="card-header">
                        <div class="d-flex align-items-center">
                            <div class="student-avatar me-3">
                                <?php echo strtoupper(substr($student['first_name'], 0, 1)); ?>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-0 text-white">
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                </h6>
                                <small class="text-white-50"><?php echo htmlspecialchars($student['email']); ?></small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-light text-dark">
                                    <?php echo $student['enrollment_count']; ?> courses
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Enrollment Summary -->
                        <div class="enrollment-summary mb-3">
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="summary-item">
                                        <h5 class="text-primary mb-0"><?php echo $student['enrollment_count']; ?></h5>
                                        <small class="text-muted">Courses</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="summary-item">
                                        <h5 class="text-success mb-0"><?php echo $student['total_credits']; ?></h5>
                                        <small class="text-muted">Credits</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="summary-item">
                                        <h5 class="text-info mb-0">
                                            <?php 
                                            $departments_enrolled = array_unique(array_filter(array_column($student['enrolled_courses'], 'department_name')));
                                            echo count($departments_enrolled);
                                            ?>
                                        </h5>
                                        <small class="text-muted">Departments</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Enrolled Courses -->
                        <?php if (!empty($student['enrolled_courses'])): ?>
                        <div class="enrolled-courses">
                            <h6 class="mb-2">
                                <i class="fas fa-book me-2"></i>Enrolled Courses
                            </h6>
                            <div class="courses-list">
                                <?php foreach (array_slice($student['enrolled_courses'], 0, 4) as $course): ?>
                                <div class="course-item d-flex justify-content-between align-items-center mb-2">
                                    <div class="flex-grow-1">
                                        <div class="course-name">
                                            <strong><?php echo htmlspecialchars($course['name']); ?></strong>
                                            <span class="badge bg-primary ms-2"><?php echo htmlspecialchars($course['code']); ?></span>
                                        </div>
                                        <div class="course-details">
                                            <small class="text-muted">
                                                Year <?php echo $course['year_of_study']; ?> • 
                                                Semester <?php echo $course['semester']; ?> • 
                                                <?php echo $course['credits']; ?> credits
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                
                                <?php if (count($student['enrolled_courses']) > 4): ?>
                                <div class="text-center">
                                    <small class="text-muted">
                                        +<?php echo count($student['enrolled_courses']) - 4; ?> more courses
                                    </small>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="no-enrollments text-center py-3">
                            <i class="fas fa-book-open fa-2x text-muted mb-2"></i>
                            <p class="text-muted mb-0">No course enrollments</p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <div class="btn-group w-100" role="group">
                            <button class="btn btn-outline-primary btn-sm" onclick="viewStudentDetails(<?php echo $student['id']; ?>)">
                                <i class="fas fa-eye"></i> Details
                            </button>
                            <button class="btn btn-outline-success btn-sm" onclick="enrollStudent(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>')">
                                <i class="fas fa-plus"></i> Enroll
                            </button>
                            <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>" class="btn btn-outline-info btn-sm">
                                <i class="fas fa-envelope"></i> Email
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Bulk Enrollment Modal -->
<div class="modal fade" id="bulkEnrollModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bulk Student Enrollment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="bulk_enroll">
                    
                    <div class="mb-3">
                        <label class="form-label">Select Course</label>
                        <select name="bulk_course_id" class="form-select" required>
                            <option value="">Choose Course</option>
                            <?php foreach ($all_courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>">
                                <?php echo htmlspecialchars($course['name'] . ' (' . $course['code'] . ') - Year ' . $course['year_of_study']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Select Students</label>
                        <div class="students-selection" style="max-height: 300px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 0.375rem; padding: 1rem;">
                            <div class="mb-2">
                                <input type="checkbox" id="selectAllStudents" onchange="toggleAllStudents()">
                                <label for="selectAllStudents" class="form-check-label">
                                    <strong>Select All Students</strong>
                                </label>
                            </div>
                            <hr>
                            <?php foreach ($all_students as $student): ?>
                            <div class="form-check">
                                <input type="checkbox" name="student_ids[]" value="<?php echo $student['id']; ?>" 
                                       class="form-check-input student-checkbox" id="student_<?php echo $student['id']; ?>">
                                <label class="form-check-label" for="student_<?php echo $student['id']; ?>">
                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name'] . ' (' . $student['email'] . ')'); ?>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-users me-2"></i>Enroll Selected Students
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Individual Enrollment Modal -->
<div class="modal fade" id="individualEnrollModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Enroll Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="enrollments.php">
                <div class="modal-body">
                    <input type="hidden" name="action" value="manual_enroll">
                    <input type="hidden" name="student_id" id="enroll_student_id">
                    
                    <div class="alert alert-info">
                        <i class="fas fa-user me-2"></i>
                        Enrolling: <strong id="enroll_student_name"></strong>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Select Course</label>
                        <select name="course_id" class="form-select" required>
                            <option value="">Choose Course</option>
                            <?php foreach ($all_courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>">
                                <?php echo htmlspecialchars($course['name'] . ' (' . $course['code'] . ') - Year ' . $course['year_of_study']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Enroll Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.student-card {
    transition: transform 0.3s, box-shadow 0.3s;
    border: none;
    border-radius: 15px;
    overflow: hidden;
}

.student-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.12);
}

.student-card .card-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
}

.student-avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: rgba(255,255,255,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 1.1rem;
}

.enrollment-summary {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 10px;
}

.summary-item {
    padding: 5px;
}

.course-item {
    padding: 8px;
    background: #f8f9fa;
    border-radius: 8px;
    margin-bottom: 8px;
}

.course-name {
    font-size: 0.9rem;
}

.course-details {
    font-size: 0.8rem;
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
</style>

<script>
function viewStudentDetails(studentId) {
    window.location.href = 'enrollments.php?student=' + studentId;
}

function enrollStudent(studentId, studentName) {
    document.getElementById('enroll_student_id').value = studentId;
    document.getElementById('enroll_student_name').textContent = studentName;
    $('#individualEnrollModal').modal('show');
}

function toggleAllStudents() {
    const selectAll = document.getElementById('selectAllStudents');
    const checkboxes = document.querySelectorAll('.student-checkbox');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll.checked;
    });
}
</script>

<?php include '../includes/footer.php'; ?>
