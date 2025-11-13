<?php
require_once '../config/config.php';
requireRole('student');

// Get the requested format
$format = $_POST['format'] ?? 'pdf';

// Initialize models
$timetableModel = new Timetable();

// Get student's weekly schedule
$weekly_schedule = $timetableModel->getWeeklyTimetable($_SESSION['user_id'], 'student');

// Get student info
$userModel = new User();
$student = $userModel->getUserById($_SESSION['user_id']);

$student_name = $student['first_name'] . ' ' . $student['last_name'];
$academic_year = date('Y') . '-' . (date('Y') + 1);
$generated_date = date('Y-m-d H:i:s');

switch ($format) {
    case 'pdf':
        generatePDF($weekly_schedule, $student_name, $academic_year);
        break;
    case 'excel':
        generateExcel($weekly_schedule, $student_name, $academic_year);
        break;
    case 'csv':
        generateCSV($weekly_schedule, $student_name, $academic_year);
        break;
    case 'ical':
        generateICal($weekly_schedule, $student_name, $academic_year);
        break;
    default:
        http_response_code(400);
        echo "Invalid format requested";
        exit;
}

function generatePDF($schedule, $student_name, $academic_year) {
    // Simple HTML to PDF conversion
    $html = generateHTMLTimetable($schedule, $student_name, $academic_year);
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="timetable_' . date('Y-m-d') . '.pdf"');
    
    // For now, we'll use a simple HTML response that can be saved as PDF by the browser
    // In a production environment, you'd use a library like TCPDF or mPDF
    echo $html;
}

function generateExcel($schedule, $student_name, $academic_year) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="timetable_' . date('Y-m-d') . '.xls"');
    
    echo generateExcelContent($schedule, $student_name, $academic_year);
}

function generateCSV($schedule, $student_name, $academic_year) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="timetable_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV Header
    fputcsv($output, ['Student Timetable']);
    fputcsv($output, ['Student:', $student_name]);
    fputcsv($output, ['Academic Year:', $academic_year]);
    fputcsv($output, ['Generated:', date('Y-m-d H:i:s')]);
    fputcsv($output, []); // Empty line
    
    // Timetable header
    fputcsv($output, ['Time', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']);
    
    // Time slots
    $time_slots = [
        '08:00-09:00', '09:00-10:00', '10:00-11:00', '11:00-12:00',
        '12:00-13:00', '13:00-14:00', '14:00-15:00', '15:00-16:00',
        '16:00-17:00', '17:00-18:00'
    ];
    
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    
    foreach ($time_slots as $time) {
        $row = [$time];
        foreach ($days as $day) {
            $classes = [];
            if (isset($schedule[$day])) {
                foreach ($schedule[$day] as $class) {
                    if (isTimeInRange($time, $class['start_time'], $class['end_time'])) {
                        $classes[] = $class['course_name'] . ' (' . $class['course_code'] . ')';
                    }
                }
            }
            $row[] = implode('; ', $classes);
        }
        fputcsv($output, $row);
    }
    
    fclose($output);
}

function generateICal($schedule, $student_name, $academic_year) {
    header('Content-Type: text/calendar');
    header('Content-Disposition: attachment; filename="timetable_' . date('Y-m-d') . '.ics"');
    
    $ical = "BEGIN:VCALENDAR\r\n";
    $ical .= "VERSION:2.0\r\n";
    $ical .= "PRODID:-//EduAlert//Timetable//EN\r\n";
    $ical .= "CALSCALE:GREGORIAN\r\n";
    $ical .= "METHOD:PUBLISH\r\n";
    $ical .= "X-WR-CALNAME:My Timetable - $student_name\r\n";
    $ical .= "X-WR-TIMEZONE:UTC\r\n";
    
    $days_map = [
        'Monday' => 'MO',
        'Tuesday' => 'TU', 
        'Wednesday' => 'WE',
        'Thursday' => 'TH',
        'Friday' => 'FR',
        'Saturday' => 'SA',
        'Sunday' => 'SU'
    ];
    
    foreach ($schedule as $day => $classes) {
        if (isset($days_map[$day])) {
            foreach ($classes as $class) {
                $uid = uniqid();
                $start_time = str_replace(':', '', $class['start_time']) . '00';
                $end_time = str_replace(':', '', $class['end_time']) . '00';
                
                $ical .= "BEGIN:VEVENT\r\n";
                $ical .= "UID:$uid@edualert.local\r\n";
                $ical .= "DTSTAMP:" . date('Ymd\THis\Z') . "\r\n";
                $ical .= "DTSTART;TZID=UTC:20240101T$start_time\r\n";
                $ical .= "DTEND;TZID=UTC:20240101T$end_time\r\n";
                $ical .= "RRULE:FREQ=WEEKLY;BYDAY=" . $days_map[$day] . "\r\n";
                $ical .= "SUMMARY:" . $class['course_name'] . " (" . $class['course_code'] . ")\r\n";
                $ical .= "DESCRIPTION:Course: " . $class['course_name'] . "\\nCode: " . $class['course_code'];
                if (!empty($class['room'])) {
                    $ical .= "\\nRoom: " . $class['room'];
                }
                if (!empty($class['lecturer_name'])) {
                    $ical .= "\\nLecturer: " . $class['lecturer_name'];
                }
                $ical .= "\r\n";
                if (!empty($class['room'])) {
                    $ical .= "LOCATION:" . $class['room'] . "\r\n";
                }
                $ical .= "END:VEVENT\r\n";
            }
        }
    }
    
    $ical .= "END:VCALENDAR\r\n";
    
    echo $ical;
}

function generateHTMLTimetable($schedule, $student_name, $academic_year) {
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <title>Timetable - ' . htmlspecialchars($student_name) . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
            .header h1 { color: #333; margin-bottom: 10px; }
            .header p { color: #666; margin: 5px 0; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 12px; text-align: left; vertical-align: top; }
            th { background-color: #f8f9fa; font-weight: bold; text-align: center; }
            .time-slot { background-color: #f0f0f0; font-weight: bold; text-align: center; }
            .class-item { margin-bottom: 8px; padding: 8px; background: #e3f2fd; border-radius: 4px; border-left: 4px solid #2196f3; }
            .course-name { font-weight: bold; color: #1976d2; margin-bottom: 4px; }
            .course-details { font-size: 0.9em; color: #666; }
            .footer { margin-top: 30px; text-align: center; font-size: 0.9em; color: #999; border-top: 1px solid #ddd; padding-top: 20px; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Student Timetable</h1>
            <p><strong>Student:</strong> ' . htmlspecialchars($student_name) . '</p>
            <p><strong>Academic Year:</strong> ' . htmlspecialchars($academic_year) . '</p>
            <p><strong>Generated:</strong> ' . date('F j, Y \a\t g:i A') . '</p>
        </div>
        
        <table>
            <thead>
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
            <tbody>';
    
    $time_slots = [
        '08:00-09:00', '09:00-10:00', '10:00-11:00', '11:00-12:00',
        '12:00-13:00', '13:00-14:00', '14:00-15:00', '15:00-16:00',
        '16:00-17:00', '17:00-18:00'
    ];
    
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    
    foreach ($time_slots as $time) {
        $html .= '<tr><td class="time-slot">' . $time . '</td>';
        
        foreach ($days as $day) {
            $html .= '<td>';
            if (isset($schedule[$day])) {
                foreach ($schedule[$day] as $class) {
                    if (isTimeInRange($time, $class['start_time'], $class['end_time'])) {
                        $html .= '<div class="class-item">';
                        $html .= '<div class="course-name">' . htmlspecialchars($class['course_name']) . '</div>';
                        $html .= '<div class="course-details">';
                        $html .= '<strong>Code:</strong> ' . htmlspecialchars($class['course_code']) . '<br>';
                        if (!empty($class['lecturer_name'])) {
                            $html .= '<strong>Lecturer:</strong> ' . htmlspecialchars($class['lecturer_name']) . '<br>';
                        }
                        if (!empty($class['room'])) {
                            $html .= '<strong>Room:</strong> ' . htmlspecialchars($class['room']);
                        }
                        $html .= '</div></div>';
                    }
                }
            }
            $html .= '</td>';
        }
        
        $html .= '</tr>';
    }
    
    $html .= '</tbody>
        </table>
        
        <div class="footer">
            <p>Generated by EduAlert System | ' . date('Y') . '</p>
        </div>
    </body>
    </html>';
    
    return $html;
}

function generateExcelContent($schedule, $student_name, $academic_year) {
    $content = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
        <style>
            table { border-collapse: collapse; width: 100%; }
            th, td { border: 1px solid #000; padding: 8px; text-align: left; vertical-align: top; }
            th { background-color: #f0f0f0; font-weight: bold; text-align: center; }
            .header { font-weight: bold; text-align: center; margin-bottom: 20px; }
            .time-slot { background-color: #f0f0f0; font-weight: bold; text-align: center; }
        </style>
    </head>
    <body>
        <div class="header">
            <h2>Student Timetable</h2>
            <p>Student: ' . htmlspecialchars($student_name) . '</p>
            <p>Academic Year: ' . htmlspecialchars($academic_year) . '</p>
            <p>Generated: ' . date('Y-m-d H:i:s') . '</p>
        </div>
        
        <table>
            <tr>
                <th>Time</th>
                <th>Monday</th>
                <th>Tuesday</th>
                <th>Wednesday</th>
                <th>Thursday</th>
                <th>Friday</th>
                <th>Saturday</th>
                <th>Sunday</th>
            </tr>';
    
    $time_slots = [
        '08:00-09:00', '09:00-10:00', '10:00-11:00', '11:00-12:00',
        '12:00-13:00', '13:00-14:00', '14:00-15:00', '15:00-16:00',
        '16:00-17:00', '17:00-18:00'
    ];
    
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    
    foreach ($time_slots as $time) {
        $content .= '<tr><td class="time-slot">' . $time . '</td>';
        
        foreach ($days as $day) {
            $content .= '<td>';
            if (isset($schedule[$day])) {
                $classes = [];
                foreach ($schedule[$day] as $class) {
                    if (isTimeInRange($time, $class['start_time'], $class['end_time'])) {
                        $class_info = $class['course_name'] . ' (' . $class['course_code'] . ')';
                        if (!empty($class['lecturer_name'])) {
                            $class_info .= '\nLecturer: ' . $class['lecturer_name'];
                        }
                        if (!empty($class['room'])) {
                            $class_info .= '\nRoom: ' . $class['room'];
                        }
                        $classes[] = $class_info;
                    }
                }
                $content .= implode('\n\n', $classes);
            }
            $content .= '</td>';
        }
        
        $content .= '</tr>';
    }
    
    $content .= '</table>
    </body>
    </html>';
    
    return $content;
}

function isTimeInRange($time_slot, $start_time, $end_time) {
    list($slot_start, $slot_end) = explode('-', $time_slot);
    
    $slot_start_minutes = timeToMinutes($slot_start);
    $slot_end_minutes = timeToMinutes($slot_end);
    $class_start_minutes = timeToMinutes($start_time);
    $class_end_minutes = timeToMinutes($end_time);
    
    return ($class_start_minutes < $slot_end_minutes && $class_end_minutes > $slot_start_minutes);
}

function timeToMinutes($time) {
    list($hours, $minutes) = explode(':', $time);
    return ($hours * 60) + $minutes;
}
?>
