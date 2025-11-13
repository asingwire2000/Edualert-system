<?php
// Course model for EduAlert System
class Course {
    private $conn;
    
    public function __construct() {
        try {
            $database = new Database();
            $this->conn = $database->getConnection();
            
            if (!$this->conn) {
                throw new Exception("Database connection failed in Course model");
            }
        } catch (Exception $e) {
            error_log("Course model constructor error: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function getAllCourses($lecturer_id = null) {
        // Check if additional columns exist
        try {
            $check_query = "SHOW COLUMNS FROM courses LIKE 'is_active'";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute();
            $has_is_active = $check_stmt->rowCount() > 0;
            
            $check_query = "SHOW COLUMNS FROM courses LIKE 'semester'";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute();
            $has_semester = $check_stmt->rowCount() > 0;
            
            $check_query = "SHOW COLUMNS FROM courses LIKE 'academic_year'";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute();
            $has_academic_year = $check_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $has_is_active = false;
            $has_semester = false;
            $has_academic_year = false;
        }
        
        $query = "SELECT c.*, d.name as department_name, 
                         u.first_name, u.last_name,
                         CONCAT(u.first_name, ' ', u.last_name) as lecturer_name";
        
        if (!$has_is_active) $query .= ", 1 as is_active";
        if (!$has_semester) $query .= ", 1 as semester";
        if (!$has_academic_year) $query .= ", '2024/2025' as academic_year";
        
        // Check for year_of_study column
        try {
            $check_query = "SHOW COLUMNS FROM courses LIKE 'year_of_study'";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute();
            $has_year_of_study = $check_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $has_year_of_study = false;
        }
        
        if (!$has_year_of_study) $query .= ", 1 as year_of_study";
        
        $query .= " FROM courses c 
                   LEFT JOIN departments d ON c.department_id = d.id 
                   LEFT JOIN users u ON c.lecturer_id = u.id";
        
        if ($lecturer_id) {
            $query .= " WHERE c.lecturer_id = :lecturer_id";
        }
        
        $query .= " ORDER BY c.name";
        
        $stmt = $this->conn->prepare($query);
        
        if ($lecturer_id) {
            $stmt->bindParam(':lecturer_id', $lecturer_id);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getCourseById($id) {
        $query = "SELECT c.*, d.name as department_name, u.first_name, u.last_name 
                  FROM courses c 
                  LEFT JOIN departments d ON c.department_id = d.id 
                  LEFT JOIN users u ON c.lecturer_id = u.id 
                  WHERE c.id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function createCourse($data) {
        $query = "INSERT INTO courses (name, code, description, department_id, lecturer_id, credits) 
                  VALUES (:name, :code, :description, :department_id, :lecturer_id, :credits)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':code', $data['code']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':department_id', $data['department_id']);
        $stmt->bindParam(':lecturer_id', $data['lecturer_id']);
        $stmt->bindParam(':credits', $data['credits']);
        
        return $stmt->execute();
    }
    
    public function updateCourse($id, $data) {
        $query = "UPDATE courses SET 
                  name = :name,
                  code = :code,
                  description = :description,
                  department_id = :department_id,
                  lecturer_id = :lecturer_id,
                  credits = :credits
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':code', $data['code']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':department_id', $data['department_id']);
        $stmt->bindParam(':lecturer_id', $data['lecturer_id']);
        $stmt->bindParam(':credits', $data['credits']);
        
        return $stmt->execute();
    }
    
    public function deleteCourse($id) {
        $query = "DELETE FROM courses WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function getStudentCourses($student_id) {
        $query = "SELECT c.*, d.name as department_name, u.first_name, u.last_name, e.status as enrollment_status
                  FROM courses c 
                  LEFT JOIN departments d ON c.department_id = d.id 
                  LEFT JOIN users u ON c.lecturer_id = u.id 
                  JOIN enrollments e ON c.id = e.course_id
                  WHERE e.student_id = :student_id AND e.status = 'active'
                  ORDER BY c.name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    
    public function getCourseStats() {
        $query = "SELECT 
                    COUNT(*) as total_courses,
                    COUNT(DISTINCT department_id) as departments_count,
                    COUNT(DISTINCT lecturer_id) as lecturers_with_courses,
                    AVG(credits) as avg_credits
                  FROM courses";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function toggleCourseStatus($id, $is_active) {
        $query = "UPDATE courses SET is_active = :is_active WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':is_active', $is_active);
        return $stmt->execute();
    }
    
    public function getStudentsByCourse($course_id) {
        $query = "SELECT u.id, u.first_name, u.last_name, u.email, e.status as enrollment_status
                  FROM users u 
                  JOIN enrollments e ON u.id = e.student_id 
                  WHERE e.course_id = :course_id AND e.status = 'active' AND u.role = 'student'
                  ORDER BY u.first_name, u.last_name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $course_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function checkEnrollment($student_id, $course_id) {
        $query = "SELECT id FROM enrollments WHERE student_id = :student_id AND course_id = :course_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->bindParam(':course_id', $course_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function enrollStudent($student_id, $course_id) {
        // Check if enrollment_date column exists
        try {
            $check_query = "SHOW COLUMNS FROM enrollments LIKE 'enrollment_date'";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute();
            $has_enrollment_date = $check_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $has_enrollment_date = false;
        }
        
        if ($has_enrollment_date) {
            $query = "INSERT INTO enrollments (student_id, course_id, status, enrollment_date) 
                      VALUES (:student_id, :course_id, 'active', NOW())";
        } else {
            $query = "INSERT INTO enrollments (student_id, course_id, status) 
                      VALUES (:student_id, :course_id, 'active')";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->bindParam(':course_id', $course_id);
        return $stmt->execute();
    }
    
    public function unenrollStudent($student_id, $course_id) {
        $query = "UPDATE enrollments SET status = 'inactive' 
                  WHERE student_id = :student_id AND course_id = :course_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->bindParam(':course_id', $course_id);
        return $stmt->execute();
    }
    
    public function updateEnrollmentStatus($enrollment_id, $status) {
        $query = "UPDATE enrollments SET status = :status WHERE id = :enrollment_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':enrollment_id', $enrollment_id);
        return $stmt->execute();
    }
    
    public function getAllEnrollments($course_id = null, $department_id = null, $status = null, $year_of_study = null, $student_id = null) {
        // Check if enrollment_date column exists
        try {
            $check_query = "SHOW COLUMNS FROM enrollments LIKE 'enrollment_date'";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute();
            $has_enrollment_date = $check_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $has_enrollment_date = false;
        }
        
        $enrollment_date_field = $has_enrollment_date ? "e.enrollment_date" : "NOW() as enrollment_date";
        
        // Check for additional course columns
        try {
            $check_year_query = "SHOW COLUMNS FROM courses LIKE 'year_of_study'";
            $check_year_stmt = $this->conn->prepare($check_year_query);
            $check_year_stmt->execute();
            $has_year_of_study = $check_year_stmt->rowCount() > 0;
            
            $check_semester_query = "SHOW COLUMNS FROM courses LIKE 'semester'";
            $check_semester_stmt = $this->conn->prepare($check_semester_query);
            $check_semester_stmt->execute();
            $has_semester = $check_semester_stmt->rowCount() > 0;
            
            $check_academic_year_query = "SHOW COLUMNS FROM courses LIKE 'academic_year'";
            $check_academic_year_stmt = $this->conn->prepare($check_academic_year_query);
            $check_academic_year_stmt->execute();
            $has_academic_year = $check_academic_year_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $has_year_of_study = false;
            $has_semester = false;
            $has_academic_year = false;
        }
        
        $year_of_study_field = $has_year_of_study ? "c.year_of_study" : "1 as year_of_study";
        $semester_field = $has_semester ? "c.semester" : "1 as semester";
        $academic_year_field = $has_academic_year ? "c.academic_year" : "'2024/2025' as academic_year";
        
        $query = "SELECT e.id as enrollment_id, e.status, $enrollment_date_field,
                         u.id as student_id, u.first_name as student_first_name, 
                         u.last_name as student_last_name, u.email as student_email,
                         c.id as course_id, c.name as course_name, c.code as course_code, c.credits,
                         $semester_field, $year_of_study_field, $academic_year_field,
                         d.name as department_name
                  FROM enrollments e
                  JOIN users u ON e.student_id = u.id
                  JOIN courses c ON e.course_id = c.id
                  LEFT JOIN departments d ON c.department_id = d.id
                  WHERE 1=1";
        
        $params = [];
        
        if ($course_id) {
            $query .= " AND c.id = :course_id";
            $params[':course_id'] = $course_id;
        }
        
        if ($department_id) {
            $query .= " AND c.department_id = :department_id";
            $params[':department_id'] = $department_id;
        }
        
        if ($status) {
            $query .= " AND e.status = :status";
            $params[':status'] = $status;
        }
        
        if ($year_of_study) {
            $query .= " AND c.year_of_study = :year_of_study";
            $params[':year_of_study'] = $year_of_study;
        }
        
        if ($student_id) {
            $query .= " AND u.id = :student_id";
            $params[':student_id'] = $student_id;
        }
        
        $query .= " ORDER BY e.enrollment_date DESC";
        
        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getEnrollmentStatistics() {
        $query = "SELECT 
                    COUNT(DISTINCT e.student_id) as total_enrolled_students,
                    COUNT(e.id) as total_enrollments,
                    COUNT(DISTINCT e.course_id) as courses_with_enrollments,
                    AVG(enrollments_per_student.enrollment_count) as avg_enrollments_per_student
                  FROM enrollments e
                  JOIN (
                      SELECT student_id, COUNT(*) as enrollment_count 
                      FROM enrollments 
                      WHERE status = 'active' 
                      GROUP BY student_id
                  ) enrollments_per_student ON e.student_id = enrollments_per_student.student_id
                  WHERE e.status = 'active'";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function removeEnrollment($enrollment_id) {
        $query = "DELETE FROM enrollments WHERE id = :enrollment_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':enrollment_id', $enrollment_id);
        return $stmt->execute();
    }
    
    public function getCoursesByLecturer($lecturer_id) {
        // Check for lecturer_id column existence
        try {
            $check_query = "SHOW COLUMNS FROM courses LIKE 'lecturer_id'";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute();
            $has_lecturer_id = $check_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $has_lecturer_id = false;
        }
        
        if ($has_lecturer_id) {
            $query = "SELECT c.*, d.name as department_name 
                      FROM courses c 
                      LEFT JOIN departments d ON c.department_id = d.id 
                      WHERE c.lecturer_id = :lecturer_id 
                      ORDER BY c.name";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':lecturer_id', $lecturer_id);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            // Fallback: return all courses if lecturer_id column doesn't exist
            return $this->getAllCourses();
        }
    }
}
?>
