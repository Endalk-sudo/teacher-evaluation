document.addEventListener('DOMContentLoaded', function () {
    const roleSelect = document.getElementById('role');
    const sectionFieldGroup = document.getElementById('section-field-group');

    // Function to toggle Section field
    function toggleSectionField() {
        if (roleSelect.value === 'student') {
            // Show section field for students
            sectionFieldGroup.style.display = 'grid';
            // Animation for smooth appearance
            sectionFieldGroup.style.opacity = '0';
            sectionFieldGroup.style.transform = 'translateY(-10px)';
            setTimeout(() => {
                sectionFieldGroup.style.opacity = '1';
                sectionFieldGroup.style.transform = 'translateY(0)';
                sectionFieldGroup.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            }, 10);
        } else {
            // Hide section field for teachers/admin
            sectionFieldGroup.style.display = 'none';
        }
    }

    // Listen for role change
    if (roleSelect) {
        roleSelect.addEventListener('change', toggleSectionField);
        // Run on page load in case "Teacher" is pre-selected or default
        toggleSectionField();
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