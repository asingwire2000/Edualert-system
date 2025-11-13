<?php
// Timetable model for EduAlert System
class Timetable {
    private $conn;
    
    public function __construct() {
        try {
            $database = new Database();
            $this->conn = $database->getConnection();
            
            if (!$this->conn) {
                throw new Exception("Database connection failed in Timetable model");
            }
        } catch (Exception $e) {
            error_log("Timetable model constructor error: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function createTimetableEntry($data) {
        // Check if timetables table exists and has required columns
        try {
            $check_query = "SHOW COLUMNS FROM timetables LIKE 'created_by'";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute();
            $has_created_by = $check_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $has_created_by = false;
        }
        
        // Check if year_of_study_override column exists
        try {
            $check_override_query = "SHOW COLUMNS FROM timetables LIKE 'year_of_study_override'";
            $check_override_stmt = $this->conn->prepare($check_override_query);
            $check_override_stmt->execute();
            $has_year_override = $check_override_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $has_year_override = false;
        }
        
        if ($has_created_by && $has_year_override) {
            $query = "INSERT INTO timetables (course_id, day_of_week, start_time, end_time, room, semester, academic_year, year_of_study_override, created_by) 
                      VALUES (:course_id, :day_of_week, :start_time, :end_time, :room, :semester, :academic_year, :year_of_study_override, :created_by)";
        } else if ($has_created_by) {
            $query = "INSERT INTO timetables (course_id, day_of_week, start_time, end_time, room, semester, academic_year, created_by) 
                      VALUES (:course_id, :day_of_week, :start_time, :end_time, :room, :semester, :academic_year, :created_by)";
        } else if ($has_year_override) {
            $query = "INSERT INTO timetables (course_id, day_of_week, start_time, end_time, room, semester, academic_year, year_of_study_override) 
                      VALUES (:course_id, :day_of_week, :start_time, :end_time, :room, :semester, :academic_year, :year_of_study_override)";
        } else {
            $query = "INSERT INTO timetables (course_id, day_of_week, start_time, end_time, room, semester, academic_year) 
                      VALUES (:course_id, :day_of_week, :start_time, :end_time, :room, :semester, :academic_year)";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $data['course_id']);
        $stmt->bindParam(':day_of_week', $data['day_of_week']);
        $stmt->bindParam(':start_time', $data['start_time']);
        $stmt->bindParam(':end_time', $data['end_time']);
        $stmt->bindParam(':room', $data['room']);
        $stmt->bindParam(':semester', $data['semester']);
        $stmt->bindParam(':academic_year', $data['academic_year']);
        
        if ($has_created_by && isset($data['created_by'])) {
            $stmt->bindParam(':created_by', $data['created_by']);
        }
        
        if ($has_year_override && isset($data['year_of_study_override'])) {
            $stmt->bindParam(':year_of_study_override', $data['year_of_study_override']);
        }
        
        return $stmt->execute();
    }
    
    public function getTimetable($user_id = null, $role = null, $semester = null, $academic_year = null) {
        $query = "SELECT t.*, c.name as course_name, c.code as course_code, 
                         d.name as department_name, u.first_name, u.last_name
                  FROM timetables t 
                  JOIN courses c ON t.course_id = c.id 
                  LEFT JOIN departments d ON c.department_id = d.id 
                  LEFT JOIN users u ON c.lecturer_id = u.id";
        
        $conditions = [];
        $params = [];
        
        if ($role == 'lecturer') {
            $conditions[] = "c.lecturer_id = :user_id";
            $params[':user_id'] = $user_id;
        } elseif ($role == 'student') {
            $conditions[] = "c.id IN (SELECT course_id FROM enrollments WHERE student_id = :user_id AND status = 'active')";
            $params[':user_id'] = $user_id;
        }
        
        if ($semester) {
            $conditions[] = "t.semester = :semester";
            $params[':semester'] = $semester;
        }
        
        if ($academic_year) {
            $conditions[] = "t.academic_year = :academic_year";
            $params[':academic_year'] = $academic_year;
        }
        
        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }
        
        $query .= " ORDER BY 
                    CASE t.day_of_week 
                        WHEN 'Monday' THEN 1 
                        WHEN 'Tuesday' THEN 2 
                        WHEN 'Wednesday' THEN 3 
                        WHEN 'Thursday' THEN 4 
                        WHEN 'Friday' THEN 5 
                        WHEN 'Saturday' THEN 6 
                        WHEN 'Sunday' THEN 7 
                    END, t.start_time";
        
        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getTimetableById($id) {
        $query = "SELECT t.*, c.name as course_name, c.code as course_code 
                  FROM timetables t 
                  JOIN courses c ON t.course_id = c.id 
                  WHERE t.id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function updateTimetableEntry($id, $data) {
        // Check if year_of_study_override column exists
        try {
            $check_override_query = "SHOW COLUMNS FROM timetables LIKE 'year_of_study_override'";
            $check_override_stmt = $this->conn->prepare($check_override_query);
            $check_override_stmt->execute();
            $has_year_override = $check_override_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $has_year_override = false;
        }
        
        if ($has_year_override) {
            $query = "UPDATE timetables SET 
                      course_id = :course_id,
                      day_of_week = :day_of_week,
                      start_time = :start_time,
                      end_time = :end_time,
                      room = :room,
                      semester = :semester,
                      academic_year = :academic_year,
                      year_of_study_override = :year_of_study_override
                      WHERE id = :id";
        } else {
            $query = "UPDATE timetables SET 
                      course_id = :course_id,
                      day_of_week = :day_of_week,
                      start_time = :start_time,
                      end_time = :end_time,
                      room = :room,
                      semester = :semester,
                      academic_year = :academic_year
                      WHERE id = :id";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':course_id', $data['course_id']);
        $stmt->bindParam(':day_of_week', $data['day_of_week']);
        $stmt->bindParam(':start_time', $data['start_time']);
        $stmt->bindParam(':end_time', $data['end_time']);
        $stmt->bindParam(':room', $data['room']);
        $stmt->bindParam(':semester', $data['semester']);
        $stmt->bindParam(':academic_year', $data['academic_year']);
        
        if ($has_year_override && isset($data['year_of_study_override'])) {
            $stmt->bindParam(':year_of_study_override', $data['year_of_study_override']);
        }
        
        return $stmt->execute();
    }
    
    public function deleteTimetableEntry($id) {
        $query = "DELETE FROM timetables WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function getWeeklyTimetable($user_id = null, $role = null) {
        $timetable_data = $this->getTimetable($user_id, $role);
        
        $weekly_schedule = [
            'Monday' => [],
            'Tuesday' => [],
            'Wednesday' => [],
            'Thursday' => [],
            'Friday' => [],
            'Saturday' => [],
            'Sunday' => []
        ];
        
        foreach ($timetable_data as $entry) {
            $weekly_schedule[$entry['day_of_week']][] = $entry;
        }
        
        return $weekly_schedule;
    }
    
    public function getAllTimetableEntries() {
        // Check for course columns existence
        try {
            $check_query = "SHOW COLUMNS FROM courses LIKE 'year_of_study'";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute();
            $has_year_of_study = $check_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $has_year_of_study = false;
        }
        
        $year_of_study_field = $has_year_of_study ? "c.year_of_study" : "1 as year_of_study";
        
        $query = "SELECT t.*, c.name as course_name, c.code as course_code, $year_of_study_field,
                         c.semester, c.academic_year,
                         CONCAT(u.first_name, ' ', u.last_name) as lecturer_name
                  FROM timetables t 
                  JOIN courses c ON t.course_id = c.id 
                  LEFT JOIN users u ON c.lecturer_id = u.id
                  ORDER BY c.year_of_study, t.day_of_week, t.start_time";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function checkTimeConflict($course_id, $day_of_week, $start_time, $end_time, $exclude_id = null) {
        $query = "SELECT COUNT(*) as count FROM timetables t
                  JOIN courses c ON t.course_id = c.id
                  WHERE c.lecturer_id = (SELECT lecturer_id FROM courses WHERE id = :course_id)
                  AND t.day_of_week = :day_of_week
                  AND (
                      (t.start_time <= :start_time AND t.end_time > :start_time) OR
                      (t.start_time < :end_time AND t.end_time >= :end_time) OR
                      (t.start_time >= :start_time AND t.end_time <= :end_time)
                  )";
        
        if ($exclude_id) {
            $query .= " AND t.id != :exclude_id";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $course_id);
        $stmt->bindParam(':day_of_week', $day_of_week);
        $stmt->bindParam(':start_time', $start_time);
        $stmt->bindParam(':end_time', $end_time);
        
        if ($exclude_id) {
            $stmt->bindParam(':exclude_id', $exclude_id);
        }
        
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['count'] > 0;
    }
}
?>
