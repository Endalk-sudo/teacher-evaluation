/**
 * teacher/dashboard.js
 * Teacher Dashboard Logic
 */

document.addEventListener('DOMContentLoaded', () => {
    // Mock Logged In Teacher
    const TEACHER_ID = "INS-001"; 

    // Initialize View
    initDashboard();

    function initDashboard() {
        const teacherCourses = DataStore.getCourses().filter(c => c.teacherId === TEACHER_ID);
        const results = DataStore.getEvaluationResults().filter(r => r.teacherId === TEACHER_ID);
        
        // Stats Calculation
        const totalCourses = teacherCourses.length;
        const totalEvaluations = results.length;
        
        let averageRating = 0;
        if(totalEvaluations > 0) {
            let sumAvgRatings = 0;
            results.forEach(res => {
                // Calculate average of ratings within a single result
                const ratings = Object.values(res.ratings);
                const resultAvg = ratings.reduce((a, b) => a + b, 0) / ratings.length;
                sumAvgRatings += resultAvg;
            });
            averageRating = (sumAvgRatings / totalEvaluations).toFixed(1);
        }

        // Render Stats
        document.getElementById('stats-courses').textContent = totalCourses;
        document.getElementById('stats-students').textContent = totalEvaluations; // Count of submitted evaluations
        document.getElementById('stats-rating').textContent = averageRating;

        // Render Recent Feedback
        renderRecentFeedback(results);
    }

    function renderRecentFeedback(results) {
        const feedbackList = document.getElementById('recent-feedback-list');
        feedbackList.innerHTML = '';

        if (results.length === 0) {
            feedbackList.innerHTML = '<p class="no-data">No feedback received yet.</p>';
            return;
        }

        // Sort by date descending (assuming submittedAt is YYYY-MM-DD or comparable)
        const sortedResults = [...results].sort((a, b) => new Date(b.submittedAt) - new Date(a.submittedAt));
        
        // Take top 3
        const recent = sortedResults.slice(0, 3);

        recent.forEach(res => {
            const card = document.createElement('div');
            card.className = 'feedback-card';
            
            // Find course name
            const course = DataStore.getCourses().find(c => c.id === res.courseId);
            const courseName = course ? course.name : res.courseId;

            card.innerHTML = `
                <div class="feedback-header">
                    <span class="course-badge">${courseName}</span>
                    <span class="feedback-date">${res.submittedAt}</span>
                </div>
                <p class="feedback-text">"${res.comment}"</p>
            `;
            feedbackList.appendChild(card);
        });
    }
});
