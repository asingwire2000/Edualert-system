<?php
require_once 'config/config.php';

$page_title = 'Page Not Found';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title . ' - ' . SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .error-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        .error-number {
            font-size: 8rem;
            font-weight: bold;
            color: #667eea;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="error-card p-5 text-center">
                    <div class="error-number">404</div>
                    <h1 class="h3 mb-3">Page Not Found</h1>
                    <p class="text-muted mb-4">The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.</p>
                    
                    <div class="row justify-content-center mb-4">
                        <div class="col-md-8">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Search for pages..." id="searchInput">
                                <button class="btn btn-outline-primary" type="button" onclick="searchPages()">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                        <?php if (isLoggedIn()): ?>
                            <a href="index.php" class="btn btn-primary">
                                <i class="fas fa-home me-2"></i>Go to Dashboard
                            </a>
                            <a href="javascript:history.back()" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Go Back
                            </a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt me-2"></i>Login
                            </a>
                            <a href="javascript:history.back()" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Go Back
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (isLoggedIn()): ?>
                    <div class="mt-4">
                        <h6>Quick Links:</h6>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <?php if ($_SESSION['role'] == 'admin'): ?>
                                <a href="admin/dashboard.php" class="btn btn-sm btn-outline-primary">Admin Dashboard</a>
                                <a href="admin/users.php" class="btn btn-sm btn-outline-primary">User Management</a>
                            <?php elseif ($_SESSION['role'] == 'lecturer'): ?>
                                <a href="lecturer/dashboard.php" class="btn btn-sm btn-outline-primary">Lecturer Dashboard</a>
                                <a href="lecturer/announcements.php" class="btn btn-sm btn-outline-primary">Announcements</a>
                                <a href="lecturer/timetable.php" class="btn btn-sm btn-outline-primary">Timetable</a>
                            <?php elseif ($_SESSION['role'] == 'student'): ?>
                                <a href="student/dashboard.php" class="btn btn-sm btn-outline-primary">Student Dashboard</a>
                                <a href="student/notifications.php" class="btn btn-sm btn-outline-primary">Notifications</a>
                                <a href="student/timetable.php" class="btn btn-sm btn-outline-primary">Timetable</a>
                            <?php endif; ?>
                            <a href="profile.php" class="btn btn-sm btn-outline-secondary">Profile</a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function searchPages() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            
            // Simple search suggestions based on user role
            const suggestions = {
                'dashboard': 'index.php',
                'profile': 'profile.php',
                'login': 'login.php',
                'logout': 'logout.php'
            };
            
            <?php if (isLoggedIn()): ?>
                <?php if ($_SESSION['role'] == 'admin'): ?>
                suggestions['users'] = 'admin/users.php';
                suggestions['user management'] = 'admin/users.php';
                suggestions['admin'] = 'admin/dashboard.php';
                <?php elseif ($_SESSION['role'] == 'lecturer'): ?>
                suggestions['announcements'] = 'lecturer/announcements.php';
                suggestions['timetable'] = 'lecturer/timetable.php';
                suggestions['courses'] = 'lecturer/courses.php';
                suggestions['students'] = 'lecturer/students.php';
                <?php elseif ($_SESSION['role'] == 'student'): ?>
                suggestions['notifications'] = 'student/notifications.php';
                suggestions['timetable'] = 'student/timetable.php';
                suggestions['courses'] = 'student/courses.php';
                <?php endif; ?>
            <?php endif; ?>
            
            for (const [key, url] of Object.entries(suggestions)) {
                if (key.includes(query) && query.length > 2) {
                    window.location.href = '<?php echo BASE_URL; ?>' + url;
                    return;
                }
            }
            
            alert('No matching pages found. Try searching for: dashboard, profile, ' + 
                  <?php if (isLoggedIn()): ?>
                      <?php if ($_SESSION['role'] == 'admin'): ?>
                      'users, admin'
                      <?php elseif ($_SESSION['role'] == 'lecturer'): ?>
                      'announcements, timetable, courses, students'
                      <?php elseif ($_SESSION['role'] == 'student'): ?>
                      'notifications, timetable, courses'
                      <?php endif; ?>
                  <?php else: ?>
                      'login'
                  <?php endif; ?>
            );
        }
        
        // Allow Enter key to search
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchPages();
            }
        });
    </script>
</body>
</html>
