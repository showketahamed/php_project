<?php
// Role Selection Page - FlowDesk
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to FlowDesk</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .role-selection-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            background: #ffffff;
            background-attachment: fixed;
            position: relative;
            overflow: hidden;
        }
        
        .role-selection-container::before {
            content: '';
            position: absolute;
            width: 600px;
            height: 600px;
            background: transparent;
            top: -300px;
            right: -300px;
            border-radius: 50%;
            animation: float 20s infinite ease-in-out;
        }
        
        .role-selection-container::after {
            content: '';
            position: absolute;
            width: 500px;
            height: 500px;
            background: transparent;
            bottom: -250px;
            left: -250px;
            border-radius: 50%;
            animation: float 15s infinite ease-in-out reverse;
        }
        
        @keyframes float {
            0%, 100% {
                transform: translate(0, 0) rotate(0deg);
            }
            33% {
                transform: translate(30px, -30px) rotate(120deg);
            }
            66% {
                transform: translate(-20px, 20px) rotate(240deg);
            }
        }
        
        .role-selection-header {
            text-align: center;
            margin-bottom: 3rem;
            color: var(--text-primary);
        }
        
        .role-selection-header .app-icon {
            width: 64px;
            height: 64px;
            background: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .role-selection-header .app-icon svg {
            width: 40px;
            height: 40px;
            fill: #2563eb;
        }
        
        .role-selection-header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
            text-shadow: none;
            animation: fadeInDown 0.8s ease-out;
        }
        
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .role-selection-header p {
            font-size: 1.125rem;
            color: var(--text-secondary);
        }
        
        .role-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            max-width: 900px;
            width: 100%;
            margin-bottom: 2rem;
        }
        
        .role-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            border: 1px solid rgba(255, 255, 255, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .role-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--primary-gradient);
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }
        
        .role-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }
        
        .role-card:hover::before {
            transform: scaleX(1);
        }
        
        .role-card.super-admin {
            border-top: 5px solid;
            border-image: linear-gradient(135deg, #9333ea 0%, #7c3aed 100%) 1;
        }
        
        .role-card.admin {
            border-top: 5px solid;
            border-image: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%) 1;
        }
        
        .role-card.employee {
            border-top: 5px solid;
            border-image: linear-gradient(135deg, #10b981 0%, #34d399 100%) 1;
        }
        
        .role-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }
        
        .role-card.super-admin .role-icon {
            background: linear-gradient(135deg, #9333ea 0%, #7c3aed 100%);
            box-shadow: 0 8px 20px rgba(147, 51, 234, 0.3);
        }
        
        .role-card.admin .role-icon {
            background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);
        }
        
        .role-card.employee .role-icon {
            background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3);
        }
        
        .role-icon svg {
            width: 24px;
            height: 24px;
            fill: white;
        }
        
        .role-card h2 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }
        
        .role-card .role-description {
            color: var(--text-secondary);
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
        
        .role-features {
            list-style: none;
            margin-bottom: 1rem;
        }
        
        .role-features li {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
            font-size: 0.8125rem;
            color: var(--text-primary);
        }
        
        .role-features li::before {
            content: '✓';
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            margin-right: 0.75rem;
            font-weight: bold;
            font-size: 0.75rem;
        }
        
        .role-card.super-admin .role-features li::before {
            background: #9333ea;
            color: white;
        }
        
        .role-card.admin .role-features li::before {
            background: #2563eb;
            color: white;
        }
        
        .role-card.employee .role-features li::before {
            background: #10b981;
            color: white;
        }
        
        .role-select-btn {
            width: 100%;
            padding: 0.75rem 1.25rem;
            border: none;
            border-radius: 10px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            color: white;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .role-select-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .role-select-btn:active::before {
            width: 300px;
            height: 300px;
        }
        
        .role-select-btn:active {
            transform: scale(0.95);
        }
        
        .role-card.super-admin .role-select-btn {
            background: linear-gradient(135deg, #9333ea 0%, #7c3aed 100%);
        }
        
        .role-card.super-admin .role-select-btn:hover {
            background: linear-gradient(135deg, #7e22ce 0%, #6d28d9 100%);
            box-shadow: 0 10px 30px rgba(147, 51, 234, 0.4);
        }
        
        .role-card.admin .role-select-btn {
            background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%);
        }
        
        .role-card.admin .role-select-btn:hover {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%);
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.4);
        }
        
        .role-card.employee .role-select-btn {
            background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
        }
        
        .role-card.employee .role-select-btn:hover {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.4);
        }
        
        .back-to-login {
            margin-top: 2rem;
            text-align: center;
        }
        
        .back-to-login a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.9375rem;
            transition: color 0.2s;
        }
        
        .back-to-login a:hover {
            color: var(--primary-color);
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="role-selection-container">
        <div class="role-selection-header">
            <div class="app-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                </svg>
            </div>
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
                <p class="role-description">Full system access and control</p>
                <ul class="role-features">
                    <li>Manage all users & roles</li>
                    <li>Control project priorities</li>
                    <li>System-wide settings</li>
                    <li>Advanced analytics</li>
                </ul>
                <button class="role-select-btn" onclick="event.stopPropagation(); selectRole('super_admin')">
                    Select Super Admin
                </button>
            </div>
            
            <!-- Project Admin Card -->
            <div class="role-card admin" onclick="selectRole('admin')">
                <div class="role-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M16,4C18.11,4 20,5.89 20,8C20,10.11 18.11,12 16,12C13.89,12 12,10.11 12,8C12,5.89 13.89,4 16,4M16,6A2,2 0 0,0 14,8A2,2 0 0,0 16,10A2,2 0 0,0 18,8A2,2 0 0,0 16,6M16,13C18.67,13 24,14.33 24,17V20H8V17C8,14.33 13.33,13 16,13M16,14.9C13.03,14.9 9.9,16.36 9.9,17V18.1H22.1V17C22.1,16.36 18.97,14.9 16,14.9M12.5,11.5C13.88,11.5 15,12.62 15,14C15,15.38 13.88,16.5 12.5,16.5C11.12,16.5 10,15.38 10,14C10,12.62 11.12,11.5 12.5,11.5M5.5,6C7.43,6 9,7.57 9,9.5C9,11.43 7.43,13 5.5,13C3.57,13 2,11.43 2,9.5C2,7.57 3.57,6 5.5,6M5.5,7.5C4.67,7.5 4,8.17 4,9C4,9.83 4.67,10.5 5.5,10.5C6.33,10.5 7,9.83 7,9C7,8.17 6.33,7.5 5.5,7.5M5.5,14C6.6,14 7.9,14.4 9,15.05C9.1,13.84 9.61,12.8 10.5,12.09C9.75,11.88 8.95,11.75 8.1,11.75C7.3,11.75 6.55,11.85 5.9,12.05C5.05,12.5 3.6,13.45 3.6,14.5V16.5H9.05C8.15,15.65 6.85,14 5.5,14Z"/>
                    </svg>
                </div>
                <h2>Project Admin</h2>
                <p class="role-description">Manage projects and teams</p>
                <ul class="role-features">
                    <li>Create & assign tasks</li>
                    <li>Manage team members</li>
                    <li>View performance metrics</li>
                    <li>Schedule meetings</li>
                </ul>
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
                <p class="role-description">Work on assigned tasks</p>
                <ul class="role-features">
                    <li>View assigned tasks</li>
                    <li>Update task status</li>
                    <li>Join team meetings</li>
                    <li>Track personal progress</li>
                </ul>
                <button class="role-select-btn" onclick="event.stopPropagation(); selectRole('employee')">
                    Select Employee
                </button>
            </div>
        </div>
        
        <div class="back-to-login">
            <a href="login.php">← Back to login</a>
        </div>
    </div>
    
    <script src="assets/js/animations.js"></script>
    <script>
        function selectRole(role) {
            // Store the selected role in sessionStorage
            sessionStorage.setItem('selectedRole', role);
            
            // Add click animation
            event.currentTarget.style.transform = 'scale(0.95)';
            setTimeout(() => {
                // Redirect to login page
                window.location.href = 'login.php?role=' + role;
            }, 200);
        }
        
        // Add entrance animations
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.role-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 150);
            });
        });
    </script>
</body>
</html>
