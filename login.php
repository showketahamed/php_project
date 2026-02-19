<?php
/**
 * Login System for FlowDesk
 * Shows role selection or login form based on GET parameter
 * Accepts any username/password for testing
 */

session_start();

require_once 'config/config.php';
require_once 'config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$role = $_GET['role'] ?? '';

// Handle POST request (login submission)
if ($method === 'POST') {
    header('Content-Type: application/json');
    
    // Get role from GET parameter
    $selectedRole = $_GET['role'] ?? '';
    
    // Validate role
    $validRoles = ['super_admin', 'admin', 'employee'];
    if (!in_array($selectedRole, $validRoles)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid role']);
        exit;
    }
    
    // Get POST data
    $data = json_decode(file_get_contents('php://input'), true);
    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    
    // Validate username and password are provided
    if (empty($username) || empty($password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Username and password are required']);
        exit;
    }
    
    // Connect to database
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        http_response_code(500);
        $errorMsg = $database->getLastError() ?: 'Database connection failed';
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed',
            'error' => $errorMsg
        ]);
        exit;
    }
    
    try {
        // Check if user exists
        $stmt = $db->prepare("SELECT id, username, email, password_hash, full_name, role FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            // User doesn't exist - create new user
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $email = $username . '@flowdesk.com';
            $fullName = $username;
            
            $stmt = $db->prepare("
                INSERT INTO users (username, email, password_hash, full_name, role)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([$username, $email, $passwordHash, $fullName, $selectedRole]);
            $userId = $db->lastInsertId();
            
            // Fetch the newly created user
            $stmt = $db->prepare("SELECT id, username, email, password_hash, full_name, role FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            // User exists - update password hash and role (since any password works)
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password_hash = ?, role = ? WHERE id = ?");
            $stmt->execute([$passwordHash, $selectedRole, $user['id']]);
            $user['role'] = $selectedRole;
        }
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_username'] = $user['username'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_full_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'];
        
        // Determine redirect URL based on role
        $redirectUrl = '';
        switch ($selectedRole) {
            case 'super_admin':
                $redirectUrl = 'superadmin/dashboard.php';
                break;
            case 'admin':
                $redirectUrl = 'admin/dashboard.php';
                break;
            case 'employee':
                $redirectUrl = 'employee/dashboard.php';
                break;
        }
        
        // Return success response
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'redirect_url' => $redirectUrl,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'full_name' => $user['full_name'],
                'role' => $user['role']
            ]
        ]);
        exit;
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
        exit;
    }
}

// Handle GET request - Show role selection or login form
$validRoles = ['super_admin', 'admin', 'employee'];
$showLoginForm = !empty($role) && in_array($role, $validRoles);

// Get role display name
$roleNames = [
    'super_admin' => 'Super Admin',
    'admin' => 'Admin',
    'employee' => 'Employee'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $showLoginForm ? 'Login - ' . htmlspecialchars($roleNames[$role]) : 'Login - FlowDesk'; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: #ffffff;
        }
        
        .role-selection-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: #ffffff;
        }
        
        .role-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            width: 100%;
        }
        
        .role-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }
        
        .role-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }
        
        .role-card.super-admin {
            border-top: 4px solid #9333ea;
        }
        
        .role-card.admin {
            border-top: 4px solid #2563eb;
        }
        
        .role-card.employee {
            border-top: 4px solid #10b981;
        }
        
        .role-icon {
            width: 64px;
            height: 64px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
        }
        
        .role-card.super-admin .role-icon {
            background: #9333ea;
        }
        
        .role-card.admin .role-icon {
            background: #2563eb;
        }
        
        .role-card.employee .role-icon {
            background: #10b981;
        }
        
        .role-icon svg {
            width: 32px;
            height: 32px;
            fill: white;
        }
        
        .role-card h2 {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }
        
        .role-select-btn {
            width: 100%;
            padding: 0.875rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            color: white;
            margin-top: 1rem;
        }
        
        .role-card.super-admin .role-select-btn {
            background: #9333ea;
        }
        
        .role-card.super-admin .role-select-btn:hover {
            background: #7e22ce;
        }
        
        .role-card.admin .role-select-btn {
            background: #2563eb;
        }
        
        .role-card.admin .role-select-btn:hover {
            background: #1e40af;
        }
        
        .role-card.employee .role-select-btn {
            background: #10b981;
        }
        
        .role-card.employee .role-select-btn:hover {
            background: #059669;
        }
        
        .login-card {
            background: white;
            border-radius: 16px;
            padding: 3rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            width: 100%;
            max-width: 420px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .login-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }
        
        .role-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .role-badge.super_admin {
            background: #f3e8ff;
            color: #9333ea;
        }
        
        .role-badge.admin {
            background: #dbeafe;
            color: #2563eb;
        }
        
        .role-badge.employee {
            background: #d1fae5;
            color: #10b981;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            font-weight: 500;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
            font-size: 0.9375rem;
        }
        
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.2s;
            box-sizing: border-box;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        
        .btn {
            width: 100%;
            padding: 0.875rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-primary:disabled {
            background: var(--secondary-color);
            cursor: not-allowed;
        }
        
        .alert {
            padding: 0.875rem 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.9375rem;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        .back-link {
            text-align: center;
            margin-top: 1.5rem;
        }
        
        .back-link a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.9375rem;
            transition: color 0.2s;
        }
        
        .back-link a:hover {
            color: var(--primary-color);
        }
        
        .loading {
            display: none;
            text-align: center;
            margin-top: 1rem;
            color: var(--text-secondary);
        }
        
        .loading.active {
            display: block;
        }
        
        .header-title {
            text-align: center;
            color: var(--text-primary);
            margin-bottom: 3rem;
        }
        
        .header-title h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }
        
        .header-title p {
            font-size: 1.125rem;
            color: var(--text-secondary);
        }
    </style>
</head>
<body>
    <?php if (!$showLoginForm): ?>
        <!-- Role Selection Page -->
        <div class="role-selection-container">
            <div class="header-title">
                <h1>Welcome to FlowDesk</h1>
                <p>Please select your role to continue</p>
            </div>
            
            <div class="role-cards">
                <!-- Super Admin Card -->
                <div class="role-card super-admin" onclick="selectRole('super_admin')">
                    <div class="role-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M12,1L3,5V11C3,16.55 6.84,21.74 12,23C17.16,21.74 21,16.55 21,11V5L12,1M12,7C13.4,7 14.8,8.6 14.8,10V11.5C15.4,11.5 16,12.4 16,13V16C16,17.4 15.4,18 14.8,18H9.2C8.6,18 8,17.4 8,16V13C8,12.4 8.6,11.5 9.2,11.5V10C9.2,8.6 10.6,7 12,7M12,8.2C11.2,8.2 10.5,8.7 10.5,10V11.5H13.5V10C13.5,8.7 12.8,8.2 12,8.2Z"/>
                        </svg>
                    </div>
                    <h2>Super Admin</h2>
                    <p>Full system access and control</p>
                    <button class="role-select-btn" onclick="event.stopPropagation(); selectRole('super_admin')">
                        Select Super Admin
                    </button>
                </div>
                
                <!-- Admin Card -->
                <div class="role-card admin" onclick="selectRole('admin')">
                    <div class="role-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M16,4C18.11,4 20,5.89 20,8C20,10.11 18.11,12 16,12C13.89,12 12,10.11 12,8C12,5.89 13.89,4 16,4M16,6A2,2 0 0,0 14,8A2,2 0 0,0 16,10A2,2 0 0,0 18,8A2,2 0 0,0 16,6M16,13C18.67,13 24,14.33 24,17V20H8V17C8,14.33 13.33,13 16,13M16,14.9C13.03,14.9 9.9,16.36 9.9,17V18.1H22.1V17C22.1,16.36 18.97,14.9 16,14.9Z"/>
                        </svg>
                    </div>
                    <h2>Admin</h2>
                    <p>Manage projects and teams</p>
                    <button class="role-select-btn" onclick="event.stopPropagation(); selectRole('admin')">
                        Select Admin
                    </button>
                </div>
                
                <!-- Employee Card -->
                <div class="role-card employee" onclick="selectRole('employee')">
                    <div class="role-icon">
                        <svg viewBox="0 0 24 24">
                            <path d="M12,12C14.67,12 20,13.33 20,16V20H4V16C4,13.33 9.33,12 12,12M12,10C9.79,10 8,8.21 8,6C8,3.79 9.79,2 12,2C14.21,2 16,3.79 16,6C16,8.21 14.21,10 12,10M12,13.9C9.03,13.9 5.9,15.36 5.9,17V18.1H18.1V17C18.1,15.36 14.97,13.9 12,13.9Z"/>
                        </svg>
                    </div>
                    <h2>Employee</h2>
                    <p>Work on assigned tasks</p>
                    <button class="role-select-btn" onclick="event.stopPropagation(); selectRole('employee')">
                        Select Employee
                    </button>
                </div>
            </div>
        </div>
        
        <script>
            function selectRole(role) {
                window.location.href = 'login.php?role=' + role;
            }
        </script>
    <?php else: ?>
        <!-- Login Form -->
        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <div class="role-badge <?php echo htmlspecialchars($role); ?>">
                        <?php echo htmlspecialchars($roleNames[$role]); ?>
                    </div>
                    <h1>Welcome Back</h1>
                    <p>Enter any username and password to login</p>
                </div>
                
                <div id="alertContainer"></div>
                
                <form id="loginForm">
                    <input type="hidden" id="role" value="<?php echo htmlspecialchars($role); ?>">
                    
                    <div class="form-group">
                        <label for="username" class="form-label">Username</label>
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            class="form-input" 
                            placeholder="Enter any username"
                            required
                            autocomplete="username"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input" 
                            placeholder="Enter any password"
                            required
                            autocomplete="current-password"
                        >
                    </div>
                    
                    <button type="submit" class="btn btn-primary" id="loginBtn">
                        Login
                    </button>
                    
                    <div class="loading" id="loading">
                        Logging in...
                    </div>
                </form>
                
                <div class="back-link">
                    <a href="login.php">← Back to role selection</a>
                </div>
            </div>
        </div>
        
        <script>
            const loginForm = document.getElementById('loginForm');
            const loginBtn = document.getElementById('loginBtn');
            const loading = document.getElementById('loading');
            const alertContainer = document.getElementById('alertContainer');
            const role = document.getElementById('role').value;
            
            function showAlert(message, type = 'error') {
                alertContainer.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
                setTimeout(() => {
                    alertContainer.innerHTML = '';
                }, 5000);
            }
            
            loginForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const username = document.getElementById('username').value.trim();
                const password = document.getElementById('password').value;
                
                if (!username || !password) {
                    showAlert('Please fill in all fields');
                    return;
                }
                
                // Disable form
                loginBtn.disabled = true;
                loading.classList.add('active');
                loginBtn.textContent = 'Logging in...';
                
                try {
                    const response = await fetch('login.php?role=' + role, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            username: username,
                            password: password
                        })
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        // Show success message
                        showAlert('Login successful! Redirecting...', 'success');
                        
                        // Redirect to dashboard
                        setTimeout(() => {
                            window.location.href = data.redirect_url || 'dashboard.php';
                        }, 500);
                    } else {
                        // Show error message
                        showAlert(data.message || 'Login failed. Please try again.');
                        loginBtn.disabled = false;
                        loading.classList.remove('active');
                        loginBtn.textContent = 'Login';
                    }
                } catch (error) {
                    console.error('Login error:', error);
                    showAlert('An error occurred. Please try again.');
                    loginBtn.disabled = false;
                    loading.classList.remove('active');
                    loginBtn.textContent = 'Login';
                }
            });
        </script>
        <script src="assets/js/animations.js"></script>
    <?php endif; ?>
</body>
</html>
