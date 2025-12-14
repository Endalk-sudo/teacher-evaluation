/**
 * evaluations.js
 * Admin Evaluation Management using DataStore
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // --- UI References ---
    const periodsTableBody = document.querySelector('#periods .data-table tbody');
    const assignmentsTableBody = document.querySelector('#assignments .data-table tbody');
    
    const createPeriodBtn = document.getElementById('create-period-btn');
    const modal = document.getElementById('create-period-modal');
    const form = document.getElementById('create-period-form');
    const closeModal = document.querySelector('.close-modal');
    
    // State
    let currentTab = 'periods';

    // --- Init ---
    function init() {
        setupTabs();
        setupModal();
        renderPeriods();
        renderAssignments();
        renderCriteria();
    }

    // --- Rendering ---
    function renderPeriods() {
        const periods = DataStore.getPeriods();
        if (!periodsTableBody) return;
        periodsTableBody.innerHTML = '';

        if (periods.length === 0) {
            periodsTableBody.innerHTML = `<tr><td colspan="5" style="text-align:center;">No evaluation periods found.</td></tr>`;
            return;
        }

        periods.forEach(p => {
            const row = document.createElement('tr');
            const isActive = p.status === 'Active';
            
            row.innerHTML = `
                <td>${p.name}</td>
                <td>${p.start}</td>
                <td>${p.end}</td>
                <td><span class="status-badge ${isActive ? 'active' : 'closed'}">${p.status}</span></td>
                <td>
                    ${isActive 
                        ? `<button class="action-btn danger end-period-btn" data-id="${p.id}">End Now</button>`
                        : `<button class="action-btn view-results-btn" disabled>View Results</button>`}
                </td>
            `;
            periodsTableBody.appendChild(row);
        });

        // Attach events
        document.querySelectorAll('.end-period-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                if(confirm('End this evaluation period?')) {
                     // In a real app, logic to close it
                     alert('Period ended (Mock). Status updated to Closed.');
                     // We'd update DataStore here actually
                     const periods = DataStore.getPeriods();
                     const target = periods.find(per => per.id === e.target.dataset.id);
                     if(target) {
                         target.status = 'Closed';
                         // Save back manually for this specific update since we don't have a dedicated method
                         localStorage.setItem('teEval_periods', JSON.stringify(periods));
                         renderPeriods();
                     }
                }
            });
        });
    }

    function renderAssignments() {
        const assignments = DataStore.getAssignments();
        if (!assignmentsTableBody) return;
        
        // We need to resolve IDs to Names
        // This is expensive in a loop but fine for mock
        const students = DataStore.getUsers('student');
        const courses = DataStore.getCourses();
        const teachers = DataStore.getUsers('teacher');

        assignmentsTableBody.innerHTML = '';

        if (assignments.length === 0) {
            assignmentsTableBody.innerHTML = `<tr><td colspan="4" style="text-align:center;">No assignments generated. <br><small>Click "Auto-Generate" to assign students based on sections.</small></td></tr>`;
            return;
        }

        // Show last 50 assignments max to avoid massive DOM
        const displayList = assignments.slice(0, 50);

        displayList.forEach(a => {
            const row = document.createElement('tr');
            
            const student = students.find(s => s.id === a.studentId) || { name: a.studentId, id: a.studentId };
            const course = courses.find(c => c.id === a.courseId) || { name: a.courseId };
            // Teacher might be in course or assignment
            const teacherId = a.teacherId || course.teacherId;
            const teacher = teachers.find(t => t.id === teacherId) || { name: teacherId };

            const statusClass = a.status.toLowerCase();
            
            row.innerHTML = `
                <td>${student.name} <small>(${student.id})</small></td>
                <td>${teacher.name}</td>
                <td>${course.name}</td>
                <td><span class="status-badge ${statusClass}">${a.status}</span></td>
            `;
            assignmentsTableBody.appendChild(row);
        });
    }

    // --- Modal Logic ---
    function setupModal() {
        if (createPeriodBtn) createPeriodBtn.addEventListener('click', () => modal.style.display = 'flex');
        if (closeModal) closeModal.addEventListener('click', () => modal.style.display = 'none');
        window.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });

        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                const name = document.getElementById('period-name').value;
                const start = document.getElementById('start-date').value;
                const end = document.getElementById('end-date').value;

                DataStore.addPeriod({
                    id: `EP-${Date.now()}`,
                    name,
                    start,
                    end,
                    status: 'Active' // Default to active
                });

                alert('New Evaluation Period Created!');
                modal.style.display = 'none';
                form.reset();
                renderPeriods();
            });
        }
    }

    // --- Assignment Logic ---
    const generateBtn = document.getElementById('generate-assignments-btn');
    if (generateBtn) {
        generateBtn.addEventListener('click', () => {
             if(confirm('Auto-Generate Assignments based on Student Sections and Courses?')) {
                 generateAssignments();
             }
        });
    }

    function generateAssignments() {
        const students = DataStore.getUsers('student');
        const courses = DataStore.getCourses();
        let newCount = 0;

        // Logic: For each student, find courses that match their section.
        // If course section == student section, assign.
        
        let allAssignments = DataStore.getAssignments(); // Start with existing

        students.forEach(student => {
            if(!student.section) return;

            const relevantCourses = courses.filter(c => c.section === student.section);
            
            relevantCourses.forEach(course => {
                // Check if already assigned
                const exists = allAssignments.some(a => a.studentId === student.id && a.courseId === course.id);
                if (!exists) {
                    allAssignments.push({
                        id: `ASG-${Date.now()}-${Math.floor(Math.random()*1000)}`,
                        studentId: student.id,
                        courseId: course.id,
                        teacherId: course.teacherId, // Snapshot teacher at assignment time
                        status: 'Pending'
                    });
                    newCount++;
                }
            });
        });

        // Save back
        localStorage.setItem('teEval_assignments', JSON.stringify(allAssignments));
        
        renderAssignments();
        alert(`Process Complete. Generated ${newCount} new assignments.`);
    }

    // --- Tabs ---
    function setupTabs() {
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                tabBtns.forEach(b => b.classList.remove('active'));
                tabContents.forEach(c => c.classList.remove('active'));

                btn.classList.add('active');
                const tabId = btn.getAttribute('data-tab');
                document.getElementById(tabId).classList.add('active');
            });
        });
    }

    // --- Criteria Logic ---
    function renderCriteria() {
        const criteriaList = document.querySelector('.evaluation-criteria-list');
        if (!criteriaList) return;

        const criteria = DataStore.getCriteria();
        criteriaList.innerHTML = '';

        criteria.forEach(c => {
            const div = document.createElement('div');
            div.className = 'evaluation-criteria-card';
            // Assuming 'title' and 'description' properties
            div.innerHTML = `
                <h3>${c.title}</h3>
                <p>${c.description}</p>
                <div class="card-actions">
                    <button class="action-btn danger delete-criteria-btn" data-id="${c.id}">Delete</button>
                </div>
            `;
            criteriaList.appendChild(div);
        });

        // Re-attach listeners to new buttons
        document.querySelectorAll('.delete-criteria-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                if(confirm('Delete this criteria?')) {
                    DataStore.deleteCriteria(e.target.dataset.id);
                    renderCriteria();
                }
            });
        });
    }

    const addCriteriaBtn = document.getElementById('add-btn');
    if(addCriteriaBtn) {
        addCriteriaBtn.addEventListener('click', () => {
             // In the HTML, there might be inputs for Title and Description, or just one input.
             // Based on previous viewing, looking at 'new-criteria' ID.
             // Let's assume the user might enter "Title: Description" or just a string.
             const val = document.getElementById('new-criteria').value;
             if(val) {
                 const [title, desc] = val.includes(':') ? val.split(':') : [val, ''];
                 
                 DataStore.addCriteria({
                    id: `crt-${Date.now()}`,
                    title: title.trim(),
                    description: desc ? desc.trim() : 'Standard Evaluation Criteria'
                 });

                 document.getElementById('new-criteria').value = '';
                 renderCriteria();
             }
        });
    }

    init();
});
