// Event Management System - Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function(popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Animate statistics counters
    animateCounters();
    
    // Auto-hide alerts
    autoHideAlerts();
    
    // Initialize search functionality
    initializeSearch();
    
    // Initialize form validation
    initializeFormValidation();
    
    // Initialize date/time pickers
    initializeDateTimePickers();
});

/**
 * Animate counter numbers
 */
function animateCounters() {
    const counters = document.querySelectorAll('[id^="total-"]');
    
    counters.forEach(counter => {
        const target = parseInt(counter.getAttribute('data-target')) || getRandomCount();
        let current = 0;
        const increment = target / 100;
        
        const updateCounter = () => {
            if (current < target) {
                current += increment;
                counter.textContent = Math.ceil(current);
                setTimeout(updateCounter, 20);
            } else {
                counter.textContent = target;
            }
        };
        
        // Start animation when element is visible
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    updateCounter();
                    observer.unobserve(entry.target);
                }
            });
        });
        
        observer.observe(counter);
    });
}

/**
 * Get random count for demo purposes
 */
function getRandomCount() {
    const counters = {
        'total-events': Math.floor(Math.random() * 100) + 50,
        'total-users': Math.floor(Math.random() * 500) + 200,
        'total-registrations': Math.floor(Math.random() * 1000) + 500
    };
    
    const id = event.target.id || 'total-events';
    return counters[id] || 100;
}

/**
 * Auto-hide alerts after 5 seconds
 */
function autoHideAlerts() {
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
}

/**
 * Initialize search functionality
 */
function initializeSearch() {
    const searchInput = document.getElementById('searchInput');
    const searchForm = document.getElementById('searchForm');
    
    if (searchInput && searchForm) {
        // Add debouncing to search
        let searchTimeout;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                performSearch(this.value);
            }, 500);
        });
        
        // Handle form submission
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            performSearch(searchInput.value);
        });
    }
}

/**
 * Perform search operation
 */
function performSearch(query) {
    if (query.trim().length < 2) return;
    
    // Show loading state
    showLoading();
    
    // Simulate API call (replace with actual AJAX call)
    setTimeout(() => {
        hideLoading();
        // Filter visible events based on query
        filterEvents(query);
    }, 500);
}

/**
 * Filter events based on search query
 */
function filterEvents(query) {
    const eventCards = document.querySelectorAll('.event-card');
    const noResults = document.getElementById('noResults');
    let visibleCount = 0;
    
    eventCards.forEach(card => {
        const title = card.querySelector('.card-title')?.textContent.toLowerCase() || '';
        const description = card.querySelector('.card-text')?.textContent.toLowerCase() || '';
        const location = card.querySelector('[data-location]')?.textContent.toLowerCase() || '';
        
        const isVisible = title.includes(query.toLowerCase()) || 
                         description.includes(query.toLowerCase()) || 
                         location.includes(query.toLowerCase());
        
        if (isVisible) {
            card.style.display = 'block';
            card.classList.add('fade-in');
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });
    
    // Show/hide no results message
    if (noResults) {
        noResults.style.display = visibleCount === 0 ? 'block' : 'none';
    }
}

/**
 * Initialize form validation
 */
function initializeFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            form.classList.add('was-validated');
        });
        
        // Real-time validation
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('is-invalid')) {
                    validateField(this);
                }
            });
        });
    });
}

/**
 * Validate individual form field
 */
function validateField(field) {
    const isValid = field.checkValidity();
    
    field.classList.remove('is-valid', 'is-invalid');
    field.classList.add(isValid ? 'is-valid' : 'is-invalid');
    
    // Custom validation messages
    const feedback = field.parentNode.querySelector('.invalid-feedback');
    if (feedback && !isValid) {
        feedback.textContent = getValidationMessage(field);
    }
}

/**
 * Get custom validation message
 */
function getValidationMessage(field) {
    if (field.validity.valueMissing) {
        return `${field.getAttribute('data-label') || 'This field'} is required.`;
    }
    if (field.validity.typeMismatch) {
        return `Please enter a valid ${field.type}.`;
    }
    if (field.validity.tooShort) {
        return `Must be at least ${field.minLength} characters long.`;
    }
    if (field.validity.tooLong) {
        return `Must be no more than ${field.maxLength} characters long.`;
    }
    if (field.validity.rangeUnderflow) {
        return `Must be ${field.min} or greater.`;
    }
    if (field.validity.rangeOverflow) {
        return `Must be ${field.max} or less.`;
    }
    
    return 'Please enter a valid value.';
}

/**
 * Initialize date and time pickers
 */
function initializeDateTimePickers() {
    const dateInputs = document.querySelectorAll('input[type="date"]');
    const timeInputs = document.querySelectorAll('input[type="time"]');
    
    // Set minimum date to today
    dateInputs.forEach(input => {
        if (!input.hasAttribute('min')) {
            input.min = new Date().toISOString().split('T')[0];
        }
    });
    
    // Validate date/time combinations
    const eventForm = document.getElementById('eventForm');
    if (eventForm) {
        const dateInput = eventForm.querySelector('input[name="event_date"]');
        const timeInput = eventForm.querySelector('input[name="event_time"]');
        
        if (dateInput && timeInput) {
            function validateDateTime() {
                const selectedDate = new Date(dateInput.value + 'T' + timeInput.value);
                const now = new Date();
                
                if (selectedDate <= now) {
                    timeInput.setCustomValidity('Event time must be in the future');
                } else {
                    timeInput.setCustomValidity('');
                }
            }
            
            dateInput.addEventListener('change', validateDateTime);
            timeInput.addEventListener('change', validateDateTime);
        }
    }
}

/**
 * Show loading state
 */
function showLoading() {
    const loadingElements = document.querySelectorAll('.loading-target');
    loadingElements.forEach(element => {
        element.innerHTML = '<div class="text-center"><div class="loading-spinner"></div> Loading...</div>';
    });
}

/**
 * Hide loading state
 */
function hideLoading() {
    const loadingElements = document.querySelectorAll('.loading-target');
    loadingElements.forEach(element => {
        element.innerHTML = '';
    });
}

/**
 * Confirm deletion
 */
function confirmDelete(message = 'Are you sure you want to delete this item?') {
    return confirm(message);
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toastContainer') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    // Remove toast element after it's hidden
    toast.addEventListener('hidden.bs.toast', () => {
        toast.remove();
    });
}

/**
 * Create toast container if it doesn't exist
 */
function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    document.body.appendChild(container);
    return container;
}

/**
 * Format date for display
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

/**
 * Format time for display
 */
function formatTime(timeString) {
    const time = new Date('2000-01-01T' + timeString);
    return time.toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
    });
}

/**
 * Copy text to clipboard
 */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Copied to clipboard!', 'success');
    }).catch(() => {
        showToast('Failed to copy to clipboard', 'danger');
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

/**
 * Toggle element visibility
 */
function toggleElement(elementId) {
    const element = document.getElementById(elementId);
    if (element) {
        element.style.display = element.style.display === 'none' ? 'block' : 'none';
    }
}

/**
 * AJAX helper function
 */
function makeAjaxRequest(url, options = {}) {
    const defaultOptions = {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };
    
    return fetch(url, { ...defaultOptions, ...options })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .catch(error => {
            console.error('AJAX request failed:', error);
            showToast('Request failed. Please try again.', 'danger');
            throw error;
        });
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
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// Global event listeners
document.addEventListener('click', function(e) {
    // Handle delete confirmations
    if (e.target.classList.contains('btn-delete')) {
        if (!confirmDelete()) {
            e.preventDefault();
        }
    }
    
    // Handle copy buttons
    if (e.target.classList.contains('btn-copy')) {
        e.preventDefault();
        const text = e.target.getAttribute('data-copy');
        if (text) {
            copyToClipboard(text);
        }
    }
});

// Export functions for global use
window.EMS = {
    showToast,
    confirmDelete,
    copyToClipboard,
    scrollToElement,
    toggleElement,
    makeAjaxRequest,
    formatDate,
    formatTime,
    debounce,
    throttle
};
