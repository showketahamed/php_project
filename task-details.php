<?php
// Task Details Page - FlowDesk
require_once 'config/config.php';

// Get current page for navigation highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Details - FlowDesk</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="header">
        <nav class="nav">
            <a href="dashboard.php" class="nav-brand">FlowDesk</a>
            <div class="nav-links">
                <a href="dashboard.php" class="<?php echo (strpos($currentPage, 'dashboard') !== false) ? 'nav-link active' : 'nav-link'; ?>">Dashboard</a>
                <a href="projects.php" class="<?php echo ($currentPage === 'projects.php') ? 'nav-link active' : 'nav-link'; ?>">Projects</a>
                <a href="kanban.php" class="<?php echo ($currentPage === 'kanban.php') ? 'nav-link active' : 'nav-link'; ?>">Kanban Board</a>
                <a href="performance.php" class="<?php echo ($currentPage === 'performance.php') ? 'nav-link active' : 'nav-link'; ?>">Performance</a>
                <a href="superadmin.php" class="<?php echo ($currentPage === 'superadmin.php') ? 'nav-link active' : 'nav-link'; ?>" id="superAdminLink" style="display: none;">Super Admin</a>
                <div class="user-info">
                    <span class="user-badge" id="userRole">Employee</span>
                    <span id="userName">User</span>
                    <button class="btn btn-sm btn-secondary" onclick="handleLogout()">Logout</button>
                </div>
            </div>
        </nav>
    </header>

    <div class="container">
        <div style="margin-bottom: 1rem;">
            <a href="kanban.php" class="btn btn-secondary btn-sm">&larr; Back to Kanban</a>
        </div>

        <div id="taskContainer">
            <!-- Task details will be loaded here -->
        </div>

        <div class="card" style="margin-top: 2rem;">
            <div class="card-header">
                <h2 class="card-title">Comments</h2>
            </div>
            <div id="commentsContainer">
                <!-- Comments will be loaded here -->
            </div>
            <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--border-color);">
                <form id="commentForm">
                    <div class="form-group">
                        <textarea id="commentText" class="form-textarea" placeholder="Add a comment..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Add Comment</button>
                </form>
            </div>
        </div>

        <div class="card" style="margin-top: 2rem;">
            <div class="card-header">
                <h2 class="card-title">Activity Log</h2>
            </div>
            <div id="activityContainer">
                <!-- Activity logs will be loaded here -->
            </div>
        </div>
    </div>

    <script src="assets/js/api.js"></script>
    <script>
        let currentUser = null;
        let taskId = null;

        async function loadTaskDetails() {
            try {
                const urlParams = new URLSearchParams(window.location.search);
                taskId = urlParams.get('task_id');
                
                if (!taskId) {
                    showAlert('Task ID is required', 'error');
                    return;
                }

                const userResponse = await AuthAPI.getCurrentUser();
                currentUser = userResponse.user;
                
                document.getElementById('userName').textContent = currentUser.full_name;
                document.getElementById('userRole').textContent = currentUser.role.replace('_', ' ').toUpperCase();
                
                if (currentUser.role === 'super_admin') {
                    document.getElementById('superAdminLink').style.display = 'block';
                }
                
                const response = await TaskAPI.get(taskId);
                displayTask(response.task);
                displayComments(response.task.comments || []);
                displayActivity(response.task.activities || []);
                
            } catch (error) {
                console.error('Error loading task:', error);
                showAlert('Failed to load task details', 'error');
            }
        }

        function displayTask(task) {
            const container = document.getElementById('taskContainer');
            
            const statusOptions = [
                { value: 'to_do', label: 'To Do' },
                { value: 'in_progress', label: 'In Progress' },
                { value: 'review', label: 'Review' },
                { value: 'done', label: 'Done' }
            ];
            
            const statusSelect = statusOptions.map(opt => 
                `<option value="${opt.value}" ${task.status === opt.value ? 'selected' : ''}>${opt.label}</option>`
            ).join('');
            
            container.innerHTML = `
                <div class="card">
                    <div class="card-header">
                        <h1 class="card-title">${task.title}</h1>
                        <div>
                            <select id="statusSelect" class="form-select" style="width: auto; display: inline-block;">
                                ${statusSelect}
                            </select>
                        </div>
                    </div>
                    <div style="margin-bottom: 1rem;">
                        <span class="task-priority priority-${task.priority}">${task.priority.toUpperCase()}</span>
                        <span class="status-badge status-${task.status}" style="margin-left: 1rem;">${task.status.replace('_', ' ')}</span>
                    </div>
                    <p style="margin-bottom: 1rem; color: var(--text-secondary);">${task.description || 'No description'}</p>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin-top: 1rem;">
                        <div>
                            <strong>Project:</strong> ${task.project_name || 'N/A'}
                        </div>
                        <div>
                            <strong>Assigned To:</strong> ${task.assigned_to_name || 'Unassigned'}
                        </div>
                        <div>
                            <strong>Created By:</strong> ${task.created_by_name || 'N/A'}
                        </div>
                        <div>
                            <strong>Due Date:</strong> ${formatDate(task.due_date) || 'No due date'}
                        </div>
                        ${task.completed_date ? `<div><strong>Completed:</strong> ${formatDate(task.completed_date)}</div>` : ''}
                    </div>
                </div>
            `;
            
            // Add status change handler
            document.getElementById('statusSelect').addEventListener('change', async (e) => {
                const newStatus = e.target.value;
                try {
                    await TaskAPI.updateStatus(taskId, newStatus);
                    showAlert('Task status updated', 'success');
                    await loadTaskDetails();
                } catch (error) {
                    showAlert('Failed to update status: ' + error.message, 'error');
                    e.target.value = task.status; // Revert
                }
            });
        }

        function displayComments(comments) {
            const container = document.getElementById('commentsContainer');
            
            if (comments.length === 0) {
                container.innerHTML = '<p style="color: var(--text-secondary);">No comments yet</p>';
                return;
            }
            
            const commentsHTML = comments.map(comment => `
                <div style="padding: 1rem; border-bottom: 1px solid var(--border-color);">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <strong>${comment.user_name || comment.username}</strong>
                        <span style="color: var(--text-secondary); font-size: 0.875rem;">${formatDateTime(comment.created_at)}</span>
                    </div>
                    <p>${comment.comment}</p>
                </div>
            `).join('');
            
            container.innerHTML = commentsHTML;
        }

        function displayActivity(activities) {
            const container = document.getElementById('activityContainer');
            
            if (activities.length === 0) {
                container.innerHTML = '<p style="color: var(--text-secondary);">No activity recorded</p>';
                return;
            }
            
            const activitiesHTML = activities.map(activity => `
                <div style="padding: 0.75rem; border-bottom: 1px solid var(--border-color);">
                    <div style="display: flex; justify-content: space-between;">
                        <div>
                            <strong>${activity.user_name || 'System'}</strong>
                            <span style="margin-left: 0.5rem; color: var(--text-secondary);">${activity.description || activity.action_type}</span>
                        </div>
                        <span style="color: var(--text-secondary); font-size: 0.875rem;">${formatDateTime(activity.created_at)}</span>
                    </div>
                </div>
            `).join('');
            
            container.innerHTML = activitiesHTML;
        }

        document.getElementById('commentForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const comment = document.getElementById('commentText').value;
            
            try {
                const response = await TaskAPI.addComment(taskId, comment);
                if (response.success) {
                    showAlert('Comment added', 'success');
                    document.getElementById('commentText').value = '';
                    await loadTaskDetails();
                }
            } catch (error) {
                showAlert('Failed to add comment: ' + error.message, 'error');
            }
        });

        async function handleLogout() {
            try {
                await AuthAPI.logout();
                window.location.href = 'login.php';
            } catch (error) {
                window.location.href = 'login.php';
            }
        }

        loadTaskDetails();
    </script>
</body>
</html>

