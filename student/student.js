/**
 * student.js
 * Student Dashboard Page Logic
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeDashboard();
});

/**
 * Initialize the student dashboard
 */
function initializeDashboard() {
    loadStudentProfile();
    loadStats();
    loadPendingEvaluations();
    loadEvaluationPeriodInfo();
}

/**
 * Load and display current student profile
 */
function loadStudentProfile() {
    const student = StudentDataStore.getCurrentStudent();
    
    if (!student) {
        console.error('No student logged in');
        return;
    }
    
    // Update welcome message
    const welcomeElement = document.querySelector('.student-welcome-message');
    if (welcomeElement) {
        const firstName = student.name.split(' ')[0];
        welcomeElement.textContent = `Welcome ${firstName}, 👋 Hey`;
    }
    
    // Update profile details
    const profileContent = document.querySelector('.student-profile-content');
    if (profileContent) {
        profileContent.innerHTML = `
            <p>${student.name}</p>
            <p>Student ID: ${student.id}</p>
            <p>Program: ${student.dept}</p>
            <p>Email: ${student.email}</p>
            <p>Section: ${student.section}</p>
        `;
    }
}

/**
 * Load and display student statistics
 */
function loadStats() {
    const student = StudentDataStore.getCurrentStudent();
    if (!student) return;
    
    const stats = StudentDataStore.getStudentStats(student.id);
    
    // Create stats container if it doesn't exist
    let statsContainer = document.querySelector('.student-stats-container');
    if (!statsContainer) {
        const mainContent = document.querySelector('.student-dashboard-main');
        const profileContainer = document.querySelector('.student-profile-detaile-container');
        
        if (mainContent && profileContainer) {
            statsContainer = document.createElement('div');
            statsContainer.className = 'student-stats-container';
            mainContent.insertBefore(statsContainer, profileContainer.nextSibling);
        }
    }
    
    if (statsContainer) {
        statsContainer.innerHTML = `
            <div class="stat-card pending-card">
                <div class="stat-icon">📝</div>
                <div class="stat-info">
                    <h3>Pending</h3>
                    <p class="stat-number">${stats.pending}</p>
                </div>
            </div>
            <div class="stat-card completed-card">
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <h3>Completed</h3>
                    <p class="stat-number">${stats.completed}</p>
                </div>
            </div>
            <div class="stat-card progress-card">
                <div class="stat-icon">📊</div>
                <div class="stat-info">
                    <h3>Progress</h3>
                    <p class="stat-number">${stats.completionPercentage}%</p>
                </div>
            </div>
        `;
    }
}

/**
 * Load and display pending evaluations
 */
function loadPendingEvaluations() {
    const student = StudentDataStore.getCurrentStudent();
    if (!student) return;
    
    const pendingEvaluations = StudentDataStore.getPendingEvaluations(student.id);
    const evaluationListContainer = document.querySelector('.evaluation-lists');
    
    if (!evaluationListContainer) return;
    
    if (pendingEvaluations.length === 0) {
        evaluationListContainer.innerHTML = `
            <div class="empty-state">
                <div class="empty-icon">🎉</div>
                <h3>All Done!</h3>
                <p>You have completed all your evaluations. Great job!</p>
                <a href="./completed-evaluations.html" class="view-completed-btn">View Completed Evaluations</a>
            </div>
        `;
        return;
    }
    
    evaluationListContainer.innerHTML = pendingEvaluations.map(evaluation => `
        <div class="evaluation-card" data-assignment-id="${evaluation.id}">
            <div class="evaluation-info">
                <p class="course-name">${evaluation.courseName}</p>
                <p class="teacher-name">${evaluation.teacherName}</p>
                <span class="department-badge">${evaluation.department}</span>
            </div>
            <a href="./evaluation-page.html?id=${evaluation.id}" class="evaluate-btn">Evaluate</a>
        </div>
    `).join('');
}

/**
 * Load and display evaluation period information
 */
function loadEvaluationPeriodInfo() {
    const activePeriod = StudentDataStore.getActivePeriod();
    
    // Create deadline banner if it doesn't exist
    let deadlineBanner = document.querySelector('.deadline-banner');
    if (!deadlineBanner) {
        const mainContent = document.querySelector('.student-dashboard-main');
        const welcomeMessage = document.querySelector('.student-welcome-message');
        
        if (mainContent && welcomeMessage) {
            deadlineBanner = document.createElement('div');
            deadlineBanner.className = 'deadline-banner';
            mainContent.insertBefore(deadlineBanner, welcomeMessage.nextSibling);
        }
    }
    
    if (deadlineBanner && activePeriod) {
        deadlineBanner.innerHTML = `
            <div class="deadline-content">
                <span class="deadline-icon">⏰</span>
                <div class="deadline-text">
                    <strong>Evaluation Period: ${activePeriod.name}</strong>
                    <p>Deadline: ${activePeriod.end}</p>
                </div>
            </div>
        `;
    } else if (deadlineBanner) {
        deadlineBanner.innerHTML = `
            <div class="deadline-content closed">
                <span class="deadline-icon">🔒</span>
                <div class="deadline-text">
                    <strong>No Active Evaluation Period</strong>
                    <p>Please check back when the next evaluation period begins.</p>
                </div>
            </div>
        `;
    }
}
