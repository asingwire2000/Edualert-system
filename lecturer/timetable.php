<?php
require_once '../config/config.php';
requireRole('lecturer');

$page_title = 'Timetable Management';
$timetableModel = new Timetable();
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
                // Check for time conflicts
                if ($timetableModel->checkTimeConflict($_POST['course_id'], $_POST['day_of_week'], $_POST['start_time'], $_POST['end_time'])) {
                    $error = 'Time conflict detected! You already have a class scheduled at this time.';
                } else {
                    $data = [
                        'course_id' => $_POST['course_id'],
                        'day_of_week' => $_POST['day_of_week'],
                        'start_time' => $_POST['start_time'],
                        'end_time' => $_POST['end_time'],
                        'room' => sanitizeInput($_POST['room']),
                        'semester' => sanitizeInput($_POST['semester']),
                        'academic_year' => sanitizeInput($_POST['academic_year']),
                        'created_by' => $_SESSION['user_id']
                    ];
                    
                    if ($timetableModel->createTimetableEntry($data)) {
                        $success = 'Timetable entry created successfully!';
                    } else {
                        $error = 'Failed to create timetable entry.';
                    }
                }
                break;
                
            case 'edit':
                // Check for time conflicts (excluding current entry)
                if ($timetableModel->checkTimeConflict($_POST['course_id'], $_POST['day_of_week'], $_POST['start_time'], $_POST['end_time'], $_POST['timetable_id'])) {
                    $error = 'Time conflict detected! You already have a class scheduled at this time.';
                } else {
                    $data = [
                        'course_id' => $_POST['course_id'],
                        'day_of_week' => $_POST['day_of_week'],
                        'start_time' => $_POST['start_time'],
                        'end_time' => $_POST['end_time'],
                        'room' => sanitizeInput($_POST['room']),
                        'semester' => sanitizeInput($_POST['semester']),
                        'academic_year' => sanitizeInput($_POST['academic_year'])
                    ];
                    
                    if ($timetableModel->updateTimetableEntry($_POST['timetable_id'], $data)) {
                        $success = 'Timetable entry updated successfully!';
                    } else {
                        $error = 'Failed to update timetable entry.';
                    }
                }
                break;
                
            case 'delete':
                if ($timetableModel->deleteTimetableEntry($_POST['timetable_id'])) {
                    $success = 'Timetable entry deleted successfully!';
                } else {
                    $error = 'Failed to delete timetable entry.';
                }
                break;
        }
    }
}

// Get weekly schedule
$weekly_schedule = $timetableModel->getWeeklyTimetable($_SESSION['user_id'], 'lecturer');
$current_semester = date('Y') . '-' . (date('n') <= 6 ? 'Spring' : 'Fall');
$current_academic_year = date('Y') . '-' . (date('Y') + 1);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Timetable Management</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTimetableModal">
            <i class="fas fa-plus me-2"></i>Add Timetable Entry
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
    
    <!-- Weekly Timetable View -->
    <div class="card">
        <div class="card-header">
            <h6 class="m-0 font-weight-bold">
                <i class="fas fa-calendar-week me-2"></i>Weekly Schedule
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered timetable-table">
                    <thead class="table-dark">
                        <tr>
                            <th width="12%">Time</th>
                            <th width="12.5%">Monday</th>
                            <th width="12.5%">Tuesday</th>
                            <th width="12.5%">Wednesday</th>
                            <th width="12.5%">Thursday</th>
                            <th width="12.5%">Friday</th>
                            <th width="12.5%">Saturday</th>
                            <th width="12.5%">Sunday</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Generate time slots from 8 AM to 6 PM
                        $time_slots = [];
                        for ($hour = 8; $hour <= 18; $hour++) {
                            $time_slots[] = sprintf('%02d:00', $hour);
                        }
                        
                        foreach ($time_slots as $time_slot):
                        ?>
                        <tr>
                            <td class="time-slot"><?php echo date('g:i A', strtotime($time_slot)); ?></td>
                            <?php
                            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                            foreach ($days as $day):
                                $class_found = false;
                                foreach ($weekly_schedule[$day] as $class):
                                    $start_hour = (int)date('H', strtotime($class['start_time']));
                                    $end_hour = (int)date('H', strtotime($class['end_time']));
                                    $current_hour = (int)date('H', strtotime($time_slot));
                                    
                                    if ($current_hour >= $start_hour && $current_hour < $end_hour):
                                        $class_found = true;
                            ?>
                            <td class="class-cell" data-class-id="<?php echo $class['id']; ?>">
                                <div class="class-info">
                                    <strong><?php echo htmlspecialchars($class['course_name']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($class['course_code']); ?></small><br>
                                    <small class="text-muted">
                                        <?php echo date('g:i A', strtotime($class['start_time'])); ?> - 
                                        <?php echo date('g:i A', strtotime($class['end_time'])); ?>
                                    </small><br>
                                    <?php if ($class['room']): ?>
                                    <small class="text-muted">Room: <?php echo htmlspecialchars($class['room']); ?></small>
                                    <?php endif; ?>
                                    <div class="class-actions mt-1">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editTimetableEntry(<?php echo htmlspecialchars(json_encode($class)); ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteTimetableEntry(<?php echo $class['id']; ?>, '<?php echo htmlspecialchars($class['course_name']); ?>')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </td>
                            <?php
                                        break;
                                    endif;
                                endforeach;
                                
                                if (!$class_found):
                            ?>
                            <td class="empty-cell"></td>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Timetable Entry Modal -->
<div class="modal fade" id="addTimetableModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Timetable Entry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label for="course_id" class="form-label">Course</label>
                        <select class="form-select" name="course_id" required>
                            <option value="">Select Course</option>
                            <?php foreach ($lecturer_courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['name'] . ' (' . $course['code'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="day_of_week" class="form-label">Day of Week</label>
                        <select class="form-select" name="day_of_week" required>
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
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_time" class="form-label">Start Time</label>
                            <input type="time" class="form-control" name="start_time" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="end_time" class="form-label">End Time</label>
                            <input type="time" class="form-control" name="end_time" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="room" class="form-label">Room</label>
                        <input type="text" class="form-control" name="room" placeholder="e.g., Room 101, Lab A">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="semester" class="form-label">Semester</label>
                            <input type="text" class="form-control" name="semester" value="<?php echo $current_semester; ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="academic_year" class="form-label">Academic Year</label>
                            <input type="text" class="form-control" name="academic_year" value="<?php echo $current_academic_year; ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Entry</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Timetable Entry Modal -->
<div class="modal fade" id="editTimetableModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Timetable Entry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editTimetableForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="timetable_id" id="edit_timetable_id">
                    
                    <div class="mb-3">
                        <label for="edit_course_id" class="form-label">Course</label>
                        <select class="form-select" name="course_id" id="edit_course_id" required>
                            <?php foreach ($lecturer_courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['name'] . ' (' . $course['code'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_day_of_week" class="form-label">Day of Week</label>
                        <select class="form-select" name="day_of_week" id="edit_day_of_week" required>
                            <option value="Monday">Monday</option>
                            <option value="Tuesday">Tuesday</option>
                            <option value="Wednesday">Wednesday</option>
                            <option value="Thursday">Thursday</option>
                            <option value="Friday">Friday</option>
                            <option value="Saturday">Saturday</option>
                            <option value="Sunday">Sunday</option>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_start_time" class="form-label">Start Time</label>
                            <input type="time" class="form-control" name="start_time" id="edit_start_time" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_end_time" class="form-label">End Time</label>
                            <input type="time" class="form-control" name="end_time" id="edit_end_time" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_room" class="form-label">Room</label>
                        <input type="text" class="form-control" name="room" id="edit_room">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_semester" class="form-label">Semester</label>
                            <input type="text" class="form-control" name="semester" id="edit_semester" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_academic_year" class="form-label">Academic Year</label>
                            <input type="text" class="form-control" name="academic_year" id="edit_academic_year" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Entry</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteTimetableModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Deletion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this timetable entry for <strong id="deleteTimetableCourse"></strong>?</p>
                <p class="text-muted">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="timetable_id" id="deleteTimetableId">
                    <button type="submit" class="btn btn-danger">Delete Entry</button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.timetable-table {
    font-size: 0.85rem;
}

.time-slot {
    background-color: #f8f9fa;
    font-weight: bold;
    text-align: center;
    vertical-align: middle;
}

.class-cell {
    background-color: #e3f2fd;
    border: 2px solid #2196f3;
    position: relative;
    padding: 8px;
    vertical-align: top;
}

.empty-cell {
    height: 60px;
    background-color: #fafafa;
}

.class-info {
    font-size: 0.8rem;
    line-height: 1.2;
}

.class-actions {
    opacity: 0;
    transition: opacity 0.3s;
}

.class-cell:hover .class-actions {
    opacity: 1;
}

.class-actions .btn {
    padding: 2px 6px;
    margin-right: 2px;
}
</style>

<script>
function editTimetableEntry(entry) {
    document.getElementById('edit_timetable_id').value = entry.id;
    document.getElementById('edit_course_id').value = entry.course_id;
    document.getElementById('edit_day_of_week').value = entry.day_of_week;
    document.getElementById('edit_start_time').value = entry.start_time;
    document.getElementById('edit_end_time').value = entry.end_time;
    document.getElementById('edit_room').value = entry.room || '';
    document.getElementById('edit_semester').value = entry.semester;
    document.getElementById('edit_academic_year').value = entry.academic_year;
    
    new bootstrap.Modal(document.getElementById('editTimetableModal')).show();
}

function deleteTimetableEntry(entryId, courseName) {
    document.getElementById('deleteTimetableId').value = entryId;
    document.getElementById('deleteTimetableCourse').textContent = courseName;
    
    new bootstrap.Modal(document.getElementById('deleteTimetableModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
