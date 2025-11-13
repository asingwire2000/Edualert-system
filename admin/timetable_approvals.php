<?php
require_once '../config/config.php';
requireRole('admin');

$page_title = 'Timetable Approval Dashboard';

// Initialize models
$timetableRequestModel = new TimetableRequest();

$message = '';
$error = '';

// Handle approval actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'approve':
                $request_id = sanitizeInput($_POST['request_id']);
                if ($timetableRequestModel->approveRequest($request_id, $_SESSION['user_id'])) {
                    $message = 'Timetable request approved successfully!';
                } else {
                    $error = 'Failed to approve request. Please try again.';
                }
                break;
                
            case 'reject':
                $request_id = sanitizeInput($_POST['request_id']);
                $rejection_reason = sanitizeInput($_POST['rejection_reason']);
                if ($timetableRequestModel->rejectRequest($request_id, $_SESSION['user_id'], $rejection_reason)) {
                    $message = 'Timetable request rejected successfully!';
                } else {
                    $error = 'Failed to reject request. Please try again.';
                }
                break;
        }
    }
}

// Get pending requests
$pending_requests = $timetableRequestModel->getPendingRequests();

// Get statistics
$pending_count = $timetableRequestModel->getRequestsCount('pending');
$approved_count = $timetableRequestModel->getRequestsCount('approved');
$rejected_count = $timetableRequestModel->getRequestsCount('rejected');

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">
            <i class="fas fa-clipboard-check me-2"></i>Timetable Approval Dashboard
        </h1>
        <div class="d-flex gap-2">
            <a href="timetable.php" class="btn btn-outline-primary">
                <i class="fas fa-calendar me-2"></i>Manage Timetable
            </a>
        </div>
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

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-warning">
                <div class="card-body text-center">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-warning mb-1"><?php echo $pending_count; ?></h3>
                            <p class="text-muted mb-0">Pending Requests</p>
                        </div>
                        <i class="fas fa-clock fa-2x text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-success">
                <div class="card-body text-center">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-success mb-1"><?php echo $approved_count; ?></h3>
                            <p class="text-muted mb-0">Approved</p>
                        </div>
                        <i class="fas fa-check-circle fa-2x text-success"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-danger">
                <div class="card-body text-center">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="text-danger mb-1"><?php echo $rejected_count; ?></h3>
                            <p class="text-muted mb-0">Rejected</p>
                        </div>
                        <i class="fas fa-times-circle fa-2x text-danger"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Requests -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-hourglass-half me-2"></i>Pending Approval Requests
                <?php if ($pending_count > 0): ?>
                <span class="badge bg-warning ms-2"><?php echo $pending_count; ?></span>
                <?php endif; ?>
            </h5>
        </div>
        <div class="card-body">
            <?php if (empty($pending_requests)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-clipboard-check fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No Pending Requests</h5>
                    <p class="text-muted">All timetable change requests have been processed.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Requester</th>
                                <th>Course</th>
                                <th>Request Type</th>
                                <th>Proposed Changes</th>
                                <th>Request Notes</th>
                                <th>Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_requests as $request): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="lecturer-avatar me-3">
                                            <?php echo strtoupper(substr($request['requester_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <strong><?php echo htmlspecialchars($request['requester_name']); ?></strong><br>
                                            <small class="text-muted"><?php echo ucfirst($request['requester_role']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($request['course_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($request['course_code']); ?></small><br>
                                        <?php if ($request['department_name']): ?>
                                        <small class="badge bg-info"><?php echo htmlspecialchars($request['department_name']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    $type_badges = [
                                        'create' => '<span class="badge bg-success"><i class="fas fa-plus"></i> Create New</span>',
                                        'update' => '<span class="badge bg-primary"><i class="fas fa-edit"></i> Update Existing</span>',
                                        'delete' => '<span class="badge bg-danger"><i class="fas fa-trash"></i> Delete Entry</span>'
                                    ];
                                    echo $type_badges[$request['request_type']];
                                    ?>
                                </td>
                                <td>
                                    <?php if ($request['request_type'] != 'delete'): ?>
                                        <div class="proposed-changes">
                                            <div class="mb-1">
                                                <i class="fas fa-calendar-day me-1"></i>
                                                <strong><?php echo htmlspecialchars($request['day_of_week']); ?></strong>
                                            </div>
                                            <div class="mb-1">
                                                <i class="fas fa-clock me-1"></i>
                                                <span class="badge bg-info">
                                                    <?php echo date('g:i A', strtotime($request['start_time'])) . ' - ' . date('g:i A', strtotime($request['end_time'])); ?>
                                                </span>
                                            </div>
                                            <div class="mb-1">
                                                <i class="fas fa-door-open me-1"></i>
                                                <strong>Room:</strong> <?php echo htmlspecialchars($request['room']); ?>
                                            </div>
                                            <div>
                                                <i class="fas fa-graduation-cap me-1"></i>
                                                <small>Semester <?php echo $request['semester']; ?>, <?php echo htmlspecialchars($request['academic_year']); ?></small>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center">
                                            <i class="fas fa-trash fa-2x text-danger mb-2"></i>
                                            <p class="text-danger mb-0"><strong>Delete Request</strong></p>
                                            <small class="text-muted">Remove timetable entry</small>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($request['request_notes']): ?>
                                        <div class="request-notes">
                                            <i class="fas fa-sticky-note me-1 text-warning"></i>
                                            <small><?php echo htmlspecialchars($request['request_notes']); ?></small>
                                        </div>
                                    <?php else: ?>
                                        <small class="text-muted">No notes provided</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php echo date('M j, Y', strtotime($request['created_at'])); ?><br>
                                        <?php echo date('g:i A', strtotime($request['created_at'])); ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group-vertical" role="group">
                                        <button class="btn btn-sm btn-success" 
                                                onclick="approveRequest(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars($request['course_name']); ?>')">
                                            <i class="fas fa-check me-1"></i>Approve
                                        </button>
                                        <button class="btn btn-sm btn-danger" 
                                                onclick="rejectRequest(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars($request['course_name']); ?>')">
                                            <i class="fas fa-times me-1"></i>Reject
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

<!-- Rejection Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reject Timetable Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="rejectForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="request_id" id="reject_request_id">
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        You are about to reject the timetable request for <strong id="reject_course_name"></strong>.
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                        <textarea name="rejection_reason" class="form-control" rows="4" required
                                  placeholder="Please provide a clear reason for rejecting this request..."></textarea>
                        <div class="form-text">This reason will be visible to the requester.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times me-2"></i>Reject Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.lecturer-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
}

.proposed-changes {
    font-size: 0.9rem;
}

.request-notes {
    max-width: 200px;
    word-wrap: break-word;
}

.btn-group-vertical .btn {
    margin-bottom: 2px;
}
</style>

<script>
function approveRequest(requestId, courseName) {
    if (confirm('Are you sure you want to approve the timetable request for ' + courseName + '?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="approve">
            <input type="hidden" name="request_id" value="${requestId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function rejectRequest(requestId, courseName) {
    document.getElementById('reject_request_id').value = requestId;
    document.getElementById('reject_course_name').textContent = courseName;
    new bootstrap.Modal(document.getElementById('rejectModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
