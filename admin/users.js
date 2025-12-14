/**
 * users.js
 * Admin User Management Logic using data-store.js
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // --- State ---
    let currentRoleTab = 'students';

    // --- UI References ---
    const studentsTableBody = document.querySelector('#students tbody');
    const teachersTableBody = document.querySelector('#teachers tbody');
    const adminsTableBody = document.querySelector('#admins tbody');
    
    const modal = document.getElementById('user-modal');
    const form = document.getElementById('user-form');
    const modalTitle = document.getElementById('modal-title');
    const roleSelect = document.getElementById('user-role');
    const deptSelect = document.getElementById('department');
    const sectionSelect = document.getElementById('student-section');
    const sectionGroup = document.getElementById('section-group');
    const saveBtn = document.getElementById('save-user-btn');

    // --- Initialization ---
    function init() {
        renderAllTables();
        setupTabs();
        setupModal();
        setupSearch();
    }

    // --- Rendering ---
    function renderAllTables(filterText = '') {
        const allUsers = DataStore.getUsers();
        
        // Students
        const students = allUsers.filter(u => u.role === 'student' && matchFilter(u, filterText));
        renderTable(studentsTableBody, students, 'student');

        // Teachers
        const teachers = allUsers.filter(u => u.role === 'teacher' && matchFilter(u, filterText));
        renderTable(teachersTableBody, teachers, 'teacher');

        // Admins
        const admins = allUsers.filter(u => u.role === 'admin' && matchFilter(u, filterText));
        renderTable(adminsTableBody, admins, 'admin');
    }

    function matchFilter(user, text) {
        if (!text) return true;
        const lowText = text.toLowerCase();
        return (user.name && user.name.toLowerCase().includes(lowText)) ||
               (user.id && user.id.toLowerCase().includes(lowText));
    }

    function renderTable(tbody, users, role) {
        if (!tbody) return;
        tbody.innerHTML = '';

        if (users.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;">No ${role}s found.</td></tr>`;
            return;
        }

        users.forEach(user => {
            const tr = document.createElement('tr');
            
            let statusBadge = `<span class="status-badge ${user.status === 'Active' ? 'active' : 'inactive'}">${user.status}</span>`;
            
            // Edit/Delete buttons
            let actionButtons = `
                <button class="action-btn edit-btn" data-id="${user.id}">Edit</button>
                <button class="action-btn ${user.status === 'Active' ? 'danger' : ''} status-btn" data-id="${user.id}">
                    ${user.status === 'Active' ? 'Deactivate' : 'Activate'}
                </button>
            `;

            if (role === 'student') {
                tr.innerHTML = `
                    <td>${user.id}</td>
                    <td>${user.name}</td>
                    <td>${user.email}</td>
                    <td>${user.dept || '-'}</td>
                    <td>${user.section || '-'}</td>
                    <td>${statusBadge}</td>
                    <td>${actionButtons}</td>
                `;
            } else if (role === 'teacher') {
                tr.innerHTML = `
                    <td>${user.id}</td>
                    <td>${user.name}</td>
                    <td>${user.email}</td>
                    <td>${user.dept || '-'}</td>
                    <td>${statusBadge}</td>
                    <td>${actionButtons}</td>
                `;
            } else { // Admin
                tr.innerHTML = `
                    <td>${user.id}</td>
                    <td>${user.name}</td>
                    <td>${user.email}</td>
                    <td>${user.dept || '-'}</td>
                    <td>${actionButtons}</td>
                `;
            }
            tbody.appendChild(tr);
        });
    }

    // --- Modal & Form Logic ---
    function setupModal() {
        const addUserBtn = document.getElementById('add-user-btn');
        const closeModal = document.querySelector('.close-modal');

        if (addUserBtn) {
            addUserBtn.addEventListener('click', () => openModal());
        }

        if (closeModal) {
            closeModal.addEventListener('click', () => modal.style.display = 'none');
        }

        window.addEventListener('click', (e) => {
            if (e.target === modal) modal.style.display = 'none';
        });

        // Role change logic (hide/show section)
        if (roleSelect) {
            roleSelect.addEventListener('change', () => {
                toggleSectionField(roleSelect.value);
            });
        }

        // Form Submit
        if (form) {
            form.addEventListener('submit', handleFormSubmit);
        }
    }

    function toggleSectionField(role) {
        if (role === 'student') {
            sectionGroup.style.display = 'block';
        } else {
            sectionGroup.style.display = 'none';
        }
    }

    function populateDropdowns() {
        // Departments
        const depts = DataStore.getDepartments();
        deptSelect.innerHTML = '<option value="">Select Department</option>';
        depts.forEach(d => {
            const opt = document.createElement('option');
            opt.value = d;
            opt.textContent = d;
            deptSelect.appendChild(opt);
        });

        // Sections
        const sections = DataStore.getSections();
        sectionSelect.innerHTML = '<option value="">Select Section</option>';
        sections.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s;
            opt.textContent = s;
            sectionSelect.appendChild(opt);
        });
    }

    function openModal(user = null) {
        // Refresh dropdowns
        populateDropdowns();

        if (user) {
            modalTitle.textContent = 'Edit User';
            saveBtn.textContent = 'Update User';
            
            document.getElementById('user-id').value = user.id;
            document.getElementById('full-name').value = user.name;
            document.getElementById('email').value = user.email;
            roleSelect.value = user.role;
            roleSelect.disabled = true; // Typically can't change specific role easily without ID change issues in simple apps
            
            deptSelect.value = user.dept || '';
            
            toggleSectionField(user.role);
            if (user.role === 'student') {
                sectionSelect.value = user.section || '';
            }

        } else {
            modalTitle.textContent = 'Add New User';
            saveBtn.textContent = 'Save User';
            form.reset();
            document.getElementById('user-id').value = '';
            roleSelect.disabled = false;
            roleSelect.value = 'student';
            toggleSectionField('student');
        }
        modal.style.display = 'flex';
    }

    function handleFormSubmit(e) {
        e.preventDefault();
        
        const id = document.getElementById('user-id').value;
        const name = document.getElementById('full-name').value;
        const email = document.getElementById('email').value;
        const role = roleSelect.value;
        const dept = deptSelect.value;
        const section = sectionSelect.value;

        if (id) {
            // Update
            // We need the original user to keep the ID and status if not changing
             const users = DataStore.getUsers();
             const existing = users.find(u => u.id === id);
             if (existing) {
                 const updatedUser = { ...existing, name, email, dept, section };
                 // Section only for student
                 if(role !== 'student') delete updatedUser.section;
                 
                 DataStore.updateUser(updatedUser);
                 alert('User updated successfully!');
             }
        } else {
            // Create
            // Generate simple ID based on role
            const prefix = role === 'student' ? 'ATR' : (role === 'teacher' ? 'INS' : 'ADM');
            const randomNum = Math.floor(1000 + Math.random() * 9000);
            const newId = `${prefix}-${randomNum}`; // Simple unique ID generation

            const newUser = {
                id: newId,
                name,
                email,
                role,
                dept,
                section: (role === 'student') ? section : undefined,
                status: 'Active'
            };
            DataStore.addUser(newUser);
            alert(`User created with ID: ${newId}`);
        }

        modal.style.display = 'none';
        renderAllTables();
    }

    // --- Action Buttons (Edit/Status) ---
    const mainSection = document.querySelector('.main-content');
    mainSection.addEventListener('click', function(e) {
        if (e.target.classList.contains('edit-btn')) {
            const userId = e.target.getAttribute('data-id');
            const user = DataStore.getUsers().find(u => u.id === userId);
            openModal(user);
        }
        
        if (e.target.classList.contains('status-btn')) {
             const userId = e.target.getAttribute('data-id');
             const user = DataStore.getUsers().find(u => u.id === userId);
             if (user) {
                 const newStatus = user.status === 'Active' ? 'Inactive' : 'Active';
                 if(confirm(`Change status to ${newStatus}?`)) {
                     user.status = newStatus;
                     DataStore.updateUser(user);
                     renderAllTables();
                 }
             }
        }
    });

    // --- Tab Switching ---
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
                currentRoleTab = tabId;
            });
        });
    }

    // --- Search ---
    function setupSearch() {
        const searchInput = document.getElementById('user-search');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                renderAllTables(e.target.value);
            });
        }
    }

    init();

});
