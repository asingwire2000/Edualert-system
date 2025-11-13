<?php
require_once '../config/config.php';
requireRole('lecturer');

$page_title = 'Timetable Change Requests';

// Initialize models
$timetableModel = new Timetable();
$timetableRequestModel = new TimetableRequest();
$courseModel = new Course();

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'request_create':
                // Parse time slot
                $time_slot = sanitizeInput($_POST['time_slot']);
                list($start_time, $end_time) = explode('-', $time_slot);
                
                $data = [
                    'timetable_id' => null,
                    'course_id' => sanitizeInput($_POST['course_id']),
                    'day_of_week' => sanitizeInput($_POST['day_of_week']),
                    'start_time' => $start_time,
                    'end_time' => $end_time,
                    'room' => sanitizeInput($_POST['room']),
                    'semester' => sanitizeInput($_POST['semester']),
                    'academic_year' => sanitizeInput($_POST['academic_year']),
                    'request_type' => 'create',
                    'requested_by' => $_SESSION['user_id'],
                    'request_notes' => sanitizeInput($_POST['request_notes'])
                ];
                
                if ($timetableRequestModel->createRequest($data)) {
                    $message = 'Timetable creation request submitted successfully! Awaiting admin approval.';
                } else {
                    $error = 'Failed to submit request. Please try again.';
                }
                break;
                
            case 'request_update':
                // Parse time slot
                $time_slot = sanitizeInput($_POST['time_slot']);
                list($start_time, $end_time) = explode('-', $time_slot);
                
                $data = [
                    'timetable_id' => sanitizeInput($_POST['timetable_id']),
                    'course_id' => sanitizeInput($_POST['course_id']),
                    'day_of_week' => sanitizeInput($_POST['day_of_week']),
                    'start_time' => $start_time,
                    'end_time' => $end_time,
                    'room' => sanitizeInput($_POST['room']),
                    'semester' => sanitizeInput($_POST['semester']),
                    'academic_year' => sanitizeInput($_POST['academic_year']),
                    'request_type' => 'update',
                    'requested_by' => $_SESSION['user_id'],
                    'request_notes' => sanitizeInput($_POST['request_notes'])
                ];
                
                if ($timetableRequestModel->createRequest($data)) {
                    $message = 'Timetable update request submitted successfully! Awaiting admin approval.';
                } else {
                    $error = 'Failed to submit request. Please try again.';
                }
                break;
                
            case 'request_delete':
                $data = [
                    'timetable_id' => sanitizeInput($_POST['timetable_id']),
                    'course_id' => sanitizeInput($_POST['course_id']),
                    'day_of_week' => '',
                    'start_time' => '00:00:00',
                    'end_time' => '00:00:00',
                    'room' => '',
                    'semester' => '',
                    'academic_year' => '',
                    'request_type' => 'delete',
                    'requested_by' => $_SESSION['user_id'],
                    'request_notes' => sanitizeInput($_POST['request_notes'])
                ];
                
                if ($timetableRequestModel->createRequest($data)) {
                    $message = 'Timetable deletion request submitted successfully! Awaiting admin approval.';
                } else {
                    $error = 'Failed to submit request. Please try again.';
                }
                break;
        }
    }
}

// Get lecturer's courses
$lecturer_courses = $courseModel->getCoursesByLecturer($_SESSION['user_id']);

// Get lecturer's current timetable entries
$lecturer_timetable = $timetableModel->getTimetable($_SESSION['user_id'], 'lecturer');

// Get lecturer's requests
$lecturer_requests = $timetableRequestModel->getLecturerRequests($_SESSION['user_id']);

// Get current academic year
$current_year = date('Y');
$academic_year = $current_year . '/' . ($current_year + 1);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">
            <i class="fas fa-calendar-edit me-2"></i>Timetable Change Requests
        </h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#requestModal">
            <i class="fas fa-plus me-2"></i>Request Timetable Change
        </button>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Info Card -->
    <div class="card mb-4 border-info">
        <div class="card-body">
            <h6 class="card-title text-info">
                <i class="fas fa-info-circle me-2"></i>Timetable Change Process
            </h6>
            <div class="row">
                <div class="col-md-4">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-primary me-2">1</span>
                        <span>Submit Request</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-warning me-2">2</span>
                        <span>Admin Review</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-success me-2">3</span>
                        <span>Approval/Rejection</span>
                    </div>
                </div>
            </div>
            <p class="mb-0 mt-2">
                <strong>Note:</strong> All timetable changes require admin approval. 
                Each paper is scheduled for exactly 3 hours with 30-minute breaks between sessions.
            </p>
        </div>
    </div>

    <!-- Current Timetable -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-calendar me-2"></i>My Current Timetable
            </h5>
        </div>
        <div class="card-body">
            <?php if (empty($lecturer_timetable)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <h6 class="text-muted">No timetable entries found</h6>
                    <p class="text-muted">Request to add your course schedules using the button above.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Day</th>
                                <th>Time (3-Hour Session)</th>
                                <th>Room</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lecturer_timetable as $entry): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($entry['course_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($entry['course_code']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($entry['day_of_week']); ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo date('g:i A', strtotime($entry['start_time'])) . ' - ' . date('g:i A', strtotime($entry['end_time'])); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($entry['room']); ?></td>
                                <td>
                                    <?php
                                    $status = $entry['status'] ?? 'active';
                                    $badge_class = $status == 'active' ? 'bg-success' : 'bg-warning';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($status); ?></span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="requestEdit(<?php echo $entry['id']; ?>, '<?php echo htmlspecialchars($entry['course_name']); ?>')">
                                        <i class="fas fa-edit"></i> Request Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" 
                                            onclick="requestDelete(<?php echo $entry['id']; ?>, '<?php echo htmlspecialchars($entry['course_name']); ?>')">
                                        <i class="fas fa-trash"></i> Request Delete
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Request History -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-history me-2"></i>My Request History
            </h5>
        </div>
        <div class="card-body">
            <?php if (empty($lecturer_requests)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h6 class="text-muted">No requests submitted yet</h6>
                    <p class="text-muted">Your timetable change requests will appear here.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Request Type</th>
                                <th>Requested Changes</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lecturer_requests as $request): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($request['course_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($request['course_code']); ?></small>
                                </td>
                                <td>
                                    <?php
                                    $type_badges = [
                                        'create' => '<span class="badge bg-success"><i class="fas fa-plus"></i> Create</span>',
                                        'update' => '<span class="badge bg-primary"><i class="fas fa-edit"></i> Update</span>',
                                        'delete' => '<span class="badge bg-danger"><i class="fas fa-trash"></i> Delete</span>'
                                    ];
                                    echo $type_badges[$request['request_type']];
                                    ?>
                                </td>
                                <td>
                                    <?php if ($request['request_type'] != 'delete'): ?>
                                        <strong>Day:</strong> <?php echo htmlspecialchars($request['day_of_week']); ?><br>
                                        <strong>Time:</strong> <?php echo date('g:i A', strtotime($request['start_time'])) . ' - ' . date('g:i A', strtotime($request['end_time'])); ?><br>
                                        <strong>Room:</strong> <?php echo htmlspecialchars($request['room']); ?>
                                    <?php else: ?>
                                        <em class="text-muted">Request to delete timetable entry</em>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $status_badges = [
                                        'pending' => '<span class="badge bg-warning"><i class="fas fa-clock"></i> Pending</span>',
                                        'approved' => '<span class="badge bg-success"><i class="fas fa-check"></i> Approved</span>',
                                        'rejected' => '<span class="badge bg-danger"><i class="fas fa-times"></i> Rejected</span>'
                                    ];
                                    echo $status_badges[$request['status']];
                                    ?>
                                </td>
                                <td>
                                    <small><?php echo date('M j, Y g:i A', strtotime($request['created_at'])); ?></small>
                                </td>
                                <td>
                                    <?php if ($request['request_notes']): ?>
                                        <small><?php echo htmlspecialchars($request['request_notes']); ?></small>
                                    <?php endif; ?>
                                    <?php if ($request['rejection_reason']): ?>
                                        <div class="text-danger">
                                            <small><strong>Rejection Reason:</strong> <?php echo htmlspecialchars($request['rejection_reason']); ?></small>
                                        </div>
                                    <?php endif; ?>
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

<!-- Request Modal -->
<div class="modal fade" id="requestModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Request Timetable Change</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="request_create">
                    
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-book me-2"></i>Course
                        </label>
                        <select name="course_id" class="form-select" required>
                            <option value="">Select Your Course</option>
                            <?php foreach ($lecturer_courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>">
                                <?php echo htmlspecialchars($course['name'] . ' (' . $course['code'] . ')'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Day of Week</label>
                            <select name="day_of_week" class="form-select" required>
                                <option value="">Select Day</option>
                                <option value="Monday">Monday</option>
                                <option value="Tuesday">Tuesday</option>
                                <option value="Wednesday">Wednesday</option>
                                <option value="Thursday">Thursday</option>
                                <option value="Friday">Friday</option>
                                <option value="Saturday">Saturday</option>
                                <option value="Sunday">Sunday</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Room</label>
                            <input type="text" name="room" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-clock me-2"></i>Time Slot (3-Hour Paper Duration)
                        </label>
                        <select name="time_slot" class="form-select" required>
                            <option value="">Select 3-Hour Time Slot</option>
                            <option value="08:00-11:00">🌅 Morning Session: 8:00 AM - 11:00 AM</option>
                            <option value="11:30-14:30">☀️ Mid-Morning: 11:30 AM - 2:30 PM</option>
                            <option value="15:00-18:00">🌤️ Afternoon Session: 3:00 PM - 6:00 PM</option>
                            <option value="18:30-21:30">🌆 Evening Session: 6:30 PM - 9:30 PM</option>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Semester</label>
                            <select name="semester" class="form-select" required>
                                <option value="">Select Semester</option>
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                                <option value="3">Semester 3</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Academic Year</label>
                            <input type="text" name="academic_year" class="form-control" value="<?php echo $academic_year; ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Request Notes (Optional)</label>
                        <textarea name="request_notes" class="form-control" rows="3" 
                                  placeholder="Explain the reason for this timetable request..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function requestEdit(timetableId, courseName) {
    // Implementation for edit request modal
    alert('Edit request for ' + courseName + ' will be implemented');
}

function requestDelete(timetableId, courseName) {
    if (confirm('Are you sure you want to request deletion of the timetable entry for ' + courseName + '?')) {
        // Create a form to submit delete request
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="request_delete">
            <input type="hidden" name="timetable_id" value="${timetableId}">
            <input type="hidden" name="course_id" value="1">
            <input type="hidden" name="request_notes" value="Request to delete timetable entry for ${courseName}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?>
