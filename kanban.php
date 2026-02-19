<?php
// Kanban Board Page - FlowDesk
require_once 'config/config.php';

// Get current page for navigation highlighting
$currentPage = basename($_SERVER['PHP_SELF']);

// Get user role for conditional rendering
$userRole = getCurrentUserRole();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kanban Board - FlowDesk</title>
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
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1>Kanban Board</h1>
            <div>
                <select id="projectFilter" class="form-select" style="width: auto; display: inline-block; margin-right: 1rem;">
                    <option value="">All Projects</option>
                </select>
                <?php 
                $userRole = getCurrentUserRole();
                if (in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])): 
                ?>
                <button class="btn btn-primary" onclick="showCreateTaskModal()" id="createTaskBtn">Create Task</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="kanban-board" id="kanbanBoard">
            <div class="kanban-column">
                <div class="kanban-column-header">To Do</div>
                <div id="column-to_do" class="kanban-column-content" ondrop="handleDrop(event)" ondragover="handleDragOver(event)"></div>
            </div>
            <div class="kanban-column">
                <div class="kanban-column-header">In Progress</div>
                <div id="column-in_progress" class="kanban-column-content" ondrop="handleDrop(event)" ondragover="handleDragOver(event)"></div>
            </div>
            <div class="kanban-column">
                <div class="kanban-column-header">Review</div>
                <div id="column-review" class="kanban-column-content" ondrop="handleDrop(event)" ondragover="handleDragOver(event)"></div>
            </div>
            <div class="kanban-column">
                <div class="kanban-column-header">Done</div>
                <div id="column-done" class="kanban-column-content" ondrop="handleDrop(event)" ondragover="handleDragOver(event)"></div>
            </div>
        </div>
    </div>

    <?php 
    // Only show create task modal for admins, super admins, and managers
    if (in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])): 
    ?>
    <!-- Create Task Modal -->
    <div id="createTaskModal" class="hidden" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000;">
        <div class="card" style="max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto;">
            <div class="card-header">
                <h2 class="card-title">Create New Task</h2>
                <button onclick="hideCreateTaskModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <form id="createTaskForm">
                <div class="form-group">
                    <label class="form-label" for="taskProject">Project</label>
                    <select id="taskProject" class="form-select" required></select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="taskTitle">Title</label>
                    <input type="text" id="taskTitle" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="taskDescription">Description</label>
                    <textarea id="taskDescription" class="form-textarea"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label" for="taskPriority">Priority</label>
                    <select id="taskPriority" class="form-select" required>
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="taskDueDate">Due Date</label>
                    <input type="date" id="taskDueDate" class="form-input">
                </div>
                <div class="form-group">
                    <label class="form-label" for="taskAssignedTo">Assign To</label>
                    <select id="taskAssignedTo" class="form-select">
                        <option value="">Unassigned</option>
                    </select>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Create</button>
                    <button type="button" class="btn btn-secondary" onclick="hideCreateTaskModal()" style="flex: 1;">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script src="assets/js/api.js"></script>
    <script>
        let currentUser = null;
        let projects = [];
        let users = [];
        let tasks = [];

        async function loadKanban() {
            try {
                const userResponse = await AuthAPI.getCurrentUser();
                currentUser = userResponse.user;
                
                document.getElementById('userName').textContent = currentUser.full_name;
                document.getElementById('userRole').textContent = currentUser.role.replace('_', ' ').toUpperCase();
                
                if (currentUser.role === 'super_admin') {
                    document.getElementById('superAdminLink').style.display = 'block';
                }
                
                // Load projects
                const projectsResponse = await ProjectAPI.list();
                projects = projectsResponse.projects;
                populateProjectFilter();
                
                // Load users (if admin/manager)
                if (['super_admin', 'admin', 'manager'].includes(currentUser.role)) {
                    const usersResponse = await AdminAPI.getUsers();
                    users = usersResponse.users;
                    populateUserSelect();
                }
                
                // Create task button is only rendered for admins/managers in PHP
                
                // Load tasks
                await loadTasks();
                
            } catch (error) {
                console.error('Error loading kanban:', error);
                showAlert('Failed to load kanban board', 'error');
            }
        }

        function populateProjectFilter() {
            const select = document.getElementById('projectFilter');
            select.innerHTML = '<option value="">All Projects</option>';
            projects.forEach(project => {
                const option = document.createElement('option');
                option.value = project.id;
                option.textContent = project.name;
                select.appendChild(option);
            });
            
            // Check URL parameter
            const urlParams = new URLSearchParams(window.location.search);
            const projectId = urlParams.get('project_id');
            if (projectId) {
                select.value = projectId;
            }
            
            select.addEventListener('change', loadTasks);
        }

        function populateUserSelect() {
            const select = document.getElementById('taskAssignedTo');
            select.innerHTML = '<option value="">Unassigned</option>';
            users.forEach(user => {
                const option = document.createElement('option');
                option.value = user.id;
                option.textContent = `${user.full_name} (${user.role})`;
                select.appendChild(option);
            });
        }

        async function loadTasks() {
            try {
                const projectId = document.getElementById('projectFilter').value;
                const params = projectId ? { project_id: projectId } : {};
                
                const response = await TaskAPI.list(params);
                tasks = response.tasks;
                displayTasks();
            } catch (error) {
                console.error('Error loading tasks:', error);
                showAlert('Failed to load tasks', 'error');
            }
        }

        function displayTasks() {
            const statuses = ['to_do', 'in_progress', 'review', 'done'];
            
            statuses.forEach(status => {
                const column = document.getElementById(`column-${status}`);
                const statusTasks = tasks.filter(t => t.status === status);
                
                column.innerHTML = statusTasks.map(task => `
                    <div class="kanban-task" draggable="true" ondragstart="handleDragStart(event)" data-task-id="${task.id}">
                        <div class="task-priority priority-${task.priority}">${task.priority.toUpperCase()}</div>
                        <h4 style="margin-bottom: 0.5rem;">${task.title}</h4>
                        <p style="font-size: 0.875rem; color: var(--text-secondary); margin-bottom: 0.5rem;">
                            ${task.project_name || 'No Project'}
                        </p>
                        ${task.assigned_to_name ? `<p style="font-size: 0.875rem; color: var(--text-secondary);">Assigned to: ${task.assigned_to_name}</p>` : ''}
                        ${task.due_date ? `<p style="font-size: 0.875rem; color: var(--text-secondary);">Due: ${formatDate(task.due_date)}</p>` : ''}
                        <a href="task-details.php?task_id=${task.id}" style="color: var(--primary-color); font-size: 0.875rem;">View Details</a>
                    </div>
                `).join('');
            });
        }

        function handleDragStart(e) {
            e.dataTransfer.setData('taskId', e.target.dataset.taskId);
        }

        function handleDragOver(e) {
            e.preventDefault();
        }

        async function handleDrop(e) {
            e.preventDefault();
            const taskId = e.dataTransfer.getData('taskId');
            const newStatus = e.currentTarget.parentElement.id.replace('column-', '');
            
            try {
                await TaskAPI.updateStatus(taskId, newStatus);
                showAlert('Task status updated', 'success');
                await loadTasks();
            } catch (error) {
                showAlert('Failed to update task status: ' + error.message, 'error');
            }
        }

        function showCreateTaskModal() {
            // This function only exists for admins/managers - modal is not rendered for employees
            const projectSelect = document.getElementById('taskProject');
            projectSelect.innerHTML = '<option value="">Select Project</option>';
            projects.forEach(project => {
                const option = document.createElement('option');
                option.value = project.id;
                option.textContent = project.name;
                projectSelect.appendChild(option);
            });
            
            document.getElementById('createTaskModal').classList.remove('hidden');
            document.getElementById('createTaskModal').style.display = 'flex';
        }

        <?php if (in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])): ?>
        function hideCreateTaskModal() {
            document.getElementById('createTaskModal').classList.add('hidden');
            document.getElementById('createTaskModal').style.display = 'none';
        }
        document.getElementById('createTaskForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const taskData = {
                project_id: document.getElementById('taskProject').value,
                title: document.getElementById('taskTitle').value,
                description: document.getElementById('taskDescription').value,
                priority: document.getElementById('taskPriority').value,
                due_date: document.getElementById('taskDueDate').value || null,
                assigned_to: document.getElementById('taskAssignedTo').value || null,
            };
            
            try {
                const response = await TaskAPI.create(taskData);
                if (response.success) {
                    showAlert('Task created successfully', 'success');
                    hideCreateTaskModal();
                    document.getElementById('createTaskForm').reset();
                    await loadTasks();
                }
            } catch (error) {
                showAlert(error.message || 'Failed to create task.', 'error');
            }
        });
        <?php endif; ?>

        async function handleLogout() {
            try {
                await AuthAPI.logout();
                window.location.href = 'login.php';
            } catch (error) {
                window.location.href = 'login.php';
            }
        }

        loadKanban();
    </script>
</body>
</html>

