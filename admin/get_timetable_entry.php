<?php
require_once '../config/config.php';
requireRole('admin');

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid entry ID']);
    exit;
}

try {
    $timetableModel = new Timetable();
    $entry_id = (int)$_GET['id'];
    
    // Get timetable entry with course information
    $query = "SELECT t.*, c.name as course_name, c.code as course_code, 
                     c.year_of_study as course_year_of_study,
                     CONCAT(u.first_name, ' ', u.last_name) as lecturer_name
              FROM timetables t 
              JOIN courses c ON t.course_id = c.id 
              LEFT JOIN users u ON c.lecturer_id = u.id
              WHERE t.id = :id";
    
    $database = new Database();
    $conn = $database->getConnection();
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $entry_id);
    $stmt->execute();
    
    $entry = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$entry) {
        http_response_code(404);
        echo json_encode(['error' => 'Timetable entry not found']);
        exit;
    }
    
    // Determine the time slot based on start and end times
    $time_slot = '';
    $start_time = $entry['start_time'];
    $end_time = $entry['end_time'];
    
    if ($start_time == '08:00:00' && $end_time == '11:00:00') {
        $time_slot = '08:00-11:00';
    } elseif ($start_time == '11:30:00' && $end_time == '14:30:00') {
        $time_slot = '11:30-14:30';
    } elseif ($start_time == '15:00:00' && $end_time == '18:00:00') {
        $time_slot = '15:00-18:00';
    } elseif ($start_time == '18:30:00' && $end_time == '21:30:00') {
        $time_slot = '18:30-21:30';
    }
    
    // Add time slot to response
    $entry['time_slot'] = $time_slot;
    
    // Format times for display
    $entry['start_time_formatted'] = date('H:i', strtotime($start_time));
    $entry['end_time_formatted'] = date('H:i', strtotime($end_time));
    
    echo json_encode($entry);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch timetable entry: ' . $e->getMessage()]);
}
?>
