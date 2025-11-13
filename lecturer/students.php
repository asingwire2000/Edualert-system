<?php
require_once '../config/config.php';
requireRole('lecturer');

$page_title = 'My Students';

// Initialize models
$courseModel = new Course();
$userModel = new User();
$announcementModel = new Announcement();

$message = '';
$error = '';

// Get lecturer's courses
$lecturer_courses = $courseModel->getAllCourses($_SESSION['user_id']);

// Get selected course or default to first course
$selected_course_id = isset($_GET['course']) ? (int)$_GET['course'] : (count($lecturer_courses) > 0 ? $lecturer_courses[0]['id'] : 0);
$selected_course = null;

foreach ($lecturer_courses as $course) {
    if ($course['id'] == $selected_course_id) {
        $selected_course = $course;
        break;
    }
}

// Get students for selected course
$course_students = [];
if ($selected_course_id) {
    $course_students = $courseModel->getStudentsByCourse($selected_course_id);
}

// Handle bulk notification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'send_notification') {
        $notification_data = [
            'title' => sanitizeInput($_POST['title']),
            'content' => sanitizeInput($_POST['content']),
            'type' => sanitizeInput($_POST['type']),
            'priority' => sanitizeInput($_POST['priority']),
            'target_audience' => 'specific_course',
            'course_id' => $selected_course_id,
            'created_by' => $_SESSION['user_id'],
            'is_published' => 1
        ];
        
        if ($announcementModel->createAnnouncement($notification_data)) {
            $message = 'Notification sent successfully to all students in ' . $selected_course['name'] . '!';
        } else {
            $error = 'Failed to send notification.';
        }
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">
            <i class="fas fa-user-graduate me-2"></i>My Students
        </h1>
        <div class="d-flex align-items-center">
            <select class="form-select me-3" id="courseSelector" onchange="changeCourse()">
                <option value="">Select Course</option>
                <?php foreach ($lecturer_courses as $course): ?>
                <option value="<?php echo $course['id']; ?>" <?php echo $course['id'] == $selected_course_id ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($course['name'] . ' (' . $course['code'] . ')'); ?>
                </option>
                <?php endforeach; ?>
            </select>
            <?php if ($selected_course): ?>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#notificationModal">
                <i class="fas fa-bell me-2"></i>Send Notification
            </button>
            <?php endif; ?>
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

    <?php if (!$selected_course): ?>
        <!-- No Course Selected -->
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-book fa-4x text-muted mb-4"></i>
                <h4 class="text-muted">Select a Course</h4>
                <p class="text-muted">Choose a course from the dropdown above to view enrolled students.</p>
            </div>
        </div>
    <?php elseif (empty($course_students)): ?>
        <!-- No Students Enrolled -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-book me-2"></i><?php echo htmlspecialchars($selected_course['name']); ?>
                    <span class="badge bg-primary ms-2"><?php echo htmlspecialchars($selected_course['code']); ?></span>
                </h5>
            </div>
            <div class="card-body text-center py-5">
                <i class="fas fa-user-graduate fa-4x text-muted mb-4"></i>
                <h4 class="text-muted">No Students Enrolled</h4>
                <p class="text-muted">No students have enrolled in this course yet.</p>
            </div>
        </div>
    <?php else: ?>
        <!-- Course Information -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-book me-2"></i><?php echo htmlspecialchars($selected_course['name']); ?>
                            <span class="badge bg-primary ms-2"><?php echo htmlspecialchars($selected_course['code']); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Department:</strong> <?php echo htmlspecialchars($selected_course['department_name'] ?? 'Not assigned'); ?></p>
                                <p><strong>Credits:</strong> <?php echo $selected_course['credits']; ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Semester:</strong> <?php echo $selected_course['semester']; ?></p>
                                <p><strong>Academic Year:</strong> <?php echo htmlspecialchars($selected_course['academic_year']); ?></p>
                            </div>
                        </div>
                        <p><strong>Description:</strong> <?php echo htmlspecialchars($selected_course['description']); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="fas fa-users fa-3x text-white mb-3"></i>
                        <h3 class="text-white mb-1"><?php echo count($course_students); ?></h3>
                        <p class="text-white mb-0">Enrolled Students</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Students List -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-list me-2"></i>Enrolled Students
                    </h5>
                    <div>
                        <button class="btn btn-outline-primary btn-sm" onclick="exportStudents()">
                            <i class="fas fa-download me-2"></i>Export List
                        </button>
                        <button class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#notificationModal">
                            <i class="fas fa-bell me-2"></i>Notify All
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="studentsTable">
                        <thead>
                            <tr>
                                <th>
                                    <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                                </th>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Enrollment Status</th>
                                <th>Enrollment Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($course_students as $student): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" class="student-checkbox" value="<?php echo $student['id']; ?>">
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="student-avatar me-3">
                                            <?php echo strtoupper(substr($student['first_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <strong><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></strong>
                                            <br><small class="text-muted">Student ID: <?php echo $student['id']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($student['email']); ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $student['enrollment_status'] == 'active' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($student['enrollment_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php echo formatDate(date('Y-m-d')); // You might want to add enrollment_date to the query ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="sendIndividualNotification(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>')" title="Send Notification">
                                            <i class="fas fa-bell"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-info" onclick="viewStudentProfile(<?php echo $student['id']; ?>)" title="View Profile">
                                            <i class="fas fa-user"></i>
                                        </button>
                                        <a href="mailto:<?php echo htmlspecialchars($student['email']); ?>" class="btn btn-sm btn-outline-success" title="Send Email">
                                            <i class="fas fa-envelope"></i>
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
    <?php endif; ?>
</div>

<!-- Notification Modal -->
<div class="modal fade" id="notificationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Send Notification to Students</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="send_notification">
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        This notification will be sent to all <strong><?php echo count($course_students); ?> students</strong> 
                        enrolled in <strong><?php echo htmlspecialchars($selected_course['name'] ?? ''); ?></strong>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Notification Title</label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g., Assignment Reminder, Class Update">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Message Content</label>
                        <textarea name="content" class="form-control" rows="5" required placeholder="Enter your message to students..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Notification Type</label>
                            <select name="type" class="form-select" required>
                                <option value="">Select Type</option>
                                <option value="general">General Information</option>
                                <option value="assignment">Assignment</option>
                                <option value="exam">Exam Notice</option>
                                <option value="timetable">Timetable Change</option>
                                <option value="event">Course Event</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Priority Level</label>
                            <select name="priority" class="form-select" required>
                                <option value="">Select Priority</option>
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="emailNotification" checked>
                            <label class="form-check-label" for="emailNotification">
                                Also send email notifications to students
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Send Notification
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Individual Notification Modal -->
<div class="modal fade" id="individualNotificationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Send Individual Notification</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="send_individual_notification">
                    <input type="hidden" name="student_id" id="individual_student_id">
                    
                    <div class="alert alert-info">
                        <i class="fas fa-user me-2"></i>
                        Sending notification to: <strong id="individual_student_name"></strong>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea name="message" class="form-control" rows="4" required placeholder="Enter your message..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Send</button>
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
</style>

<script>
function changeCourse() {
    const courseId = document.getElementById('courseSelector').value;
    if (courseId) {
        window.location.href = 'students.php?course=' + courseId;
    }
}

function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.student-checkbox');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll.checked;
    });
}

function sendIndividualNotification(studentId, studentName) {
    document.getElementById('individual_student_id').value = studentId;
    document.getElementById('individual_student_name').textContent = studentName;
    $('#individualNotificationModal').modal('show');
}

function viewStudentProfile(studentId) {
    // Implement student profile view
    alert('Student profile view - Student ID: ' + studentId);
}

function exportStudents() {
    // Implement export functionality
    alert('Export functionality - Coming soon!');
}

$(document).ready(function() {
    // Initialize DataTable
    $('#studentsTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[1, 'asc']] // Sort by student name
    });
});
</script>

<?php include '../includes/footer.php'; ?>
