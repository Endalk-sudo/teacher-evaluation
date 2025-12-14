/**
 * reports.js
 * Admin Reports Logic using DataStore (with randomized mock results)
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // --- View Logic ---
    const avgScoreElem = document.querySelector('.summary-card:nth-child(1) .score-display');
    const partScoreElem = document.querySelector('.summary-card:nth-child(2) .score-display');
    const totalEvalsElem = document.querySelector('.summary-card:nth-child(3) .score-display');
    
    const reportsTableBody = document.querySelector('.reports-table tbody');
    
    // Filters
    const semesterFilter = document.getElementById('semester-filter');
    const departmentFilter = document.getElementById('department-filter');
    const teacherSearch = document.getElementById('teacher-search');
    const applyFiltersBtn = document.querySelector('.primary-btn');

    // --- State ---
    let teacherReports = [];

    // --- Init ---
    function init() {
        populateFilters();
        generateReportData();
        renderSummary();
        renderTable();
        setupEvents();
    }

    function populateFilters() {
        // Semesters
        const periods = DataStore.getPeriods();
        if(semesterFilter) {
            semesterFilter.innerHTML = '<option value="all">All Semesters</option>';
            periods.forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = p.name;
                semesterFilter.appendChild(opt);
            });
        }

        // Departments
        const depts = DataStore.getDepartments();
        if(departmentFilter) {
            departmentFilter.innerHTML = '<option value="all">All Departments</option>';
            depts.forEach(d => {
                const opt = document.createElement('option');
                opt.value = d;
                opt.textContent = d;
                departmentFilter.appendChild(opt);
            });
        }
    }

    function generateReportData() {
        // Since we don't have actual individual submissions, we 'mock' the report aggregated data
        // based on existing teachers to be consistent.
        const teachers = DataStore.getUsers('teacher');
        
        teacherReports = teachers.map(t => {
            // Generate random plausible stats
            const score = (3 + Math.random() * 2).toFixed(1); // 3.0 to 5.0
            
            let badge = '';
            let badgeText = '';
            
            if (score >= 4.5) { badge = 'excellent'; badgeText = 'Excellent'; }
            else if (score >= 3.5) { badge = 'good'; badgeText = 'Good'; }
            else if (score >= 2.5) { badge = 'average'; badgeText = 'Average'; }
            else { badge = 'poor'; badgeText = 'Needs Impr.'; }

            return {
                id: t.id,
                name: t.name,
                dept: t.dept || 'General',
                subject: 'Multiple', // In real app, derived from courses
                score: score,
                badge: badge,
                badgeText: badgeText
            };
        });
    }

    function renderSummary() {
        if (teacherReports.length === 0) return;

        // Calculate Overall Average
        const totalScore = teacherReports.reduce((sum, r) => sum + parseFloat(r.score), 0);
        const avg = (totalScore / teacherReports.length).toFixed(1);
        
        if(avgScoreElem) avgScoreElem.textContent = avg;
        if(totalEvalsElem) totalEvalsElem.textContent = (teacherReports.length * 45).toLocaleString(); // Mock total evals
        if(partScoreElem) partScoreElem.textContent = '82%'; // Mock participation
    }

    function renderTable() {
        if (!reportsTableBody) return;
        reportsTableBody.innerHTML = '';

        // Filter Logic
        let filtered = teacherReports;
        
        if (departmentFilter && departmentFilter.value !== 'all') {
            filtered = filtered.filter(r => r.dept === departmentFilter.value);
        }
        
        if (teacherSearch && teacherSearch.value.trim() !== '') {
            const term = teacherSearch.value.toLowerCase();
            filtered = filtered.filter(r => r.name.toLowerCase().includes(term));
        }

        if (filtered.length === 0) {
            reportsTableBody.innerHTML = `<tr><td colspan="6" style="text-align:center;">No records found.</td></tr>`;
            return;
        }

        filtered.forEach(r => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${r.name}</td>
                <td>${r.dept}</td>
                <td>${r.subject}</td>
                <td>${r.score}</td>
                <td><span class="score-badge ${r.badge}">${r.badgeText}</span></td>
                <td><button class="link-btn" style="border:none; background:none; cursor:pointer; color:var(--primary-color);">View Details</button></td>
            `;
            reportsTableBody.appendChild(row);
        });
    }

    function setupEvents() {
        if(applyFiltersBtn) {
            applyFiltersBtn.addEventListener('click', () => {
                renderTable();
            });
        }
        
        if(teacherSearch) {
            teacherSearch.addEventListener('input', () => {
                renderTable(); // Real-time search
            });
        }
        
        if(departmentFilter) {
            departmentFilter.addEventListener('change', () => renderTable());
        }
    }

    // Init
    init();

});
