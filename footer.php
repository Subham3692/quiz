// quiz/admin/script.js
// Client-side interactions and confirmations
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 3 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 3000);
    });
    
    // Add form validation for category and banner
    const forms = document.querySelectorAll('.category-form, .banner-form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let valid = true;
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.style.borderColor = '#ef4444';
                    setTimeout(() => field.style.borderColor = '#cbd5e1', 2000);
                }
            });
            if (!valid) {
                e.preventDefault();
                alert('Please fill all required fields.');
            }
        });
    });
    
    // Sidebar active state handling
    const currentUrl = window.location.pathname;
    const navLinks = document.querySelectorAll('.nav-link:not(.disabled)');
    navLinks.forEach(link => {
        if (link.getAttribute('href') !== '#' && currentUrl.includes(link.getAttribute('href'))) {
            link.classList.add('active');
        }
    });
});