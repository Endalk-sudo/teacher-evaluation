document.addEventListener('DOMContentLoaded', function () {
    const roleSelect = document.getElementById('role');
    const sectionField = document.getElementById('section-field');
    const deptField = document.getElementById('dept-field');

    function toggleFields() {
        const role = roleSelect.value;
        if (role === 'teacher') {
            sectionField.style.display = 'none';
        } else {
            sectionField.style.display = 'flex';
        }
    }

    roleSelect.addEventListener('change', toggleFields);

    // Initial call
    toggleFields();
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
