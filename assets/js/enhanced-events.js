// Enhanced Events JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Add category-based images to event cards
    const eventCards = document.querySelectorAll('.event-card');
    
    eventCards.forEach(card => {
        const imageDiv = card.querySelector('.event-image');
        if (imageDiv && !imageDiv.querySelector('img')) {
            // Get category from image class
            const categories = ['conference', 'workshop', 'seminar', 'meeting', 'party', 'other'];
            let category = 'other';
            
            categories.forEach(cat => {
                if (imageDiv.classList.contains(cat)) {
                    category = cat;
                }
            });
            
            // Create gradient overlay with pattern
            const pattern = createCategoryPattern(category);
            imageDiv.style.backgroundImage = pattern;
        }
    });
    
    // Enhanced hover effects
    eventCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
    
    // Smooth scrolling for Load More
    const loadMoreBtn = document.getElementById('loadMoreBtn');
    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function(e) {
            e.preventDefault();
            // Add loading state
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Loading...';
            this.disabled = true;
            
            // Simulate loading
            setTimeout(() => {
                this.innerHTML = '<i class="fas fa-arrow-down me-2"></i>Load More Events';
                this.disabled = false;
            }, 1500);
        });
    }
    
    // Search input enhancement
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                // Auto-submit after 1 second of no typing
                if (this.value.length > 2 || this.value.length === 0) {
                    document.getElementById('searchForm').submit();
                }
            }, 1000);
        });
    }
    
    // Animate elements on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    // Observe event cards
    eventCards.forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        observer.observe(card);
    });
});

function createCategoryPattern(category) {
    const patterns = {
        conference: `
            linear-gradient(135deg, #3b82f6 0%, #1e40af 100%),
            radial-gradient(circle at 25% 25%, rgba(255,255,255,0.1) 0%, transparent 50%),
            radial-gradient(circle at 75% 75%, rgba(255,255,255,0.05) 0%, transparent 50%)
        `,
        workshop: `
            linear-gradient(135deg, #f59e0b 0%, #d97706 100%),
            radial-gradient(circle at 30% 70%, rgba(255,255,255,0.1) 0%, transparent 50%),
            radial-gradient(circle at 70% 30%, rgba(255,255,255,0.05) 0%, transparent 50%)
        `,
        seminar: `
            linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%),
            radial-gradient(circle at 40% 60%, rgba(255,255,255,0.1) 0%, transparent 50%),
            radial-gradient(circle at 60% 40%, rgba(255,255,255,0.05) 0%, transparent 50%)
        `,
        meeting: `
            linear-gradient(135deg, #10b981 0%, #059669 100%),
            radial-gradient(circle at 20% 80%, rgba(255,255,255,0.1) 0%, transparent 50%),
            radial-gradient(circle at 80% 20%, rgba(255,255,255,0.05) 0%, transparent 50%)
        `,
        party: `
            linear-gradient(135deg, #ef4444 0%, #dc2626 100%),
            radial-gradient(circle at 50% 50%, rgba(255,255,255,0.1) 0%, transparent 60%),
            radial-gradient(circle at 25% 75%, rgba(255,255,255,0.05) 0%, transparent 40%)
        `,
        other: `
            linear-gradient(135deg, #6b7280 0%, #4b5563 100%),
            radial-gradient(circle at 35% 65%, rgba(255,255,255,0.1) 0%, transparent 50%),
            radial-gradient(circle at 65% 35%, rgba(255,255,255,0.05) 0%, transparent 50%)
        `
    };
    
    return patterns[category] || patterns.other;
}

// Add some visual enhancements
function addVisualEnhancements() {
    // Add pulse animation to availability indicators
    const urgentIndicators = document.querySelectorAll('.event-spots-indicator.warning, .event-spots-indicator.danger');
    urgentIndicators.forEach(indicator => {
        indicator.style.animation = 'pulse 2s infinite';
    });
    
    // Add subtle parallax to hero section if it exists
    const heroSection = document.querySelector('.hero-section');
    if (heroSection) {
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const parallax = scrolled * 0.5;
            heroSection.style.transform = `translateY(${parallax}px)`;
        });
    }
}

// Initialize enhancements
document.addEventListener('DOMContentLoaded', addVisualEnhancements);
