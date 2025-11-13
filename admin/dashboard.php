<?php
require_once '../config/config.php';
requireRole('admin');

$page_title = 'Admin Dashboard';

// Get statistics
$userModel = new User();
$stats = $userModel->getUserStats();

// Get recent users
$recent_users = $userModel->getAllUsers();
$recent_users = array_slice($recent_users, 0, 5); // Get last 5 users

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Admin Dashboard</h1>
        <div class="text-muted">
            <i class="fas fa-calendar me-2"></i>
            <?php echo date('l, F j, Y'); ?>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Total Users</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo $stats['total_users']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users stats-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Students</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo $stats['student_count']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-graduate stats-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Lecturers</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo $stats['lecturer_count']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chalkboard-teacher stats-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stats-card h-100">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-uppercase mb-1">Active Users</div>
                            <div class="h5 mb-0 font-weight-bold"><?php echo $stats['active_users']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-check stats-icon"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Recent Users -->
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-users me-2"></i>Recent Users
                    </h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_users as $user): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar me-3">
                                                <?php echo strtoupper(substr($user['first_name'], 0, 1)); ?>
                                            </div>
                                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $user['role'] == 'admin' ? 'danger' : 
                                                ($user['role'] == 'lecturer' ? 'warning' : 'info'); 
                                        ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $user['is_active'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatDate($user['created_at']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <a href="users.php" class="btn btn-primary">
                            <i class="fas fa-eye me-2"></i>View All Users
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-bolt me-2"></i>Quick Actions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="users.php?action=add" class="btn btn-outline-primary">
                            <i class="fas fa-user-plus me-2"></i>Add New User
                        </a>
                        <a href="departments.php?action=add" class="btn btn-outline-success">
                            <i class="fas fa-building me-2"></i>Add Department
                        </a>
                        <a href="courses.php?action=add" class="btn btn-outline-info">
                            <i class="fas fa-book me-2"></i>Add Course
                        </a>
                        <a href="announcements.php?action=add" class="btn btn-outline-warning">
                            <i class="fas fa-bullhorn me-2"></i>Create Announcement
                        </a>
                        <a href="timetable.php" class="btn btn-outline-secondary">
                            <i class="fas fa-calendar-alt me-2"></i>Manage Timetable
                        </a>
                        <a href="news.php" class="btn btn-outline-dark">
                            <i class="fas fa-newspaper me-2"></i>Publish News
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- System Info -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-info-circle me-2"></i>System Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="small">
                        <div class="mb-2">
                            <strong>Version:</strong> <?php echo SITE_VERSION; ?>
                        </div>
                        <div class="mb-2">
                            <strong>PHP Version:</strong> <?php echo PHP_VERSION; ?>
                        </div>
                        <div class="mb-2">
                            <strong>Server Time:</strong> <?php echo date('H:i:s'); ?>
                        </div>
                        <div>
                            <strong>Last Login:</strong> <?php echo formatDateTime(date('Y-m-d H:i:s')); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
