/**
 * teacher/settings.js
 * Teacher Settings Logic
 */

document.addEventListener('DOMContentLoaded', () => {
    const TEACHER_ID = "INS-001";

    const idInput = document.getElementById('teacher-id');
    const nameInput = document.getElementById('teacher-name');
    const emailInput = document.getElementById('teacher-email');
    const form = document.getElementById('profile-form');

    // 1. Load Data
    loadProfile();

    function loadProfile() {
        const users = DataStore.getUsers('teacher');
        const teacher = users.find(u => u.id === TEACHER_ID);

        if (teacher) {
            idInput.value = teacher.id;
            nameInput.value = teacher.name;
            emailInput.value = teacher.email;
        } else {
            alert('Teacher profile not found (Mock ID: INS-001)');
        }
    }

    // 2. Handle Save
    form.addEventListener('submit', (e) => {
        e.preventDefault();

        const updatedUser = {
            id: TEACHER_ID,
            name: nameInput.value,
            email: emailInput.value,
            role: 'teacher',
            // Ideally preserve other fields like dept/status if we had a full getUser(id)
            // Since DataStore.updateUser uses ID to find and replace, we need to be careful not to lose data.
            // Let's re-fetch to get current state
        };

        const currentUsers = DataStore.getUsers('teacher');
        const existingInfo = currentUsers.find(u => u.id === TEACHER_ID);
        
        if(existingInfo) {
            const finalUpdate = { ...existingInfo, ...updatedUser };
            DataStore.updateUser(finalUpdate);
            alert('Profile updated successfully!');
        }
    });
});
