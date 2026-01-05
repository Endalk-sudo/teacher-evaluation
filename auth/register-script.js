document.addEventListener('DOMContentLoaded', function() {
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
