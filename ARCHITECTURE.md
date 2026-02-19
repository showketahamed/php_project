# FlowDesk - System Architecture & Design

## System Overview

FlowDesk is a 3-tier web application following the Model-View-Controller (MVC) pattern:

1. **Presentation Layer (Frontend)**: HTML, CSS, JavaScript
2. **Business Logic Layer (Backend)**: PHP REST APIs
3. **Data Layer**: MySQL Database

## Architecture Diagram

```
┌─────────────────────────────────────────────────────────┐
│                    CLIENT BROWSER                        │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐ │
│  │  Login   │  │Dashboard │  │  Kanban  │  │Performance│ │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘ │
└──────────────────────┬────────────────────────────────────┘
                       │ HTTP/HTTPS
                       │ JSON API Calls
┌──────────────────────▼────────────────────────────────────┐
│                  PHP API LAYER                             │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐ │
│  │  Auth    │  │ Projects │  │  Tasks   │  │  Admin   │ │
│  │  APIs    │  │   APIs   │  │   APIs   │  │   APIs   │ │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘ │
│                                                             │
│  ┌─────────────────────────────────────────────────────┐ │
│  │         Authentication & Authorization              │ │
│  │         Role-Based Access Control (RBAC)            │ │
│  │         Activity Logging                            │ │
│  └─────────────────────────────────────────────────────┘ │
└──────────────────────┬────────────────────────────────────┘
                       │ PDO/MySQLi
                       │ SQL Queries
┌──────────────────────▼────────────────────────────────────┐
│                  MYSQL DATABASE                           │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌──────────┐ │
│  │  Users   │  │ Projects │  │  Tasks   │  │  Rewards │ │
│  │  Roles   │  │ Members  │  │ Comments │  │Punishments│ │
│  └──────────┘  └──────────┘  └──────────┘  └──────────┘ │
│  ┌──────────┐  ┌──────────┐                              │
│  │Activity  │  │  System  │                              │
│  │  Logs    │  │ Settings │                              │
│  └──────────┘  └──────────┘                              │
└───────────────────────────────────────────────────────────┘
```

## Database Schema Design

### Core Tables

1. **users**: User accounts with roles and performance metrics
2. **projects**: Project information
3. **project_members**: Many-to-many relationship (projects ↔ users)
4. **tasks**: Task details with status and assignments
5. **task_comments**: Comments on tasks
6. **rewards**: Reward records for early completion
7. **punishments**: Punishment records for late completion
8. **activity_logs**: System-wide activity audit trail
9. **role_changes**: History of role modifications
10. **system_settings**: Configurable system parameters

### Key Relationships

- Users → Projects (Many-to-Many via project_members)
- Projects → Tasks (One-to-Many)
- Users → Tasks (One-to-Many, assigned_to)
- Tasks → Rewards/Punishments (One-to-Many)
- Users → Rewards/Punishments (One-to-Many)

## Authentication & Authorization Flow

```
User Request
    │
    ▼
Check Session
    │
    ├─→ Not Logged In → Redirect to Login
    │
    └─→ Logged In
            │
            ▼
        Check Role
            │
            ├─→ Super Admin → Full Access
            ├─→ Admin → Admin Access
            ├─→ Manager → Manager Access
            └─→ Employee → Limited Access
```

## Reward & Punishment Logic Flow

```
Task Status Update to "Done"
    │
    ▼
Check if task has due_date and assigned_to
    │
    ├─→ No → Skip reward/punishment
    │
    └─→ Yes
            │
            ▼
        Compare completed_date with due_date
            │
            ├─→ completed_date < due_date
            │       │
            │       ▼
            │   REWARD:
            │   - Add reward points (+10)
            │   - Increase performance score (+2)
            │   - Assign badge (if threshold met)
            │   - Log reward record
            │
            ├─→ completed_date > due_date
            │       │
            │       ▼
            │   PUNISHMENT:
            │   - Deduct points (-5)
            │   - Decrease performance score (-1)
            │   - Increment warning count
            │   - Log punishment record
            │
            └─→ completed_date == due_date
                    │
                    ▼
                No reward/punishment
```

## Role-Based Access Control (RBAC)

### Permission Matrix

| Feature | Super Admin | Admin | Manager | Employee |
|---------|------------|-------|---------|----------|
| View All Projects | ✅ | ✅ | ✅ | ❌ (Own only) |
| Create Projects | ✅ | ✅ | ✅ | ❌ |
| View All Tasks | ✅ | ✅ | ✅ | ❌ (Assigned only) |
| Create Tasks | ✅ | ✅ | ✅ | ❌ |
| Update Task Status | ✅ | ✅ | ✅ | ✅ (Own tasks) |
| Change User Roles | ✅ | ❌ | ❌ | ❌ |
| Manual Rewards/Punishments | ✅ | ❌ | ❌ | ❌ |
| View All Logs | ✅ | ❌ | ❌ | ❌ |
| View Performance History | ✅ | ✅ | ✅ | ✅ (Own only) |

## API Design Pattern

All APIs follow RESTful principles:

- **GET**: Retrieve data (list, get details)
- **POST**: Create new resources or perform actions
- **DELETE**: Remove resources

### Response Format

```json
{
    "success": true/false,
    "message": "Description",
    "data": { ... }
}
```

### Error Handling

- **400**: Bad Request (validation errors)
- **401**: Unauthorized (not logged in)
- **403**: Forbidden (insufficient permissions)
- **404**: Not Found
- **500**: Internal Server Error

## Security Features

1. **Password Security**
   - Bcrypt hashing using `password_hash()`
   - Minimum 6 character requirement

2. **SQL Injection Prevention**
   - All queries use prepared statements
   - Parameter binding for user inputs

3. **Session Management**
   - PHP sessions with secure configuration
   - Session timeout handling

4. **Input Validation**
   - Server-side validation for all inputs
   - Type checking and sanitization

5. **Activity Logging**
   - All critical actions are logged
   - IP address tracking
   - Audit trail for compliance

## Performance Considerations

1. **Database Indexing**
   - Indexes on foreign keys
   - Indexes on frequently queried columns (status, role, etc.)

2. **Query Optimization**
   - JOIN operations for related data
   - LIMIT clauses for pagination
   - Efficient WHERE clauses

3. **Frontend Optimization**
   - Minimal JavaScript libraries
   - CSS optimization
   - Lazy loading where applicable

## Scalability Considerations

1. **Database**
   - Proper indexing for large datasets
   - Normalized schema to reduce redundancy
   - Partitioning capability for large tables

2. **Application**
   - Stateless API design
   - Session-based authentication (can migrate to JWT)
   - Modular code structure

3. **Future Enhancements**
   - Caching layer (Redis/Memcached)
   - Load balancing
   - Database replication

## Testing Scenarios

### For Academic Presentation

1. **User Registration & Login**
   - Demonstrate secure authentication

2. **Project Creation**
   - Show role-based permissions

3. **Task Management**
   - Create task with due date
   - Assign to employee
   - Update status through Kanban

4. **Reward System**
   - Complete task before due date
   - Show automatic reward application
   - Display performance score increase

5. **Punishment System**
   - Complete task after due date
   - Show automatic punishment
   - Display warning count increase

6. **Super Admin Features**
   - Change user roles
   - View activity logs
   - Manual reward/punishment override

## Key Design Decisions

1. **Why PHP?**
   - Easy to deploy and maintain
   - Good for academic projects
   - Wide hosting support

2. **Why MySQL?**
   - Reliable and proven
   - ACID compliance
   - Good for relational data

3. **Why Session-based Auth?**
   - Simpler implementation
   - Sufficient for this use case
   - Can be upgraded to JWT later

4. **Why Manual Reward/Punishment?**
   - Allows flexibility for edge cases
   - Super Admin override capability
   - Better control for managers

## Code Organization

```
config/
  ├── config.php          # Application constants & helpers
  └── database.php        # Database connection class

api/
  ├── auth/               # Authentication endpoints
  ├── projects/           # Project management
  ├── tasks/              # Task management
  ├── dashboard/          # Dashboard data
  ├── performance/        # Performance tracking
  └── admin/              # Admin functions

assets/
  ├── css/                # Stylesheets
  └── js/                 # JavaScript utilities
```

## Conclusion

FlowDesk demonstrates:
- Clean architecture and separation of concerns
- Secure authentication and authorization
- Automated business logic (rewards/punishments)
- Comprehensive audit trail
- Role-based access control
- Scalable database design

This architecture is suitable for:
- Academic projects and presentations
- Small to medium team management
- Learning full-stack development
- Demonstrating enterprise-level concepts

