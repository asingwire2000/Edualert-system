<?php
// Database configuration for EduAlert System
class Database {
    private $host = 'localhost';
    private $db_name = 'edualert';
    private $username = 'root';
    private $password = '';
    private $conn;
    
    public function __construct() {
        // Constructor can be used for initialization if needed
    }

    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password,
                array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
            );
        } catch(PDOException $exception) {
            // Log error instead of displaying it
            error_log("Database connection error: " . $exception->getMessage());
            // Return null instead of echoing error
            return null;
        }
        
        return $this->conn;
    }
}
?>
