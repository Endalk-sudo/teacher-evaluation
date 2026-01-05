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
