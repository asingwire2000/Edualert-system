<?php
// Announcement model for EduAlert System
class Announcement {
    private $conn;
    
    public function __construct() {
        try {
            $database = new Database();
            $this->conn = $database->getConnection();
            
            if (!$this->conn) {
                throw new Exception("Database connection failed in Announcement model");
            }
        } catch (Exception $e) {
            error_log("Announcement model constructor error: " . $e->getMessage());
            throw $e;
        }
    }
    
    public function createAnnouncement($data) {
        $query = "INSERT INTO announcements (title, content, type, priority, created_by, target_audience, course_id, scheduled_at, expires_at, is_published) 
                  VALUES (:title, :content, :type, :priority, :created_by, :target_audience, :course_id, :scheduled_at, :expires_at, :is_published)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':title', $data['title']);
        $stmt->bindParam(':content', $data['content']);
        $stmt->bindParam(':type', $data['type']);
        $stmt->bindParam(':priority', $data['priority']);
        $stmt->bindParam(':created_by', $data['created_by']);
        $stmt->bindParam(':target_audience', $data['target_audience']);
        $stmt->bindParam(':course_id', $data['course_id']);
        $stmt->bindParam(':scheduled_at', $data['scheduled_at']);
        $stmt->bindParam(':expires_at', $data['expires_at']);
        $stmt->bindParam(':is_published', $data['is_published']);
        
        return $stmt->execute();
    }
    
    public function getAllAnnouncements($user_id = null, $role = null) {
        $query = "SELECT a.*, u.first_name, u.last_name, c.name as course_name 
                  FROM announcements a 
                  LEFT JOIN users u ON a.created_by = u.id 
                  LEFT JOIN courses c ON a.course_id = c.id";
        
        $conditions = [];
        $params = [];
        
        if ($role == 'lecturer') {
            $conditions[] = "a.created_by = :user_id";
            $params[':user_id'] = $user_id;
        } elseif ($role == 'student') {
            $conditions[] = "(a.target_audience = 'all' OR a.target_audience = 'students' OR 
                           (a.target_audience = 'specific_course' AND a.course_id IN 
                            (SELECT course_id FROM enrollments WHERE student_id = :user_id)))";
            $conditions[] = "a.is_published = 1";
            $conditions[] = "(a.expires_at IS NULL OR a.expires_at > NOW())";
            $params[':user_id'] = $user_id;
        }
        
        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }
        
        $query .= " ORDER BY a.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getAnnouncementById($id) {
        $query = "SELECT a.*, u.first_name, u.last_name, c.name as course_name 
                  FROM announcements a 
                  LEFT JOIN users u ON a.created_by = u.id 
                  LEFT JOIN courses c ON a.course_id = c.id 
                  WHERE a.id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function updateAnnouncement($id, $data) {
        $query = "UPDATE announcements SET 
                  title = :title,
                  content = :content,
                  type = :type,
                  priority = :priority,
                  target_audience = :target_audience,
                  course_id = :course_id,
                  scheduled_at = :scheduled_at,
                  expires_at = :expires_at,
                  is_published = :is_published
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':title', $data['title']);
        $stmt->bindParam(':content', $data['content']);
        $stmt->bindParam(':type', $data['type']);
        $stmt->bindParam(':priority', $data['priority']);
        $stmt->bindParam(':target_audience', $data['target_audience']);
        $stmt->bindParam(':course_id', $data['course_id']);
        $stmt->bindParam(':scheduled_at', $data['scheduled_at']);
        $stmt->bindParam(':expires_at', $data['expires_at']);
        $stmt->bindParam(':is_published', $data['is_published']);
        
        return $stmt->execute();
    }
    
    public function deleteAnnouncement($id) {
        $query = "DELETE FROM announcements WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
    
    public function markAsRead($user_id, $announcement_id) {
        $query = "INSERT IGNORE INTO notification_reads (user_id, announcement_id) VALUES (:user_id, :announcement_id)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':announcement_id', $announcement_id);
        
        return $stmt->execute();
    }
    
    public function getUnreadCount($user_id) {
        $query = "SELECT COUNT(*) as count FROM announcements a 
                  WHERE (a.target_audience = 'all' OR a.target_audience = 'students' OR 
                         (a.target_audience = 'specific_course' AND a.course_id IN 
                          (SELECT course_id FROM enrollments WHERE student_id = :user_id)))
                  AND a.is_published = 1 
                  AND (a.expires_at IS NULL OR a.expires_at > NOW())
                  AND a.id NOT IN (SELECT announcement_id FROM notification_reads WHERE user_id = :user_id)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }
    
    public function getAnnouncementStats($user_id = null) {
        $query = "SELECT 
                    COUNT(*) as total_announcements,
                    SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END) as published_count,
                    SUM(CASE WHEN is_published = 0 THEN 1 ELSE 0 END) as draft_count,
                    SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent_count
                  FROM announcements";
        
        if ($user_id) {
            $query .= " WHERE created_by = :user_id";
        }
        
        $stmt = $this->conn->prepare($query);
        
        if ($user_id) {
            $stmt->bindParam(':user_id', $user_id);
        }
        
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function togglePublishStatus($id, $is_published) {
        $query = "UPDATE announcements SET is_published = :is_published WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':is_published', $is_published);
        return $stmt->execute();
    }
    
    public function getStudentNotifications($user_id, $limit = 20) {
        $query = "SELECT a.*, 
                         c.name as course_name, c.code as course_code,
                         CONCAT(u.first_name, ' ', u.last_name) as author_name,
                         nr.id as read_id
                  FROM announcements a
                  LEFT JOIN courses c ON a.course_id = c.id
                  LEFT JOIN users u ON a.created_by = u.id
                  LEFT JOIN notification_reads nr ON a.id = nr.announcement_id AND nr.user_id = :user_id
                  WHERE a.is_published = 1 
                  AND (a.expires_at IS NULL OR a.expires_at > NOW())
                  AND (a.scheduled_at IS NULL OR a.scheduled_at <= NOW())
                  AND (
                      a.target_audience = 'all' 
                      OR (a.target_audience = 'students' AND EXISTS(SELECT 1 FROM users WHERE id = :user_id AND role = 'student'))
                      OR (a.target_audience = 'specific_course' AND a.course_id IN (
                          SELECT course_id FROM enrollments WHERE student_id = :user_id AND status = 'active'
                      ))
                  )
                  ORDER BY a.created_at DESC
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getCourseAnnouncements($course_id, $limit = 10) {
        $query = "SELECT a.*, 
                         CONCAT(u.first_name, ' ', u.last_name) as author_name
                  FROM announcements a
                  LEFT JOIN users u ON a.created_by = u.id
                  WHERE a.course_id = :course_id 
                  AND a.is_published = 1
                  AND (a.expires_at IS NULL OR a.expires_at > NOW())
                  ORDER BY a.created_at DESC
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':course_id', $course_id);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
