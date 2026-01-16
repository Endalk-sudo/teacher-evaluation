document.addEventListener('DOMContentLoaded', function() {
    
    // Basic form validation for login
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', function (event) {
            const usernameInput = document.getElementById('username');
            const passwordInput = document.getElementById('password');
            const username = usernameInput.value.trim();
            const password = passwordInput.value.trim();
            const errors = document.querySelectorAll('.error');

            // Clear previous errors
            errors.forEach((errorDiv) => {
                errorDiv.textContent = '';
                errorDiv.style.display = 'none';
            });

            // Validate Username
            if (username === '') {
                event.preventDefault();
                showInlineError(usernameInput, 'Please enter your username.');
                return;
            }

            // Validate Password
            if (password === '') {
                event.preventDefault();
                showInlineError(passwordInput, 'Please enter your password.');
                return;
            }

            // Validate Length
            if (password.length < 3) {
                event.preventDefault();
                showInlineError(passwordInput, 'Please enter at least 3 characters.');
                return;
            }

            // If valid, allow submission to proceed to PHP
        });
    }

    // Helper to show error under specific input
    function showInlineError(inputElement, message) {
        // Assumes the error div is the next sibling of the parent .input-field
        const parent = inputElement.closest('.input-field');
        const errorDiv = parent.querySelector('.error');
        if (errorDiv) {
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
            // Shake animation for feedback
            parent.style.animation = "shake 0.3s ease";
            setTimeout(() => parent.style.animation = "", 300);
        }
    }

    // Quick login function for demo
    window.quickLogin = function(username, password) {
        const userField = document.getElementById('username');
        const passField = document.getElementById('password');
        
        if (userField && passField) {
            userField.value = username;
            passField.value = password;
            
            // Submit form
            loginForm.dispatchEvent(new Event('submit'));
        }
    };

    // Seed Demo Data
    const seedBtn = document.getElementById('seed-demo-btn');
    if (seedBtn) {
        seedBtn.addEventListener('click', function () {
            const msg = document.getElementById('seed-message');
            
            // Loading state
            seedBtn.disabled = true;
            seedBtn.textContent = 'Processing...';
            seedBtn.style.opacity = '0.7';
            msg.textContent = '';
            msg.className = '';

            fetch('seed_demo.php')
                .then((response) => response.json())
                .then((data) => {
                    if (data.success) {
                        msg.textContent = data.message || 'Demo data initialized successfully!';
                        msg.className = 'success-text';
                        
                        // Optional: Auto-login as admin or redirect
                        setTimeout(() => {
                           if(data.redirect) window.location.href = data.redirect;
                        }, 1500);
                    } else {
                        msg.textContent = data.message || 'Error initializing data.';
                        msg.className = 'error-text';
                        seedBtn.disabled = false;
                        seedBtn.textContent = 'Initialize Demo Data';
                        seedBtn.style.opacity = '1';
                    }
                })
                .catch((error) => {
                    msg.textContent = 'Error: Could not connect to server.';
                    msg.className = 'error-text';
                    seedBtn.disabled = false;
                    seedBtn.textContent = 'Initialize Demo Data';
                    seedBtn.style.opacity = '1';
                });
        });
    }

    // Password toggle functionality
    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('password-toggle')) {
            const targetId = e.target.dataset.target;
            const input = document.getElementById(targetId);
            if (input) {
                if (input.type === 'password') {
                    input.type = 'text';
                    e.target.textContent = '🙈'; // Open eye
                } else {
                    input.type = 'password';
                    e.target.textContent = '👁️'; // Closed eye
                }
            }
        }
    });
});