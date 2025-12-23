/**
 * completed-evaluations.js
 * Completed Evaluations Page Logic
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeCompletedEvaluationsPage();
});

/**
 * Initialize the completed evaluations page
 */
function initializeCompletedEvaluationsPage() {
    loadCompletedEvaluations();
    checkForSuccessMessage();
}

/**
 * Check for and display success message from URL params
 */
function checkForSuccessMessage() {
    const urlParams = new URLSearchParams(window.location.search);
    const success = urlParams.get('success');
    
    if (success === 'true') {
        showToast('Evaluation submitted successfully!', 'success');
        // Clean URL
        window.history.replaceState({}, document.title, window.location.pathname);
    }
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info') {
    // Remove existing toast
    const existingToast = document.querySelector('.toast-notification');
    if (existingToast) {
        existingToast.remove();
    }
    
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    toast.innerHTML = `
        <span class="toast-icon">${type === 'success' ? '✅' : 'ℹ️'}</span>
        <span class="toast-message">${message}</span>
        <button class="toast-close" onclick="this.parentElement.remove()">×</button>
    `;
    
    document.body.appendChild(toast);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        toast.classList.add('toast-hide');
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

/**
 * Load and display completed evaluations
 */
function loadCompletedEvaluations() {
    const student = StudentDataStore.getCurrentStudent();
    if (!student) return;
    
    const completedEvaluations = StudentDataStore.getCompletedEvaluations(student.id);
    const mainContent = document.querySelector('.student-completed-main');
    
    if (!mainContent) return;
    
    // Clear existing content and rebuild
    mainContent.innerHTML = `
        <div class="completed-header">
            <h1>Completed Evaluations</h1>
            <p class="header-subtitle">Review your submitted evaluations</p>
        </div>
        <div class="completed-stats">
            <div class="stat-item">
                <span class="stat-value">${completedEvaluations.length}</span>
                <span class="stat-label">Total Submitted</span>
            </div>
        </div>
        <div class="completed-list" id="completed-list"></div>
    `;
    
    const completedList = document.getElementById('completed-list');
    
    if (completedEvaluations.length === 0) {
        completedList.innerHTML = `
            <div class="empty-state">
                <div class="empty-icon">📋</div>
                <h3>No Evaluations Yet</h3>
                <p>You haven't completed any evaluations yet.</p>
                <a href="./student.html" class="action-btn">Go to Dashboard</a>
            </div>
        `;
        return;
    }
    
    // Sort by date (most recent first)
    completedEvaluations.sort((a, b) => new Date(b.submittedAt) - new Date(a.submittedAt));
    
    completedList.innerHTML = completedEvaluations.map(evaluation => {
        const averageRating = calculateAverageRating(evaluation.ratings);
        const criteria = StudentDataStore.getCriteria();
        
        return `
            <div class="completed-card" data-evaluation-id="${evaluation.id}">
                <div class="card-header">
                    <div class="teacher-info">
                        <h3>${evaluation.teacherName}</h3>
                        <p class="course-name">${evaluation.courseName}</p>
                        <span class="department-badge">${evaluation.department}</span>
                    </div>
                    <div class="rating-summary">
                        <div class="average-rating">
                            <span class="rating-value">${averageRating.toFixed(1)}</span>
                            <span class="rating-max">/5</span>
                        </div>
                        <div class="stars-display">
                            ${generateStarsDisplay(averageRating)}
                        </div>
                    </div>
                </div>
                
                <div class="card-details">
                    <div class="ratings-breakdown">
                        ${criteria.map(c => `
                            <div class="rating-item">
                                <span class="rating-label">${c.title}</span>
                                <span class="rating-stars">${generateStarsDisplay(evaluation.ratings[c.id] || 0)}</span>
                                <span class="rating-num">${evaluation.ratings[c.id] || '-'}/5</span>
                            </div>
                        `).join('')}
                    </div>
                    
                    ${evaluation.comment ? `
                        <div class="comment-section">
                            <h4>Your Comment</h4>
                            <p class="comment-text">"${evaluation.comment}"</p>
                        </div>
                    ` : ''}
                    
                    <div class="submission-info">
                        <span class="submission-date">📅 Submitted on ${formatDate(evaluation.submittedAt)}</span>
                        <span class="anonymous-badge">🔒 Anonymous Submission</span>
                    </div>
                </div>
                
                <button class="toggle-details-btn" onclick="toggleCardDetails(this)">
                    <span class="btn-text">View Details</span>
                    <span class="btn-icon">▼</span>
                </button>
            </div>
        `;
    }).join('');
}

/**
 * Calculate average rating from ratings object
 */
function calculateAverageRating(ratings) {
    const values = Object.values(ratings);
    if (values.length === 0) return 0;
    const sum = values.reduce((acc, val) => acc + val, 0);
    return sum / values.length;
}

/**
 * Generate stars display HTML
 */
function generateStarsDisplay(rating) {
    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 >= 0.5;
    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    
    let starsHtml = '';
    
    // Full stars
    for (let i = 0; i < fullStars; i++) {
        starsHtml += '<span class="star full">★</span>';
    }
    
    // Half star
    if (hasHalfStar) {
        starsHtml += '<span class="star half">★</span>';
    }
    
    // Empty stars
    for (let i = 0; i < emptyStars; i++) {
        starsHtml += '<span class="star empty">☆</span>';
    }
    
    return starsHtml;
}

/**
 * Format date string
 */
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-US', options);
}

/**
 * Toggle card details visibility
 */
function toggleCardDetails(button) {
    const card = button.closest('.completed-card');
    const details = card.querySelector('.card-details');
    const btnText = button.querySelector('.btn-text');
    const btnIcon = button.querySelector('.btn-icon');
    
    if (details.classList.contains('expanded')) {
        details.classList.remove('expanded');
        btnText.textContent = 'View Details';
        btnIcon.textContent = '▼';
    } else {
        details.classList.add('expanded');
        btnText.textContent = 'Hide Details';
        btnIcon.textContent = '▲';
    }
}
