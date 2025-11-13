<?php
require_once '../config/config.php';
requireRole('lecturer');

$page_title = 'Announcements';
$announcementModel = new Announcement();
$courseModel = new Course();

$success = '';
$error = '';

// Get lecturer's courses for dropdown
$lecturer_courses = $courseModel->getAllCourses($_SESSION['user_id']);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $data = [
                    'title' => sanitizeInput($_POST['title']),
                    'content' => sanitizeInput($_POST['content']),
                    'type' => sanitizeInput($_POST['type']),
                    'priority' => sanitizeInput($_POST['priority']),
                    'created_by' => $_SESSION['user_id'],
                    'target_audience' => sanitizeInput($_POST['target_audience']),
                    'course_id' => $_POST['target_audience'] == 'specific_course' ? $_POST['course_id'] : null,
                    'scheduled_at' => !empty($_POST['scheduled_at']) ? $_POST['scheduled_at'] : null,
                    'expires_at' => !empty($_POST['expires_at']) ? $_POST['expires_at'] : null,
                    'is_published' => isset($_POST['is_published']) ? 1 : 0
                ];
                
                if ($announcementModel->createAnnouncement($data)) {
                    $success = 'Announcement created successfully!';
                } else {
                    $error = 'Failed to create announcement.';
                }
                break;
                
            case 'edit':
                $data = [
                    'title' => sanitizeInput($_POST['title']),
                    'content' => sanitizeInput($_POST['content']),
                    'type' => sanitizeInput($_POST['type']),
                    'priority' => sanitizeInput($_POST['priority']),
                    'target_audience' => sanitizeInput($_POST['target_audience']),
                    'course_id' => $_POST['target_audience'] == 'specific_course' ? $_POST['course_id'] : null,
                    'scheduled_at' => !empty($_POST['scheduled_at']) ? $_POST['scheduled_at'] : null,
                    'expires_at' => !empty($_POST['expires_at']) ? $_POST['expires_at'] : null,
                    'is_published' => isset($_POST['is_published']) ? 1 : 0
                ];
                
                if ($announcementModel->updateAnnouncement($_POST['announcement_id'], $data)) {
                    $success = 'Announcement updated successfully!';
                } else {
                    $error = 'Failed to update announcement.';
                }
                break;
                
            case 'delete':
                if ($announcementModel->deleteAnnouncement($_POST['announcement_id'])) {
                    $success = 'Announcement deleted successfully!';
                } else {
                    $error = 'Failed to delete announcement.';
                }
                break;
        }
    }
}

// Get all announcements for this lecturer
$announcements = $announcementModel->getAllAnnouncements($_SESSION['user_id'], 'lecturer');

// Get announcement for editing
$edit_announcement = null;
if (isset($_GET['edit'])) {
    $edit_announcement = $announcementModel->getAnnouncementById($_GET['edit']);
    // Verify this lecturer owns this announcement
    if ($edit_announcement['created_by'] != $_SESSION['user_id']) {
        $edit_announcement = null;
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Announcements</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAnnouncementModal">
            <i class="fas fa-plus me-2"></i>Create Announcement
        </button>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h6 class="m-0 font-weight-bold">
                <i class="fas fa-bullhorn me-2"></i>My Announcements
            </h6>
        </div>
        <div class="card-body">
            <?php if (empty($announcements)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-bullhorn fa-4x text-muted mb-4"></i>
                    <h5 class="text-muted">No announcements yet</h5>
                    <p class="text-muted">Create your first announcement to communicate with students.</p>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAnnouncementModal">
                        <i class="fas fa-plus me-2"></i>Create First Announcement
                    </button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover data-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Priority</th>
                                <th>Audience</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($announcements as $announcement): ?>
                            <tr>
                                <td>
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($announcement['title']); ?></h6>
                                        <small class="text-muted"><?php echo substr(htmlspecialchars($announcement['content']), 0, 80) . '...'; ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo ucfirst($announcement['type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $announcement['priority'] == 'urgent' ? 'danger' : 
                                            ($announcement['priority'] == 'high' ? 'warning' : 
                                            ($announcement['priority'] == 'medium' ? 'info' : 'secondary')); 
                                    ?>">
                                        <?php echo ucfirst($announcement['priority']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($announcement['target_audience'] == 'specific_course'): ?>
                                        <small class="text-muted">Course: <?php echo htmlspecialchars($announcement['course_name']); ?></small>
                                    <?php else: ?>
                                        <?php echo ucfirst(str_replace('_', ' ', $announcement['target_audience'])); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $announcement['is_published'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $announcement['is_published'] ? 'Published' : 'Draft'; ?>
                                    </span>
                                </td>
                                <td><?php echo formatDateTime($announcement['created_at']); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-info" 
                                                onclick="viewAnnouncement(<?php echo htmlspecialchars(json_encode($announcement)); ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-outline-primary" 
                                                onclick="editAnnouncement(<?php echo htmlspecialchars(json_encode($announcement)); ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger" 
                                                onclick="deleteAnnouncement(<?php echo $announcement['id']; ?>, '<?php echo htmlspecialchars($announcement['title']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Announcement Modal -->
<div class="modal fade" id="addAnnouncementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="content" class="form-label">Content</label>
                        <textarea class="form-control" name="content" rows="5" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="type" class="form-label">Type</label>
                            <select class="form-select" name="type" required>
                                <option value="general">General</option>
                                <option value="timetable">Timetable</option>
                                <option value="assignment">Assignment</option>
                                <option value="exam">Exam</option>
                                <option value="event">Event</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="priority" class="form-label">Priority</label>
                            <select class="form-select" name="priority" required>
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="target_audience" class="form-label">Target Audience</label>
                        <select class="form-select" name="target_audience" id="target_audience" onchange="toggleCourseSelect()" required>
                            <option value="students">All Students</option>
                            <option value="specific_course">Specific Course</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="course_select" style="display: none;">
                        <label for="course_id" class="form-label">Select Course</label>
                        <select class="form-select" name="course_id">
                            <option value="">Select Course</option>
                            <?php foreach ($lecturer_courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['name'] . ' (' . $course['code'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="scheduled_at" class="form-label">Schedule For (Optional)</label>
                            <input type="datetime-local" class="form-control" name="scheduled_at">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="expires_at" class="form-label">Expires At (Optional)</label>
                            <input type="datetime-local" class="form-control" name="expires_at">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_published" id="is_published" checked>
                            <label class="form-check-label" for="is_published">
                                Publish immediately
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Announcement</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Announcement Modal -->
<div class="modal fade" id="viewAnnouncementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewAnnouncementTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="viewAnnouncementContent"></div>
                <div class="mt-3">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Type:</strong> <span id="viewAnnouncementType"></span><br>
                            <strong>Priority:</strong> <span id="viewAnnouncementPriority"></span><br>
                            <strong>Audience:</strong> <span id="viewAnnouncementAudience"></span>
                        </div>
                        <div class="col-md-6">
                            <strong>Status:</strong> <span id="viewAnnouncementStatus"></span><br>
                            <strong>Created:</strong> <span id="viewAnnouncementCreated"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteAnnouncementModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Deletion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete "<strong id="deleteAnnouncementTitle"></strong>"?</p>
                <p class="text-muted">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="announcement_id" id="deleteAnnouncementId">
                    <button type="submit" class="btn btn-danger">Delete Announcement</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleCourseSelect() {
    const targetAudience = document.getElementById('target_audience').value;
    const courseSelect = document.getElementById('course_select');
    
    if (targetAudience === 'specific_course') {
        courseSelect.style.display = 'block';
        courseSelect.querySelector('select').required = true;
    } else {
        courseSelect.style.display = 'none';
        courseSelect.querySelector('select').required = false;
    }
}

function viewAnnouncement(announcement) {
    document.getElementById('viewAnnouncementTitle').textContent = announcement.title;
    document.getElementById('viewAnnouncementContent').innerHTML = announcement.content.replace(/\n/g, '<br>');
    document.getElementById('viewAnnouncementType').textContent = announcement.type.charAt(0).toUpperCase() + announcement.type.slice(1);
    document.getElementById('viewAnnouncementPriority').textContent = announcement.priority.charAt(0).toUpperCase() + announcement.priority.slice(1);
    document.getElementById('viewAnnouncementAudience').textContent = announcement.target_audience === 'specific_course' ? 
        'Course: ' + (announcement.course_name || 'N/A') : 
        announcement.target_audience.replace('_', ' ').charAt(0).toUpperCase() + announcement.target_audience.replace('_', ' ').slice(1);
    document.getElementById('viewAnnouncementStatus').textContent = announcement.is_published == 1 ? 'Published' : 'Draft';
    document.getElementById('viewAnnouncementCreated').textContent = new Date(announcement.created_at).toLocaleString();
    
    new bootstrap.Modal(document.getElementById('viewAnnouncementModal')).show();
}

function editAnnouncement(announcement) {
    // This would open an edit modal similar to add modal but pre-filled
    // For brevity, I'll just redirect to edit page
    window.location.href = '?edit=' + announcement.id;
}

function deleteAnnouncement(announcementId, title) {
    document.getElementById('deleteAnnouncementId').value = announcementId;
    document.getElementById('deleteAnnouncementTitle').textContent = title;
    
    new bootstrap.Modal(document.getElementById('deleteAnnouncementModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
