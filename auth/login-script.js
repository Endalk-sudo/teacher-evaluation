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

    // Verify against DataStore
    if (typeof DataStore === 'undefined') {
        alert('System Error: DataStore not loaded. Please contact admin.');
        return;
    }

    // Initialize store if needed (unlikely on login page but safe check)
    DataStore.init();

    // Fetch all users
    const allUsers = DataStore.getUsers();
    
    // Simple mock auth: check if User ID or Email matches username
    // AND check if 'password' matches (For mock, we might assume a default password or check if field is not empty, 
    // since we didn't store passwords in DataStore. Let's assume for this mock that password must be 'password123' or just ignore it implies strict auth).
    
    // Real implementation would hash passwords. 
    // Mock implementation: We accept any password > 3 chars as per validation, BUT we check if user exists.
    
    const user = allUsers.find(u => u.id === username || u.email === username);

    if (user) {
        if(user.status === 'Inactive') {
             alert('Account is Inactive. Please contact administrator.');
             return;
        }

        // Mock Password Check (In a real app, check hash)
        // For this demo, we'll allow it if the user exists.
        // We can simulate role-based redirect.
        
        sessionStorage.setItem('currentUser', JSON.stringify(user));
        
        alert(`Welcome, ${user.name}! Logging in as ${user.role}...`);
        
        switch(user.role) {
            case 'admin':
                window.location.href = '../admin/dashboard.html';
                break;
            case 'teacher':
                // redirects to teacher module (not fully built yet, mock path)
                window.location.href = '../teacher_dashboard.html'; 
                break;
            case 'student':
                 // redirects to student module
                window.location.href = '../student_dashboard.html';
                break;
            default:
                alert('Unknown role');
        }

    } else {
        // Invalid credentials
        // Show error on username or general area
        usernameInput.nextElementSibling.textContent = "Invalid ID or Email.";
    }
});