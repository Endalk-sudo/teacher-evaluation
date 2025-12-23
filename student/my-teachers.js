/**
 * my-teachers.js
 * My Teachers Page Logic
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeMyTeachersPage();
});

/**
 * Initialize the My Teachers page
 */
function initializeMyTeachersPage() {
    loadTeachersList();
    updatePageHeader();
}

/**
 * Update page header with student info
 */
function updatePageHeader() {
    const student = StudentDataStore.getCurrentStudent();
    if (!student) return;
    
    const header = document.querySelector('.evaluation-list-container h3');
    if (header) {
        const stats = StudentDataStore.getStudentStats(student.id);
        header.innerHTML = `
            My Teachers & Evaluations
            <span class="header-stats">(${stats.pending} pending, ${stats.completed} completed)</span>
        `;
    }
}

/**
 * Load and display teachers list
 */
function loadTeachersList() {
    const student = StudentDataStore.getCurrentStudent();
    if (!student) return;
    
    const allAssignments = StudentDataStore.getStudentAssignments(student.id);
    const evaluationListContainer = document.querySelector('.evaluation-lists');
    
    if (!evaluationListContainer) return;
    
    if (allAssignments.length === 0) {
        evaluationListContainer.innerHTML = `
            <div class="empty-state">
                <div class="empty-icon">📚</div>
                <h3>No Courses Assigned</h3>
                <p>You don't have any courses assigned for evaluation yet.</p>
            </div>
        `;
        return;
    }
    
    // Enrich assignments with course and teacher info
    const enrichedAssignments = allAssignments.map(a => {
        const course = StudentDataStore.getCourseById(a.courseId);
        const teacher = StudentDataStore.getUserById(a.teacherId);
        return {
            ...a,
            courseName: course ? course.name : 'Unknown Course',
            teacherName: teacher ? teacher.name : 'Unknown Teacher',
            department: course ? course.dept : '',
            teacherEmail: teacher ? teacher.email : ''
        };
    });
    
    // Sort: pending first, then completed
    enrichedAssignments.sort((a, b) => {
        if (a.status === 'Pending' && b.status === 'Completed') return -1;
        if (a.status === 'Completed' && b.status === 'Pending') return 1;
        return 0;
    });
    
    evaluationListContainer.innerHTML = enrichedAssignments.map(assignment => {
        const isPending = assignment.status === 'Pending';
        const statusClass = isPending ? 'status-pending' : 'status-completed';
        const statusText = isPending ? 'Pending' : 'Completed';
        const statusIcon = isPending ? '⏳' : '✅';
        
        return `
            <div class="teacher-card ${statusClass}" data-assignment-id="${assignment.id}">
                <div class="teacher-info">
                    <div class="teacher-header">
                        <h4 class="teacher-name">${assignment.teacherName}</h4>
                        <span class="status-badge ${statusClass}">${statusIcon} ${statusText}</span>
                    </div>
                    <p class="course-name">${assignment.courseName}</p>
                    <div class="teacher-meta">
                        <span class="department-badge">${assignment.department}</span>
                    </div>
                </div>
                <div class="teacher-actions">
                    ${isPending 
                        ? `<a href="./evaluation-page.html?id=${assignment.id}" class="evaluate-btn">Evaluate Now</a>`
                        : `<a href="./completed-evaluations.html?highlight=${assignment.id}" class="view-btn">View Evaluation</a>`
                    }
                </div>
            </div>
        `;
    }).join('');
}
