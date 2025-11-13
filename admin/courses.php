<?php
require_once '../config/config.php';
requireRole('admin');

$page_title = 'Course Management';

// Initialize models
try {
    $courseModel = new Course();
    $userModel = new User();
} catch (Exception $e) {
    die("Error initializing models: " . $e->getMessage());
}

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $data = [
                    'name' => sanitizeInput($_POST['name']),
                    'code' => sanitizeInput($_POST['code']),
                    'description' => sanitizeInput($_POST['description']),
                    'credits' => sanitizeInput($_POST['credits']),
                    'department_id' => sanitizeInput($_POST['department_id']),
                    'lecturer_id' => !empty($_POST['lecturer_id']) ? sanitizeInput($_POST['lecturer_id']) : null,
                    'semester' => sanitizeInput($_POST['semester']),
                    'year_of_study' => sanitizeInput($_POST['year_of_study']),
                    'academic_year' => sanitizeInput($_POST['academic_year']),
                    'is_active' => isset($_POST['is_active']) ? 1 : 0
                ];
                
                if ($courseModel->createCourse($data)) {
                    $message = 'Course created successfully!';
                } else {
                    $error = 'Failed to create course. Course code might already exist.';
                }
                break;
                
            case 'update':
                $id = sanitizeInput($_POST['id']);
                $data = [
                    'name' => sanitizeInput($_POST['name']),
                    'code' => sanitizeInput($_POST['code']),
                    'description' => sanitizeInput($_POST['description']),
                    'credits' => sanitizeInput($_POST['credits']),
                    'department_id' => sanitizeInput($_POST['department_id']),
                    'lecturer_id' => !empty($_POST['lecturer_id']) ? sanitizeInput($_POST['lecturer_id']) : null,
                    'semester' => sanitizeInput($_POST['semester']),
                    'year_of_study' => sanitizeInput($_POST['year_of_study']),
                    'academic_year' => sanitizeInput($_POST['academic_year']),
                    'is_active' => isset($_POST['is_active']) ? 1 : 0
                ];
                
                if ($courseModel->updateCourse($id, $data)) {
                    $message = 'Course updated successfully!';
                } else {
                    $error = 'Failed to update course.';
                }
                break;
                
            case 'delete':
                $id = sanitizeInput($_POST['id']);
                if ($courseModel->deleteCourse($id)) {
                    $message = 'Course deleted successfully!';
                } else {
                    $error = 'Failed to delete course. It might have enrolled students.';
                }
                break;
                
            case 'toggle_status':
                $id = sanitizeInput($_POST['id']);
                $is_active = sanitizeInput($_POST['is_active']);
                if ($courseModel->toggleCourseStatus($id, $is_active)) {
                    $message = 'Course status updated successfully!';
                } else {
                    $error = 'Failed to update course status.';
                }
                break;
        }
    }
}

// Get data
try {
    $departmentModel = new Department();
    $departments = $departmentModel->getAllDepartments();
    $lecturers = $userModel->getUsersByRole('lecturer');
    $courses = $courseModel->getAllCourses();
} catch (Exception $e) {
    die("Error loading data: " . $e->getMessage());
}

// Get current academic year
$current_year = date('Y');
$academic_year = $current_year . '/' . ($current_year + 1);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">
            <i class="fas fa-book me-2"></i>Course Management
        </h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
            <i class="fas fa-plus me-2"></i>Add Course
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
                            <h6 class="text-white mb-1">Total Courses</h6>
                            <h4 class="mb-0 text-white"><?php echo count($courses); ?></h4>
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
                            <h6 class="text-white mb-1">Active Courses</h6>
                            <h4 class="mb-0 text-white"><?php echo count(array_filter($courses, function($c) { return $c['is_active']; })); ?></h4>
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
                            <h6 class="text-white mb-1">With Lecturers</h6>
                            <h4 class="mb-0 text-white"><?php echo count(array_filter($courses, function($c) { return !empty($c['lecturer_name']); })); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-chalkboard-teacher fa-2x"></i>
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
                            <h4 class="mb-0 text-white"><?php echo array_sum(array_column($courses, 'credits')); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-graduation-cap fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Courses List -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-list me-2"></i>All Courses
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="coursesTable">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Code</th>
                            <th>Lecturer</th>
                            <th>Department</th>
                            <th>Credits</th>
                            <th>Semester</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                        <tr>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($course['name']); ?></strong>
                                    <br><small class="text-muted"><?php echo htmlspecialchars(substr($course['description'], 0, 50)); ?>
                                    <?php if (strlen($course['description']) > 50) echo '...'; ?></small>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-primary"><?php echo htmlspecialchars($course['code']); ?></span>
                            </td>
                            <td>
                                <?php if ($course['lecturer_name']): ?>
                                    <div class="d-flex align-items-center">
                                        <div class="user-avatar me-2">
                                            <?php echo strtoupper(substr($course['lecturer_name'], 0, 1)); ?>
                                        </div>
                                        <?php echo htmlspecialchars($course['lecturer_name']); ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($course['department_name']): ?>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($course['department_name']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted">No department</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?php echo $course['credits']; ?> credits</span>
                            </td>
                            <td>
                                <span class="badge bg-info">Year <?php echo $course['year_of_study']; ?></span><br>
                                Semester <?php echo $course['semester']; ?><br>
                                <small class="text-muted"><?php echo htmlspecialchars($course['academic_year']); ?></small>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?php echo $course['id']; ?>">
                                    <input type="hidden" name="is_active" value="<?php echo $course['is_active'] ? 0 : 1; ?>">
                                    <button type="submit" class="btn btn-sm btn-<?php echo $course['is_active'] ? 'success' : 'outline-secondary'; ?>">
                                        <?php echo $course['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary edit-course" 
                                        data-id="<?php echo $course['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($course['name']); ?>"
                                        data-code="<?php echo htmlspecialchars($course['code']); ?>"
                                        data-description="<?php echo htmlspecialchars($course['description']); ?>"
                                        data-credits="<?php echo $course['credits']; ?>"
                                        data-department="<?php echo $course['department_id']; ?>"
                                        data-lecturer="<?php echo $course['lecturer_id']; ?>"
                                        data-semester="<?php echo $course['semester']; ?>"
                                        data-year-of-study="<?php echo $course['year_of_study']; ?>"
                                        data-year="<?php echo htmlspecialchars($course['academic_year']); ?>"
                                        data-active="<?php echo $course['is_active']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger delete-course" data-id="<?php echo $course['id']; ?>">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Course Modal -->
<div class="modal fade" id="addCourseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Course Name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Course Code</label>
                            <input type="text" name="code" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Credits</label>
                            <input type="number" name="credits" class="form-control" min="1" max="10" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Department</label>
                            <select name="department_id" class="form-select" required>
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>">
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Lecturer (Optional)</label>
                            <select name="lecturer_id" class="form-select">
                                <option value="">Select Lecturer</option>
                                <?php foreach ($lecturers as $lecturer): ?>
                                <option value="<?php echo $lecturer['id']; ?>">
                                    <?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Semester</label>
                            <select name="semester" class="form-select" required>
                                <option value="">Select Semester</option>
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                                <option value="3">Semester 3</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Year of Study</label>
                            <select name="year_of_study" class="form-select" required>
                                <option value="">Select Year</option>
                                <option value="1">Year 1 (First Year)</option>
                                <option value="2">Year 2 (Second Year)</option>
                                <option value="3">Year 3 (Third Year)</option>
                                <option value="4">Year 4 (Fourth Year)</option>
                                <option value="5">Year 5 (Fifth Year)</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Academic Year</label>
                            <input type="text" name="academic_year" class="form-control" value="<?php echo $academic_year; ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="is_active" class="form-check-input" id="is_active" checked>
                            <label class="form-check-label" for="is_active">
                                Active course
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Course</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Course Modal -->
<div class="modal fade" id="editCourseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editCourseForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Course Name</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Course Code</label>
                            <input type="text" name="code" id="edit_code" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Credits</label>
                            <input type="number" name="credits" id="edit_credits" class="form-control" min="1" max="10" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Department</label>
                            <select name="department_id" id="edit_department" class="form-select" required>
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>">
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Lecturer (Optional)</label>
                            <select name="lecturer_id" id="edit_lecturer" class="form-select">
                                <option value="">Select Lecturer</option>
                                <?php foreach ($lecturers as $lecturer): ?>
                                <option value="<?php echo $lecturer['id']; ?>">
                                    <?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Semester</label>
                            <select name="semester" id="edit_semester" class="form-select" required>
                                <option value="">Select Semester</option>
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                                <option value="3">Semester 3</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Year of Study</label>
                            <select name="year_of_study" id="edit_year_of_study" class="form-select" required>
                                <option value="">Select Year</option>
                                <option value="1">Year 1 (First Year)</option>
                                <option value="2">Year 2 (Second Year)</option>
                                <option value="3">Year 3 (Third Year)</option>
                                <option value="4">Year 4 (Fourth Year)</option>
                                <option value="5">Year 5 (Fifth Year)</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Academic Year</label>
                            <input type="text" name="academic_year" id="edit_year" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="is_active" id="edit_is_active" class="form-check-input">
                            <label class="form-check-label" for="edit_is_active">
                                Active course
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Course</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteCourseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this course?</p>
                <p class="text-danger"><small>Note: You cannot delete courses that have enrolled students.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_id">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.user-avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 0.8rem;
}
</style>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#coursesTable').DataTable({
        responsive: true,
        pageLength: 25
    });
    
    // Edit course
    $(document).on('click', '.edit-course', function() {
        const data = $(this).data();
        $('#edit_id').val(data.id);
        $('#edit_name').val(data.name);
        $('#edit_code').val(data.code);
        $('#edit_description').val(data.description);
        $('#edit_credits').val(data.credits);
        $('#edit_department').val(data.department);
        $('#edit_lecturer').val(data.lecturer);
        $('#edit_semester').val(data.semester);
        $('#edit_year_of_study').val(data.yearOfStudy);
        $('#edit_year').val(data.year);
        $('#edit_is_active').prop('checked', data.active == 1);
        $('#editCourseModal').modal('show');
    });
    
    // Delete course
    $(document).on('click', '.delete-course', function() {
        const id = $(this).data('id');
        $('#delete_id').val(id);
        $('#deleteCourseModal').modal('show');
    });
});
</script>

<?php include '../includes/footer.php'; ?>
