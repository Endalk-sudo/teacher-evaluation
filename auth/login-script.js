// Basic form validation for login
document.getElementById('login-form').addEventListener('submit', function(event) {
    event.preventDefault();

    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');
    const username = usernameInput.value.trim();
    const password = passwordInput.value.trim();
    const errors = document.querySelectorAll(".error")

    errors.forEach((errorDiv)=>{
        errorDiv.textContent = ""
    })

    if (username === '') {
        usernameInput.nextElementSibling.textContent = "Please enter your username."
        return;
    }


    if (password === '') {
        passwordInput.nextElementSibling.textContent = "Please enter your password."
        return;
    }

    if (password.length < 3) {
        passwordInput.nextElementSibling.textContent = "Please enter at least 3 character."
        return;
    }

    alert('Login successful!');
});