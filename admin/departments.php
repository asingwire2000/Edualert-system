<?php
require_once '../config/config.php';
requireRole('admin');

$page_title = 'Department Management';

// Initialize models
try {
    $departmentModel = new Department();
} catch (Exception $e) {
    die("Error initializing Department model: " . $e->getMessage());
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
                    'head_of_department' => !empty($_POST['head_of_department']) ? sanitizeInput($_POST['head_of_department']) : null
                ];
                
                if ($departmentModel->createDepartment($data)) {
                    $message = 'Department created successfully!';
                } else {
                    $error = 'Failed to create department. Department code might already exist.';
                }
                break;
                
            case 'update':
                $id = sanitizeInput($_POST['id']);
                $data = [
                    'name' => sanitizeInput($_POST['name']),
                    'code' => sanitizeInput($_POST['code']),
                    'description' => sanitizeInput($_POST['description']),
                    'head_of_department' => !empty($_POST['head_of_department']) ? sanitizeInput($_POST['head_of_department']) : null
                ];
                
                if ($departmentModel->updateDepartment($id, $data)) {
                    $message = 'Department updated successfully!';
                } else {
                    $error = 'Failed to update department.';
                }
                break;
                
            case 'delete':
                $id = sanitizeInput($_POST['id']);
                if ($departmentModel->deleteDepartment($id)) {
                    $message = 'Department deleted successfully!';
                } else {
                    $error = 'Failed to delete department. It might have associated courses.';
                }
                break;
        }
    }
}

// Get data
$userModel = new User();
$lecturers = $userModel->getUsersByRole('lecturer');
$departments = $departmentModel->getAllDepartments();

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">
            <i class="fas fa-building me-2"></i>Department Management
        </h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
            <i class="fas fa-plus me-2"></i>Add Department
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
                            <h6 class="text-white mb-1">Total Departments</h6>
                            <h4 class="mb-0 text-white"><?php echo count($departments); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-building fa-2x"></i>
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
                            <h6 class="text-white mb-1">With HOD</h6>
                            <h4 class="mb-0 text-white"><?php echo count(array_filter($departments, function($d) { return !empty($d['head_name']); })); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-user-tie fa-2x"></i>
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
                            <h4 class="mb-0 text-white"><?php echo array_sum(array_column($departments, 'course_count')); ?></h4>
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
                            <h6 class="text-white mb-1">Available Lecturers</h6>
                            <h4 class="mb-0 text-white"><?php echo count($lecturers); ?></h4>
                        </div>
                        <div class="text-white">
                            <i class="fas fa-chalkboard-teacher fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Departments List -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-list me-2"></i>All Departments
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="departmentsTable">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Code</th>
                            <th>Head of Department</th>
                            <th>Courses</th>
                            <th>Description</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departments as $dept): ?>
                        <tr>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($dept['name']); ?></strong>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-primary"><?php echo htmlspecialchars($dept['code']); ?></span>
                            </td>
                            <td>
                                <?php if ($dept['head_name']): ?>
                                    <div class="d-flex align-items-center">
                                        <div class="user-avatar me-2">
                                            <?php echo strtoupper(substr($dept['head_name'], 0, 1)); ?>
                                        </div>
                                        <?php echo htmlspecialchars($dept['head_name']); ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-info"><?php echo $dept['course_count']; ?> courses</span>
                            </td>
                            <td>
                                <small><?php echo htmlspecialchars(substr($dept['description'], 0, 100)); ?>
                                <?php if (strlen($dept['description']) > 100) echo '...'; ?></small>
                            </td>
                            <td><?php echo formatDate($dept['created_at']); ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary edit-dept" 
                                        data-id="<?php echo $dept['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($dept['name']); ?>"
                                        data-code="<?php echo htmlspecialchars($dept['code']); ?>"
                                        data-description="<?php echo htmlspecialchars($dept['description']); ?>"
                                        data-head="<?php echo $dept['head_of_department']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger delete-dept" data-id="<?php echo $dept['id']; ?>">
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

<!-- Add Department Modal -->
<div class="modal fade" id="addDepartmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label">Department Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Department Code</label>
                        <input type="text" name="code" class="form-control" required>
                        <small class="form-text text-muted">e.g., CS, MATH, ENG</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Head of Department (Optional)</label>
                        <select name="head_of_department" class="form-select">
                            <option value="">Select HOD</option>
                            <?php foreach ($lecturers as $lecturer): ?>
                            <option value="<?php echo $lecturer['id']; ?>">
                                <?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Department Modal -->
<div class="modal fade" id="editDepartmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editDepartmentForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Department Name</label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Department Code</label>
                        <input type="text" name="code" id="edit_code" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Head of Department (Optional)</label>
                        <select name="head_of_department" id="edit_head" class="form-select">
                            <option value="">Select HOD</option>
                            <?php foreach ($lecturers as $lecturer): ?>
                            <option value="<?php echo $lecturer['id']; ?>">
                                <?php echo htmlspecialchars($lecturer['first_name'] . ' ' . $lecturer['last_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteDepartmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this department?</p>
                <p class="text-danger"><small>Note: You cannot delete departments that have associated courses.</small></p>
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
    $('#departmentsTable').DataTable({
        responsive: true,
        pageLength: 25
    });
    
    // Edit department
    $(document).on('click', '.edit-dept', function() {
        const data = $(this).data();
        $('#edit_id').val(data.id);
        $('#edit_name').val(data.name);
        $('#edit_code').val(data.code);
        $('#edit_description').val(data.description);
        $('#edit_head').val(data.head);
        $('#editDepartmentModal').modal('show');
    });
    
    // Delete department
    $(document).on('click', '.delete-dept', function() {
        const id = $(this).data('id');
        $('#delete_id').val(id);
        $('#deleteDepartmentModal').modal('show');
    });
});
</script>

<?php include '../includes/footer.php'; ?>
