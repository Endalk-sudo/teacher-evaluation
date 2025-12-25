// Basic form validation for registration
document.getElementById('register-form').addEventListener('submit', function(event) {
    event.preventDefault(); // Prevent form submission

    const usernameInput = document.getElementById('username')
    const username = usernameInput.value.trim();
    const fullNameInput = document.getElementById('full-name')
    const fullName = fullNameInput.value.trim();
    const passwordInput = document.getElementById('password')
    const password = passwordInput.value.trim();
    const confirmPasswordInput = document.getElementById('confirm-password')
    const confirmPassword = confirmPasswordInput.value.trim();

    // Clear all error messages
    const errors = document.querySelectorAll(".error");
    errors.forEach((errorDiv) => {
        errorDiv.textContent = "";
    });

    // if (username === '') {
    //     usernameInput.nextElementSibling.textContent = "Please enter a username."
    //     return;
    // }

    // if (email === '') {
    //     emailInput.nextElementSibling.textContent = "Please enter an email."
    //     return;
    // }
    
    
    // if (!isValidEmail(email)) {
    //     emailInput.nextElementSibling.textContent = "Please enter a valid email address."
    //     return;
    // }

    // if (password === '') {
    //     passwordInput.nextElementSibling.textContent = "Please enter a password."
    //     return;
    // }

    // if (password.length < 6) {
    //     passwordInput.nextElementSibling.textContent = "Password must be at least 6 characters long."
    //     return;
    // }

    // if (confirmPassword === '') {
    //     confirmPasswordInput.nextElementSibling.textContent = "Please confirm your password."
    //     return;
    // }

    // if (password !== confirmPassword) {
    //     confirmPasswordInput.nextElementSibling.textContent = "Passwords do not match."
    //     return;
    // }

   
    // Send data to backend
    const formData = {
        username: username,
        'full-name': fullName,
        password: password,
        'confirm-password': confirmPassword
    };
    console.log("formData",formData)

    fetch('../backend/register.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.message === 'User registered successfully') {
            alert('Registration successful! You can now login.');
            window.location.href = 'login.html';
        } else if (data.message === 'Validation errors' && data.data) {
            // Clear all errors
            console.log('ERROR',data.data)
            const errors = document.querySelectorAll(".error");
            errors.forEach((errorDiv) => {
                errorDiv.textContent = "";
            });
            // Set field errors
            for (const field in data.data) {
                const input = document.getElementById(field);
                if (input) {
                    input.nextElementSibling.textContent = data.data[field];
                }
            }
        } else {
            alert('Registration failed: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred during registration.');
    });
});


    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
