/**
 * ==============================================
 * CYBER FRAUD AWARENESS SYSTEM - MAIN JAVASCRIPT
 * ==============================================
 */

// Wait for DOM to load
document.addEventListener('DOMContentLoaded', function() {
    
    // ==============================================
    // AUTO-HIDE ALERTS
    // ==============================================
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                if (alert.parentNode) alert.remove();
            }, 300);
        }, 5000);
    });
    
    // ==============================================
    // SCROLL TO TOP BUTTON
    // ==============================================
    const scrollBtn = document.querySelector('.scroll-top');
    if (scrollBtn) {
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                scrollBtn.classList.add('show');
            } else {
                scrollBtn.classList.remove('show');
            }
        });
        
        scrollBtn.addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
    
    // ==============================================
    // MOBILE SIDEBAR TOGGLE
    // ==============================================
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('open');
        });
        
        // Close sidebar when clicking outside
        document.addEventListener('click', function(event) {
            if (!sidebar.contains(event.target) && !sidebarToggle.contains(event.target)) {
                sidebar.classList.remove('open');
            }
        });
    }
    
    // ==============================================
    // FORM VALIDATION
    // ==============================================
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
    
    // ==============================================
    // PASSWORD STRENGTH METER
    // ==============================================
    const passwordInput = document.getElementById('password');
    const strengthDiv = document.getElementById('passwordStrength');
    
    if (passwordInput && strengthDiv) {
        passwordInput.addEventListener('input', function() {
            const val = this.value;
            let strength = 0;
            let message = '';
            let className = '';
            
            if (val.length === 0) {
                strengthDiv.innerHTML = '';
                return;
            }
            
            // Check criteria
            if (val.length >= 6) strength++;
            if (val.match(/[a-z]/)) strength++;
            if (val.match(/[A-Z]/)) strength++;
            if (val.match(/[0-9]/)) strength++;
            if (val.match(/[^a-zA-Z0-9]/)) strength++;
            
            if (strength <= 2) {
                message = '❌ Weak password';
                className = 'strength-weak';
            } else if (strength <= 4) {
                message = '⚠️ Medium password';
                className = 'strength-medium';
            } else {
                message = '✅ Strong password!';
                className = 'strength-strong';
            }
            
            strengthDiv.innerHTML = message;
            strengthDiv.className = 'password-strength ' + className;
        });
    }
    
    // ==============================================
    // CONFIRM DELETE DIALOG
    // ==============================================
    const deleteButtons = document.querySelectorAll('.delete-confirm');
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });
    
    // ==============================================
    // MODAL HANDLERS
    // ==============================================
    const modals = document.querySelectorAll('.modal');
    const modalTriggers = document.querySelectorAll('[data-modal]');
    const modalCloses = document.querySelectorAll('.modal-close, .modal-cancel');
    
    modalTriggers.forEach(trigger => {
        trigger.addEventListener('click', function() {
            const modalId = this.dataset.modal;
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('show');
                document.body.style.overflow = 'hidden';
            }
        });
    });
    
    modalCloses.forEach(close => {
        close.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.classList.remove('show');
            document.body.style.overflow = '';
        }
    });
    
    // ==============================================
    // TOOLTIPS
    // ==============================================
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(element => {
        const tooltipText = element.dataset.tooltip;
        const tooltipSpan = document.createElement('span');
        tooltipSpan.className = 'tooltip-text';
        tooltipSpan.textContent = tooltipText;
        element.classList.add('tooltip');
        element.appendChild(tooltipSpan);
    });
    
    // ==============================================
    // AJAX SCAM CHECKER (LIVE CHECK)
    // ==============================================
    const scamCheckerInput = document.querySelector('.scam-checker-input');
    const scamCheckerResult = document.querySelector('.scam-checker-result');
    
    if (scamCheckerInput && scamCheckerResult) {
        let typingTimer;
        const doneTypingInterval = 1000;
        
        scamCheckerInput.addEventListener('keyup', function() {
            clearTimeout(typingTimer);
            if (this.value.length > 5) {
                typingTimer = setTimeout(() => {
                    checkScamLive(this.value);
                }, doneTypingInterval);
            }
        });
        
        function checkScamLive(value) {
            fetch('ajax-check-scam.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'value=' + encodeURIComponent(value)
            })
            .then(response => response.json())
            .then(data => {
                if (data.is_scam) {
                    scamCheckerResult.innerHTML = '<div class="alert alert-danger">⚠️ ' + data.reason + '</div>';
                } else {
                    scamCheckerResult.innerHTML = '<div class="alert alert-success">✅ ' + data.reason + '</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
    }
    
    // ==============================================
    // DATA TABLE SEARCH
    // ==============================================
    const searchInput = document.getElementById('tableSearch');
    const dataTable = document.querySelector('.data-table');
    
    if (searchInput && dataTable) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = dataTable.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
    
    // ==============================================
    // FILE UPLOAD PREVIEW
    // ==============================================
    const fileInput = document.getElementById('fileInput');
    const previewContainer = document.getElementById('filePreview');
    
    if (fileInput && previewContainer) {
        fileInput.addEventListener('change', function() {
            previewContainer.innerHTML = '';
            const files = this.files;
            
            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const preview = document.createElement('div');
                    preview.className = 'file-preview-item';
                    
                    if (file.type.startsWith('image/')) {
                        preview.innerHTML = `<img src="${e.target.result}" style="width: 100px; height: 100px; object-fit: cover;">`;
                    } else {
                        preview.innerHTML = `<div class="file-icon">📄 ${file.name}</div>`;
                    }
                    
                    previewContainer.appendChild(preview);
                };
                
                reader.readAsDataURL(file);
            }
        });
    }
    
    // ==============================================
    // QUIZ PROGRESS TRACKER
    // ==============================================
    const quizRadios = document.querySelectorAll('.quiz-option input[type="radio"]');
    const progressFill = document.getElementById('quizProgressFill');
    const questionCount = document.querySelectorAll('.question-card').length;
    
    if (quizRadios.length > 0 && progressFill) {
        function updateQuizProgress() {
            let answered = 0;
            const questions = document.querySelectorAll('.question-card');
            
            questions.forEach((question, index) => {
                const selected = question.querySelector('input[type="radio"]:checked');
                if (selected) answered++;
            });
            
            const percent = (answered / questionCount) * 100;
            progressFill.style.width = percent + '%';
        }
        
        quizRadios.forEach(radio => {
            radio.addEventListener('change', updateQuizProgress);
        });
        
        updateQuizProgress();
    }
    
    // ==============================================
    // COPY TO CLIPBOARD
    // ==============================================
    const copyButtons = document.querySelectorAll('.copy-btn');
    copyButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const textToCopy = this.dataset.copy;
            if (textToCopy) {
                navigator.clipboard.writeText(textToCopy).then(() => {
                    const originalText = this.innerHTML;
                    this.innerHTML = '✓ Copied!';
                    setTimeout(() => {
                        this.innerHTML = originalText;
                    }, 2000);
                });
            }
        });
    });
    
    // ==============================================
    // DARK MODE TOGGLE
    // ==============================================
    const darkModeToggle = document.getElementById('darkModeToggle');
    if (darkModeToggle) {
        const isDarkMode = localStorage.getItem('darkMode') === 'true';
        if (isDarkMode) {
            document.body.classList.add('dark-mode');
            darkModeToggle.checked = true;
        }
        
        darkModeToggle.addEventListener('change', function() {
            if (this.checked) {
                document.body.classList.add('dark-mode');
                localStorage.setItem('darkMode', 'true');
            } else {
                document.body.classList.remove('dark-mode');
                localStorage.setItem('darkMode', 'false');
            }
        });
    }
    
    // ==============================================
    // NOTIFICATION POLLING
    // ==============================================
    function checkNotifications() {
        if (typeof userId !== 'undefined' && userId) {
            fetch('ajax-notifications.php')
                .then(response => response.json())
                .then(data => {
                    const badge = document.getElementById('notificationBadge');
                    if (badge && data.count > 0) {
                        badge.style.display = 'inline-flex';
                        badge.textContent = data.count;
                    } else if (badge) {
                        badge.style.display = 'none';
                    }
                    
                    if (data.notifications && data.notifications.length > 0) {
                        showNotificationToast(data.notifications[0]);
                    }
                })
                .catch(error => console.error('Error:', error));
        }
    }
    
    function showNotificationToast(notification) {
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.innerHTML = `
            <div class="toast-header">
                <strong>${notification.title}</strong>
                <button class="toast-close">&times;</button>
            </div>
            <div class="toast-body">${notification.message}</div>
        `;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.classList.add('show');
        }, 100);
        
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 5000);
        
        toast.querySelector('.toast-close').addEventListener('click', () => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        });
    }
    
    // Poll for notifications every 30 seconds if user is logged in
    if (typeof userId !== 'undefined' && userId) {
        setInterval(checkNotifications, 30000);
    }
    
    // ==============================================
    // FORM AUTO-SAVE
    // ==============================================
    const autoSaveForms = document.querySelectorAll('[data-autosave]');
    autoSaveForms.forEach(form => {
        const inputs = form.querySelectorAll('input, textarea, select');
        const formId = form.id || 'form';
        
        inputs.forEach(input => {
            const savedValue = localStorage.getItem(`${formId}_${input.name}`);
            if (savedValue && input.type !== 'password') {
                input.value = savedValue;
            }
            
            input.addEventListener('input', function() {
                localStorage.setItem(`${formId}_${this.name}`, this.value);
            });
        });
        
        form.addEventListener('submit', function() {
            inputs.forEach(input => {
                localStorage.removeItem(`${formId}_${input.name}`);
            });
        });
    });
    
    // ==============================================
    // LAZY LOAD IMAGES
    // ==============================================
    const lazyImages = document.querySelectorAll('img[data-src]');
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.add('loaded');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        lazyImages.forEach(img => imageObserver.observe(img));
    } else {
        // Fallback for older browsers
        lazyImages.forEach(img => {
            img.src = img.dataset.src;
        });
    }
});

// ==============================================
// HELPER FUNCTIONS
// ==============================================

/**
 * Show toast notification
 */
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    toast.innerHTML = `
        <div class="toast-icon">${type === 'success' ? '✓' : type === 'error' ? '✗' : 'ℹ'}</div>
        <div class="toast-message">${message}</div>
    `;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

/**
 * Format currency
 */
function formatCurrency(amount, currency = 'USD') {
    const symbols = { USD: '$', EUR: '€', GBP: '£', INR: '₹' };
    const symbol = symbols[currency] || '$';
    return symbol + parseFloat(amount).toLocaleString('en-US', { minimumFractionDigits: 2 });
}

/**
 * Format date
 */
function formatDate(dateString, format = 'MMM DD, YYYY') {
    const date = new Date(dateString);
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return date.toLocaleDateString('en-US', options);
}

/**
 * Time ago function
 */
function timeAgo(timestamp) {
    const seconds = Math.floor((new Date() - new Date(timestamp)) / 1000);
    
    let interval = seconds / 31536000;
    if (interval > 1) return Math.floor(interval) + ' years ago';
    
    interval = seconds / 2592000;
    if (interval > 1) return Math.floor(interval) + ' months ago';
    
    interval = seconds / 86400;
    if (interval > 1) return Math.floor(interval) + ' days ago';
    
    interval = seconds / 3600;
    if (interval > 1) return Math.floor(interval) + ' hours ago';
    
    interval = seconds / 60;
    if (interval > 1) return Math.floor(interval) + ' minutes ago';
    
    return Math.floor(seconds) + ' seconds ago';
}

/**
 * Validate email
 */
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

/**
 * Validate phone number
 */
function validatePhone(phone) {
    const re = /^[\+]?[0-9]{10,15}$/;
    return re.test(phone);
}

/**
 * Validate URL
 */
function validateUrl(url) {
    try {
        new URL(url);
        return true;
    } catch {
        return false;
    }
}

/**
 * Generate random string
 */
function generateRandomString(length = 10) {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let result = '';
    for (let i = 0; i < length; i++) {
        result += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return result;
}

/**
 * Debounce function
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Throttle function
 */
function throttle(func, limit) {
    let inThrottle;
    return function(...args) {
        if (!inThrottle) {
            func.apply(this, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// ==============================================
// EXPORT FOR MODULE USE (if needed)
// ==============================================
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        showToast,
        formatCurrency,
        formatDate,
        timeAgo,
        validateEmail,
        validatePhone,
        validateUrl,
        generateRandomString,
        debounce,
        throttle
    };
}