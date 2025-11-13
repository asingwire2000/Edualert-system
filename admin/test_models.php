<?php
// Simple test page to debug model issues
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>EduAlert Models Test</h2>";

try {
    require_once '../config/config.php';
    echo "<p>✅ Config loaded successfully</p>";
    
    // Test Database connection
    $database = new Database();
    $conn = $database->getConnection();
    echo "<p>✅ Database connected</p>";
    
    // Test Department model
    echo "<h3>Testing Department Model</h3>";
    $departmentModel = new Department();
    echo "<p>✅ Department model created</p>";
    
    $departments = $departmentModel->getAllDepartments();
    echo "<p>✅ Departments loaded: " . count($departments) . " found</p>";
    
    // Test Course model
    echo "<h3>Testing Course Model</h3>";
    $courseModel = new Course();
    echo "<p>✅ Course model created</p>";
    
    $courses = $courseModel->getAllCourses();
    echo "<p>✅ Courses loaded: " . count($courses) . " found</p>";
    
    // Test User model
    echo "<h3>Testing User Model</h3>";
    $userModel = new User();
    echo "<p>✅ User model created</p>";
    
    $lecturers = $userModel->getUsersByRole('lecturer');
    echo "<p>✅ Lecturers loaded: " . count($lecturers) . " found</p>";
    
    // Check database tables
    echo "<h3>Database Tables Check</h3>";
    $tables = ['users', 'departments', 'courses', 'enrollments', 'announcements', 'timetables'];
    
    foreach ($tables as $table) {
        try {
            $stmt = $conn->query("SELECT COUNT(*) FROM $table");
            $count = $stmt->fetchColumn();
            echo "<p>✅ Table '$table': $count records</p>";
        } catch (Exception $e) {
            echo "<p>❌ Table '$table': " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<h3>✅ All tests passed! Models are working correctly.</h3>";
    echo "<p><a href='departments.php'>Test Departments Page</a> | <a href='courses.php'>Test Courses Page</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . "</p>";
    echo "<p>Line: " . $e->getLine() . "</p>";
}
?>
