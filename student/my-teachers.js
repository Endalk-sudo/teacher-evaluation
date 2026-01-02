document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('teacher-search');
    const teacherCards = document.querySelectorAll('.teacher-card');

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            
            teacherCards.forEach(card => {
                const name = card.querySelector('h3').textContent.toLowerCase();
                const department = card.querySelector('.teacher-details').textContent.toLowerCase();
                const courses = card.querySelector('.course-eval-list').textContent.toLowerCase();
                
                if (name.includes(query) || department.includes(query) || courses.includes(query)) {
                    card.style.display = '';
                    card.style.animation = 'fadeIn 0.3s ease-out';
                } else {
                    card.style.display = 'none';
                }
            });

            // Check if any cards are visible
            const noResults = document.querySelector('.no-results-message');
            const visibleCards = Array.from(teacherCards).filter(c => c.style.display !== 'none');
            
            if (visibleCards.length === 0) {
                if (!noResults) {
                    const message = document.createElement('div');
                    message.className = 'no-results-message';
                    message.style.textAlign = 'center';
                    message.style.padding = '40px';
                    message.style.width = '100%';
                    message.style.gridColumn = '1 / -1';
                    message.innerHTML = '<p style="color: #64748b; font-style: italic;">No teachers or courses found matching your search.</p>';
                    document.querySelector('.teachers-grid').appendChild(message);
                }
            } else if (noResults) {
                noResults.remove();
            }
        });
    }
});
