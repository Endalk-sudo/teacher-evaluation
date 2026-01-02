// Basic form validation for login
document.getElementById('login-form').addEventListener('submit', function(event) {
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');
    const username = usernameInput.value.trim();
    const password = passwordInput.value.trim();
    const errors = document.querySelectorAll(".error")

    errors.forEach((errorDiv)=>{
        errorDiv.textContent = ""
    })

    if (username === '') {
        event.preventDefault();
        usernameInput.nextElementSibling.textContent = "Please enter your username."
        return;
    }

    if (password === '') {
        event.preventDefault();
        passwordInput.nextElementSibling.textContent = "Please enter your password."
        return;
    }

    if (password.length < 3) {
        event.preventDefault();
        passwordInput.nextElementSibling.textContent = "Please enter at least 3 character."
        return;
    }
    
    // Form will submit to login.php naturally if validation passes
});

// Demo Tools Functionality
const demoCredentials = {
    admin: { username: 'admin', password: 'admin123' },
    teacher: { username: 'teacher', password: 'teacher123' },
    student: { username: 'student', password: 'student123' }
};

// Seed Demo Data Button
const seedBtn = document.getElementById('seed-demo-btn');
if (seedBtn) {
    seedBtn.addEventListener('click', function() {
        const messageDiv = document.getElementById('seed-message');
        seedBtn.disabled = true;
        seedBtn.textContent = '⏳ Seeding...';
        
        fetch('seed_demo.php')
            .then(response => response.json())
            .then(data => {
                messageDiv.style.display = 'block';
                if (data.success) {
                    messageDiv.style.background = 'rgba(16, 185, 129, 0.2)';
                    messageDiv.style.color = '#10b981';
                    messageDiv.textContent = '✅ ' + data.message;
                } else {
                    messageDiv.style.background = 'rgba(239, 68, 68, 0.2)';
                    messageDiv.style.color = '#ef4444';
                    messageDiv.textContent = '❌ ' + data.message;
                }
                seedBtn.disabled = false;
                seedBtn.textContent = '🔧 Initialize Demo Data';
            })
            .catch(error => {
                messageDiv.style.display = 'block';
                messageDiv.style.background = 'rgba(239, 68, 68, 0.2)';
                messageDiv.style.color = '#ef4444';
                messageDiv.textContent = '❌ Error: ' + error.message;
                seedBtn.disabled = false;
                seedBtn.textContent = '🔧 Initialize Demo Data';
            });
    });
}

// Quick Login Buttons
document.querySelectorAll('.quick-login-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const role = this.dataset.role;
        const creds = demoCredentials[role];
        if (creds) {
            document.getElementById('username').value = creds.username;
            document.getElementById('password').value = creds.password;
        }
    });
});
