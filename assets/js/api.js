/**
 * FlowDesk - API Utility Functions
 * Task Delegation and Tracking System
 */

const API_BASE = 'api';

/**
 * Make API request
 */
async function apiRequest(endpoint, options = {}) {
    const url = `${API_BASE}/${endpoint}`;
    const defaultOptions = {
        headers: {
            'Content-Type': 'application/json',
        },
    };

    const config = {
        ...defaultOptions,
        ...options,
        headers: {
            ...defaultOptions.headers,
            ...(options.headers || {}),
        },
    };

    // Add body for POST/PUT requests
    if (config.body && typeof config.body === 'object') {
        config.body = JSON.stringify(config.body);
    }

    try {
        const response = await fetch(url, config);
        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'Request failed');
        }

        return data;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

/**
 * Authentication APIs
 */
const AuthAPI = {
    login: (username, password) => {
        return apiRequest('auth/login.php', {
            method: 'POST',
            body: { username, password },
        });
    },

    register: (userData) => {
        return apiRequest('auth/register.php', {
            method: 'POST',
            body: userData,
        });
    },

    logout: () => {
        return apiRequest('auth/logout.php', {
            method: 'POST',
        });
    },

    getCurrentUser: () => {
        return apiRequest('auth/me.php');
    },
};

/**
 * Project APIs
 */
const ProjectAPI = {
    create: (projectData) => {
        return apiRequest('projects/create.php', {
            method: 'POST',
            body: projectData,
        });
    },

    list: () => {
        return apiRequest('projects/list.php');
    },

    addMember: (projectId, memberId) => {
        return apiRequest('projects/members.php', {
            method: 'POST',
            body: { project_id: projectId, member_id: memberId },
        });
    },

    removeMember: (projectId, memberId) => {
        return apiRequest('projects/members.php', {
            method: 'DELETE',
            body: { project_id: projectId, member_id: memberId },
        });
    },
};

/**
 * Task APIs
 */
const TaskAPI = {
    create: (taskData) => {
        return apiRequest('tasks/create.php', {
            method: 'POST',
            body: taskData,
        });
    },

    list: (params = {}) => {
        const queryString = new URLSearchParams(params).toString();
        return apiRequest(`tasks/list.php?${queryString}`);
    },

    get: (taskId) => {
        return apiRequest(`tasks/get.php?task_id=${taskId}`);
    },

    updateStatus: (taskId, status) => {
        return apiRequest('tasks/update_status.php', {
            method: 'POST',
            body: { task_id: taskId, status },
        });
    },

    addComment: (taskId, comment) => {
        return apiRequest('tasks/comment.php', {
            method: 'POST',
            body: { task_id: taskId, comment },
        });
    },
};

/**
 * Dashboard APIs
 */
const DashboardAPI = {
    getStats: () => {
        return apiRequest('dashboard/stats.php');
    },
};

/**
 * Performance APIs
 */
const PerformanceAPI = {
    getHistory: (userId = null) => {
        const params = userId ? `?user_id=${userId}` : '';
        return apiRequest(`performance/history.php${params}`);
    },
};

/**
 * Admin APIs
 */
const AdminAPI = {
    getUsers: (params = {}) => {
        if (typeof params === 'string' || typeof params === 'object' && params.role) {
            const role = typeof params === 'string' ? params : params.role;
            return apiRequest(`admin/users.php?role=${role}`);
        }
        const queryString = new URLSearchParams(params).toString();
        return apiRequest(`admin/users.php${queryString ? '?' + queryString : ''}`);
    },

    changeRole: (userId, role, reason = '') => {
        return apiRequest('admin/change_role.php', {
            method: 'POST',
            body: { user_id: userId, role, reason },
        });
    },

    manualReward: (userId, points, reason, taskId = null, type = 'reward') => {
        return apiRequest('admin/manual_reward.php', {
            method: 'POST',
            body: { user_id: userId, task_id: taskId, points, reason, type },
        });
    },

    getLogs: (params = {}) => {
        const queryString = new URLSearchParams(params).toString();
        return apiRequest(`admin/logs.php?${queryString}`);
    },
};

/**
 * Utility Functions
 */
function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    
    const container = document.querySelector('.container') || document.body;
    container.insertBefore(alertDiv, container.firstChild);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

function formatDateTime(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function redirect(url) {
    window.location.href = url;
}

function checkAuth() {
    // Check if user is logged in by trying to get current user
    AuthAPI.getCurrentUser()
        .then(() => {
            // User is logged in
        })
        .catch(() => {
            // User is not logged in, redirect to login
            if (!window.location.pathname.includes('login.php') && 
                !window.location.pathname.includes('register.php')) {
                redirect('login.php');
            }
        });
}

// Check authentication on page load
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', checkAuth);
} else {
    checkAuth();
}

