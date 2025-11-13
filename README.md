# EduAlert System

A comprehensive Educational Alert System built with PHP that enables seamless communication between administrators, lecturers, and students through announcements, timetable management, and real-time notifications.

## Features

### 🔐 Authentication & Role Management
- **Three User Roles**: Admin, Lecturer, and Student
- **Secure Login System** with password hashing
- **Role-based Access Control** for different functionalities
- **Session Management** with automatic logout

### 👨‍💼 Admin Panel
- **User Management**: Create, edit, and manage users (admins, lecturers, students)
- **Department Management**: Organize courses by departments
- **Course Management**: Create and assign courses to lecturers
- **System Overview**: Dashboard with statistics and quick actions
- **Announcement Oversight**: Monitor all system announcements

### 👨‍🏫 Lecturer Dashboard
- **Course Management**: View assigned courses and student enrollments
- **Timetable Creation**: Schedule classes with conflict detection
- **Announcement System**: Create and publish announcements to students
- **Student Management**: View enrolled students in their courses
- **Priority-based Notifications**: Set urgency levels for announcements

### 👨‍🎓 Student Dashboard
- **Real-time Notifications**: Receive announcements from lecturers
- **Timetable View**: See weekly class schedule
- **Course Information**: View enrolled courses and lecturer details
- **Notification Management**: Mark notifications as read/unread
- **Responsive Interface**: Mobile-friendly design

### 📅 Timetable Management
- **Visual Weekly Schedule**: Interactive timetable grid
- **Conflict Detection**: Prevents scheduling overlaps
- **Room Management**: Assign classrooms to sessions
- **Semester Support**: Organize by academic periods

### 🔔 Notification System
- **Real-time Updates**: Live notification count updates
- **Priority Levels**: Urgent, High, Medium, Low priority announcements
- **Read/Unread Status**: Track notification engagement
- **Targeted Messaging**: Send to all students or specific courses
- **Content Types**: General, Timetable, Assignment, Exam, Event announcements

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **UI Framework**: Bootstrap 5.1.3
- **Icons**: Font Awesome 6.0
- **Data Tables**: DataTables.js
- **Architecture**: MVC Pattern with PDO

## Installation & Setup

### Prerequisites
- **Web Server**: Apache/Nginx with PHP support
- **PHP**: Version 7.4 or higher
- **MySQL**: Version 5.7 or higher
- **Extensions**: PDO, PDO_MySQL

### Step 1: Download & Extract
```bash
# Clone or download the project
git clone <repository-url>
# Or extract the ZIP file to your web server directory
```

### Step 2: Database Setup
1. **Create Database**:
   ```sql
   CREATE DATABASE edualert;
   ```

2. **Import Schema**:
   ```bash
   mysql -u root -p edualert < database/schema.sql
   ```
   
   Or use phpMyAdmin to import `database/schema.sql`

3. **Configure Database Connection**:
   Edit `config/database.php`:
   ```php
   private $host = 'localhost';        // Your MySQL host
   private $db_name = 'edualert';      // Database name
   private $username = 'root';         // MySQL username
   private $password = '';             // MySQL password
   ```

### Step 3: Web Server Configuration
1. **Document Root**: Point to the project directory
2. **URL Rewriting**: Ensure mod_rewrite is enabled (Apache)
3. **Permissions**: Set appropriate file permissions

### Step 4: Access the System
1. **Open Browser**: Navigate to `http://localhost/edualert/`
2. **Default Admin Login**:
   - **Username**: `admin`
   - **Password**: `admin123`

## Default Credentials

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | admin123 |

> **⚠️ Security Note**: Change the default admin password immediately after first login!

## Usage Guide

### For Administrators
1. **Login** with admin credentials
2. **Create Users**: Add lecturers and students via User Management
3. **Setup Departments**: Organize your institution's structure
4. **Create Courses**: Add courses and assign to lecturers
5. **Monitor System**: Use dashboard for overview and management

### For Lecturers
1. **Login** with provided credentials
2. **View Courses**: Check assigned courses in dashboard
3. **Create Timetable**: Schedule classes using the timetable manager
4. **Send Announcements**: Communicate with students via announcements
5. **Manage Students**: View enrolled students in your courses

### For Students
1. **Login** with provided credentials
2. **Check Notifications**: View announcements from lecturers
3. **View Timetable**: See your weekly class schedule
4. **Course Information**: Access course details and lecturer info
5. **Stay Updated**: Receive real-time notifications

## File Structure

```
edualert/
├── admin/                  # Admin panel pages
│   ├── dashboard.php
│   └── users.php
├── api/                    # API endpoints
│   └── notifications.php
├── classes/                # Core classes
│   └── Auth.php
├── config/                 # Configuration files
│   ├── config.php
│   └── database.php
├── database/               # Database schema
│   └── schema.sql
├── includes/               # Shared components
│   ├── header.php
│   └── footer.php
├── lecturer/               # Lecturer panel pages
│   ├── dashboard.php
│   ├── announcements.php
│   └── timetable.php
├── models/                 # Data models
│   ├── User.php
│   ├── Course.php
│   ├── Announcement.php
│   └── Timetable.php
├── student/                # Student panel pages
│   ├── dashboard.php
│   └── notifications.php
├── index.php              # Main entry point
├── login.php              # Login page
└── logout.php             # Logout handler
```

## Key Features Explained

### 🔔 Real-time Notifications
- **Live Updates**: Notification count updates every 30 seconds
- **Priority System**: Color-coded priority levels (Urgent=Red, High=Orange, Medium=Blue, Low=Gray)
- **Read Status**: Visual indicators for read/unread notifications
- **Targeted Delivery**: Send to all students or specific course enrollments

### 📅 Smart Timetable
- **Conflict Detection**: Prevents double-booking of lecturers
- **Visual Schedule**: Interactive weekly grid view
- **Room Management**: Track classroom assignments
- **Academic Periods**: Support for semesters and academic years

### 👥 User Management
- **Role-based Access**: Different interfaces for each user type
- **Secure Authentication**: Password hashing and session management
- **User Profiles**: Comprehensive user information management
- **Bulk Operations**: Efficient user creation and management

### 📊 Dashboard Analytics
- **Real-time Statistics**: Live counts and metrics
- **Quick Actions**: Fast access to common tasks
- **Recent Activity**: Overview of latest system activity
- **System Health**: Monitor user engagement and system usage

## Security Features

- **Password Hashing**: Secure bcrypt password storage
- **SQL Injection Protection**: Prepared statements throughout
- **XSS Prevention**: Input sanitization and output escaping
- **CSRF Protection**: Form token validation
- **Session Security**: Secure session management
- **Role Validation**: Strict access control enforcement

## Browser Compatibility

- **Chrome**: 90+
- **Firefox**: 88+
- **Safari**: 14+
- **Edge**: 90+
- **Mobile**: Responsive design for all devices

## Troubleshooting

### Common Issues

1. **Database Connection Error**:
   - Check database credentials in `config/database.php`
   - Ensure MySQL service is running
   - Verify database exists and is accessible

2. **Login Issues**:
   - Verify default credentials: admin/admin123
   - Check if user exists in database
   - Clear browser cache and cookies

3. **Notification Not Updating**:
   - Check browser console for JavaScript errors
   - Ensure API endpoint is accessible
   - Verify user role permissions

4. **Timetable Conflicts**:
   - System prevents overlapping schedules
   - Check existing entries for the same time slot
   - Verify lecturer assignment to courses

### Performance Optimization

- **Database Indexing**: Add indexes for frequently queried columns
- **Caching**: Implement caching for static data
- **Image Optimization**: Compress images and use appropriate formats
- **Minification**: Minify CSS and JavaScript files

## Contributing

1. **Fork** the repository
2. **Create** a feature branch
3. **Commit** your changes
4. **Push** to the branch
5. **Create** a Pull Request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support and questions:
- **Documentation**: Check this README file
- **Issues**: Create an issue in the repository
- **Email**: Contact the development team

## Changelog

### Version 1.0.0
- Initial release with core functionality
- Admin, Lecturer, and Student panels
- Notification system implementation
- Timetable management features
- User authentication and role management

---

**EduAlert System** - Streamlining Educational Communication 🎓
