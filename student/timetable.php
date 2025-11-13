<?php
require_once '../config/config.php';
requireRole('student');

$page_title = 'My Timetable';
$timetableModel = new Timetable();

// Get student's weekly schedule
$weekly_schedule = $timetableModel->getWeeklyTimetable($_SESSION['user_id'], 'student');

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">My Timetable</h1>
        <div class="d-flex align-items-center gap-3">
            <div class="text-muted">
                <i class="fas fa-calendar me-2"></i>
                Academic Year: <?php echo date('Y') . '-' . (date('Y') + 1); ?>
            </div>
            <?php if (!empty(array_filter($weekly_schedule))): ?>
            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" type="button" id="downloadDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-download me-2"></i>Download Timetable
                </button>
                <ul class="dropdown-menu" aria-labelledby="downloadDropdown">
                    <li><a class="dropdown-item" href="#" onclick="downloadTimetable('pdf')">
                        <i class="fas fa-file-pdf text-danger me-2"></i>PDF Format
                    </a></li>
                    <li><a class="dropdown-item" href="#" onclick="downloadTimetable('excel')">
                        <i class="fas fa-file-excel text-success me-2"></i>Excel Format
                    </a></li>
                    <li><a class="dropdown-item" href="#" onclick="downloadTimetable('csv')">
                        <i class="fas fa-file-csv text-info me-2"></i>CSV Format
                    </a></li>
                    <li><a class="dropdown-item" href="#" onclick="downloadTimetable('ical')">
                        <i class="fas fa-calendar-alt text-warning me-2"></i>iCal Format
                    </a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="#" onclick="printTimetable()">
                        <i class="fas fa-print text-secondary me-2"></i>Print Timetable
                    </a></li>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Weekly Timetable View -->
    <div class="card">
        <div class="card-header">
            <h6 class="m-0 font-weight-bold">
                <i class="fas fa-calendar-week me-2"></i>Weekly Schedule
            </h6>
        </div>
        <div class="card-body">
            <?php if (empty(array_filter($weekly_schedule))): ?>
                <div class="text-center py-5">
                    <i class="fas fa-calendar-times fa-4x text-muted mb-4"></i>
                    <h5 class="text-muted">No classes scheduled</h5>
                    <p class="text-muted">Your timetable will appear here once courses are scheduled.</p>
                </div>
            <?php else: ?>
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
                                <td class="class-cell">
                                    <div class="class-info">
                                        <strong><?php echo htmlspecialchars($class['course_name']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($class['course_code']); ?></small><br>
                                        <small class="text-muted">
                                            <?php echo date('g:i A', strtotime($class['start_time'])); ?> - 
                                            <?php echo date('g:i A', strtotime($class['end_time'])); ?>
                                        </small><br>
                                        <small class="text-muted">
                                            <i class="fas fa-user me-1"></i>
                                            <?php echo htmlspecialchars($class['first_name'] . ' ' . $class['last_name']); ?>
                                        </small><br>
                                        <?php if ($class['room']): ?>
                                        <small class="text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i>
                                            <?php echo htmlspecialchars($class['room']); ?>
                                        </small>
                                        <?php endif; ?>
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
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Today's Classes -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-calendar-day me-2"></i>Today's Classes - <?php echo date('l'); ?>
                    </h6>
                </div>
                <div class="card-body">
                    <?php 
                    $today = date('l');
                    $today_schedule = isset($weekly_schedule[$today]) ? $weekly_schedule[$today] : [];
                    ?>
                    
                    <?php if (empty($today_schedule)): ?>
                        <div class="text-center py-3">
                            <i class="fas fa-calendar-times fa-2x text-muted mb-2"></i>
                            <p class="text-muted mb-0">No classes today</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($today_schedule as $class): ?>
                        <div class="d-flex align-items-center mb-3 p-2 border rounded">
                            <div class="flex-shrink-0 me-3">
                                <div class="bg-primary text-white rounded-circle p-2 text-center" style="width: 40px; height: 40px; line-height: 24px;">
                                    <i class="fas fa-book"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1"><?php echo htmlspecialchars($class['course_name']); ?></h6>
                                <small class="text-muted">
                                    <?php echo date('g:i A', strtotime($class['start_time'])); ?> - 
                                    <?php echo date('g:i A', strtotime($class['end_time'])); ?>
                                    <?php if ($class['room']): ?>
                                    • <?php echo htmlspecialchars($class['room']); ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Tomorrow's Classes -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-calendar-plus me-2"></i>Tomorrow's Classes - <?php echo date('l', strtotime('+1 day')); ?>
                    </h6>
                </div>
                <div class="card-body">
                    <?php 
                    $tomorrow = date('l', strtotime('+1 day'));
                    $tomorrow_schedule = isset($weekly_schedule[$tomorrow]) ? $weekly_schedule[$tomorrow] : [];
                    ?>
                    
                    <?php if (empty($tomorrow_schedule)): ?>
                        <div class="text-center py-3">
                            <i class="fas fa-calendar-times fa-2x text-muted mb-2"></i>
                            <p class="text-muted mb-0">No classes tomorrow</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($tomorrow_schedule as $class): ?>
                        <div class="d-flex align-items-center mb-3 p-2 border rounded">
                            <div class="flex-shrink-0 me-3">
                                <div class="bg-success text-white rounded-circle p-2 text-center" style="width: 40px; height: 40px; line-height: 24px;">
                                    <i class="fas fa-book"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1"><?php echo htmlspecialchars($class['course_name']); ?></h6>
                                <small class="text-muted">
                                    <?php echo date('g:i A', strtotime($class['start_time'])); ?> - 
                                    <?php echo date('g:i A', strtotime($class['end_time'])); ?>
                                    <?php if ($class['room']): ?>
                                    • <?php echo htmlspecialchars($class['room']); ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function downloadTimetable(format) {
    // Show loading state
    const button = document.getElementById('downloadDropdown');
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Preparing...';
    button.disabled = true;
    
    // Create form and submit
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '<?php echo BASE_URL; ?>student/download_timetable.php';
    
    const formatInput = document.createElement('input');
    formatInput.type = 'hidden';
    formatInput.name = 'format';
    formatInput.value = format;
    
    form.appendChild(formatInput);
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
    
    // Reset button after a delay
    setTimeout(() => {
        button.innerHTML = originalText;
        button.disabled = false;
    }, 2000);
}

function printTimetable() {
    // Create a new window with printable version
    const printWindow = window.open('', '_blank');
    const timetableContent = document.querySelector('.timetable-table').outerHTML;
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>My Timetable - <?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .header { text-align: center; margin-bottom: 30px; }
                .header h1 { color: #333; margin-bottom: 5px; }
                .header p { color: #666; margin: 0; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f8f9fa; font-weight: bold; }
                .class-item { margin-bottom: 5px; padding: 5px; background: #f0f8ff; border-radius: 3px; }
                .course-name { font-weight: bold; color: #333; }
                .course-details { font-size: 0.9em; color: #666; }
                @media print {
                    body { margin: 0; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>My Timetable</h1>
                <p>Student: <?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></p>
                <p>Academic Year: <?php echo date('Y') . '-' . (date('Y') + 1); ?></p>
                <p>Generated on: ${new Date().toLocaleDateString()}</p>
            </div>
            ${timetableContent}
            <script>
                window.onload = function() {
                    window.print();
                    window.onafterprint = function() {
                        window.close();
                    }
                }
            </script>
        </body>
        </html>
    `);
    
    printWindow.document.close();
}
</script>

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

.class-item:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.dropdown-item {
    display: flex;
    align-items: center;
    padding: 10px 16px;
    transition: all 0.2s;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
    transform: translateX(5px);
}

.dropdown-item i {
    width: 20px;
    text-align: center;
}

#downloadDropdown:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

@media print {
    .no-print {
        display: none !important;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
