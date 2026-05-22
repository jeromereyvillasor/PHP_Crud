/**
 * CRUD System - Authentication JavaScript
 * Scripts for login and registration pages
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize password toggle
    initPasswordToggle();
    
    // Initialize form validation enhancements
    initAuthFormValidation();
    
    // Focus first input
    focusFirstInput();
});

/**
 * Initialize password visibility toggle
 */
function initPasswordToggle() {
    const toggleButtons = document.querySelectorAll('.input-group button[onclick^="togglePassword"]');
    
    toggleButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
        });
    });
}

/**
 * Initialize authentication form validation
 */
function initAuthFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        // Real-time validation
        const inputs = form.querySelectorAll('input[required]');
        
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateInput(this);
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('is-invalid')) {
                    validateInput(this);
                }
            });
        });
        
        // Form submission
        form.addEventListener('submit', function(event) {
            let isValid = true;
            
            inputs.forEach(input => {
                if (!validateInput(input)) {
                    isValid = false;
                }
            });
            
            if (!isValid) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        });
    });
    
    // Password confirmation validation
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirm_password');
    
    if (passwordInput && confirmInput) {
        confirmInput.addEventListener('input', function() {
            if (this.value !== passwordInput.value) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    }
}

/**
 * Validate a single input
 * @param {HTMLInputElement} input
 * @returns {boolean}
 */
function validateInput(input) {
    const value = input.value.trim();
    const minLength = input.getAttribute('minlength');
    const maxLength = input.getAttribute('maxlength');
    
    let isValid = true;
    
    // Check required
    if (input.hasAttribute('required') && !value) {
        isValid = false;
    }
    
    // Check minlength
    if (minLength && value.length < parseInt(minLength)) {
        isValid = false;
    }
    
    // Check maxlength
    if (maxLength && value.length > parseInt(maxLength)) {
        isValid = false;
    }
    
    // Check email format
    if (input.type === 'email' && value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            isValid = false;
        }
    }
    
    // Update UI
    if (isValid) {
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
    } else {
        input.classList.remove('is-valid');
        input.classList.add('is-invalid');
    }
    
    return isValid;
}

/**
 * Focus the first empty input
 */
function focusFirstInput() {
    const firstEmptyInput = document.querySelector('input:not([type="hidden"]):not([type="submit"]):not([type="button"])');
    if (firstEmptyInput) {
        firstEmptyInput.focus();
    }
}

/**
 * Toggle password visibility
 * @param {string} inputId
 * @param {string} iconId
 */
function togglePassword(inputId = 'password', btnId = 'toggleBtn') {
    const passwordInput = document.getElementById(inputId);
    const toggleBtn = document.getElementById(btnId);
    
    if (!passwordInput || !toggleBtn) return;
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleBtn.textContent = 'Hide';
        toggleBtn.title = 'Hide Password';
    } else {
        passwordInput.type = 'password';
        toggleBtn.textContent = 'Show';
        toggleBtn.title = 'Show Password';
    }
}

/**
 * Check password strength
 * @param {string} password
 * @returns {object}
 */
function checkPasswordStrength(password) {
    let strength = 0;
    const checks = {
        length: password.length >= 8,
        lowercase: /[a-z]/.test(password),
        uppercase: /[A-Z]/.test(password),
        numbers: /\d/.test(password),
        special: /[!@#$%^&*(),.?":{}|<>]/.test(password)
    };
    
    strength = Object.values(checks).filter(Boolean).length;
    
    let label = 'Weak';
    let color = 'danger';
    
    if (strength >= 4) {
        label = 'Strong';
        color = 'success';
    } else if (strength >= 3) {
        label = 'Medium';
        color = 'warning';
    }
    
    return {
        strength,
        label,
        color,
        checks
    };
}

// Prevent form resubmission on page refresh
if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}
