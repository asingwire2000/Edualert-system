<?php
require_once '../config/config.php';
requireRole('admin');

$page_title = 'Timetable Management';

// Initialize models
$timetableModel = new Timetable();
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
                    'course_id' => sanitizeInput($_POST['course_id']),
                    'day_of_week' => sanitizeInput($_POST['day_of_week']),
                    'start_time' => sanitizeInput($_POST['start_time']),
                    'end_time' => sanitizeInput($_POST['end_time']),
                    'room' => sanitizeInput($_POST['room']),
                    'semester' => sanitizeInput($_POST['semester']),
                    'academic_year' => sanitizeInput($_POST['academic_year']),
                    'year_of_study_override' => sanitizeInput($_POST['year_of_study_override']),
                    'created_by' => $_SESSION['user_id']
                ];
                
                if ($timetableModel->createTimetableEntry($data)) {
                    $message = 'Timetable entry created successfully!';
                } else {
                    $error = 'Failed to create timetable entry. Please check for conflicts.';
                }
                break;
                
            case 'update':
                // Parse time slot if provided, otherwise use individual time fields
                if (!empty($_POST['time_slot'])) {
                    $time_slot = sanitizeInput($_POST['time_slot']);
                    list($start_time, $end_time) = explode('-', $time_slot);
                } else {
                    $start_time = sanitizeInput($_POST['start_time']);
                    $end_time = sanitizeInput($_POST['end_time']);
                }
                
                $id = sanitizeInput($_POST['id']);
                $data = [
                    'course_id' => sanitizeInput($_POST['course_id']),
                    'day_of_week' => sanitizeInput($_POST['day_of_week']),
                    'start_time' => $start_time,
                    'end_time' => $end_time,
                    'room' => sanitizeInput($_POST['room']),
                    'semester' => sanitizeInput($_POST['semester']),
                    'academic_year' => sanitizeInput($_POST['academic_year']),
                    'year_of_study_override' => sanitizeInput($_POST['year_of_study_override'])
                ];
                
                try {
                    if ($timetableModel->updateTimetableEntry($id, $data)) {
                        $message = 'Timetable entry updated successfully!';
                    } else {
                        $error = 'Failed to update timetable entry. Please check for conflicts.';
                    }
                } catch (Exception $e) {
                    $error = 'Error updating timetable entry: ' . $e->getMessage();
                }
                break;
                
            case 'delete':
                $id = sanitizeInput($_POST['id']);
                try {
                    if ($timetableModel->deleteTimetableEntry($id)) {
                        $message = 'Timetable entry deleted successfully!';
                    } else {
                        $error = 'Failed to delete timetable entry.';
                    }
                } catch (Exception $e) {
                    $error = 'Error deleting timetable entry: ' . $e->getMessage();
                }
                break;
        }
    }
}

// Get data for dropdowns with error handling
try {
    $courses = $courseModel->getAllCourses();
    $lecturers = $userModel->getUsersByRole('lecturer');
    $timetable_entries = $timetableModel->getAllTimetableEntries();
} catch (Exception $e) {
    $error = "Error loading data: " . $e->getMessage();
    $courses = [];
    $lecturers = [];
    $timetable_entries = [];
}

// Get current academic year
$current_year = date('Y');
$academic_year = $current_year . '/' . ($current_year + 1);

// Group courses by year of study for organized display
$courses_by_year = [];
foreach ($courses as $course) {
    $year = isset($course['year_of_study']) ? $course['year_of_study'] : 1;
    $courses_by_year[$year][] = $course;
}
ksort($courses_by_year);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">
            <i class="fas fa-calendar-alt me-2"></i>Timetable Management
        </h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTimetableModal">
            <i class="fas fa-plus me-2"></i>Add Timetable Entry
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
        <?php if (strpos($error, 'Error loading data') !== false): ?>
        <hr>
        <p class="mb-0">
            <strong>Possible solutions:</strong><br>
            • <a href="update_database.php" class="alert-link">Run database update script</a><br>
            • Check if the timetables table exists in your database<br>
            • Verify database connection settings
        </p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Timetable Grid View -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-table me-2"></i>Weekly Timetable View
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered timetable-grid">
                    <thead class="table-dark">
                        <tr>
                            <th width="100">Time</th>
                            <th>Monday</th>
                            <th>Tuesday</th>
                            <th>Wednesday</th>
                            <th>Thursday</th>
                            <th>Friday</th>
                            <th>Saturday</th>
                            <th>Sunday</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Generate time slots from 8 AM to 6 PM
                        for ($hour = 8; $hour <= 18; $hour++) {
                            $time_slot = sprintf('%02d:00', $hour);
                            echo "<tr>";
                            echo "<td class='fw-bold text-center'>{$time_slot}</td>";
                            
                            // Days of week
                            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                            foreach ($days as $day) {
                                echo "<td class='timetable-cell' data-day='{$day}' data-time='{$time_slot}'>";
                                
                                // Find entries for this day and time
                                foreach ($timetable_entries as $entry) {
                                    $start_hour = (int)date('H', strtotime($entry['start_time']));
                                    $end_hour = (int)date('H', strtotime($entry['end_time']));
                                    
                                    if ($entry['day_of_week'] == $day && $hour >= $start_hour && $hour < $end_hour) {
                                        $year_of_study = isset($entry['year_of_study']) ? $entry['year_of_study'] : '1';
                                        echo "<div class='timetable-entry' data-id='{$entry['id']}'>";
                                        echo "<strong>{$entry['course_name']}</strong><br>";
                                        echo "<small class='badge bg-light text-dark mb-1'>Year {$year_of_study}</small><br>";
                                        echo "<small>{$entry['lecturer_name']}</small><br>";
                                        echo "<small>Room: {$entry['room']}</small>";
                                        echo "<div class='entry-actions mt-1'>";
                                        echo "<button class='btn btn-sm btn-outline-primary edit-entry' data-id='{$entry['id']}'>";
                                        echo "<i class='fas fa-edit'></i>";
                                        echo "</button>";
                                        echo "<button class='btn btn-sm btn-outline-danger delete-entry' data-id='{$entry['id']}'>";
                                        echo "<i class='fas fa-trash'></i>";
                                        echo "</button>";
                                        echo "</div>";
                                        echo "</div>";
                                        break;
                                    }
                                }
                                echo "</td>";
                            }
                            echo "</tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Timetable Entries List -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-list me-2"></i>All Timetable Entries
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="timetableTable">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Year of Study</th>
                            <th>Lecturer</th>
                            <th>Day</th>
                            <th>Time</th>
                            <th>Room</th>
                            <th>Semester</th>
                            <th>Academic Year</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($timetable_entries as $entry): ?>
                        <tr>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($entry['course_name']); ?></strong>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($entry['course_code']); ?></small>
                                </div>
                            </td>
                            <td>
                                <?php 
                                $display_year = isset($entry['year_of_study_override']) && $entry['year_of_study_override'] 
                                    ? $entry['year_of_study_override'] 
                                    : (isset($entry['year_of_study']) ? $entry['year_of_study'] : '1');
                                $is_override = isset($entry['year_of_study_override']) && $entry['year_of_study_override'];
                                ?>
                                <span class="badge <?php echo $is_override ? 'bg-danger' : 'bg-warning'; ?> text-dark">
                                    <?php if ($is_override): ?>
                                        <i class="fas fa-layer-group me-1"></i>
                                    <?php endif; ?>
                                    Year <?php echo $display_year; ?>
                                </span>
                                <?php if ($is_override): ?>
                                <br><small class="text-danger">
                                    <i class="fas fa-exclamation-triangle me-1"></i>Admin Override
                                </small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($entry['lecturer_name'] ?? 'Not assigned'); ?></td>
                            <td><?php echo htmlspecialchars($entry['day_of_week']); ?></td>
                            <td><?php echo htmlspecialchars($entry['start_time'] . ' - ' . $entry['end_time']); ?></td>
                            <td><?php echo htmlspecialchars($entry['room']); ?></td>
                            <td><?php echo htmlspecialchars($entry['semester']); ?></td>
                            <td><?php echo htmlspecialchars($entry['academic_year']); ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary edit-entry" data-id="<?php echo $entry['id']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger delete-entry" data-id="<?php echo $entry['id']; ?>">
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
                        <label class="form-label">
                            <i class="fas fa-book me-2"></i>Course Unit
                            <span class="badge bg-info ms-2">Year of Study Indicated</span>
                        </label>
                        <select name="course_id" class="form-select" required id="courseSelect">
                            <option value="">Select Course Unit</option>
                            <?php foreach ($courses_by_year as $year => $year_courses): ?>
                                <optgroup label="📚 YEAR <?php echo $year; ?> COURSES">
                                    <?php foreach ($year_courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>" 
                                            data-year-of-study="<?php echo isset($course['year_of_study']) ? $course['year_of_study'] : '1'; ?>"
                                            data-semester="<?php echo isset($course['semester']) ? $course['semester'] : '1'; ?>"
                                            data-academic-year="<?php echo isset($course['academic_year']) ? $course['academic_year'] : date('Y') . '/' . (date('Y') + 1); ?>"
                                            data-lecturer="<?php echo isset($course['lecturer_name']) ? htmlspecialchars($course['lecturer_name']) : 'Not assigned'; ?>">
                                        🎓 <?php echo htmlspecialchars($course['name']); ?> (<?php echo htmlspecialchars($course['code']); ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text text-primary">
                            <i class="fas fa-info-circle me-1"></i>
                            <strong>Course units are grouped by Year of Study</strong> - Select the appropriate year level for your students
                        </div>
                        <div id="courseInfo" class="mt-2" style="display: none;">
                            <div class="card border-info">
                                <div class="card-body p-3">
                                    <h6 class="card-title text-info mb-2">
                                        <i class="fas fa-graduation-cap me-2"></i>Selected Course Information
                                    </h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <small class="text-muted">Year of Study:</small><br>
                                            <span class="badge bg-warning text-dark fs-6" id="selectedYear">-</span>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted">Assigned Lecturer:</small><br>
                                            <span class="text-dark" id="selectedLecturer">-</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-layer-group me-2"></i>Year of Study Override
                            <span class="badge bg-secondary ms-2">Admin Control</span>
                        </label>
                        <select name="year_of_study_override" class="form-select" id="yearOfStudySelect">
                            <option value="">Use Course Default Year</option>
                            <option value="1">📚 Year 1 </option>
                            <option value="2">📖 Year 2 </option>
                            <option value="3">📘 Year 3 </option>
                            <option value="4">🎓 Year 4 </option>
                           
                        </select>
                        <div class="form-text text-warning">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            <strong>Admin Override:</strong> Select a specific year if this timetable entry should target a different year level than the course default
                        </div>
                        <div id="yearOverrideInfo" class="mt-2" style="display: none;">
                            <div class="alert alert-warning alert-sm">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Year Override Active:</strong> This timetable entry will be scheduled for <span id="overrideYearText">-</span> students, 
                                overriding the course default of <span id="courseDefaultYear">-</span>.
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Course Information</label>
                        <div class="form-text text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            The lecturer is automatically assigned based on the selected course.
                        </div>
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
                            <span class="badge bg-warning text-dark ms-2">Fixed 3-Hour Intervals</span>
                        </label>
                        <select name="time_slot" class="form-select" required id="timeSlotSelect">
                            <option value="">Select 3-Hour Time Slot</option>
                            <option value="08:00-11:00">🌅 Morning Session: 8:00 AM - 11:00 AM</option>
                            <option value="11:30-14:30">☀️ Mid-Morning: 11:30 AM - 2:30 PM</option>
                            <option value="15:00-18:00">🌤️ Afternoon Session: 3:00 PM - 6:00 PM</option>
                            <option value="18:30-21:30">🌆 Evening Session: 6:30 PM - 9:30 PM</option>
                        </select>
                        <div class="form-text text-info">
                            <i class="fas fa-info-circle me-1"></i>
                            <strong>All papers are scheduled for 3-hour durations</strong> with 30-minute breaks between sessions
                        </div>
                        <input type="hidden" name="start_time" id="hiddenStartTime">
                        <input type="hidden" name="end_time" id="hiddenEndTime">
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
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit me-2"></i>Edit Timetable Entry
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editTimetableForm">
                <div class="modal-body" id="editModalBody">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <!-- Same form fields as add modal -->
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-book me-2"></i>Course Unit
                            <span class="badge bg-info ms-2">Year of Study Indicated</span>
                        </label>
                        <select name="course_id" id="edit_course_id" class="form-select" required>
                            <option value="">Select Course Unit</option>
                            <?php foreach ($courses_by_year as $year => $year_courses): ?>
                                <optgroup label="📚 YEAR <?php echo $year; ?> COURSES">
                                    <?php foreach ($year_courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>" 
                                            data-year-of-study="<?php echo isset($course['year_of_study']) ? $course['year_of_study'] : '1'; ?>"
                                            data-semester="<?php echo isset($course['semester']) ? $course['semester'] : '1'; ?>"
                                            data-academic-year="<?php echo isset($course['academic_year']) ? $course['academic_year'] : date('Y') . '/' . (date('Y') + 1); ?>"
                                            data-lecturer="<?php echo isset($course['lecturer_name']) ? htmlspecialchars($course['lecturer_name']) : 'Not assigned'; ?>">
                                        🎓 <?php echo htmlspecialchars($course['name']); ?> (<?php echo htmlspecialchars($course['code']); ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text text-primary">
                            <i class="fas fa-info-circle me-1"></i>
                            <strong>Course units are grouped by Year of Study</strong> - Select the appropriate year level
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Course Information</label>
                        <div class="form-text text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            The lecturer is automatically assigned based on the selected course.
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Day of Week</label>
                            <select name="day_of_week" id="edit_day_of_week" class="form-select" required>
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
                            <input type="text" name="room" id="edit_room" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-layer-group me-2"></i>Year of Study Override
                            <span class="badge bg-secondary ms-2">Admin Control</span>
                        </label>
                        <select name="year_of_study_override" class="form-select" id="edit_yearOfStudySelect">
                            <option value="">Use Course Default Year</option>
                            <option value="1">📚 Year 1</option>
                            <option value="2">📖 Year 2</option>
                            <option value="3">📘 Year 3</option>
                            <option value="4">🎓 Year 4</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-clock me-2"></i>Time Slot (3-Hour Paper Duration)
                            <span class="badge bg-warning text-dark ms-2">Fixed 3-Hour Intervals</span>
                        </label>
                        <select name="time_slot" class="form-select" id="edit_timeSlotSelect">
                            <option value="">Select 3-Hour Time Slot</option>
                            <option value="08:00-11:00">🌅 Morning Session: 8:00 AM - 11:00 AM</option>
                            <option value="11:30-14:30">☀️ Mid-Morning: 11:30 AM - 2:30 PM</option>
                            <option value="15:00-18:00">🌤️ Afternoon Session: 3:00 PM - 6:00 PM</option>
                            <option value="18:30-21:30">🌆 Evening Session: 6:30 PM - 9:30 PM</option>
                        </select>
                        <input type="hidden" name="start_time" id="edit_hiddenStartTime">
                        <input type="hidden" name="end_time" id="edit_hiddenEndTime">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Semester</label>
                            <select name="semester" id="edit_semester" class="form-select" required>
                                <option value="">Select Semester</option>
                                <option value="1">Semester 1</option>
                                <option value="2">Semester 2</option>
                                <option value="3">Semester 3</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Academic Year</label>
                            <input type="text" name="academic_year" id="edit_academic_year" class="form-control" required>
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
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this timetable entry?</p>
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
.timetable-grid {
    font-size: 0.85rem;
}

.timetable-cell {
    height: 60px;
    vertical-align: top;
    position: relative;
}

.timetable-entry {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    padding: 5px;
    border-radius: 4px;
    margin: 2px;
    font-size: 0.75rem;
    position: relative;
}

.entry-actions {
    display: none;
}

.timetable-entry:hover .entry-actions {
    display: block;
}

.entry-actions .btn {
    padding: 2px 6px;
    margin-right: 2px;
}

/* Enhanced Course Selection Styling */
#courseSelect, #edit_course_id {
    font-size: 0.95rem;
}

#courseSelect optgroup, #edit_course_id optgroup {
    font-weight: bold;
    color: #0d6efd;
    background-color: #f8f9fa;
    font-size: 0.9rem;
    padding: 8px;
}

#courseSelect option, #edit_course_id option {
    padding: 8px 12px;
    border-bottom: 1px solid #f0f0f0;
}

.border-success {
    border-color: #198754 !important;
    box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.25);
}

.alert-sm {
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
}

#courseInfo .card {
    border-left: 4px solid #0dcaf0;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.course-selection-feedback {
    animation: slideInDown 0.3s ease-out;
}

@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#timetableTable').DataTable({
        responsive: true,
        pageLength: 25,
        order: [[1, 'asc'], [3, 'asc']] // Sort by Year of Study, then Day
    });
    
    // Enhanced course selection with detailed information display
    $('#courseSelect, select[name="course_id"]').change(function() {
        const selectedOption = $(this).find('option:selected');
        const yearOfStudy = selectedOption.data('year-of-study');
        const semester = selectedOption.data('semester');
        const academicYear = selectedOption.data('academic-year');
        const lecturer = selectedOption.data('lecturer');
        
        if (yearOfStudy && selectedOption.val()) {
            // Auto-select semester based on course data
            $('select[name="semester"]').val(semester);
            $('input[name="academic_year"]').val(academicYear);
            
            // Show detailed course information
            $('#selectedYear').text('Year ' + yearOfStudy);
            $('#selectedLecturer').text(lecturer || 'Not assigned');
            $('#courseInfo').slideDown(300);
            
            // Add visual feedback to form
            $(this).addClass('border-success');
            
            // Show success message
            const successMsg = `<div class="alert alert-success alert-sm mt-2 auto-dismiss">
                <i class="fas fa-check-circle me-2"></i>
                <strong>Course Selected:</strong> Year ${yearOfStudy} course unit ready for scheduling
            </div>`;
            $('.course-selection-feedback').remove();
            $(this).closest('.mb-3').append(`<div class="course-selection-feedback">${successMsg}</div>`);
            
            // Auto-dismiss success message
            setTimeout(() => {
                $('.auto-dismiss').fadeOut(300);
            }, 3000);
            
        } else {
            // Hide course information if no valid selection
            $('#courseInfo').slideUp(300);
            $(this).removeClass('border-success');
            $('.course-selection-feedback').remove();
        }
    });
    
    // Handle year of study override selection
    $('#yearOfStudySelect, select[name="year_of_study_override"]').change(function() {
        const selectedYear = $(this).val();
        const courseDefaultYear = $('#selectedYear').text().replace('Year ', '');
        
        if (selectedYear && selectedYear !== courseDefaultYear) {
            // Show override information
            const yearNames = {
                '1': 'Year 1 - Foundation Level',
                '2': 'Year 2 - Intermediate Level', 
                '3': 'Year 3 - Advanced Level',
                '4': 'Year 4 - Final Year',
                '5': 'Year 5 - Postgraduate'
            };
            
            $('#overrideYearText').text(yearNames[selectedYear]);
            $('#courseDefaultYear').text('Year ' + courseDefaultYear);
            $('#yearOverrideInfo').slideDown(300);
            
            // Add visual feedback
            $(this).addClass('border-warning');
            
            // Show override confirmation
            const overrideMsg = `<div class="alert alert-info alert-sm mt-2 auto-dismiss">
                <i class="fas fa-layer-group me-2"></i>
                <strong>Year Override Set:</strong> Timetable will target ${yearNames[selectedYear]} students
            </div>`;
            $('.year-override-feedback').remove();
            $(this).closest('.mb-3').append(`<div class="year-override-feedback">${overrideMsg}</div>`);
            
            // Auto-dismiss message
            setTimeout(() => {
                $('.year-override-feedback .auto-dismiss').fadeOut(300);
            }, 4000);
            
        } else {
            // Hide override information
            $('#yearOverrideInfo').slideUp(300);
            $(this).removeClass('border-warning');
            $('.year-override-feedback').remove();
        }
    });
    
    // Handle 3-hour time slot selection
    $('#timeSlotSelect, select[name="time_slot"]').change(function() {
        const timeSlot = $(this).val();
        if (timeSlot) {
            const [startTime, endTime] = timeSlot.split('-');
            $('#hiddenStartTime').val(startTime);
            $('#hiddenEndTime').val(endTime);
            
            // Show confirmation of selected time slot
            const slotText = $(this).find('option:selected').text();
            const confirmMsg = `<div class="alert alert-info alert-sm mt-2 auto-dismiss">
                <i class="fas fa-clock me-2"></i>
                <strong>Time Slot Selected:</strong> ${slotText}
            </div>`;
            $('.time-slot-feedback').remove();
            $(this).closest('.mb-3').append(`<div class="time-slot-feedback">${confirmMsg}</div>`);
            
            // Auto-dismiss message
            setTimeout(() => {
                $('.time-slot-feedback .auto-dismiss').fadeOut(300);
            }, 3000);
        } else {
            $('#hiddenStartTime').val('');
            $('#hiddenEndTime').val('');
            $('.time-slot-feedback').remove();
        }
    });
    
    // Handle edit modal time slot selection
    $('#edit_timeSlotSelect').change(function() {
        const timeSlot = $(this).val();
        if (timeSlot) {
            const [startTime, endTime] = timeSlot.split('-');
            $('#edit_hiddenStartTime').val(startTime);
            $('#edit_hiddenEndTime').val(endTime);
        } else {
            $('#edit_hiddenStartTime').val('');
            $('#edit_hiddenEndTime').val('');
        }
    });
    
    // Edit entry - Simplified approach
    $(document).on('click', '.edit-entry', function() {
        const id = $(this).data('id');
        console.log('Edit button clicked for ID:', id);
        $('#edit_id').val(id);
        
        // Simple approach: just open the modal and let user manually select values
        // The form will submit with the ID for update
        $('#editTimetableModal').modal('show');
        
        // Optional: Try to fetch data via AJAX but don't block if it fails
        $.ajax({
            url: 'get_timetable_entry.php',
            method: 'GET',
            data: { id: id },
            dataType: 'json',
            success: function(entry) {
                // Populate form fields if AJAX succeeds
                $('#edit_course_id').val(entry.course_id);
                $('#edit_day_of_week').val(entry.day_of_week);
                $('#edit_room').val(entry.room);
                $('#edit_semester').val(entry.semester);
                $('#edit_academic_year').val(entry.academic_year);
                
                if (entry.year_of_study_override) {
                    $('#edit_yearOfStudySelect').val(entry.year_of_study_override);
                }
                
                if (entry.time_slot) {
                    $('#edit_timeSlotSelect').val(entry.time_slot);
                    $('#edit_timeSlotSelect').trigger('change');
                }
            },
            error: function() {
                // Silently fail - user can manually enter values
                console.log('Could not load entry data, user will need to enter manually');
            }
        });
    });
    
    // Delete entry
    $(document).on('click', '.delete-entry', function() {
        const id = $(this).data('id');
        console.log('Delete button clicked for ID:', id);
        $('#delete_id').val(id);
        $('#deleteTimetableModal').modal('show');
    });
});
</script>

<?php include '../includes/footer.php'; ?>
