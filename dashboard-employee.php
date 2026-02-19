<?php
// Employee Dashboard Page - FlowDesk
require_once 'config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Check if user has employee role
$userRole = getCurrentUserRole();
if ($userRole !== 'employee') {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - FlowDesk</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .task-card {
            background: var(--card-bg);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--border-color);
            transition: box-shadow 0.2s;
        }
        
        .task-card:hover {
            box-shadow: var(--shadow-lg);
        }
        
        .task-card.overdue {
            border-left-color: var(--danger-color);
            background: #fff5f5;
        }
        
        .task-card.in-progress {
            border-left-color: var(--info-color);
        }
        
        .task-card.completed {
            border-left-color: var(--success-color);
        }
        
        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }
        
        .task-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }
        
        .task-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .task-actions {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            margin-top: 1rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
        
        .empty-state svg {
            width: 64px;
            height: 64px;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <header class="header">
        <nav class="nav">
            <a href="dashboard-employee.php" class="nav-brand">FlowDesk</a>
            <div class="nav-links">
                <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
                <a href="dashboard-employee.php" class="<?php echo (strpos($currentPage, 'dashboard') !== false) ? 'nav-link active' : 'nav-link'; ?>">Dashboard</a>
                <a href="kanban.php" class="<?php echo ($currentPage === 'kanban.php') ? 'nav-link active' : 'nav-link'; ?>">Kanban Board</a>
                <a href="performance.php" class="<?php echo ($currentPage === 'performance.php') ? 'nav-link active' : 'nav-link'; ?>">My Performance</a>
                <div class="user-info">
                    <span class="user-badge" id="userRole">Employee</span>
                    <span id="userName">User</span>
                    <button class="btn btn-sm btn-secondary" onclick="handleLogout()">Logout</button>
                </div>
            </div>
        </nav>
    </header>

    <div class="container">
        <h1 style="margin-bottom: 2rem;">My Dashboard</h1>
        
        <div id="statsContainer" class="grid grid-4">
            <!-- Stats will be loaded here -->
        </div>
        
        <div style="margin-top: 2rem;">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">My Tasks</h2>
                </div>
                <div id="tasksContainer">
                    <!-- Tasks will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/api.js"></script>
    <script>
        let currentUser = null;

        async function loadDashboard() {
            try {
                const userResponse = await AuthAPI.getCurrentUser();
                currentUser = userResponse.user;
                
                document.getElementById('userName').textContent = currentUser.full_name;
                document.getElementById('userRole').textContent = 'Employee';
                
                // Load my tasks
                await loadMyTasks();
                
            } catch (error) {
                console.error('Error loading dashboard:', error);
            }
        }

        async function loadMyTasks() {
            try {
                const response = await TaskAPI.list({ assigned_to: currentUser.id });
                const tasks = response.tasks || [];
                
                displayStats(tasks);
                displayTasks(tasks);
            } catch (error) {
                console.error('Error loading tasks:', error);
                document.getElementById('tasksContainer').innerHTML = '<p>Error loading tasks</p>';
            }
        }

        function displayStats(tasks) {
            const container = document.getElementById('statsContainer');
            
            const stats = {
                total: tasks.length,
                to_do: tasks.filter(t => t.status === 'to_do').length,
                in_progress: tasks.filter(t => t.status === 'in_progress').length,
                done: tasks.filter(t => t.status === 'done').length
            };
            
            container.innerHTML = `
                <div class="stat-card">
                    <div class="stat-value">${stats.total}</div>
                    <div class="stat-label">Total Tasks</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">${stats.to_do}</div>
                    <div class="stat-label">To Do</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">${stats.in_progress}</div>
                    <div class="stat-label">In Progress</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">${stats.done}</div>
                    <div class="stat-label">Completed</div>
                </div>
            `;
        }

        function displayTasks(tasks) {
            const container = document.getElementById('tasksContainer');
            
            if (tasks.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        <h3>No tasks assigned</h3>
                        <p>You don't have any tasks assigned yet.</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = tasks.map(task => {
                const cardClass = task.status === 'done' ? 'completed' : 
                                 task.status === 'in_progress' ? 'in-progress' : 
                                 (task.due_date && new Date(task.due_date) < new Date() && task.status !== 'done') ? 'overdue' : '';
                
                return `
                    <div class="task-card ${cardClass}">
                        <div class="task-header">
                            <div>
                                <div class="task-title">${task.title}</div>
                                <div style="color: var(--text-secondary); font-size: 0.875rem;">
                                    ${task.project_name || 'No Project'}
                                </div>
                            </div>
                            <span class="status-badge status-${task.status}">${task.status.replace('_', ' ').toUpperCase()}</span>
                        </div>
                        ${task.description ? `<p style="color: var(--text-secondary); margin: 0.5rem 0;">${task.description}</p>` : ''}
                        <div class="task-meta">
                            <span class="task-priority priority-${task.priority}">${task.priority.toUpperCase()}</span>
                            ${task.due_date ? `<span style="color: var(--text-secondary);">Due: ${formatDate(task.due_date)}</span>` : ''}
                        </div>
                        ${task.status !== 'done' ? `
                            <div class="task-actions">
                                <button class="btn btn-sm btn-primary" onclick="updateTaskStatus(${task.id}, 'in_progress')" 
                                    ${task.status === 'in_progress' ? 'disabled' : ''}>
                                    Start
                                </button>
                                <button class="btn btn-sm btn-success" onclick="updateTaskStatus(${task.id}, 'done')"
                                    ${task.status === 'done' ? 'disabled' : ''}>
                                    Complete
                                </button>
                            </div>
                        ` : ''}
                    </div>
                `;
            }).join('');
        }

        async function updateTaskStatus(taskId, status) {
            try {
                await TaskAPI.updateStatus(taskId, status);
                await loadMyTasks();
                showAlert('Task status updated successfully', 'success');
            } catch (error) {
                console.error('Error updating task:', error);
                showAlert('Failed to update task status', 'error');
            }
        }

        async function handleLogout() {
            try {
                await AuthAPI.logout();
                window.location.href = 'login.php';
            } catch (error) {
                window.location.href = 'login.php';
            }
        }

        loadDashboard();
    </script>
    <script src="assets/js/animations.js"></script>
</body>
</html>
