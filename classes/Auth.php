<?php
// Authentication class for EduAlert System
class Auth {
    private $conn;
    
    public function __construct() {
        try {
            $database = new Database();
            $this->conn = $database->getConnection();
            
            if (!$this->conn) {
                throw new Exception("Database connection failed");
            }
        } catch (Exception $e) {
            error_log("Auth constructor error: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function login($username, $password) {
        $query = "SELECT id, username, email, password, role, first_name, last_name, is_active 
                  FROM users WHERE (username = :username OR email = :username) AND is_active = 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        // Debug logging
        error_log("Login attempt for username: " . $username);
        error_log("Query returned " . $stmt->rowCount() . " rows");
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Debug logging
            error_log("Found user: " . $user['username'] . " with role: " . $user['role']);
            error_log("Stored password hash: " . $user['password']);
            error_log("Attempting to verify password: " . $password);
            
            // Try both password_verify and direct comparison
            $password_verified = password_verify($password, $user['password']);
            $direct_match = ($password === $user['password']);
            
            error_log("Password verify result: " . ($password_verified ? 'TRUE' : 'FALSE'));
            error_log("Direct match result: " . ($direct_match ? 'TRUE' : 'FALSE'));
            
            if ($password_verified || $direct_match) {
                // If direct match (plain text), update to hashed password
                if ($direct_match && !$password_verified) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $update_query = "UPDATE users SET password = :password WHERE id = :id";
                    $update_stmt = $this->conn->prepare($update_query);
                    $update_stmt->bindParam(':password', $hashed_password);
                    $update_stmt->bindParam(':id', $user['id']);
                    $update_stmt->execute();
                    error_log("Updated plain text password to hashed for user: " . $user['username']);
                }
                
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
                
                // Create session record
                $this->createSession($user['id']);
                
                error_log("Login successful for user: " . $user['username']);
                return true;
            } else {
                error_log("Password verification failed for user: " . $user['username']);
            }
        } else {
            error_log("No user found with username/email: " . $username);
        }
        
        return false;
    }
    
    public function register($data) {
        // Check if username or email already exists
        $query = "SELECT id FROM users WHERE username = :username OR email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $data['username']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            return false; // User already exists
        }
        
        // Insert new user
        $query = "INSERT INTO users (username, email, password, role, first_name, last_name, phone) 
                  VALUES (:username, :email, :password, :role, :first_name, :last_name, :phone)";
        
        $stmt = $this->conn->prepare($query);
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $stmt->bindParam(':username', $data['username']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':role', $data['role']);
        $stmt->bindParam(':first_name', $data['first_name']);
        $stmt->bindParam(':last_name', $data['last_name']);
        $stmt->bindParam(':phone', $data['phone']);
        
        return $stmt->execute();
    }
    
    public function logout() {
        // Remove session from database
        if (isset($_SESSION['session_id'])) {
            $query = "DELETE FROM user_sessions WHERE id = :session_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':session_id', $_SESSION['session_id']);
            $stmt->execute();
        }
        
        // Clear session variables
        session_unset();
        session_destroy();
    }
    
    private function createSession($user_id) {
        try {
            $session_id = session_id();
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            $expires_at = date('Y-m-d H:i:s', time() + (24 * 60 * 60)); // 24 hours
            
            // Delete any existing session for this user
            $delete_query = "DELETE FROM user_sessions WHERE user_id = :user_id";
            $delete_stmt = $this->conn->prepare($delete_query);
            $delete_stmt->bindParam(':user_id', $user_id);
            $delete_stmt->execute();
            
            $query = "INSERT INTO user_sessions (id, user_id, ip_address, user_agent, expires_at) 
                      VALUES (:session_id, :user_id, :ip_address, :user_agent, :expires_at)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':session_id', $session_id);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->bindParam(':user_agent', $user_agent);
            $stmt->bindParam(':expires_at', $expires_at);
            $stmt->execute();
            
            $_SESSION['session_id'] = $session_id;
        } catch (Exception $e) {
            // Log error but don't fail login
            error_log("Session creation error: " . $e->getMessage());
        }
    }
    
    public function changePassword($user_id, $old_password, $new_password) {
        // Verify old password
        $query = "SELECT password FROM users WHERE id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($old_password, $user['password'])) {
                // Update password
                $query = "UPDATE users SET password = :password WHERE id = :user_id";
                $stmt = $this->conn->prepare($query);
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':user_id', $user_id);
                
                return $stmt->execute();
            }
        }
        
        return false;
    }
}
?>
