/**
 * Form Validator - Inline validation with error messages
 * Usage: new FormValidator('#form-id', rules, options)
 */
class FormValidator {
    constructor(formSelector, rules = {}, options = {}) {
        this.form = document.querySelector(formSelector);
        if (!this.form) return;
        
        this.rules = rules;
        this.options = {
            errorClass: 'input-error',
            errorMsgClass: 'validation-error',
            validateOnBlur: true,
            validateOnInput: false,
            ...options
        };
        
        this.init();
    }
    
    init() {
        // Add event listeners for real-time validation
        if (this.options.validateOnBlur) {
            this.form.querySelectorAll('input, select, textarea').forEach(field => {
                field.addEventListener('blur', () => this.validateField(field));
            });
        }
        
        if (this.options.validateOnInput) {
            this.form.querySelectorAll('input, select, textarea').forEach(field => {
                field.addEventListener('input', () => this.validateField(field));
            });
        }
        
        // Validate on submit
        this.form.addEventListener('submit', (e) => {
            if (!this.validateAll()) {
                e.preventDefault();
                // Focus first error field
                const firstError = this.form.querySelector('.' + this.options.errorClass);
                if (firstError) firstError.focus();
            }
        });
    }
    
    validateField(field) {
        const name = field.name;
        const value = field.value.trim();
        const fieldRules = this.rules[name] || [];
        
        // Check HTML5 required attribute
        if (field.hasAttribute('required') && !fieldRules.some(r => r.type === 'required')) {
            fieldRules.unshift({ type: 'required', message: 'This field is required' });
        }
        
        // Check HTML5 type="email"
        if (field.type === 'email' && !fieldRules.some(r => r.type === 'email')) {
            fieldRules.push({ type: 'email', message: 'Please enter a valid email' });
        }

        // Check data-match attribute (for password confirmation)
        if (field.dataset.match && !fieldRules.some(r => r.type === 'match')) {
            fieldRules.push({ type: 'match', value: field.dataset.match, message: 'Fields do not match' });
        }
        
        // Check HTML5 minlength
        if (field.minLength > 0 && !fieldRules.some(r => r.type === 'minLength')) {
            fieldRules.push({ type: 'minLength', value: field.minLength, message: `Minimum ${field.minLength} characters` });
        }
        
        for (const rule of fieldRules) {
            const error = this.checkRule(value, rule, field);
            if (error) {
                this.showError(field, error);
                return false;
            }
        }
        
        this.clearError(field);
        return true;
    }
    
    checkRule(value, rule, field) {
        switch (rule.type) {
            case 'required':
                if (!value || (field.tagName === 'SELECT' && !field.value)) {
                    return rule.message || 'This field is required';
                }
                break;
                
            case 'email':
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (value && !emailRegex.test(value)) {
                    return rule.message || 'Please enter a valid email address';
                }
                break;
                
            case 'minLength':
                if (value && value.length < rule.value) {
                    return rule.message || `Minimum ${rule.value} characters required`;
                }
                break;
                
            case 'maxLength':
                if (value && value.length > rule.value) {
                    return rule.message || `Maximum ${rule.value} characters allowed`;
                }
                break;
                
            case 'pattern':
                if (value && !rule.value.test(value)) {
                    return rule.message || 'Invalid format';
                }
                break;
                
            case 'match':
                const matchField = this.form.querySelector(`[name="${rule.value}"]`);
                if (matchField && value !== matchField.value) {
                    return rule.message || 'Fields do not match';
                }
                break;
                
            case 'custom':
                if (typeof rule.validator === 'function') {
                    const result = rule.validator(value, field);
                    if (result !== true) {
                        return result || rule.message || 'Invalid value';
                    }
                }
                break;
        }
        return null;
    }
    
    showError(field, message) {
        this.clearError(field);
        field.classList.add(this.options.errorClass);
        
        const errorSpan = document.createElement('span');
        errorSpan.className = this.options.errorMsgClass;
        errorSpan.textContent = message;
        
        // Insert after input (or after password-container if wrapped)
        const parent = field.closest('.password-container') || field;
        parent.parentNode.insertBefore(errorSpan, parent.nextSibling);
    }
    
    clearError(field) {
        field.classList.remove(this.options.errorClass);
        const parent = field.closest('.form-group') || field.closest('.input-field') || field.parentNode;
        const existingError = parent.querySelector('.' + this.options.errorMsgClass);
        if (existingError) existingError.remove();
    }
    
    validateAll() {
        let isValid = true;
        this.form.querySelectorAll('input, select, textarea').forEach(field => {
            // Skip hidden fields
            if (field.type === 'hidden' || field.offsetParent === null) return;
            if (!this.validateField(field)) {
                isValid = false;
            }
        });
        return isValid;
    }
    
    reset() {
        this.form.querySelectorAll('.' + this.options.errorClass).forEach(field => {
            this.clearError(field);
        });
    }
}

// Auto-initialize forms with data-validate attribute
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-validate]').forEach(form => {
        new FormValidator('#' + form.id);
    });
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = FormValidator;
}
