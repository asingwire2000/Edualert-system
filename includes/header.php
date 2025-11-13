<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --sidebar-bg: #2c3e50;
            --sidebar-hover: #34495e;
        }
        
        body {
            background-color: #f8f9fa;
        }
        
        .sidebar {
            background: var(--sidebar-bg);
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            z-index: 1000;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link {
            color: #bdc3c7;
            padding: 15px 20px;
            border-radius: 0;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: var(--sidebar-hover);
            color: white;
        }
        
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        .navbar-custom {
            background: var(--primary-gradient);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            background: var(--primary-gradient);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            border: none;
        }
        
        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            border-radius: 10px;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4c93 100%);
        }
        
        .stats-card {
            background: var(--primary-gradient);
            color: white;
            border-radius: 15px;
        }
        
        .stats-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -250px;
            }
            
            .sidebar.show {
                margin-left: 0;
            }
            
            .main-content {
                margin-left: 0;
            }
        }
        
        .notification-badge {
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.75rem;
            position: absolute;
            top: -5px;
            right: -5px;
        }
        
        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="p-3 text-center border-bottom border-secondary">
            <h5 class="text-white mb-0">
                <i class="fas fa-graduation-cap me-2"></i>
                EduAlert
            </h5>
            <small class="text-muted"><?php echo ucfirst($_SESSION['role']); ?> Panel</small>
        </div>
        
        <ul class="nav flex-column">
            <?php if ($_SESSION['role'] == 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>admin/dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>admin/users.php">
                        <i class="fas fa-users"></i>User Management
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'departments.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>admin/departments.php">
                        <i class="fas fa-building"></i>Departments
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'courses.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>admin/courses.php">
                        <i class="fas fa-book"></i>Courses
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'announcements.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>admin/announcements.php">
                        <i class="fas fa-bullhorn"></i>Announcements
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'timetable.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>admin/timetable.php">
                        <i class="fas fa-calendar-alt"></i>Timetable Management
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'timetable_approvals.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>admin/timetable_approvals.php">
                        <i class="fas fa-clipboard-check"></i>Timetable Approvals
                        <?php
                        // Show pending requests count
                        try {
                            $timetableRequestModel = new TimetableRequest();
                            $pending_count = $timetableRequestModel->getRequestsCount('pending');
                            if ($pending_count > 0) {
                                echo '<span class="badge bg-warning ms-2">' . $pending_count . '</span>';
                            }
                        } catch (Exception $e) {
                            // Silently handle if model doesn't exist yet
                        }
                        ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'news.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>admin/news.php">
                        <i class="fas fa-newspaper"></i>News & Publications
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'student_enrollments.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>admin/student_enrollments.php">
                        <i class="fas fa-user-graduate"></i>Student Overview
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'enrollments.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>admin/enrollments.php">
                        <i class="fas fa-users-cog"></i>Enrollment Details
                    </a>
                </li>
            <?php elseif ($_SESSION['role'] == 'lecturer'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>lecturer/dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'courses.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>lecturer/courses.php">
                        <i class="fas fa-book"></i>My Courses
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'my_assignments.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>lecturer/my_assignments.php">
                        <i class="fas fa-clipboard-list"></i>Course Assignments
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'timetable.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>lecturer/timetable.php">
                        <i class="fas fa-calendar"></i>My Timetable
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'timetable_requests.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>lecturer/timetable_requests.php">
                        <i class="fas fa-calendar-edit"></i>Timetable Requests
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'announcements.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>lecturer/announcements.php">
                        <i class="fas fa-bullhorn"></i>Announcements
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'students.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>lecturer/students.php">
                        <i class="fas fa-user-graduate"></i>My Students
                    </a>
                </li>
            <?php elseif ($_SESSION['role'] == 'student'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>student/dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'courses.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>student/courses.php">
                        <i class="fas fa-search"></i>Browse Courses
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'my_courses.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>student/my_courses.php">
                        <i class="fas fa-graduation-cap"></i>My Enrolled Courses
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'timetable.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>student/timetable.php">
                        <i class="fas fa-calendar"></i>Timetable
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'notifications.php' ? 'active' : ''; ?>" 
                       href="<?php echo BASE_URL; ?>student/notifications.php">
                        <i class="fas fa-bell"></i>Notifications
                        <span class="notification-badge" id="notificationCount">0</span>
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="nav-item mt-auto">
                <a class="nav-link" href="<?php echo BASE_URL; ?>profile.php">
                    <i class="fas fa-user-cog"></i>Profile Settings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo BASE_URL; ?>logout.php">
                    <i class="fas fa-sign-out-alt"></i>Logout
                </a>
            </li>
        </ul>
    </nav>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navigation -->
        <nav class="navbar navbar-expand-lg navbar-custom mb-4">
            <div class="container-fluid">
                <button class="btn btn-outline-light d-lg-none" type="button" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                
                <div class="navbar-nav ms-auto">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-white d-flex align-items-center" href="#" 
                           id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <div class="user-avatar me-2">
                                <?php echo strtoupper(substr($_SESSION['first_name'], 0, 1)); ?>
                            </div>
                            <?php echo $_SESSION['full_name']; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>profile.php">
                                <i class="fas fa-user me-2"></i>Profile
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
