/**
 * courses.js
 * Admin Course Management Logic using DataStore
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // --- UI References ---
    const tableBody = document.getElementById('course-table-body');
    const modal = document.getElementById('course-modal');
    const form = document.getElementById('course-form');
    const modalTitle = document.getElementById('modal-title');
    const saveBtn = document.getElementById('save-course-btn');
    
    // Form Inputs
    const nameInput = document.getElementById('course-name');
    const sectionSelect = document.getElementById('course-section');
    const teacherSelect = document.getElementById('course-teacher');
    let deptSelect = null; // Will create dynamically

    let currentEditingId = null;

    // --- Init ---
    function init() {
        injectDeptSelect();
        renderTable();
        setupModal();
        setupSearch();
    }

    function injectDeptSelect() {
        // Find place to insert Dept select (before teacher)
        const teacherGroup = teacherSelect.closest('.form-group');
        const deptGroup = document.createElement('div');
        deptGroup.className = 'form-group';
        deptGroup.innerHTML = `
            <label for="course-dept">Department</label>
            <select id="course-dept" required>
                <option value="">Select Department</option>
            </select>
        `;
        teacherGroup.parentNode.insertBefore(deptGroup, teacherGroup);
        deptSelect = document.getElementById('course-dept');
    }

    // --- Rendering ---
    function renderTable(filterText = '') {
        const courses = DataStore.getCourses();
        if (!tableBody) return;
        tableBody.innerHTML = '';

        const filtered = courses.filter(c => {
            const low = filterText.toLowerCase();
            return c.name.toLowerCase().includes(low) || 
                   c.teacherName.toLowerCase().includes(low) ||
                   c.id.toLowerCase().includes(low);
        });

        if (filtered.length === 0) {
            tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center;">No courses found.</td></tr>`;
            return;
        }

        filtered.forEach(c => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${c.id}</td>
                <td>
                    ${c.name}
                    <div style="font-size:0.85em; color:#666;">${c.dept || ''}</div>
                </td>
                <td>${c.section}</td>
                <td>${c.teacherName}</td>
                <td><span class="status-badge ${c.status.toLowerCase()}">${c.status}</span></td>
                <td>
                    <button class="action-btn edit-btn" data-id="${c.id}">Edit</button>
                    <button class="action-btn danger delete-btn" data-id="${c.id}">Delete</button>
                </td>
            `;
            tableBody.appendChild(row);
        });
    }

    // --- Modal Logic ---
    function setupModal() {
        const addBtn = document.getElementById('add-course-btn');
        const closeBtn = document.querySelector('.close-modal');

        if (addBtn) addBtn.addEventListener('click', () => openModal());
        if (closeBtn) closeBtn.addEventListener('click', () => modal.style.display = 'none');
        window.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });

        if (form) form.addEventListener('submit', handleFormSubmit);
    }

    function populateDropdowns() {
        // Sections
        const sections = DataStore.getSections();
        sectionSelect.innerHTML = '<option value="">Select Section</option>';
        sections.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s;
            opt.textContent = s;
            sectionSelect.appendChild(opt);
        });

        // Departments
        const depts = DataStore.getDepartments();
        if(deptSelect) {
            deptSelect.innerHTML = '<option value="">Select Department</option>';
            depts.forEach(d => {
                const opt = document.createElement('option');
                opt.value = d;
                opt.textContent = d;
                deptSelect.appendChild(opt);
            });
        }

        // Teachers (Active only for new assignment usually, but list all for simplicity)
        const teachers = DataStore.getUsers('teacher');
        teacherSelect.innerHTML = '<option value="">Select Teacher</option>';
        teachers.forEach(t => {
            const opt = document.createElement('option');
            opt.value = t.id; // Store ID as value
            opt.textContent = t.name;
            teacherSelect.appendChild(opt);
        });
    }

    function openModal(course = null) {
        populateDropdowns();
        
        if (course) {
            currentEditingId = course.id;
            modalTitle.textContent = 'Edit Course';
            saveBtn.textContent = 'Update Course';
            nameInput.value = course.name;
            sectionSelect.value = course.section;
            teacherSelect.value = course.teacherId;
            if(deptSelect) deptSelect.value = course.dept || '';
        } else {
            currentEditingId = null;
            modalTitle.textContent = 'Add New Course';
            saveBtn.textContent = 'Save Course';
            form.reset();
        }
        modal.style.display = 'flex';
    }

    function handleFormSubmit(e) {
        e.preventDefault();
        
        const name = nameInput.value;
        const section = sectionSelect.value;
        const dept = deptSelect ? deptSelect.value : '';
        const teacherId = teacherSelect.value;
        // Find teacher name for display
        const teacherObj = DataStore.getUsers('teacher').find(t => t.id === teacherId);
        const teacherName = teacherObj ? teacherObj.name : 'Unknown';

        if (currentEditingId) {
            // Update
             // Note: In a real app we'd fetch, update, save. Here we delete old and add new or similar.
             // But DataStore doesn't expose easy atomic update for courses nicely yet.
             // We'll read all, find index, update.
             DataStore.deleteCourse(currentEditingId); // remove old
             const updated = {
                 id: currentEditingId,
                 name, section, dept, teacherId, teacherName, status: 'Active'
             };
             DataStore.addCourse(updated); // add new
             alert('Course updated!');

        } else {
            // Create
            const newId = `CRS-${Math.floor(100 + Math.random() * 900)}`;
            const newCourse = {
                id: newId,
                name,
                section,
                dept,
                teacherId,
                teacherName,
                status: 'Active'
            };
            DataStore.addCourse(newCourse);
            alert(`Course created: ${name}`);
        }
        modal.style.display = 'none';
        renderTable();
    }

    // --- Table Actions ---
    tableBody.addEventListener('click', (e) => {
        const id = e.target.getAttribute('data-id');
        if (!id) return;

        if (e.target.classList.contains('edit-btn')) {
            const course = DataStore.getCourses().find(c => c.id === id);
            openModal(course);
        } else if (e.target.classList.contains('delete-btn')) {
            if (confirm('Delete this course?')) {
                DataStore.deleteCourse(id);
                renderTable();
            }
        }
    });

    // --- Search ---
    function setupSearch() {
        const searchBox = document.getElementById('course-search');
        if (searchBox) {
            searchBox.addEventListener('input', (e) => renderTable(e.target.value));
        }
    }

    // Run
    init();

});
