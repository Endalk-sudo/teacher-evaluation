/**
 * dashboard.js
 * Admin Dashboard Logic using DataStore
 */

document.addEventListener('DOMContentLoaded', function() {

    // --- View Logic ---
    const teachersElem = document.getElementById('total-teachers');
    const studentsElem = document.getElementById('total-students');
    const evalStatusElem = document.getElementById('active-eval-status');

    function loadDashboard() {
        try {
            // Get Data from Store
            const teachers = DataStore.getUsers('teacher');
            const students = DataStore.getUsers('student');
            const periods = DataStore.getPeriods();

            // Calculate Stats
            const totalTeachers = teachers.length;
            const totalStudents = students.length;
            
            // Find active period
            const activePeriod = periods.find(p => p.status === 'Active');
            const statusText = activePeriod ? 'Active' : 'Closed';

            // Render
            if (teachersElem) teachersElem.textContent = totalTeachers;
            if (studentsElem) studentsElem.textContent = totalStudents;
            
            if (evalStatusElem) {
                evalStatusElem.textContent = statusText;
                
                if (statusText === 'Active') {
                    evalStatusElem.style.color = '#2ecc71'; // Greenish
                    if(activePeriod) {
                        evalStatusElem.innerHTML = `Active <br><span style="font-size:0.6em; color:#666;">(${activePeriod.name})</span>`;
                    }
                } else {
                    evalStatusElem.style.color = '#7f8c8d'; // Gray
                }
            }

        } catch (error) {
            console.error('Failed to load dashboard stats:', error);
        }
    }

    // Init
    loadDashboard();
});
