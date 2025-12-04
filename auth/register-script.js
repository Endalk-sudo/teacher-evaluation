// Basic form validation for registration
document.getElementById('register-form').addEventListener('submit', function(event) {
    event.preventDefault(); // Prevent form submission

    const usernameInput = document.getElementById('username')
    const username = usernameInput.value.trim();
    const emailInput = document.getElementById('email')
    const email = emailInput.value.trim();
    const passwordInput = document.getElementById('password')
    const password = passwordInput.value.trim();
    const confirmPasswordInput = document.getElementById('confirm-password')
    const confirmPassword = confirmPasswordInput.value.trim();

    // Clear all error messages
    const errors = document.querySelectorAll(".error");
    errors.forEach((errorDiv) => {
        errorDiv.textContent = "";
    });

    if (username === '') {
        usernameInput.nextElementSibling.textContent = "Please enter a username."
        return;
    }

    if (email === '') {
        emailInput.nextElementSibling.textContent = "Please enter an email."
        return;
    }
    
    
    if (!isValidEmail(email)) {
        emailInput.nextElementSibling.textContent = "Please enter a valid email address."
        return;
    }

    if (password === '') {
        passwordInput.nextElementSibling.textContent = "Please enter a password."
        return;
    }

    if (password.length < 6) {
        passwordInput.nextElementSibling.textContent = "Password must be at least 6 characters long."
        return;
    }

    if (confirmPassword === '') {
        confirmPasswordInput.nextElementSibling.textContent = "Please confirm your password."
        return;
    }

    if (password !== confirmPassword) {
        confirmPasswordInput.nextElementSibling.textContent = "Passwords do not match."
        return;
    }

   
    alert('Registration successful!');
});


    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
