// sidebar.js - Include this on EVERY page that uses the sidebar

document.addEventListener('DOMContentLoaded', function() {
    initializeSidebar();
});

function initializeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const content = document.getElementById('content');
    const toggleSidebar = document.getElementById('toggleSidebar');
    
    // Check if elements exist
    if (!sidebar || !toggleSidebar) {
        console.log('Sidebar elements not found on this page');
        return;
    }

    // Load sidebar state from localStorage
    const sidebarState = localStorage.getItem('sidebarCollapsed');
    if (sidebarState === 'true') {
        sidebar.classList.add('collapsed');
        if (content) content.classList.add('expanded');
        
        // Update toggle icon
        const icon = toggleSidebar.querySelector('i');
        if (icon) {
            icon.classList.remove('bi-chevron-left');
            icon.classList.add('bi-chevron-right');
        }
    }

    // Mobile toggle
    const mobileToggle = document.querySelector(".toggle-btn");
    if (mobileToggle) {
        mobileToggle.addEventListener("click", function(){
            sidebar.classList.toggle("show");
        });
    }

    // Desktop sidebar collapse
    toggleSidebar.addEventListener('click', function() {
        sidebar.classList.toggle('collapsed');
        if (content) content.classList.toggle('expanded');
        
        // Save state to localStorage
        localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        
        // Change icon direction
        const icon = this.querySelector('i');
        if (sidebar.classList.contains('collapsed')) {
            icon.classList.remove('bi-chevron-left');
            icon.classList.add('bi-chevron-right');
        } else {
            icon.classList.remove('bi-chevron-right');
            icon.classList.add('bi-chevron-left');
        }
    });

    // Submenu functionality
    document.querySelectorAll('[data-bs-toggle="collapse"]').forEach(item => {
        item.addEventListener('click', function() {
            const icon = this.querySelector('.toggle-icon i');
            if (icon) {
                setTimeout(() => {
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target && target.classList.contains('show')) {
                        icon.classList.add('rotated');
                    } else {
                        icon.classList.remove('rotated');
                    }
                }, 300);
            }
        });
    });

    // Dark Mode Toggle
    const darkModeToggle = document.getElementById("darkModeToggle");
    const body = document.body;

    if (darkModeToggle) {
        // Load preference
        if (localStorage.getItem("darkMode") === "enabled") {
            body.classList.add("dark-mode");
            darkModeToggle.innerHTML = '<i class="bi bi-sun"></i> <span class="sidebar-text">Light Mode</span>';
        }

        darkModeToggle.addEventListener("click", () => {
            body.classList.toggle("dark-mode");

            if (body.classList.contains("dark-mode")) {
                localStorage.setItem("darkMode", "enabled");
                darkModeToggle.innerHTML = '<i class="bi bi-sun"></i> <span class="sidebar-text">Light Mode</span>';
            } else {
                localStorage.setItem("darkMode", "disabled");
                darkModeToggle.innerHTML = '<i class="bi bi-moon"></i> <span class="sidebar-text">Dark Mode</span>';
            }
        });
    }

    // Add tooltips for collapsed sidebar
    document.querySelectorAll('.nav-link').forEach(link => {
        if (!link.querySelector('.nav-link-tooltip')) {
            const text = link.querySelector('.nav-text').textContent;
            const tooltip = document.createElement('span');
            tooltip.className = 'nav-link-tooltip';
            tooltip.textContent = text;
            link.appendChild(tooltip);
        }
    });

    console.log('Sidebar initialized successfully');
}