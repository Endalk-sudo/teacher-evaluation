/**
 * settings.js
 * Student Settings Page Logic
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeSettingsPage();
});

/**
 * Initialize the settings page
 */
function initializeSettingsPage() {
    loadStudentProfile();
    setupEventListeners();
}

/**
 * Load and display student profile
 */
function loadStudentProfile() {
    const student = StudentDataStore.getCurrentStudent();
    const settings = StudentDataStore.getSettings();
    
    if (!student) {
        console.error('No student logged in');
        return;
    }
    
    const mainContent = document.querySelector('.student-settings-main');
    if (!mainContent) return;
    
    mainContent.innerHTML = `
        <div class="settings-header">
            <h1>Account Settings</h1>
            <p class="header-subtitle">Manage your profile and preferences</p>
        </div>

        <!-- Profile Section -->
        <div class="settings-section">
            <div class="section-header">
                <h2>👤 Profile Information</h2>
            </div>
            <div class="section-content">
                <div class="profile-card">
                    <div class="profile-avatar">
                        <img src="../img/profile.png" alt="Profile" id="profile-image">
                        <button class="change-photo-btn" onclick="showPhotoMessage()">Change Photo</button>
                    </div>
                    <div class="profile-details">
                        <div class="detail-row">
                            <label>Full Name</label>
                            <span class="detail-value">${student.name}</span>
                        </div>
                        <div class="detail-row">
                            <label>Student ID</label>
                            <span class="detail-value">${student.id}</span>
                        </div>
                        <div class="detail-row">
                            <label>Email</label>
                            <span class="detail-value">${student.email}</span>
                        </div>
                        <div class="detail-row">
                            <label>Department</label>
                            <span class="detail-value">${student.dept}</span>
                        </div>
                        <div class="detail-row">
                            <label>Section</label>
                            <span class="detail-value">${student.section}</span>
                        </div>
                        <div class="detail-row">
                            <label>Status</label>
                            <span class="status-badge ${student.status.toLowerCase()}">${student.status}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Password Section -->
        <div class="settings-section">
            <div class="section-header">
                <h2>🔐 Change Password</h2>
            </div>
            <div class="section-content">
                <form class="password-form" id="password-form">
                    <div class="form-group">
                        <label for="current-password">Current Password</label>
                        <input type="password" id="current-password" name="currentPassword" placeholder="Enter current password" required>
                    </div>
                    <div class="form-group">
                        <label for="new-password">New Password</label>
                        <input type="password" id="new-password" name="newPassword" placeholder="Enter new password" required>
                        <span class="input-hint">Must be at least 8 characters</span>
                    </div>
                    <div class="form-group">
                        <label for="confirm-password">Confirm New Password</label>
                        <input type="password" id="confirm-password" name="confirmPassword" placeholder="Confirm new password" required>
                    </div>
                    <button type="submit" class="save-btn">Update Password</button>
                </form>
            </div>
        </div>

        <!-- Academic Info Section -->
        <div class="settings-section">
            <div class="section-header">
                <h2>🎓 Academic Information</h2>
            </div>
            <div class="section-content">
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Institution</span>
                        <span class="info-value">${settings.schoolName}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Academic Year</span>
                        <span class="info-value">${settings.currentAcademicYear}</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Current Semester</span>
                        <span class="info-value">${settings.currentSemester}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Help Section -->
        <div class="settings-section">
            <div class="section-header">
                <h2>❓ Help & Support</h2>
            </div>
            <div class="section-content">
                <div class="help-content">
                    <div class="help-item">
                        <h3>How to Complete an Evaluation</h3>
                        <ol>
                            <li>Go to your Dashboard or My Teachers page</li>
                            <li>Click "Evaluate" next to the teacher you want to evaluate</li>
                            <li>Rate each criterion by clicking the stars</li>
                            <li>Add optional comments for more detailed feedback</li>
                            <li>Click "Submit Evaluation" to complete</li>
                        </ol>
                    </div>
                    <div class="help-item">
                        <h3>Is My Feedback Anonymous?</h3>
                        <p>Yes! Your identity is completely hidden from teachers. They can only see aggregated ratings and comments without any identifying information.</p>
                    </div>
                    <div class="help-item">
                        <h3>Contact Support</h3>
                        <p>If you need assistance, please contact:</p>
                        <div class="contact-info">
                            <span>📧 support@uni.edu.et</span>
                            <span>📞 +251 11 123 4567</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Danger Zone -->
        <div class="settings-section danger-section">
            <div class="section-header">
                <h2>⚠️ Data Management</h2>
            </div>
            <div class="section-content">
                <p class="danger-warning">These actions affect your local data and cannot be undone.</p>
                <button class="danger-btn" onclick="confirmDataReset()">Reset All Data</button>
            </div>
        </div>
    `;
}

/**
 * Setup event listeners
 */
function setupEventListeners() {
    // Password form submission
    document.addEventListener('submit', function(e) {
        if (e.target.id === 'password-form') {
            e.preventDefault();
            handlePasswordChange();
        }
    });
}

/**
 * Handle password change
 */
function handlePasswordChange() {
    const currentPassword = document.getElementById('current-password').value;
    const newPassword = document.getElementById('new-password').value;
    const confirmPassword = document.getElementById('confirm-password').value;
    
    // Validation
    if (newPassword.length < 8) {
        showNotification('Password must be at least 8 characters', 'error');
        return;
    }
    
    if (newPassword !== confirmPassword) {
        showNotification('New passwords do not match', 'error');
        return;
    }
    
    // Mock password change (in real app, this would call an API)
    showNotification('Password updated successfully!', 'success');
    
    // Clear form
    document.getElementById('password-form').reset();
}

/**
 * Show notification
 */
function showNotification(message, type = 'info') {
    // Remove existing notification
    const existing = document.querySelector('.notification');
    if (existing) existing.remove();
    
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <span class="notification-icon">${type === 'success' ? '✅' : type === 'error' ? '❌' : 'ℹ️'}</span>
        <span class="notification-message">${message}</span>
    `;
    
    const mainContent = document.querySelector('.student-settings-main');
    if (mainContent) {
        mainContent.insertBefore(notification, mainContent.firstChild.nextSibling);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            notification.classList.add('fade-out');
            setTimeout(() => notification.remove(), 300);
        }, 5000);
    }
}

/**
 * Show photo change message
 */
function showPhotoMessage() {
    showNotification('Photo upload feature coming soon!', 'info');
}

/**
 * Confirm data reset
 */
function confirmDataReset() {
    if (confirm('Are you sure you want to reset all data? This will clear all evaluations and restore default data.')) {
        StudentDataStore.reset();
    }
}
