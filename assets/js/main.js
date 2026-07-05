// main.js - Core Javascript functionalities for SIPEKA

document.addEventListener('DOMContentLoaded', function() {
    
    // Sidebar Navigation Dropdowns
    const dropdownToggles = document.querySelectorAll('.menu-dropdown-toggle');
    
    dropdownToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            const parent = this.parentElement;
            
            // Toggle open class
            parent.classList.toggle('open');
            
            // Save state in localStorage to persist sidebar state across page loads
            const dropdownId = this.innerText.trim();
            if (parent.classList.contains('open')) {
                localStorage.setItem('submenu-' + dropdownId, 'open');
            } else {
                localStorage.setItem('submenu-' + dropdownId, 'closed');
            }
        });
        
        // Restore dropdown state
        const dropdownId = toggle.innerText.trim();
        const savedState = localStorage.getItem('submenu-' + dropdownId);
        if (savedState === 'open') {
            toggle.parentElement.classList.add('open');
        }
    });

    // Fade out alerts automatically after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000);
    });
});
