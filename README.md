<<<<<<< HEAD
# php_project
=======
# FlowDesk - Task Delegation and Tracking System

FlowDesk is a comprehensive web-based task management system similar to Jira, designed for teams to create projects, assign tasks, track progress, and evaluate employee performance using reward and punishment logic.

## Features

### Core Features
- **User Authentication & Authorization**: Secure login/register with role-based access control
- **Project Management**: Create, update, and manage projects with team members
- **Task Management**: Create tasks with priorities, due dates, and assignments
- **Kanban Board**: Visual task board with drag-and-drop functionality
- **Task Status Tracking**: Track tasks through To Do → In Progress → Review → Done
- **Dashboard**: Personal and admin dashboards with statistics

### Advanced Features
- **Reward System**: Automatic rewards for early task completion
- **Punishment System**: Automatic penalties for late task completion
- **Performance Scoring**: Track employee performance with scores and badges
- **Super Admin Controls**: Full system control including role management
- **Activity Logging**: Comprehensive audit trail of all system actions
- **Performance History**: View reward and punishment history

## Technology Stack

- **Frontend**: HTML, CSS, JavaScript
- **Backend**: PHP
- **Database**: MySQL

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- PHP extensions: PDO, PDO_MySQL

### Setup Steps

1. **Clone or extract the project** to your web server directory (e.g., `htdocs`, `www`, or `public_html`)

2. **Create the database**:
   ```sql
   mysql -u root -p < database/schema.sql
   ```
   Or import `database/schema.sql` using phpMyAdmin or MySQL Workbench

3. **Configure database connection**:
   Edit `config/database.php` and update the database credentials:
   ```php
   private $host = 'localhost';
   private $db_name = 'flowdesk';
   private $username = 'root';
   private $password = 'your_password';
   ```

4. **Set up web server**:
   - For Apache: Ensure mod_rewrite is enabled
   - For Nginx: Configure proper routing
   - Point document root to the project directory

5. **Set permissions** (if needed):
   ```bash
   chmod 755 -R .
   ```

6. **Access the application**:
   - Open your browser and navigate to: `http://localhost/flowdesk/` (or your configured domain)
   - Default Super Admin credentials:
     - Username: `superadmin`
     - Password: `admin123`

## Project Structure

```
flowdesk/
├── api/                    # Backend API endpoints
│   ├── auth/              # Authentication APIs
│   ├── projects/          # Project management APIs
│   ├── tasks/             # Task management APIs
│   ├── dashboard/         # Dashboard APIs
│   ├── performance/       # Performance APIs
│   └── admin/             # Admin APIs
├── assets/                # Frontend assets
│   ├── css/               # Stylesheets
│   └── js/                # JavaScript files
├── config/                # Configuration files
│   ├── config.php         # Application config
│   └── database.php       # Database config
├── database/              # Database files
│   └── schema.sql         # Database schema
├── login.php              # Login page
├── register.php           # Registration page
├── dashboard.php          # Main dashboard
├── projects.php           # Projects page
├── kanban.php             # Kanban board
├── task-details.php       # Task details page
├── performance.php        # Performance page
├── superadmin.php         # Super Admin panel
└── README.md              # This file
```

## User Roles & Permissions

### Role Hierarchy
1. **Super Admin** (Highest Authority)
   - Can promote/demote any user including other Super Admins
   - Can override rewards and punishments
   - Can view all system logs
   - Can modify system settings

2. **Admin**
   - Can manage projects and tasks
   - Can view all users and their performance
   - Can assign tasks to any employee

3. **Manager**
   - Can create projects
   - Can assign tasks to team members
   - Can view team performance

4. **Employee**
   - Can view assigned tasks
   - Can update task status
   - Can view own performance

## Reward & Punishment System

### Reward Logic
- **Early Completion**: If a task is completed before the due date
  - Reward points are added (default: +10 points)
  - Performance score increases (default: +2)
  - Badge may be assigned (Fast Performer, Star Employee)

### Punishment Logic
- **Late Completion**: If a task is completed after the due date
  - Negative points applied (default: -5 points)
  - Warning count increases
  - Performance score decreases (default: -1)

### Performance Scoring
- Each employee starts with a performance score of 100
- Score increases for early/on-time completion
- Score decreases for delayed tasks
- Used for ranking and evaluation

## API Endpoints

### Authentication
- `POST /api/auth/login.php` - User login
- `POST /api/auth/register.php` - User registration
- `POST /api/auth/logout.php` - User logout
- `GET /api/auth/me.php` - Get current user info

### Projects
- `POST /api/projects/create.php` - Create project
- `GET /api/projects/list.php` - List projects
- `POST /api/projects/members.php` - Add project member
- `DELETE /api/projects/members.php` - Remove project member

### Tasks
- `POST /api/tasks/create.php` - Create task
- `GET /api/tasks/list.php` - List tasks
- `GET /api/tasks/get.php` - Get task details
- `POST /api/tasks/update_status.php` - Update task status
- `POST /api/tasks/comment.php` - Add task comment

### Dashboard
- `GET /api/dashboard/stats.php` - Get dashboard statistics

### Performance
- `GET /api/performance/history.php` - Get performance history

### Admin
- `GET /api/admin/users.php` - List all users
- `POST /api/admin/change_role.php` - Change user role (Super Admin only)
- `POST /api/admin/manual_reward.php` - Manual reward/punishment (Super Admin only)
- `GET /api/admin/logs.php` - Get activity logs (Super Admin only)

## Usage Guide

### For Employees
1. Login with your credentials
2. View assigned tasks on the Dashboard
3. Use the Kanban Board to update task status
4. View your performance history on the Performance page

### For Managers/Admins
1. Create projects from the Projects page
2. Add team members to projects
3. Create and assign tasks
4. Monitor team performance

### For Super Admins
1. Access the Super Admin panel
2. Manage user roles
3. Apply manual rewards/punishments
4. View system-wide activity logs
5. Modify system settings

## Security Features

- Password hashing using PHP's `password_hash()`
- Session-based authentication
- Role-based access control (RBAC)
- SQL injection prevention using prepared statements
- Activity logging for audit trails
- Input validation and sanitization

## Database Schema

The system uses the following main tables:
- `users` - User accounts and performance data
- `projects` - Project information
- `project_members` - Project membership
- `tasks` - Task details and status
- `task_comments` - Task comments
- `rewards` - Reward records
- `punishments` - Punishment records
- `activity_logs` - System activity logs
- `role_changes` - Role change history
- `system_settings` - System configuration

## Customization

### Reward/Punishment Points
Edit the default values in `database/schema.sql` or modify the `system_settings` table:
- `reward_points_early_completion`: Points for early completion
- `punishment_points_late_completion`: Points for late completion
- `performance_increase_early`: Performance score increase
- `performance_decrease_late`: Performance score decrease

### Styling
Modify `assets/css/style.css` to customize the appearance.

## Troubleshooting

### Database Connection Error
- Check database credentials in `config/database.php`
- Ensure MySQL service is running
- Verify database exists and user has proper permissions

### Session Issues
- Check PHP session configuration
- Ensure `session_start()` is called before any output
- Verify session directory is writable

### API Errors
- Check PHP error logs
- Verify file permissions
- Ensure all required PHP extensions are installed

## Academic Presentation Tips

For viva/defense presentation:

1. **System Architecture**: Explain the 3-tier architecture (Frontend, Backend, Database)
2. **Role Hierarchy**: Demonstrate the role-based access control system
3. **Reward/Punishment Logic**: Show how the system automatically rewards/punishes based on task completion dates
4. **Super Admin Features**: Demonstrate role management and manual overrides
5. **Activity Logging**: Show the comprehensive audit trail
6. **Performance Tracking**: Explain how performance scores are calculated and used

## Future Enhancements

- Email notifications
- File attachments for tasks
- Advanced reporting and analytics
- Mobile responsive improvements
- Real-time updates using WebSockets
- Export functionality (PDF, Excel)
- Integration with external tools

## License

This project is created for academic/educational purposes.

## Support

For issues or questions, please refer to the code comments or contact your instructor.

---

**Note**: Remember to change the default Super Admin password after first login for security purposes.

>>>>>>> b0f7370 (first upload)
