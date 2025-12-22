/**
 * teacher/results.js
 * Teacher Results Page Logic
 */

document.addEventListener('DOMContentLoaded', () => {
    const TEACHER_ID = "INS-001";

    // DOM Elements
    const periodSelect = document.getElementById('filter-period');
    const courseSelect = document.getElementById('filter-course');
    const btnFilter = document.getElementById('btn-filter');
    const criteriaContainer = document.getElementById('criteria-bars');
    const feedbackList = document.getElementById('all-feedback-list');

    // Init
    populateFilters();
    renderView(); // Initial render with all data

    // Event Listeners
    btnFilter.addEventListener('click', renderView);

    function populateFilters() {
        // Periods
        const periods = DataStore.getPeriods();
        periods.forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = `${p.name} (${p.status})`;
            periodSelect.appendChild(opt);
        });

        // Courses (Only assigned to this teacher)
        const courses = DataStore.getCourses().filter(c => c.teacherId === TEACHER_ID);
        courses.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.textContent = `${c.id} - ${c.name}`;
            courseSelect.appendChild(opt);
        });
    }

    function renderView() {
        // 1. Get Filter Values
        const selectedPeriod = periodSelect.value;
        const selectedCourse = courseSelect.value;

        // 2. Fetch & Filter Data
        let results = DataStore.getEvaluationResults().filter(r => r.teacherId === TEACHER_ID);

        if (selectedPeriod !== 'all') {
            results = results.filter(r => r.periodId === selectedPeriod);
        }
        if (selectedCourse !== 'all') {
            results = results.filter(r => r.courseId === selectedCourse);
        }

        // 3. Render Summaries
        renderPerformanceSummary(results);

        // 4. Render Comments
        renderFeedbackList(results);
    }

    function renderPerformanceSummary(results) {
        criteriaContainer.innerHTML = '';
        
        if (results.length === 0) {
            criteriaContainer.innerHTML = '<p class="no-data">No evaluation results found for the selected filters.</p>';
            return;
        }

        // Get Definitions
        const criteriaDefs = DataStore.getCriteria(); // [{id, title, ...}]
        
        // Accumulate Scores
        // Struct: { "crt-1": { total: 20, count: 5 } }
        const stats = {};
        
        criteriaDefs.forEach(def => {
             stats[def.id] = { total: 0, count: 0, title: def.title };
        });

        results.forEach(res => {
            for (const [critId, score] of Object.entries(res.ratings)) {
                if (stats[critId]) {
                    stats[critId].total += score;
                    stats[critId].count++;
                }
            }
        });

        // Render Bars
        Object.keys(stats).forEach(critId => {
            const item = stats[critId];
            if (item.count === 0) return; // Should not happen if results > 0 usually

            const avg = (item.total / item.count).toFixed(1);
            const pct = (avg / 5) * 100; // Assuming 5 star scale

            const row = document.createElement('div');
            row.className = 'criteria-row';
            row.innerHTML = `
                <div class="criteria-info">
                    <span class="criteria-title">${item.title}</span>
                    <span class="criteria-score">${avg} / 5.0</span>
                </div>
                <div class="progress-bar-bg">
                    <div class="progress-bar-fill" style="width: ${pct}%"></div>
                </div>
            `;
            criteriaContainer.appendChild(row);
        });
    }

    function renderFeedbackList(results) {
        feedbackList.innerHTML = '';

        if (results.length === 0) {
            feedbackList.innerHTML = '<p class="no-data">No feedback available.</p>';
            return;
        }

        results.forEach(res => {
            const item = document.createElement('div');
            item.className = 'feedback-item';
            
            // Context info
            const course = DataStore.getCourses().find(c => c.id === res.courseId);
            const courseName = course ? course.name : res.courseId;
            const period = DataStore.getPeriods().find(p => p.id === res.periodId);
            const periodName = period ? period.name : res.periodId;

            item.innerHTML = `
                <div class="feedback-meta">
                    <strong>${courseName}</strong> 
                    <span class="text-muted"> | ${periodName} | ${res.submittedAt}</span>
                </div>
                <div class="feedback-content">
                    <p>"${res.comment}"</p>
                </div>
                <hr class="feedback-divider">
            `;
            feedbackList.appendChild(item);
        });
    }
});
