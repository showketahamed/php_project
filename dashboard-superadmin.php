<?php
// Super Admin Dashboard Page - FlowDesk
require_once 'config/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

// Check if user has super_admin role
$userRole = getCurrentUserRole();
if ($userRole !== 'super_admin') {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard - FlowDesk</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .user-management-section {
            margin-top: 2rem;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .close {
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #aaa;
        }
        .close:hover {
            color: #000;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        .form-input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .users-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        .user-card {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
        .user-card h3 {
            margin: 0 0 0.5rem 0;
        }
        .user-card .role-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            margin-top: 0.5rem;
        }
        .role-badge.super_admin {
            background: #f3e8ff;
            color: #9333ea;
        }
        .role-badge.admin {
            background: #dbeafe;
            color: #2563eb;
        }
    </style>
</head>
<body>
    <header class="header">
        <nav class="nav">
            <a href="dashboard-superadmin.php" class="nav-brand">FlowDesk</a>
            <div class="nav-links">
                <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
                <a href="dashboard-superadmin.php" class="<?php echo (strpos($currentPage, 'dashboard') !== false) ? 'nav-link active' : 'nav-link'; ?>">Dashboard</a>
                <a href="projects.php" class="<?php echo ($currentPage === 'projects.php') ? 'nav-link active' : 'nav-link'; ?>">Projects</a>
                <a href="kanban.php" class="<?php echo ($currentPage === 'kanban.php') ? 'nav-link active' : 'nav-link'; ?>">Kanban Board</a>
                <div class="user-info">
                    <span class="user-badge" id="userRole">Super Admin</span>
                    <span id="userName">User</span>
                    <button class="btn btn-sm btn-secondary" onclick="handleLogout()">Logout</button>
                </div>
            </div>
        </nav>
    </header>

    <div class="container">
        <h1 style="margin-bottom: 2rem;">Super Admin Dashboard</h1>
        
        <div id="statsContainer" class="grid grid-4">
            <!-- Stats will be loaded here -->
        </div>

        <!-- User Management Section -->
        <div class="user-management-section">
            <div class="card">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <h2 class="card-title">User Management</h2>
                    <div>
                        <button class="btn btn-primary" onclick="openCreateModal('admin')" style="margin-right: 0.5rem;">+ Create Admin</button>
                        <button class="btn btn-primary" onclick="openCreateModal('super_admin')">+ Create Super Admin</button>
                    </div>
                </div>
                <div id="usersContainer">
                    <!-- Users will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Create User Modal -->
    <div id="createUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Create User</h2>
                <span class="close" onclick="closeCreateModal()">&times;</span>
            </div>
            <form id="createUserForm">
                <input type="hidden" id="userRoleInput" name="role">
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" class="form-input" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" class="form-input" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="fullName">Full Name</label>
                    <input type="text" class="form-input" id="fullName" name="full_name" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-input" id="password" name="password" required minlength="6">
                </div>
                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="closeCreateModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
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
                document.getElementById('userRole').textContent = 'Super Admin';
                
                // Load stats
                try {
                    const statsResponse = await DashboardAPI.getStats();
                    displayStats(statsResponse.stats);
                } catch (e) {
                    console.error('Stats error:', e);
                }
                
                // Load users
                loadUsers();
                
            } catch (error) {
                console.error('Error loading dashboard:', error);
            }
        }

        function displayStats(stats) {
            const container = document.getElementById('statsContainer');
            container.innerHTML = `
                <div class="stat-card">
                    <div class="stat-value">${stats.total_projects || 0}</div>
                    <div class="stat-label">Total Projects</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">${stats.total_users || 0}</div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">${stats.tasks_by_status?.done || 0}</div>
                    <div class="stat-label">Completed Tasks</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">${stats.tasks_by_status?.in_progress || 0}</div>
                    <div class="stat-label">In Progress</div>
                </div>
            `;
        }

        async function loadUsers() {
            try {
                const response = await AdminAPI.getUsers();
                displayUsers(response.users.filter(u => u.role === 'admin' || u.role === 'super_admin'));
            } catch (error) {
                console.error('Error loading users:', error);
                document.getElementById('usersContainer').innerHTML = '<p>Error loading users</p>';
            }
        }

        function displayUsers(users) {
            const container = document.getElementById('usersContainer');
            
            if (users.length === 0) {
                container.innerHTML = '<p>No users found</p>';
                return;
            }

            container.innerHTML = `
                <div class="users-list">
                    ${users.map(user => `
                        <div class="user-card">
                            <h3>${user.full_name || user.username}</h3>
                            <p style="color: var(--text-secondary); margin: 0.5rem 0;">${user.email}</p>
                            <span class="role-badge ${user.role}">${user.role.replace('_', ' ').toUpperCase()}</span>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        function openCreateModal(role) {
            document.getElementById('userRoleInput').value = role;
            document.getElementById('modalTitle').textContent = `Create ${role.replace('_', ' ').toUpperCase()}`;
            document.getElementById('createUserModal').style.display = 'block';
            document.getElementById('createUserForm').reset();
        }

        function closeCreateModal() {
            document.getElementById('createUserModal').style.display = 'none';
            document.getElementById('createUserForm').reset();
        }

        document.getElementById('createUserForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const userData = {
                username: formData.get('username'),
                email: formData.get('email'),
                full_name: formData.get('full_name'),
                password: formData.get('password'),
                role: formData.get('role')
            };

            try {
                const response = await fetch('api/admin/create_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(userData)
                });

                const data = await response.json();
                
                if (data.success) {
                    alert('User created successfully!');
                    closeCreateModal();
                    loadUsers();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (error) {
                console.error('Error creating user:', error);
                alert('Failed to create user');
            }
        });

        window.onclick = function(event) {
            const modal = document.getElementById('createUserModal');
            if (event.target == modal) {
                closeCreateModal();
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
