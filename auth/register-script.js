// Basic form validation for registration
// We let the PHP backend handled most validation and processing.
// We only keep basic checks here to prevent empty submissions if desired.

document.getElementById('register-form').addEventListener('submit', function(event) {
    const fullNameInput = document.getElementById('full-name');
    const fullName = fullNameInput.value.trim();
    const errors = document.querySelectorAll(".error");
    
    errors.forEach((errorDiv) => {
        errorDiv.textContent = "";
    });

    if (fullName === '') {
        event.preventDefault();
        fullNameInput.nextElementSibling.textContent = "Please enter your full name.";
        return;
    }
    
    // Form will submit to the same page (register.php) naturally.
});

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}
