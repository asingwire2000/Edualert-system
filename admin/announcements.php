<?php
require_once '../config/config.php';
requireRole('admin');

$page_title = 'Announcements Management';

// Initialize models
$announcementModel = new Announcement();
$courseModel = new Course();
$userModel = new User();

$message = '';
$error = '';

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
                    'target_audience' => sanitizeInput($_POST['target_audience']),
                    'course_id' => !empty($_POST['course_id']) ? sanitizeInput($_POST['course_id']) : null,
                    'scheduled_at' => !empty($_POST['scheduled_at']) ? sanitizeInput($_POST['scheduled_at']) : null,
                    'expires_at' => !empty($_POST['expires_at']) ? sanitizeInput($_POST['expires_at']) : null,
                    'is_published' => isset($_POST['is_published']) ? 1 : 0,
                    'created_by' => $_SESSION['user_id']
                ];
                
                if ($announcementModel->createAnnouncement($data)) {
                    $message = 'Announcement created successfully!';
                } else {
                    $error = 'Failed to create announcement.';
                }
                break;
                
            case 'update':
                $id = sanitizeInput($_POST['id']);
                $data = [
                    'title' => sanitizeInput($_POST['title']),
                    'content' => sanitizeInput($_POST['content']),
                    'type' => sanitizeInput($_POST['type']),
                    'priority' => sanitizeInput($_POST['priority']),
                    'target_audience' => sanitizeInput($_POST['target_audience']),
                    'course_id' => !empty($_POST['course_id']) ? sanitizeInput($_POST['course_id']) : null,
                    'scheduled_at' => !empty($_POST['scheduled_at']) ? sanitizeInput($_POST['scheduled_at']) : null,
                    'expires_at' => !empty($_POST['expires_at']) ? sanitizeInput($_POST['expires_at']) : null,
                    'is_published' => isset($_POST['is_published']) ? 1 : 0
                ];
                
                if ($announcementModel->updateAnnouncement($id, $data)) {
                    $message = 'Announcement updated successfully!';
                } else {
                    $error = 'Failed to update announcement.';
                }
                break;
                
            case 'delete':
                $id = sanitizeInput($_POST['id']);
                if ($announcementModel->deleteAnnouncement($id)) {
                    $message = 'Announcement deleted successfully!';
                } else {
                    $error = 'Failed to delete announcement.';
                }
                break;
                
            case 'toggle_publish':
                $id = sanitizeInput($_POST['id']);
                $is_published = sanitizeInput($_POST['is_published']);
                if ($announcementModel->togglePublishStatus($id, $is_published)) {
                    $message = 'Publication status updated successfully!';
                } else {
                    $error = 'Failed to update publication status.';
                }
                break;
        }
    }
}

// Get data
$courses = $courseModel->getAllCourses();
$announcements = $announcementModel->getAllAnnouncements();
$lecturers = $userModel->getUsersByRole('lecturer');

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">
            <i class="fas fa-bullhorn me-2"></i>Announcements Management
        </h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAnnouncementModal">
            <i class="fas fa-plus me-2"></i>Create Announcement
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
                            <h6 class="text-white mb-1">Total Announcements</h6>
                            <h4 class="mb-0 text-white"><?php echo count($announcements); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-bullhorn fa-2x"></i>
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
                            <h6 class="text-white mb-1">Published</h6>
                            <h4 class="mb-0 text-white"><?php echo count(array_filter($announcements, function($a) { return $a['is_published']; })); ?></h4>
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
                            <h6 class="text-white mb-1">Drafts</h6>
                            <h4 class="mb-0 text-white"><?php echo count(array_filter($announcements, function($a) { return !$a['is_published']; })); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-edit fa-2x"></i>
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
                            <h6 class="text-white mb-1">High Priority</h6>
                            <h4 class="mb-0 text-white"><?php echo count(array_filter($announcements, function($a) { return $a['priority'] == 'urgent' || $a['priority'] == 'high'; })); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Options -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <select class="form-select" id="filterType">
                        <option value="">All Types</option>
                        <option value="general">General</option>
                        <option value="timetable">Timetable</option>
                        <option value="assignment">Assignment</option>
                        <option value="exam">Exam</option>
                        <option value="event">Event</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="filterPriority">
                        <option value="">All Priorities</option>
                        <option value="urgent">Urgent</option>
                        <option value="high">High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="filterStatus">
                        <option value="">All Status</option>
                        <option value="1">Published</option>
                        <option value="0">Draft</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="filterAudience">
                        <option value="">All Audiences</option>
                        <option value="all">All Users</option>
                        <option value="students">Students Only</option>
                        <option value="lecturers">Lecturers Only</option>
                        <option value="specific_course">Specific Course</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Announcements List -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-list me-2"></i>All Announcements
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="announcementsTable">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Priority</th>
                            <th>Audience</th>
                            <th>Author</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($announcements as $announcement): ?>
                        <tr data-type="<?php echo $announcement['type']; ?>" 
                            data-priority="<?php echo $announcement['priority']; ?>"
                            data-status="<?php echo $announcement['is_published']; ?>"
                            data-audience="<?php echo $announcement['target_audience']; ?>">
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($announcement['title']); ?></strong>
                                    <?php if ($announcement['scheduled_at'] && strtotime($announcement['scheduled_at']) > time()): ?>
                                        <span class="badge bg-info ms-2">Scheduled</span>
                                    <?php endif; ?>
                                    <?php if ($announcement['expires_at'] && strtotime($announcement['expires_at']) < time()): ?>
                                        <span class="badge bg-warning ms-2">Expired</span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <?php echo htmlspecialchars(substr($announcement['content'], 0, 80)) . '...'; ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $announcement['type'] == 'general' ? 'primary' : 
                                        ($announcement['type'] == 'timetable' ? 'info' : 
                                        ($announcement['type'] == 'assignment' ? 'warning' : 
                                        ($announcement['type'] == 'exam' ? 'danger' : 'secondary'))); 
                                ?>">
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
                                <?php 
                                $audience = str_replace('_', ' ', $announcement['target_audience']);
                                echo ucfirst($audience);
                                if ($announcement['course_name']) {
                                    echo '<br><small class="text-muted">' . htmlspecialchars($announcement['course_name']) . '</small>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php if ($announcement['first_name']): ?>
                                    <div class="d-flex align-items-center">
                                        <div class="user-avatar me-2">
                                            <?php echo strtoupper(substr($announcement['first_name'], 0, 1)); ?>
                                        </div>
                                        <?php echo htmlspecialchars($announcement['first_name'] . ' ' . $announcement['last_name']); ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">System</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="toggle_publish">
                                    <input type="hidden" name="id" value="<?php echo $announcement['id']; ?>">
                                    <input type="hidden" name="is_published" value="<?php echo $announcement['is_published'] ? 0 : 1; ?>">
                                    <button type="submit" class="btn btn-sm btn-<?php echo $announcement['is_published'] ? 'success' : 'outline-secondary'; ?>">
                                        <?php echo $announcement['is_published'] ? 'Published' : 'Draft'; ?>
                                    </button>
                                </form>
                            </td>
                            <td><?php echo formatDateTime($announcement['created_at']); ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-info view-announcement" 
                                        data-id="<?php echo $announcement['id']; ?>"
                                        data-title="<?php echo htmlspecialchars($announcement['title']); ?>"
                                        data-content="<?php echo htmlspecialchars($announcement['content']); ?>">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-primary edit-announcement" 
                                        data-id="<?php echo $announcement['id']; ?>"
                                        data-title="<?php echo htmlspecialchars($announcement['title']); ?>"
                                        data-content="<?php echo htmlspecialchars($announcement['content']); ?>"
                                        data-type="<?php echo $announcement['type']; ?>"
                                        data-priority="<?php echo $announcement['priority']; ?>"
                                        data-audience="<?php echo $announcement['target_audience']; ?>"
                                        data-course="<?php echo $announcement['course_id']; ?>"
                                        data-scheduled="<?php echo $announcement['scheduled_at']; ?>"
                                        data-expires="<?php echo $announcement['expires_at']; ?>"
                                        data-published="<?php echo $announcement['is_published']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger delete-announcement" data-id="<?php echo $announcement['id']; ?>">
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

<!-- Add Announcement Modal -->
<div class="modal fade" id="addAnnouncementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Content</label>
                        <textarea name="content" class="form-control" rows="6" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Type</label>
                            <select name="type" class="form-select" required>
                                <option value="">Select Type</option>
                                <option value="general">General</option>
                                <option value="timetable">Timetable</option>
                                <option value="assignment">Assignment</option>
                                <option value="exam">Exam</option>
                                <option value="event">Event</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-select" required>
                                <option value="">Select Priority</option>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Target Audience</label>
                            <select name="target_audience" class="form-select" required>
                                <option value="">Select Audience</option>
                                <option value="all">All Users</option>
                                <option value="students">Students Only</option>
                                <option value="lecturers">Lecturers Only</option>
                                <option value="specific_course">Specific Course</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Course (if specific)</label>
                            <select name="course_id" class="form-select">
                                <option value="">Select Course</option>
                                <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>">
                                    <?php echo htmlspecialchars($course['name'] . ' (' . $course['code'] . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Schedule Publication (Optional)</label>
                            <input type="datetime-local" name="scheduled_at" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Expiry Date (Optional)</label>
                            <input type="datetime-local" name="expires_at" class="form-control">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="is_published" class="form-check-input" id="is_published" checked>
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
                <h5 class="modal-title" id="viewTitle">Announcement Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="viewContent"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit and Delete modals similar to news.php -->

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
    var table = $('#announcementsTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[6, 'desc']] // Sort by created date
    });
    
    // Filter functionality
    $('#filterType, #filterPriority, #filterStatus, #filterAudience').change(function() {
        var type = $('#filterType').val();
        var priority = $('#filterPriority').val();
        var status = $('#filterStatus').val();
        var audience = $('#filterAudience').val();
        
        table.rows().every(function() {
            var row = this.node();
            var show = true;
            
            if (type && $(row).data('type') !== type) show = false;
            if (priority && $(row).data('priority') !== priority) show = false;
            if (status && $(row).data('status') != status) show = false;
            if (audience && $(row).data('audience') !== audience) show = false;
            
            if (show) {
                $(row).show();
            } else {
                $(row).hide();
            }
        });
        
        table.draw();
    });
    
    // View announcement
    $('.view-announcement').click(function() {
        const title = $(this).data('title');
        const content = $(this).data('content');
        $('#viewTitle').text(title);
        $('#viewContent').html('<p>' + content.replace(/\n/g, '</p><p>') + '</p>');
        $('#viewAnnouncementModal').modal('show');
    });
    
    // Show/hide course selection based on audience
    $('select[name="target_audience"]').change(function() {
        const courseSelect = $(this).closest('form').find('select[name="course_id"]');
        if ($(this).val() === 'specific_course') {
            courseSelect.prop('required', true).closest('.mb-3').show();
        } else {
            courseSelect.prop('required', false).closest('.mb-3').hide();
        }
    });
    
    // Edit announcement
    $(document).on('click', '.edit-announcement', function() {
        const data = $(this).data();
        $('#edit_id').val(data.id);
        $('#edit_title').val(data.title);
        $('#edit_content').val(data.content);
        $('#edit_type').val(data.type);
        $('#edit_priority').val(data.priority);
        $('#edit_target_audience').val(data.audience);
        $('#edit_is_published').prop('checked', data.published == 1);
        $('#editAnnouncementModal').modal('show');
    });
    
    // Delete announcement
    $(document).on('click', '.delete-announcement', function() {
        const id = $(this).data('id');
        $('#delete_announcement_id').val(id);
        $('#deleteAnnouncementModal').modal('show');
    });
});
</script>

<!-- Edit Announcement Modal -->
<div class="modal fade" id="editAnnouncementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" id="edit_title" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Content</label>
                        <textarea name="content" id="edit_content" class="form-control" rows="5" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Type</label>
                            <select name="type" id="edit_type" class="form-select" required>
                                <option value="general">General</option>
                                <option value="timetable">Timetable</option>
                                <option value="assignment">Assignment</option>
                                <option value="exam">Exam</option>
                                <option value="event">Event</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Priority</label>
                            <select name="priority" id="edit_priority" class="form-select" required>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Target Audience</label>
                        <select name="target_audience" id="edit_target_audience" class="form-select" required>
                            <option value="all">All Users</option>
                            <option value="students">Students Only</option>
                            <option value="lecturers">Lecturers Only</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="is_published" id="edit_is_published" class="form-check-input">
                            <label class="form-check-label" for="edit_is_published">
                                Published
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Announcement</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Announcement Modal -->
<div class="modal fade" id="deleteAnnouncementModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this announcement? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_announcement_id">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
