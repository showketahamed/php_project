<?php
// Projects Page - FlowDesk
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
    <title>Projects - FlowDesk</title>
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
            <h1>Projects</h1>
            <?php 
            if (in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])): 
            ?>
            <button class="btn btn-primary" onclick="showCreateProjectModal()" id="createProjectBtn">Create Project</button>
            <?php endif; ?>
        </div>

        <div id="projectsContainer" class="grid grid-3">
            <!-- Projects will be loaded here -->
        </div>
    </div>

    <?php 
    // Only show create project modal for admins, super admins, and managers
    if (in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])): 
    ?>
    <!-- Create Project Modal -->
    <div id="createProjectModal" class="hidden" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000;">
        <div class="card" style="max-width: 500px; width: 90%;">
            <div class="card-header">
                <h2 class="card-title">Create New Project</h2>
                <button onclick="hideCreateProjectModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <form id="createProjectForm">
                <div class="form-group">
                    <label class="form-label" for="projectName">Project Name</label>
                    <input type="text" id="projectName" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="projectDescription">Description</label>
                    <textarea id="projectDescription" class="form-textarea"></textarea>
                </div>
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">Create</button>
                    <button type="button" class="btn btn-secondary" onclick="hideCreateProjectModal()" style="flex: 1;">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script src="assets/js/api.js"></script>
    <script>
        let currentUser = null;

        async function loadProjects() {
            try {
                const userResponse = await AuthAPI.getCurrentUser();
                currentUser = userResponse.user;
                
                document.getElementById('userName').textContent = currentUser.full_name;
                document.getElementById('userRole').textContent = currentUser.role.replace('_', ' ').toUpperCase();
                
                // Create project button is only rendered for admins/managers in PHP
                if (currentUser.role === 'super_admin') {
                    document.getElementById('superAdminLink').style.display = 'block';
                }
                
                const response = await ProjectAPI.list();
                displayProjects(response.projects);
                
            } catch (error) {
                console.error('Error loading projects:', error);
                showAlert('Failed to load projects', 'error');
            }
        }

        function displayProjects(projects) {
            const container = document.getElementById('projectsContainer');
            
            if (projects.length === 0) {
                container.innerHTML = '<p>No projects found</p>';
                return;
            }
            
            const projectsHTML = projects.map(project => `
                <div class="card">
                    <h3 style="margin-bottom: 0.5rem;">${project.name}</h3>
                    <p style="color: var(--text-secondary); margin-bottom: 1rem;">${project.description || 'No description'}</p>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem;">
                        <div>
                            <span style="font-size: 0.875rem; color: var(--text-secondary);">
                                ${project.member_count || 0} members • ${project.task_count || 0} tasks
                            </span>
                        </div>
                        <a href="kanban.php?project_id=${project.id}" class="btn btn-sm btn-primary">View Tasks</a>
                    </div>
                </div>
            `).join('');
            
            container.innerHTML = projectsHTML;
        }

        <?php if (in_array($userRole, [ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_MANAGER])): ?>
        function showCreateProjectModal() {
            // This function only exists for admins/managers - modal is not rendered for employees
            document.getElementById('createProjectModal').classList.remove('hidden');
            document.getElementById('createProjectModal').style.display = 'flex';
        }

        function hideCreateProjectModal() {
            document.getElementById('createProjectModal').classList.add('hidden');
            document.getElementById('createProjectModal').style.display = 'none';
        }

        document.getElementById('createProjectForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const projectData = {
                name: document.getElementById('projectName').value,
                description: document.getElementById('projectDescription').value,
            };
            
            try {
                const response = await ProjectAPI.create(projectData);
                if (response.success) {
                    showAlert('Project created successfully', 'success');
                    hideCreateProjectModal();
                    document.getElementById('createProjectForm').reset();
                    loadProjects();
                }
            } catch (error) {
                showAlert(error.message || 'Failed to create project.', 'error');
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

        loadProjects();
    </script>
</body>
</html>

