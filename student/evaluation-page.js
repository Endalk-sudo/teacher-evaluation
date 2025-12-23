/**
 * evaluation-page.js
 * Evaluation Form Page Logic
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeEvaluationPage();
});

// Store ratings for each criterion
let currentRatings = {};

/**
 * Initialize the evaluation page
 */
function initializeEvaluationPage() {
    const assignmentId = getAssignmentIdFromURL();
    
    if (!assignmentId) {
        showError('No evaluation selected. Please go back and select a teacher to evaluate.');
        return;
    }
    
    const assignment = StudentDataStore.getAssignmentById(assignmentId);
    
    if (!assignment) {
        showError('Evaluation not found. Please go back and try again.');
        return;
    }
    
    if (assignment.status === 'Completed') {
        showError('You have already completed this evaluation.');
        return;
    }
    
    loadAssignmentInfo(assignment);
    loadEvaluationCriteria();
    setupFormSubmission(assignment);
}

/**
 * Get assignment ID from URL parameters
 */
function getAssignmentIdFromURL() {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get('id');
}

/**
 * Show error message
 */
function showError(message) {
    const main = document.querySelector('.student-evaluation-main');
    if (main) {
        main.innerHTML = `
            <div class="error-container">
                <div class="error-icon">⚠️</div>
                <h2>Error</h2>
                <p>${message}</p>
                <a href="./student.html" class="back-btn">Back to Dashboard</a>
            </div>
        `;
    }
}

/**
 * Load assignment information
 */
function loadAssignmentInfo(assignment) {
    const heading = document.querySelector('.student-evaluation-main h1');
    if (heading) {
        heading.textContent = `Evaluate: ${assignment.teacherName}`;
    }
    
    // Add course info
    const form = document.querySelector('.evaluation-form');
    if (form) {
        const courseInfo = document.createElement('div');
        courseInfo.className = 'course-info-banner';
        courseInfo.innerHTML = `
            <div class="course-details">
                <span class="course-label">Course:</span>
                <span class="course-value">${assignment.courseName}</span>
            </div>
            <div class="course-details">
                <span class="course-label">Department:</span>
                <span class="course-value">${assignment.department}</span>
            </div>
        `;
        form.insertBefore(courseInfo, form.firstChild);
    }
    
    // Add privacy notice
    addPrivacyNotice();
}

/**
 * Add privacy notice to the form
 */
function addPrivacyNotice() {
    const form = document.querySelector('.evaluation-form');
    if (form) {
        const privacyNotice = document.createElement('div');
        privacyNotice.className = 'privacy-notice';
        privacyNotice.innerHTML = `
            <span class="privacy-icon">🔒</span>
            <div class="privacy-text">
                <strong>Your feedback is anonymous</strong>
                <p>Your identity will not be revealed to the teacher. Please provide honest and constructive feedback.</p>
            </div>
        `;
        form.insertBefore(privacyNotice, form.firstChild);
    }
}

/**
 * Load evaluation criteria from DataStore
 */
function loadEvaluationCriteria() {
    const criteria = StudentDataStore.getCriteria();
    const form = document.querySelector('.evaluation-form');
    
    if (!form || !criteria.length) return;
    
    // Find or create criteria container
    let criteriaContainer = document.querySelector('.criteria-container');
    if (!criteriaContainer) {
        criteriaContainer = document.createElement('div');
        criteriaContainer.className = 'criteria-container';
        
        // Insert before the comment section
        const commentSection = document.querySelector('.comment-section');
        if (commentSection) {
            form.insertBefore(criteriaContainer, commentSection);
        } else {
            form.appendChild(criteriaContainer);
        }
    }
    
    // Build criteria sections
    criteriaContainer.innerHTML = criteria.map(criterion => `
        <div class="form-section rating-section" data-criterion-id="${criterion.id}">
            <h2>${criterion.title}</h2>
            <p class="criterion-description">${criterion.description}</p>
            <div class="star-rating" data-criterion="${criterion.id}">
                ${[5, 4, 3, 2, 1].map(value => `
                    <input type="radio" id="${criterion.id}-${value}" name="${criterion.id}" value="${value}">
                    <label for="${criterion.id}-${value}" class="star-label" data-value="${value}">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512" class="star-icon">
                            <path d="M316.9 18C311.6 7 300.4 0 288.1 0s-23.4 7-28.8 18L195 150.3 51.4 171.5c-12 1.8-22 10.2-25.7 21.7s-.7 24.2 7.9 32.7L137.8 329 113.2 474.7c-2 12 3 24.2 12.9 31.3s23 8 33.8 2.3l128.3-68.5 128.3 68.5c10.8 5.7 23.9 4.9 33.8-2.3s14.9-19.3 12.9-31.3L searching438.5 329 542.7 225.9c8.6-8.4 11.6-21.1 7.9-32.7s-13.7-19.9-25.7-21.7L searching380.3 150.3 316.9 18z"/>
                        </svg>
                    </label>
                `).join('')}
            </div>
            <p class="rating-text">Click to rate</p>
        </div>
    `).join('');
    
    // Setup star rating interactions
    setupStarRatings();
}

/**
 * Setup star rating interactions
 */
function setupStarRatings() {
    const starRatings = document.querySelectorAll('.star-rating');
    
    starRatings.forEach(ratingContainer => {
        const criterionId = ratingContainer.dataset.criterion;
        const labels = ratingContainer.querySelectorAll('.star-label');
        const inputs = ratingContainer.querySelectorAll('input[type="radio"]');
        const ratingText = ratingContainer.parentElement.querySelector('.rating-text');
        
        // Initialize currentRatings
        currentRatings[criterionId] = 0;
        
        labels.forEach(label => {
            const value = parseInt(label.dataset.value);
            
            // Hover effect
            label.addEventListener('mouseenter', () => {
                highlightStars(labels, value);
            });
            
            // Click to select
            label.addEventListener('click', () => {
                currentRatings[criterionId] = value;
                highlightStars(labels, value, true);
                updateRatingText(ratingText, value);
                
                // Check corresponding radio
                inputs.forEach(input => {
                    if (parseInt(input.value) === value) {
                        input.checked = true;
                    }
                });
            });
        });
        
        // Reset on mouse leave if not selected
        ratingContainer.addEventListener('mouseleave', () => {
            const selectedValue = currentRatings[criterionId];
            highlightStars(labels, selectedValue, true);
        });
    });
}

/**
 * Highlight stars up to the specified value
 */
function highlightStars(labels, value, permanent = false) {
    labels.forEach(label => {
        const labelValue = parseInt(label.dataset.value);
        if (labelValue <= value) {
            label.classList.add('active');
            if (permanent) {
                label.classList.add('selected');
            }
        } else {
            label.classList.remove('active');
            if (permanent) {
                label.classList.remove('selected');
            }
        }
    });
}

/**
 * Update rating text display
 */
function updateRatingText(element, value) {
    const ratingLabels = {
        1: 'Poor',
        2: 'Fair',
        3: 'Good',
        4: 'Very Good',
        5: 'Excellent'
    };
    
    if (element && value > 0) {
        element.textContent = `${value}/5 - ${ratingLabels[value]}`;
        element.classList.add('rated');
    }
}

/**
 * Setup form submission
 */
function setupFormSubmission(assignment) {
    const form = document.querySelector('.evaluation-form');
    const submitBtn = document.querySelector('.submit-evaluation-btn');
    
    if (!form || !submitBtn) return;
    
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        handleSubmission(assignment);
    });
}

/**
 * Handle form submission
 */
function handleSubmission(assignment) {
    // Validate all criteria are rated
    const criteria = StudentDataStore.getCriteria();
    const missingRatings = criteria.filter(c => !currentRatings[c.id] || currentRatings[c.id] === 0);
    
    if (missingRatings.length > 0) {
        showValidationError(`Please rate all criteria. Missing: ${missingRatings.map(c => c.title).join(', ')}`);
        return;
    }
    
    // Get comment
    const commentTextarea = document.querySelector('textarea[name="comments"]');
    const comment = commentTextarea ? commentTextarea.value.trim() : '';
    
    // Submit evaluation
    const success = StudentDataStore.submitEvaluation(assignment.id, currentRatings, comment);
    
    if (success) {
        showSuccessMessage();
    } else {
        showValidationError('Failed to submit evaluation. Please try again.');
    }
}

/**
 * Show validation error
 */
function showValidationError(message) {
    // Remove existing error
    const existingError = document.querySelector('.validation-error');
    if (existingError) {
        existingError.remove();
    }
    
    const form = document.querySelector('.evaluation-form');
    const submitBtn = document.querySelector('.submit-evaluation-btn');
    
    if (form && submitBtn) {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'validation-error';
        errorDiv.innerHTML = `<span class="error-icon">⚠️</span> ${message}`;
        form.insertBefore(errorDiv, submitBtn);
        
        // Scroll to error
        errorDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            errorDiv.remove();
        }, 5000);
    }
}

/**
 * Show success message and redirect
 */
function showSuccessMessage() {
    const main = document.querySelector('.student-evaluation-main');
    if (main) {
        main.innerHTML = `
            <div class="success-container">
                <div class="success-animation">
                    <div class="checkmark">✓</div>
                </div>
                <h2>Thank You!</h2>
                <p>Your evaluation has been submitted successfully.</p>
                <p class="success-note">Your feedback helps improve teaching quality.</p>
                <div class="success-actions">
                    <a href="./student.html" class="primary-btn">Back to Dashboard</a>
                    <a href="./completed-evaluations.html" class="secondary-btn">View All Evaluations</a>
                </div>
            </div>
        `;
    }
}
