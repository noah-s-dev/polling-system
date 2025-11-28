/**
 * Main JavaScript file for PHP Polling System
 * Contains common functionality for both public and admin areas
 */

// Global variables
let isLoading = false;

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

/**
 * Initialize the application
 */
function initializeApp() {
    // Initialize tooltips
    initializeTooltips();
    
    // Initialize form validation
    initializeFormValidation();
    
    // Initialize dynamic option management
    initializeOptionManagement();
    
    // Initialize AJAX forms
    initializeAjaxForms();
    
    // Initialize auto-dismiss alerts
    initializeAlerts();
    
    // Initialize confirmation dialogs
    initializeConfirmations();
    
    // Add fade-in animation to main content
    const mainContent = document.querySelector('main, .container, .container-fluid');
    if (mainContent) {
        mainContent.classList.add('fade-in');
    }
}

/**
 * Initialize Bootstrap tooltips
 */
function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * Initialize form validation
 */
function initializeFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
}

/**
 * Initialize dynamic option management for poll creation/editing
 */
function initializeOptionManagement() {
    const addOptionBtn = document.getElementById('add-option');
    const optionsContainer = document.getElementById('options-container');
    
    if (addOptionBtn && optionsContainer) {
        addOptionBtn.addEventListener('click', function() {
            addPollOption();
        });
        
        // Initialize remove buttons for existing options
        updateRemoveButtons();
    }
}

/**
 * Add a new poll option input
 */
function addPollOption() {
    const optionsContainer = document.getElementById('options-container');
    const optionCount = optionsContainer.children.length + 1;
    
    if (optionCount > 10) {
        showAlert('Maximum 10 options allowed', 'warning');
        return;
    }
    
    const optionHtml = `
        <div class="option-input-group fade-in">
            <div class="option-input">
                <div class="option-number">${optionCount}</div>
                <input type="text" class="form-control" name="options[]" placeholder="Enter option ${optionCount}" required>
                <button type="button" class="btn btn-remove-option" onclick="removePollOption(this)">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </div>
    `;
    
    optionsContainer.insertAdjacentHTML('beforeend', optionHtml);
    updateRemoveButtons();
    
    // Focus on the new input
    const newInput = optionsContainer.lastElementChild.querySelector('input');
    newInput.focus();
}

/**
 * Remove a poll option input
 */
function removePollOption(button) {
    const optionGroup = button.closest('.option-input-group');
    const optionsContainer = document.getElementById('options-container');
    
    if (optionsContainer.children.length <= 2) {
        showAlert('At least 2 options are required', 'warning');
        return;
    }
    
    optionGroup.remove();
    updateOptionNumbers();
    updateRemoveButtons();
}

/**
 * Update option numbers after adding/removing options
 */
function updateOptionNumbers() {
    const optionGroups = document.querySelectorAll('.option-input-group');
    optionGroups.forEach((group, index) => {
        const numberElement = group.querySelector('.option-number');
        const inputElement = group.querySelector('input');
        
        numberElement.textContent = index + 1;
        inputElement.placeholder = `Enter option ${index + 1}`;
    });
}

/**
 * Update remove button visibility
 */
function updateRemoveButtons() {
    const removeButtons = document.querySelectorAll('.btn-remove-option');
    const optionCount = removeButtons.length;
    
    removeButtons.forEach(button => {
        button.style.display = optionCount <= 2 ? 'none' : 'block';
    });
}

/**
 * Initialize AJAX forms
 */
function initializeAjaxForms() {
    const ajaxForms = document.querySelectorAll('.ajax-form');
    
    ajaxForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            submitAjaxForm(form);
        });
    });
}

/**
 * Submit form via AJAX
 */
function submitAjaxForm(form) {
    if (isLoading) return;
    
    const formData = new FormData(form);
    const submitButton = form.querySelector('button[type="submit"]');
    const originalText = submitButton.innerHTML;
    
    // Show loading state
    setLoading(true);
    submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
    submitButton.disabled = true;
    
    fetch(form.action, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert(data.message, 'success');
            
            // Redirect if specified
            if (data.redirect) {
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1500);
            }
            
            // Reset form if specified
            if (data.reset_form) {
                form.reset();
                form.classList.remove('was-validated');
            }
        } else {
            showAlert(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('An error occurred. Please try again.', 'error');
    })
    .finally(() => {
        // Reset button state
        setLoading(false);
        submitButton.innerHTML = originalText;
        submitButton.disabled = false;
    });
}

/**
 * Initialize auto-dismiss alerts
 */
function initializeAlerts() {
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    
    alerts.forEach(alert => {
        setTimeout(() => {
            if (alert.parentNode) {
                alert.classList.add('fade');
                setTimeout(() => {
                    alert.remove();
                }, 150);
            }
        }, 5000);
    });
}

/**
 * Initialize confirmation dialogs
 */
function initializeConfirmations() {
    const confirmButtons = document.querySelectorAll('[data-confirm]');
    
    confirmButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm');
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
    });
}

/**
 * Show alert message
 */
function showAlert(message, type = 'info') {
    const alertContainer = document.getElementById('alert-container') || document.body;
    const alertClass = type === 'error' ? 'alert-danger' : `alert-${type}`;
    
    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    alertContainer.insertAdjacentHTML('afterbegin', alertHtml);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        const alert = alertContainer.querySelector('.alert');
        if (alert) {
            alert.classList.remove('show');
            setTimeout(() => {
                alert.remove();
            }, 150);
        }
    }, 5000);
}

/**
 * Set loading state
 */
function setLoading(loading) {
    isLoading = loading;
    
    if (loading) {
        document.body.style.cursor = 'wait';
    } else {
        document.body.style.cursor = 'default';
    }
}

/**
 * Format number with commas
 */
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

/**
 * Copy text to clipboard
 */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showAlert('Copied to clipboard!', 'success');
    }).catch(() => {
        showAlert('Failed to copy to clipboard', 'error');
    });
}

/**
 * Debounce function for search inputs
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
 * Initialize search functionality
 */
function initializeSearch() {
    const searchInput = document.getElementById('search-input');
    
    if (searchInput) {
        const debouncedSearch = debounce(performSearch, 300);
        searchInput.addEventListener('input', debouncedSearch);
    }
}

/**
 * Perform search
 */
function performSearch() {
    const searchInput = document.getElementById('search-input');
    const searchTerm = searchInput.value.trim();
    
    if (searchTerm.length < 2) {
        return;
    }
    
    // Implement search logic here
    console.log('Searching for:', searchTerm);
}

/**
 * Initialize charts (if Chart.js is loaded)
 */
function initializeCharts() {
    if (typeof Chart !== 'undefined') {
        // Initialize any charts here
        const chartElements = document.querySelectorAll('.chart-canvas');
        chartElements.forEach(element => {
            // Chart initialization logic
        });
    }
}

/**
 * Utility function to get CSRF token
 */
function getCSRFToken() {
    const tokenElement = document.querySelector('meta[name="csrf-token"]');
    return tokenElement ? tokenElement.getAttribute('content') : '';
}

/**
 * Utility function to format date
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

/**
 * Smooth scroll to element
 */
function scrollToElement(elementId) {
    const element = document.getElementById(elementId);
    if (element) {
        element.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }
}

// Export functions for global use
window.addPollOption = addPollOption;
window.removePollOption = removePollOption;
window.showAlert = showAlert;
window.copyToClipboard = copyToClipboard;
window.formatNumber = formatNumber;
window.scrollToElement = scrollToElement;

