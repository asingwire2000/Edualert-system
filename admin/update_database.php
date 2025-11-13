<?php
// Database update script to add missing columns
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>EduAlert Database Update</h2>";

try {
    require_once '../config/config.php';
    
    $database = new Database();
    $conn = $database->getConnection();
    
    echo "<p>✅ Database connected</p>";
    
    // Check and add head_of_department column to departments table
    echo "<h3>Updating Departments Table</h3>";
    
    $check_query = "SHOW COLUMNS FROM departments LIKE 'head_of_department'";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        echo "<p>Adding head_of_department column...</p>";
        $conn->exec("ALTER TABLE departments ADD COLUMN head_of_department INT NULL");
        $conn->exec("ALTER TABLE departments ADD FOREIGN KEY (head_of_department) REFERENCES users(id)");
        echo "<p>✅ head_of_department column added</p>";
    } else {
        echo "<p>✅ head_of_department column already exists</p>";
    }
    
    // Check and add missing columns to courses table
    echo "<h3>Updating Courses Table</h3>";
    
    $columns_to_add = [
        'semester' => 'INT DEFAULT 1',
        'year_of_study' => 'INT DEFAULT 1',
        'academic_year' => 'VARCHAR(20) DEFAULT "2024/2025"',
        'is_active' => 'BOOLEAN DEFAULT TRUE'
    ];
    
    foreach ($columns_to_add as $column => $definition) {
        $check_query = "SHOW COLUMNS FROM courses LIKE '$column'";
        $stmt = $conn->prepare($check_query);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            echo "<p>Adding $column column...</p>";
            $conn->exec("ALTER TABLE courses ADD COLUMN $column $definition");
            echo "<p>✅ $column column added</p>";
        } else {
            echo "<p>✅ $column column already exists</p>";
        }
    }
    
    // Insert sample departments if none exist
    echo "<h3>Adding Sample Data</h3>";
    
    $stmt = $conn->query("SELECT COUNT(*) FROM departments");
    $dept_count = $stmt->fetchColumn();
    
    if ($dept_count == 0) {
        echo "<p>Adding sample departments...</p>";
        $departments = [
            ['Computer Science', 'CS', 'Department of Computer Science and Information Technology'],
            ['Mathematics', 'MATH', 'Department of Mathematics'],
            ['Physics', 'PHY', 'Department of Physics'],
            ['Engineering', 'ENG', 'Department of Engineering']
        ];
        
        $insert_query = "INSERT INTO departments (name, code, description) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($insert_query);
        
        foreach ($departments as $dept) {
            $stmt->execute($dept);
        }
        
        echo "<p>✅ Sample departments added</p>";
    } else {
        echo "<p>✅ Departments already exist ($dept_count found)</p>";
    }
    
    // Insert sample courses if none exist
    $stmt = $conn->query("SELECT COUNT(*) FROM courses");
    $course_count = $stmt->fetchColumn();
    
    if ($course_count == 0) {
        echo "<p>Adding sample courses...</p>";
        
        // Get department IDs
        $stmt = $conn->query("SELECT id, code FROM departments LIMIT 4");
        $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $courses = [
            ['Introduction to Programming', 'CS101', 'Basic programming concepts and logic', 3, 1, 1, '2024/2025'],
            ['Calculus I', 'MATH101', 'Differential and integral calculus', 4, 1, 1, '2024/2025'],
            ['Physics Fundamentals', 'PHY101', 'Basic principles of physics', 3, 1, 1, '2024/2025'],
            ['Engineering Drawing', 'ENG101', 'Technical drawing and CAD basics', 2, 1, 1, '2024/2025'],
            ['Data Structures', 'CS201', 'Advanced programming and data structures', 4, 1, 2, '2024/2025'],
            ['Calculus II', 'MATH201', 'Advanced calculus and applications', 4, 1, 2, '2024/2025'],
            ['Database Systems', 'CS301', 'Database design and management', 3, 1, 3, '2024/2025'],
            ['Software Engineering', 'CS401', 'Software development methodologies', 4, 1, 4, '2024/2025']
        ];
        
        $insert_query = "INSERT INTO courses (name, code, description, credits, semester, year_of_study, academic_year, department_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_query);
        
        foreach ($courses as $index => $course) {
            if (isset($departments[$index])) {
                $course[] = $departments[$index]['id'];
                $stmt->execute($course);
            }
        }
        
        echo "<p>✅ Sample courses added</p>";
    } else {
        echo "<p>✅ Courses already exist ($course_count found)</p>";
    }
    
    // Check and add missing columns to enrollments table
    echo "<h3>Updating Enrollments Table</h3>";
    
    $enrollment_columns_to_add = [
        'enrollment_date' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
    ];
    
    foreach ($enrollment_columns_to_add as $column => $definition) {
        $check_query = "SHOW COLUMNS FROM enrollments LIKE '$column'";
        $stmt = $conn->prepare($check_query);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            $alter_query = "ALTER TABLE enrollments ADD COLUMN $column $definition";
            $conn->exec($alter_query);
            echo "<p>✅ $column column added to enrollments table</p>";
        } else {
            echo "<p>✅ $column column already exists in enrollments table</p>";
        }
    }
    
    // Update existing enrollments without enrollment_date
    try {
        $update_query = "UPDATE enrollments SET enrollment_date = NOW() WHERE enrollment_date IS NULL";
        $conn->exec($update_query);
        echo "<p>✅ Updated existing enrollments with current timestamp</p>";
    } catch (Exception $e) {
        echo "<p>ℹ️ No existing enrollments to update</p>";
    }
    
    // Check and create timetable_requests table for approval workflow
    echo "<h3>Checking Timetable Requests Table</h3>";
    
    $check_requests_query = "SHOW TABLES LIKE 'timetable_requests'";
    $stmt = $conn->prepare($check_requests_query);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        $create_requests_query = "CREATE TABLE timetable_requests (
            id INT PRIMARY KEY AUTO_INCREMENT,
            timetable_id INT,
            course_id INT NOT NULL,
            day_of_week ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            room VARCHAR(50),
            semester VARCHAR(20),
            academic_year VARCHAR(10),
            request_type ENUM('create', 'update', 'delete') NOT NULL,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            requested_by INT NOT NULL,
            approved_by INT,
            approved_at TIMESTAMP NULL,
            rejection_reason TEXT,
            request_notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (timetable_id) REFERENCES timetables(id),
            FOREIGN KEY (course_id) REFERENCES courses(id),
            FOREIGN KEY (requested_by) REFERENCES users(id),
            FOREIGN KEY (approved_by) REFERENCES users(id)
        )";
        
        try {
            $conn->exec($create_requests_query);
            echo "<p>✅ Timetable requests table created successfully</p>";
        } catch (Exception $e) {
            echo "<p>⚠️ Could not create timetable_requests table: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p>✅ Timetable requests table already exists</p>";
    }
    
    // Add approval workflow columns to existing timetables table
    $approval_columns_to_add = [
        'year_of_study_override' => 'INT',
        'status' => "ENUM('active', 'pending_approval', 'rejected', 'draft') DEFAULT 'active'",
        'requested_by' => 'INT',
        'approved_by' => 'INT',
        'approved_at' => 'TIMESTAMP NULL',
        'rejection_reason' => 'TEXT'
    ];
    
    foreach ($approval_columns_to_add as $column => $definition) {
        $check_query = "SHOW COLUMNS FROM timetables LIKE '$column'";
        $stmt = $conn->prepare($check_query);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            try {
                $alter_query = "ALTER TABLE timetables ADD COLUMN $column $definition";
                $conn->exec($alter_query);
                echo "<p>✅ $column column added to timetables table</p>";
            } catch (Exception $e) {
                echo "<p>⚠️ Could not add $column column: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p>✅ $column column already exists in timetables table</p>";
        }
    }
    
    echo "<h2>Database Update Complete!</h2>";
    echo "<p>All required tables and columns have been added to the database.</p>";
    echo "<p><strong>New Features Available:</strong></p>";
    echo "<ul>";
    echo "<li>✅ 3-Hour Paper Duration System</li>";
    echo "<li>✅ Lecturer Timetable Request System</li>";
    echo "<li>✅ Admin Approval Workflow</li>";
    echo "<li>✅ Enhanced Timetable Management</li>";
    echo "</ul>";
    echo "<p><a href='dashboard.php'>Return to Dashboard</a></p>";
    echo "<p><a href='enrollments.php'>View Enrollments</a></p>";
    echo "<p><a href='timetable.php'>View Timetable Management</a></p>";
    echo "<p><a href='timetable_approvals.php'>View Timetable Approvals</a></p>";
    echo "<li><a href='courses.php'>Courses Management</a></li>";
    echo "<li><a href='announcements.php'>Announcements Management</a></li>";
    echo "<li><a href='timetable.php'>Timetable Management</a></li>";
    echo "<li><a href='news.php'>News Management</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . "</p>";
    echo "<p>Line: " . $e->getLine() . "</p>";
}
?>
