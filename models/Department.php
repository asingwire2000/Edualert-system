<?php
// Department model for EduAlert System
class Department {
    private $conn;
    
    public function __construct() {
        try {
            $database = new Database();
            $this->conn = $database->getConnection();
            
            if (!$this->conn) {
                throw new Exception("Database connection failed in Department model");
            }
        } catch (Exception $e) {
            error_log("Department model constructor error: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function createDepartment($data) {
        $query = "INSERT INTO departments (name, code, description, head_of_department) 
                  VALUES (:name, :code, :description, :head_of_department)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':code', $data['code']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':head_of_department', $data['head_of_department']);
        
        return $stmt->execute();
    }
    
    public function getAllDepartments() {
        // First check if head_of_department column exists
        try {
            $check_query = "SHOW COLUMNS FROM departments LIKE 'head_of_department'";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->execute();
            $column_exists = $check_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $column_exists = false;
        }
        
        if ($column_exists) {
            $query = "SELECT d.*, 
                             CONCAT(u.first_name, ' ', u.last_name) as head_name,
                             COUNT(c.id) as course_count
                      FROM departments d 
                      LEFT JOIN users u ON d.head_of_department = u.id 
                      LEFT JOIN courses c ON d.id = c.department_id
                      GROUP BY d.id
                      ORDER BY d.name";
        } else {
            $query = "SELECT d.*, 
                             NULL as head_name,
                             NULL as head_of_department,
                             COUNT(c.id) as course_count
                      FROM departments d 
                      LEFT JOIN courses c ON d.id = c.department_id
                      GROUP BY d.id
                      ORDER BY d.name";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getDepartmentById($id) {
        $query = "SELECT d.*, 
                         CONCAT(u.first_name, ' ', u.last_name) as head_name
                  FROM departments d 
                  LEFT JOIN users u ON d.head_of_department = u.id 
                  WHERE d.id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function updateDepartment($id, $data) {
        $query = "UPDATE departments SET 
                  name = :name,
                  code = :code,
                  description = :description,
                  head_of_department = :head_of_department
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':code', $data['code']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':head_of_department', $data['head_of_department']);
        
        return $stmt->execute();
    }
    
    public function deleteDepartment($id) {
        // Check if department has courses
        $check_query = "SELECT COUNT(*) as count FROM courses WHERE department_id = :id";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(':id', $id);
        $check_stmt->execute();
        $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            return false; // Cannot delete department with courses
        }
        
        $query = "DELETE FROM departments WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
    
    public function getDepartmentStats() {
        $query = "SELECT 
                    COUNT(*) as total_departments,
                    SUM(CASE WHEN head_of_department IS NOT NULL THEN 1 ELSE 0 END) as with_head,
                    (SELECT COUNT(*) FROM courses WHERE department_id IS NOT NULL) as total_courses
                  FROM departments";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
