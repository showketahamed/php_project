/**
 * FlowDesk - Button Animations & Interactive Effects
 * Adds click animations, ripple effects, and smooth transitions
 */

// Add ripple effect to all buttons
document.addEventListener('DOMContentLoaded', function() {
    // Add ripple class to all buttons
    const buttons = document.querySelectorAll('.btn, button, .role-select-btn, .role-card');
    
    buttons.forEach(button => {
        // Skip if already has ripple
        if (button.classList.contains('ripple')) return;
        
        button.classList.add('ripple');
        
        // Add click animation
        button.addEventListener('click', function(e) {
            // Create ripple effect
            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('ripple-effect');
            
            this.appendChild(ripple);
            
            // Remove ripple after animation
            setTimeout(() => {
                ripple.remove();
            }, 600);
            
            // Add scale animation
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = '';
            }, 150);
        });
        
        // Add hover glow effect
        button.addEventListener('mouseenter', function() {
            this.style.transition = 'all 0.3s ease';
        });
    });
    
    // Add stagger animation to cards
    const cards = document.querySelectorAll('.card, .stat-card, .role-card, .user-card, .task-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Add floating animation to stat cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
        card.classList.add('float-animation');
    });
});

// Add CSS for ripple effect
const style = document.createElement('style');
style.textContent = `
    .ripple {
        position: relative;
        overflow: hidden;
    }
    
    .ripple-effect {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.6);
        transform: scale(0);
        animation: ripple-animation 0.6s ease-out;
        pointer-events: none;
    }
    
    @keyframes ripple-animation {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
    
    .float-animation {
        animation: float-card 3s ease-in-out infinite;
    }
    
    @keyframes float-card {
        0%, 100% {
            transform: translateY(0px);
        }
        50% {
            transform: translateY(-10px);
        }
    }
    
    /* Smooth page transitions */
    body {
        animation: fadeIn 0.5s ease-in;
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
        }
    }
    
    /* Enhanced hover effects */
    .card:hover,
    .stat-card:hover,
    .role-card:hover {
        animation: pulse-glow 2s infinite;
    }
    
    @keyframes pulse-glow {
        0%, 100% {
            box-shadow: 0 10px 25px -5px rgba(99, 102, 241, 0.2);
        }
        50% {
            box-shadow: 0 10px 40px -5px rgba(99, 102, 241, 0.4);
        }
    }
`;
document.head.appendChild(style);




