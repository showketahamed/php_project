<?php
// Super Admin Panel - FlowDesk
require_once 'config/config.php';

// Get current page for navigation highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Panel - FlowDesk</title>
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
                <a href="superadmin.php" class="<?php echo ($currentPage === 'superadmin.php') ? 'nav-link active' : 'nav-link'; ?>">Super Admin</a>
                <div class="user-info">
                    <span class="user-badge" id="userRole">Employee</span>
                    <span id="userName">User</span>
                    <button class="btn btn-sm btn-secondary" onclick="handleLogout()">Logout</button>
                </div>
            </div>
        </nav>
    </header>

    <div class="container">
        <h1 style="margin-bottom: 2rem;">Super Admin Panel</h1>
        
        <!-- Tabs -->
        <div style="display: flex; gap: 1rem; margin-bottom: 2rem; border-bottom: 2px solid var(--border-color);">
            <button class="btn btn-sm" onclick="showTab('users')" id="tab-users">Users</button>
            <button class="btn btn-sm" onclick="showTab('role-change')" id="tab-role-change">Change Role</button>
            <button class="btn btn-sm" onclick="showTab('manual-reward')" id="tab-manual-reward">Manual Reward/Punishment</button>
            <button class="btn btn-sm" onclick="showTab('logs')" id="tab-logs">Activity Logs</button>
        </div>

        <!-- Users Tab -->
        <div id="panel-users" class="admin-panel">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">All Users</h2>
                </div>
                <div id="usersContainer">
                    <!-- Users will be loaded here -->
                </div>
            </div>
        </div>

        <!-- Role Change Tab -->
        <div id="panel-role-change" class="admin-panel hidden">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Change User Role</h2>
                </div>
                <form id="roleChangeForm">
                    <div class="form-group">
                        <label class="form-label" for="roleChangeUser">Select User</label>
                        <select id="roleChangeUser" class="form-select" required></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="roleChangeRole">New Role</label>
                        <select id="roleChangeRole" class="form-select" required>
                            <option value="super_admin">Super Admin</option>
                            <option value="admin">Admin</option>
                            <option value="manager">Manager</option>
                            <option value="employee">Employee</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="roleChangeReason">Reason</label>
                        <textarea id="roleChangeReason" class="form-textarea"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Change Role</button>
                </form>
            </div>
        </div>

        <!-- Manual Reward/Punishment Tab -->
        <div id="panel-manual-reward" class="admin-panel hidden">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Manual Reward/Punishment</h2>
                </div>
                <form id="manualRewardForm">
                    <div class="form-group">
                        <label class="form-label" for="rewardUser">Select User</label>
                        <select id="rewardUser" class="form-select" required></select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="rewardType">Type</label>
                        <select id="rewardType" class="form-select" required>
                            <option value="reward">Reward</option>
                            <option value="punishment">Punishment</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="rewardPoints">Points</label>
                        <input type="number" id="rewardPoints" class="form-input" required min="1">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="rewardReason">Reason</label>
                        <textarea id="rewardReason" class="form-textarea" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Apply</button>
                </form>
            </div>
        </div>

        <!-- Activity Logs Tab -->
        <div id="panel-logs" class="admin-panel hidden">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Activity Logs</h2>
                </div>
                <div id="logsContainer">
                    <!-- Logs will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/api.js"></script>
    <script>
        let currentUser = null;
        let users = [];

        async function loadSuperAdmin() {
            try {
                const userResponse = await AuthAPI.getCurrentUser();
                currentUser = userResponse.user;
                
                if (currentUser.role !== 'super_admin') {
                    showAlert('Access denied. Super Admin only.', 'error');
                    window.location.href = 'dashboard.php';
                    return;
                }
                
                document.getElementById('userName').textContent = currentUser.full_name;
                document.getElementById('userRole').textContent = 'SUPER ADMIN';
                
                // Load users
                const usersResponse = await AdminAPI.getUsers();
                users = usersResponse.users;
                displayUsers();
                populateUserSelects();
                
                // Show default tab
                showTab('users');
                
            } catch (error) {
                console.error('Error loading super admin panel:', error);
                showAlert('Failed to load super admin panel', 'error');
            }
        }

        function displayUsers() {
            const container = document.getElementById('usersContainer');
            
            if (users.length === 0) {
                container.innerHTML = '<p>No users found</p>';
                return;
            }
            
            container.innerHTML = `
                <table class="table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Performance Score</th>
                            <th>Warnings</th>
                            <th>Badge</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${users.map(user => `
                            <tr>
                                <td>${user.username}</td>
                                <td>${user.full_name}</td>
                                <td>${user.email}</td>
                                <td><span class="user-badge">${user.role.replace('_', ' ')}</span></td>
                                <td>${user.performance_score || 100}</td>
                                <td>${user.warning_count || 0}</td>
                                <td>${user.badge || 'None'}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }

        function populateUserSelects() {
            const selects = ['roleChangeUser', 'rewardUser'];
            selects.forEach(selectId => {
                const select = document.getElementById(selectId);
                select.innerHTML = '<option value="">Select User</option>';
                users.forEach(user => {
                    const option = document.createElement('option');
                    option.value = user.id;
                    option.textContent = `${user.full_name} (${user.username}) - ${user.role}`;
                    select.appendChild(option);
                });
            });
        }

        function showTab(tabName) {
            // Hide all panels
            document.querySelectorAll('.admin-panel').forEach(panel => {
                panel.classList.add('hidden');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('[id^="tab-"]').forEach(tab => {
                tab.classList.remove('btn-primary');
                tab.classList.add('btn-secondary');
            });
            
            // Show selected panel
            document.getElementById(`panel-${tabName}`).classList.remove('hidden');
            
            // Add active class to selected tab
            const activeTab = document.getElementById(`tab-${tabName}`);
            activeTab.classList.remove('btn-secondary');
            activeTab.classList.add('btn-primary');
            
            // Load logs if logs tab is selected
            if (tabName === 'logs') {
                loadLogs();
            }
        }

        document.getElementById('roleChangeForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const userId = document.getElementById('roleChangeUser').value;
            const role = document.getElementById('roleChangeRole').value;
            const reason = document.getElementById('roleChangeReason').value;
            
            try {
                const response = await AdminAPI.changeRole(userId, role, reason);
                if (response.success) {
                    showAlert('Role changed successfully', 'success');
                    document.getElementById('roleChangeForm').reset();
                    await loadSuperAdmin();
                }
            } catch (error) {
                showAlert('Failed to change role: ' + error.message, 'error');
            }
        });

        document.getElementById('manualRewardForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const userId = document.getElementById('rewardUser').value;
            const type = document.getElementById('rewardType').value;
            const points = parseInt(document.getElementById('rewardPoints').value);
            const reason = document.getElementById('rewardReason').value;
            
            try {
                const response = await AdminAPI.manualReward(userId, points, reason, null, type);
                if (response.success) {
                    showAlert(`${type} applied successfully`, 'success');
                    document.getElementById('manualRewardForm').reset();
                }
            } catch (error) {
                showAlert('Failed to apply ' + type + ': ' + error.message, 'error');
            }
        });

        async function loadLogs() {
            try {
                const response = await AdminAPI.getLogs({ limit: 100 });
                displayLogs(response.logs);
            } catch (error) {
                console.error('Error loading logs:', error);
                showAlert('Failed to load logs', 'error');
            }
        }

        function displayLogs(logs) {
            const container = document.getElementById('logsContainer');
            
            if (logs.length === 0) {
                container.innerHTML = '<p>No logs found</p>';
                return;
            }
            
            container.innerHTML = `
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Entity</th>
                            <th>Description</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${logs.map(log => `
                            <tr>
                                <td>${formatDateTime(log.created_at)}</td>
                                <td>${log.user_name || 'System'}</td>
                                <td>${log.action_type}</td>
                                <td>${log.entity_type}</td>
                                <td>${log.description || 'N/A'}</td>
                                <td>${log.ip_address || 'N/A'}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }

        async function handleLogout() {
            try {
                await AuthAPI.logout();
                window.location.href = 'login.php';
            } catch (error) {
                window.location.href = 'login.php';
            }
        }

        loadSuperAdmin();
    </script>
</body>
</html>

