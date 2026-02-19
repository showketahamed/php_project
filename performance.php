<?php
// Performance Page - FlowDesk
require_once 'config/config.php';

// Get current page for navigation highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance - FlowDesk</title>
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
        <h1 style="margin-bottom: 2rem;">Performance History</h1>
        
        <div id="performanceStats" class="grid grid-3" style="margin-bottom: 2rem;">
            <!-- Performance stats will be loaded here -->
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Rewards</h2>
            </div>
            <div id="rewardsContainer">
                <!-- Rewards will be loaded here -->
            </div>
        </div>

        <div class="card" style="margin-top: 2rem;">
            <div class="card-header">
                <h2 class="card-title">Punishments</h2>
            </div>
            <div id="punishmentsContainer">
                <!-- Punishments will be loaded here -->
            </div>
        </div>
    </div>

    <script src="assets/js/api.js"></script>
    <script>
        let currentUser = null;

        async function loadPerformance() {
            try {
                const userResponse = await AuthAPI.getCurrentUser();
                currentUser = userResponse.user;
                
                document.getElementById('userName').textContent = currentUser.full_name;
                document.getElementById('userRole').textContent = currentUser.role.replace('_', ' ').toUpperCase();
                
                if (currentUser.role === 'super_admin') {
                    document.getElementById('superAdminLink').style.display = 'block';
                }
                
                const response = await PerformanceAPI.getHistory();
                displayPerformance(response);
                
            } catch (error) {
                console.error('Error loading performance:', error);
                showAlert('Failed to load performance data', 'error');
            }
        }

        function displayPerformance(data) {
            const stats = data.stats || {};
            
            // Display stats
            document.getElementById('performanceStats').innerHTML = `
                <div class="stat-card">
                    <div class="stat-value">${stats.performance_score || 100}</div>
                    <div class="stat-label">Performance Score</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">${stats.warning_count || 0}</div>
                    <div class="stat-label">Warnings</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">${stats.badge || 'None'}</div>
                    <div class="stat-label">Badge</div>
                </div>
            `;
            
            // Display rewards
            const rewardsContainer = document.getElementById('rewardsContainer');
            if (data.rewards && data.rewards.length > 0) {
                rewardsContainer.innerHTML = `
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Points</th>
                                <th>Reason</th>
                                <th>Task</th>
                                <th>Given By</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${data.rewards.map(reward => `
                                <tr>
                                    <td>${formatDate(reward.created_at)}</td>
                                    <td style="color: var(--success-color); font-weight: bold;">+${reward.points}</td>
                                    <td>${reward.reason}</td>
                                    <td>${reward.task_title || 'N/A'}</td>
                                    <td>${reward.created_by_name || 'System'}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                `;
            } else {
                rewardsContainer.innerHTML = '<p style="color: var(--text-secondary); padding: 1rem;">No rewards yet</p>';
            }
            
            // Display punishments
            const punishmentsContainer = document.getElementById('punishmentsContainer');
            if (data.punishments && data.punishments.length > 0) {
                punishmentsContainer.innerHTML = `
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Points</th>
                                <th>Reason</th>
                                <th>Task</th>
                                <th>Given By</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${data.punishments.map(punishment => `
                                <tr>
                                    <td>${formatDate(punishment.created_at)}</td>
                                    <td style="color: var(--danger-color); font-weight: bold;">${punishment.points}</td>
                                    <td>${punishment.reason}</td>
                                    <td>${punishment.task_title || 'N/A'}</td>
                                    <td>${punishment.created_by_name || 'System'}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                `;
            } else {
                punishmentsContainer.innerHTML = '<p style="color: var(--text-secondary); padding: 1rem;">No punishments yet</p>';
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

        loadPerformance();
    </script>
</body>
</html>

