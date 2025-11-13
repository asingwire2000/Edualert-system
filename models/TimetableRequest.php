<?php
class TimetableRequest {
    private $conn;
    
    public function __construct() {
        try {
            $database = new Database();
            $this->conn = $database->getConnection();
            if (!$this->conn) {
                throw new Exception("Database connection failed in TimetableRequest model");
            }
        } catch (Exception $e) {
            error_log("TimetableRequest model constructor error: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function createRequest($data) {
        // Check if timetable_requests table exists
        try {
            $check_query = "SHOW TABLES LIKE 'timetable_requests'";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute();
            $table_exists = $check_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $table_exists = false;
        }
        
        if (!$table_exists) {
            throw new Exception("Timetable requests table not found. Please run database update.");
        }
        
        $query = "INSERT INTO timetable_requests (
                    timetable_id, course_id, day_of_week, start_time, end_time, 
                    room, semester, academic_year, request_type, requested_by, request_notes
                  ) VALUES (
                    :timetable_id, :course_id, :day_of_week, :start_time, :end_time,
                    :room, :semester, :academic_year, :request_type, :requested_by, :request_notes
                  )";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':timetable_id', $data['timetable_id']);
        $stmt->bindParam(':course_id', $data['course_id']);
        $stmt->bindParam(':day_of_week', $data['day_of_week']);
        $stmt->bindParam(':start_time', $data['start_time']);
        $stmt->bindParam(':end_time', $data['end_time']);
        $stmt->bindParam(':room', $data['room']);
        $stmt->bindParam(':semester', $data['semester']);
        $stmt->bindParam(':academic_year', $data['academic_year']);
        $stmt->bindParam(':request_type', $data['request_type']);
        $stmt->bindParam(':requested_by', $data['requested_by']);
        $stmt->bindParam(':request_notes', $data['request_notes']);
        
        return $stmt->execute();
    }
    
    public function getPendingRequests($limit = null) {
        $query = "SELECT tr.*, c.name as course_name, c.code as course_code,
                         CONCAT(u.first_name, ' ', u.last_name) as requester_name,
                         u.role as requester_role,
                         d.name as department_name
                  FROM timetable_requests tr
                  JOIN courses c ON tr.course_id = c.id
                  JOIN users u ON tr.requested_by = u.id
                  LEFT JOIN departments d ON c.department_id = d.id
                  WHERE tr.status = 'pending'
                  ORDER BY tr.created_at DESC";
        
        if ($limit) {
            $query .= " LIMIT " . (int)$limit;
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getRequestById($id) {
        $query = "SELECT tr.*, c.name as course_name, c.code as course_code,
                         CONCAT(u.first_name, ' ', u.last_name) as requester_name,
                         u.role as requester_role,
                         d.name as department_name
                  FROM timetable_requests tr
                  JOIN courses c ON tr.course_id = c.id
                  JOIN users u ON tr.requested_by = u.id
                  LEFT JOIN departments d ON c.department_id = d.id
                  WHERE tr.id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function approveRequest($request_id, $admin_id) {
        try {
            $this->conn->beginTransaction();
            
            // Get request details
            $request = $this->getRequestById($request_id);
            if (!$request) {
                throw new Exception("Request not found");
            }
            
            // Handle different request types
            switch ($request['request_type']) {
                case 'create':
                    // Create new timetable entry
                    $timetable_query = "INSERT INTO timetables (
                        course_id, day_of_week, start_time, end_time, room, 
                        semester, academic_year, status, requested_by, approved_by, 
                        approved_at, created_by
                    ) VALUES (
                        :course_id, :day_of_week, :start_time, :end_time, :room,
                        :semester, :academic_year, 'active', :requested_by, :approved_by,
                        NOW(), :created_by
                    )";
                    
                    $stmt = $this->conn->prepare($timetable_query);
                    $stmt->bindParam(':course_id', $request['course_id']);
                    $stmt->bindParam(':day_of_week', $request['day_of_week']);
                    $stmt->bindParam(':start_time', $request['start_time']);
                    $stmt->bindParam(':end_time', $request['end_time']);
                    $stmt->bindParam(':room', $request['room']);
                    $stmt->bindParam(':semester', $request['semester']);
                    $stmt->bindParam(':academic_year', $request['academic_year']);
                    $stmt->bindParam(':requested_by', $request['requested_by']);
                    $stmt->bindParam(':approved_by', $admin_id);
                    $stmt->bindParam(':created_by', $admin_id);
                    $stmt->execute();
                    break;
                    
                case 'update':
                    // Update existing timetable entry
                    if ($request['timetable_id']) {
                        $update_query = "UPDATE timetables SET 
                            course_id = :course_id, day_of_week = :day_of_week,
                            start_time = :start_time, end_time = :end_time, room = :room,
                            semester = :semester, academic_year = :academic_year,
                            approved_by = :approved_by, approved_at = NOW()
                            WHERE id = :timetable_id";
                        
                        $stmt = $this->conn->prepare($update_query);
                        $stmt->bindParam(':course_id', $request['course_id']);
                        $stmt->bindParam(':day_of_week', $request['day_of_week']);
                        $stmt->bindParam(':start_time', $request['start_time']);
                        $stmt->bindParam(':end_time', $request['end_time']);
                        $stmt->bindParam(':room', $request['room']);
                        $stmt->bindParam(':semester', $request['semester']);
                        $stmt->bindParam(':academic_year', $request['academic_year']);
                        $stmt->bindParam(':approved_by', $admin_id);
                        $stmt->bindParam(':timetable_id', $request['timetable_id']);
                        $stmt->execute();
                    }
                    break;
                    
                case 'delete':
                    // Delete timetable entry
                    if ($request['timetable_id']) {
                        $delete_query = "DELETE FROM timetables WHERE id = :timetable_id";
                        $stmt = $this->conn->prepare($delete_query);
                        $stmt->bindParam(':timetable_id', $request['timetable_id']);
                        $stmt->execute();
                    }
                    break;
            }
            
            // Update request status
            $update_request_query = "UPDATE timetable_requests SET 
                status = 'approved', approved_by = :approved_by, approved_at = NOW()
                WHERE id = :request_id";
            
            $stmt = $this->conn->prepare($update_request_query);
            $stmt->bindParam(':approved_by', $admin_id);
            $stmt->bindParam(':request_id', $request_id);
            $stmt->execute();
            
            $this->conn->commit();
            return true;
            
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("Error approving timetable request: " . $e->getMessage());
            return false;
        }
    }
    
    public function rejectRequest($request_id, $admin_id, $reason) {
        $query = "UPDATE timetable_requests SET 
            status = 'rejected', approved_by = :approved_by, 
            approved_at = NOW(), rejection_reason = :reason
            WHERE id = :request_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':approved_by', $admin_id);
        $stmt->bindParam(':reason', $reason);
        $stmt->bindParam(':request_id', $request_id);
        
        return $stmt->execute();
    }
    
    public function getLecturerRequests($lecturer_id, $status = null) {
        $query = "SELECT tr.*, c.name as course_name, c.code as course_code,
                         CONCAT(a.first_name, ' ', a.last_name) as approver_name
                  FROM timetable_requests tr
                  JOIN courses c ON tr.course_id = c.id
                  LEFT JOIN users a ON tr.approved_by = a.id
                  WHERE tr.requested_by = :lecturer_id";
        
        if ($status) {
            $query .= " AND tr.status = :status";
        }
        
        $query .= " ORDER BY tr.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':lecturer_id', $lecturer_id);
        
        if ($status) {
            $stmt->bindParam(':status', $status);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getRequestsCount($status = 'pending') {
        $query = "SELECT COUNT(*) as count FROM timetable_requests WHERE status = :status";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }
}
?>
