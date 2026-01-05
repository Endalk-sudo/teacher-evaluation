/**
 * My Teachers Page Functionality
 * Handling search, filtering and UI states
 */
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('teacher-search');
    const filterBtns = document.querySelectorAll('.filter-btn');
    const teacherCards = document.querySelectorAll('.teacher-card');
    const pendingTotalBadge = document.querySelector('.pending-total');

    // Update pending count badge
    function updatePendingCount() {
        const pendingCount = Array.from(teacherCards).filter(card => {
            const courses = card.querySelectorAll('.course-row');
            const doneCourses = card.querySelectorAll('.course-row.done');
            return doneCourses.length < courses.length;
        }).length;
        
        if (pendingTotalBadge) {
            pendingTotalBadge.textContent = pendingCount;
            if (pendingCount === 0) {
                pendingTotalBadge.style.background = 'rgba(16, 185, 129, 0.2)';
                pendingTotalBadge.style.color = '#10b981';
            }
        }
    }

    // Filter Logic
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const filter = this.dataset.filter;
            
            // UI Update
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            // Card Filter
            teacherCards.forEach(card => {
                const status = card.dataset.status; // 'pending' or 'completed'
                
                let showByFilter = false;
                if (filter === 'all') showByFilter = true;
                else if (filter === status) showByFilter = true;

                if (showByFilter) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });

    // Search Logic
    searchInput.addEventListener('input', function() {
        const term = this.value.toLowerCase().trim();
        const activeFilter = document.querySelector('.filter-btn.active').dataset.filter;

        teacherCards.forEach(card => {
            const teacherName = card.querySelector('h3').textContent.toLowerCase();
            const courseNames = Array.from(card.querySelectorAll('.c-name')).map(el => el.textContent.toLowerCase());
            const courseCodes = Array.from(card.querySelectorAll('.c-code')).map(el => el.textContent.toLowerCase());
            const status = card.dataset.status;

            const matchesSearch = teacherName.includes(term) || 
                                courseNames.some(name => name.includes(term)) ||
                                courseCodes.some(code => code.includes(term));
            
            const matchesFilter = (activeFilter === 'all' || activeFilter === status);

            if (matchesSearch && matchesFilter) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    });

    // Initialize
    updatePendingCount();
});
