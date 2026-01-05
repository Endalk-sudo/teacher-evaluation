// Basic form validation for login
document.getElementById('login-form').addEventListener('submit', function (event) {
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');
    const username = usernameInput.value.trim();
    const password = passwordInput.value.trim();
    const errors = document.querySelectorAll('.error');

    errors.forEach((errorDiv) => {
        errorDiv.textContent = '';
    });

    if (username === '') {
        event.preventDefault();
        usernameInput.nextElementSibling.textContent = 'Please enter your username.';
        return;
    }

    if (password === '') {
        event.preventDefault();
        passwordInput.nextElementSibling.textContent = 'Please enter your password.';
        return;
    }

    if (password.length < 3) {
        event.preventDefault();
        passwordInput.nextElementSibling.textContent = 'Please enter at least 3 character.';
        return;
    }

    // Form will submit to login.php naturally if validation passes
});

// Quick login function for demo
function quickLogin(username, password) {
    document.getElementById('username').value = username;
    document.getElementById('password').value = password;
    document.getElementById('login-form').submit();
}

// Seed Demo Data
document.getElementById('seed-demo-btn').addEventListener('click', function () {
    const btn = this;
    const msg = document.getElementById('seed-message');

    btn.disabled = true;
    btn.textContent = 'Processing...';
    msg.textContent = '';

    fetch('seed_demo.php')
        .then((response) => response.json())
        .then((data) => {
            msg.textContent = data.message;
            msg.className = data.success ? 'success-text' : 'error-text';
            btn.disabled = false;
            btn.textContent = 'Initialize Demo Data';
        })
        .catch((error) => {
            msg.textContent = 'Error: Could not connect to the server.';
            msg.className = 'error-text';
            btn.disabled = false;
            btn.textContent = 'Initialize Demo Data';
        });
});

// Password toggle functionality
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('password-toggle')) {
        const targetId = e.target.dataset.target;
        const input = document.getElementById(targetId);
        if (input.type === 'password') {
            input.type = 'text';
            e.target.textContent = '🙈';
        } else {
            input.type = 'password';
            e.target.textContent = '👁️';
        }
    }
});
