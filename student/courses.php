<?php
require_once '../config/config.php';
requireRole('student');

$page_title = 'Available Courses';

// Initialize models
$courseModel = new Course();
$userModel = new User();

$message = '';
$error = '';

// Handle enrollment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'enroll') {
        $course_id = sanitizeInput($_POST['course_id']);
        
        // Check if already enrolled
        $existing_enrollment = $courseModel->checkEnrollment($_SESSION['user_id'], $course_id);
        
        if ($existing_enrollment) {
            $error = 'You are already enrolled in this course.';
        } else {
            if ($courseModel->enrollStudent($_SESSION['user_id'], $course_id)) {
                $message = 'Successfully enrolled in the course!';
            } else {
                $error = 'Failed to enroll in the course. Please try again.';
            }
        }
    } elseif ($_POST['action'] == 'unenroll') {
        $course_id = sanitizeInput($_POST['course_id']);
        
        if ($courseModel->unenrollStudent($_SESSION['user_id'], $course_id)) {
            $message = 'Successfully unenrolled from the course.';
        } else {
            $error = 'Failed to unenroll from the course.';
        }
    }
}

// Get filter parameters
$selected_semester = isset($_GET['semester']) ? (int)$_GET['semester'] : 0;
$selected_year_of_study = isset($_GET['year_of_study']) ? (int)$_GET['year_of_study'] : 0;
$selected_year = isset($_GET['year']) ? sanitizeInput($_GET['year']) : '';
$selected_department = isset($_GET['department']) ? (int)$_GET['department'] : 0;

// Get available courses
$all_courses = $courseModel->getAllCourses();
$student_enrollments = $courseModel->getStudentCourses($_SESSION['user_id']);
$enrolled_course_ids = array_column($student_enrollments, 'id');

// Get departments for filter
$departmentModel = new Department();
$departments = $departmentModel->getAllDepartments();

// Filter courses
$filtered_courses = array_filter($all_courses, function($course) use ($selected_semester, $selected_year_of_study, $selected_year, $selected_department) {
    $semester_match = !$selected_semester || $course['semester'] == $selected_semester;
    $year_of_study_match = !$selected_year_of_study || $course['year_of_study'] == $selected_year_of_study;
    $year_match = !$selected_year || $course['academic_year'] == $selected_year;
    $department_match = !$selected_department || $course['department_id'] == $selected_department;
    $is_active = $course['is_active'];
    
    return $semester_match && $year_of_study_match && $year_match && $department_match && $is_active;
});

// Get unique academic years and semesters
$academic_years = array_unique(array_column($all_courses, 'academic_year'));
$semesters = array_unique(array_column($all_courses, 'semester'));
sort($academic_years);
sort($semesters);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-book-open me-2"></i>Available Courses
            </h1>
            <p class="text-muted mb-0">Browse and enroll in courses for your academic program</p>
        </div>
        <div>
            <a href="my_courses.php" class="btn btn-outline-primary">
                <i class="fas fa-graduation-cap me-2"></i>My Enrolled Courses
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

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white mb-1">Available Courses</h6>
                            <h4 class="mb-0 text-white"><?php echo count($filtered_courses); ?></h4>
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
                            <h6 class="text-white mb-1">My Enrollments</h6>
                            <h4 class="mb-0 text-white"><?php echo count($student_enrollments); ?></h4>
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
                            <h4 class="mb-0 text-white"><?php echo array_sum(array_column($student_enrollments, 'credits')); ?></h4>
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
                            <h4 class="mb-0 text-white"><?php echo count($departments); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-building fa-2x"></i>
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
                <i class="fas fa-filter me-2"></i>Filter Courses
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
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
                    <label class="form-label">Semester</label>
                    <select name="semester" class="form-select">
                        <option value="">All Semesters</option>
                        <?php foreach ($semesters as $semester): ?>
                        <option value="<?php echo $semester; ?>" <?php echo $selected_semester == $semester ? 'selected' : ''; ?>>
                            Semester <?php echo $semester; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Academic Year</label>
                    <select name="year" class="form-select">
                        <option value="">All Years</option>
                        <?php foreach ($academic_years as $year): ?>
                        <option value="<?php echo $year; ?>" <?php echo $selected_year == $year ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($year); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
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
                <div class="col-md-3">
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

    <!-- Courses Grid -->
    <?php if (empty($filtered_courses)): ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-book-open fa-4x text-muted mb-4"></i>
                <h4 class="text-muted">No Courses Available</h4>
                <p class="text-muted">No courses match your current filter criteria. Try adjusting the filters above.</p>
                <a href="courses.php" class="btn btn-primary">
                    <i class="fas fa-refresh me-2"></i>Clear Filters
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($filtered_courses as $course): ?>
            <div class="col-lg-6 col-xl-4 mb-4">
                <div class="card course-card h-100">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h5 class="mb-1 text-white"><?php echo htmlspecialchars($course['name']); ?></h5>
                                <span class="badge bg-light text-dark"><?php echo htmlspecialchars($course['code']); ?></span>
                            </div>
                            <div class="text-end">
                                <?php if (in_array($course['id'], $enrolled_course_ids)): ?>
                                    <span class="badge bg-success">
                                        <i class="fas fa-check me-1"></i>Enrolled
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Available</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">
                            <?php echo htmlspecialchars(substr($course['description'], 0, 120)); ?>
                            <?php if (strlen($course['description']) > 120) echo '...'; ?>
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
                    </div>
                    <div class="card-footer">
                        <?php if (in_array($course['id'], $enrolled_course_ids)): ?>
                            <div class="d-grid gap-2">
                                <button class="btn btn-success" disabled>
                                    <i class="fas fa-check me-2"></i>Already Enrolled
                                </button>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="unenroll">
                                    <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100" 
                                            onclick="return confirm('Are you sure you want to unenroll from this course?')">
                                        <i class="fas fa-times me-2"></i>Unenroll
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="enroll">
                                <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary" 
                                            onclick="return confirm('Are you sure you want to enroll in this course?')">
                                        <i class="fas fa-plus me-2"></i>Enroll Now
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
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
</style>

<?php include '../includes/footer.php'; ?>
