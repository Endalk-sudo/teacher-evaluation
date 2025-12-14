/**
 * settings.js
 * Admin Settings Logic using DataStore
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // --- View Elements ---
    const schoolNameInput = document.getElementById('school-name');
    const contactEmailInput = document.getElementById('contact-email');
    const semesterSelect = document.getElementById('current-semester');
    const deptTagsContainer = document.getElementById('dept-tags');
    const sectionTagsContainer = document.getElementById('section-tags');

    // --- Load Data ---
    function loadSettings() {
        // General Settings
        const settings = DataStore.getSettings();
        if(schoolNameInput) schoolNameInput.value = settings.schoolName || '';
        if(contactEmailInput) contactEmailInput.value = settings.email || ''; // Assuming email might be added to settings object
        if(semesterSelect) semesterSelect.value = settings.currentSemester || '';

        // Departments
        const depts = DataStore.getDepartments();
        if(deptTagsContainer) {
            deptTagsContainer.innerHTML = '';
            depts.forEach(d => deptTagsContainer.appendChild(createTagElement(d, 'dept')));
        }

        // Sections
        const sections = DataStore.getSections();
        if(sectionTagsContainer) {
            sectionTagsContainer.innerHTML = '';
            sections.forEach(s => sectionTagsContainer.appendChild(createTagElement(s, 'section')));
        }
    }

    function createTagElement(text, type) {
        const span = document.createElement('span');
        span.className = 'tag';
        span.innerHTML = `${text} <span class="remove-tag">&times;</span>`;
        
        // Remove event
        span.querySelector('.remove-tag').addEventListener('click', function() {
            if(confirm(`Remove ${type} "${text}"?`)) {
                if(type === 'dept') DataStore.removeDepartment(text);
                if(type === 'section') DataStore.removeSection(text);
                span.remove();
            }
        });
        return span;
    }

    // --- Init ---
    loadSettings();


    // --- General Information Form ---
    const generalForm = document.getElementById('general-info-form');
    if (generalForm) {
        generalForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const schoolName = document.getElementById('school-name').value;
            const email = document.getElementById('contact-email').value;
            const currentSemester = document.getElementById('current-semester').value; // Also save this here?

            // Update Store
            const settings = DataStore.getSettings();
            settings.schoolName = schoolName;
            settings.email = email;
            
            // If semester is in this form or separate, let's just save generic settings
            DataStore.updateGeneralSettings(settings);
            alert(`General information saved for "${schoolName}"!`);
        });
    }

    // --- Semester Change ---
    if (semesterSelect) {
        semesterSelect.addEventListener('change', (e) => {
             const settings = DataStore.getSettings();
             settings.currentSemester = e.target.value;
             DataStore.updateGeneralSettings(settings);
             // alert('Academic Period Updated');
        });
    }

    // --- Tag Manager Logic ---
    function setupTagManager(inputId, btnId, containerId, type) {
        const input = document.getElementById(inputId);
        const btn = document.getElementById(btnId);
        const container = document.getElementById(containerId);

        if (!btn || !input || !container) return;

        function addTag() {
             const val = input.value.trim();
             if (val) {
                 if(type === 'dept') {
                     DataStore.addDepartment(val);
                 } else {
                     DataStore.addSection(val);
                 }
                 // Visual append (or could reload)
                 container.appendChild(createTagElement(val, type));
                 input.value = '';
             }
        }

        btn.addEventListener('click', addTag);
        input.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                addTag();
            }
        });
    }

    setupTagManager('new-dept-input', 'add-dept-btn', 'dept-tags', 'dept');
    setupTagManager('new-section-input', 'add-section-btn', 'section-tags', 'section');

});
