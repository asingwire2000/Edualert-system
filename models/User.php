<?php
// User model for EduAlert System
class User {
    private $conn;
    
    public function __construct() {
        try {
            $database = new Database();
            $this->conn = $database->getConnection();
            
            if (!$this->conn) {
                throw new Exception("Database connection failed in User model");
            }
        } catch (Exception $e) {
            error_log("User model constructor error: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function getAllUsers($role = null) {
        $query = "SELECT id, username, email, role, first_name, last_name, phone, is_active, created_at 
                  FROM users";
        
        if ($role) {
            $query .= " WHERE role = :role";
        }
        
        $query .= " ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        
        if ($role) {
            $stmt->bindParam(':role', $role);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getUsersByRole($role) {
        return $this->getAllUsers($role);
    }
    
    public function getUserById($id) {
        $query = "SELECT * FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function updateUser($id, $data) {
        $query = "UPDATE users SET 
                  username = :username,
                  email = :email,
                  first_name = :first_name,
                  last_name = :last_name,
                  phone = :phone,
                  role = :role,
                  is_active = :is_active
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':username', $data['username']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':first_name', $data['first_name']);
        $stmt->bindParam(':last_name', $data['last_name']);
        $stmt->bindParam(':phone', $data['phone']);
        $stmt->bindParam(':role', $data['role']);
        $stmt->bindParam(':is_active', $data['is_active']);
        
        return $stmt->execute();
    }
    
    public function deleteUser($id) {
        // Soft delete - set is_active to 0
        $query = "UPDATE users SET is_active = 0 WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function getUserStats() {
        $query = "SELECT 
                    COUNT(*) as total_users,
                    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_count,
                    SUM(CASE WHEN role = 'lecturer' THEN 1 ELSE 0 END) as lecturer_count,
                    SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as student_count,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users
                  FROM users";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getStudentsByLecturer($lecturer_id) {
        $query = "SELECT DISTINCT u.id, u.username, u.email, u.first_name, u.last_name, u.phone
                  FROM users u
                  JOIN enrollments e ON u.id = e.student_id
                  JOIN courses c ON e.course_id = c.id
                  WHERE c.lecturer_id = :lecturer_id AND u.role = 'student' AND u.is_active = 1
                  ORDER BY u.first_name, u.last_name";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':lecturer_id', $lecturer_id);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
