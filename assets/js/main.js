// RESHIRE - Main JavaScript

// Toast notification
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type} p-4 rounded-xl shadow-lg flex items-center space-x-3 z-50`;

    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        info: 'circle',
        warning: 'triangle'
    };

    toast.innerHTML = `
        <i class="fas fa-${icons[type]} text-xl"></i>
        <span>${message}</span>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Mobile menu toggle
function toggleMobileMenu() {
    const menu = document.getElementById('mobileMenu');
    if (menu) {
        menu.classList.toggle('hidden');
    }
}

// Close mobile menu when a link is clicked
function closeMobileMenuOnLinkClick() {
    const mobileMenu = document.getElementById('mobileMenu');
    if (!mobileMenu) return;

    const mobileLinks = mobileMenu.querySelectorAll('a');
    mobileLinks.forEach(link => {
        link.addEventListener('click', function() {
            mobileMenu.classList.add('hidden');
        });
    });
}

// Smooth scroll to section
function scrollToSection(sectionId) {
    const section = document.getElementById(sectionId);
    if (section) {
        section.scrollIntoView({ behavior: 'smooth' });
    }
}

// Navbar scroll effect
function initNavbar() {
    const navbar = document.getElementById('navbar');
    if (!navbar) return;

    window.addEventListener('scroll', function() {
        if (window.scrollY > 50) {
            navbar.classList.add('shadow-lg');
            navbar.classList.add('bg-white');
            navbar.classList.add('border-b');
            navbar.classList.add('border-brand-border-gray');
        } else {
            navbar.classList.remove('shadow-lg');
            navbar.classList.remove('bg-white');
            navbar.classList.remove('border-b');
            navbar.classList.remove('border-brand-border-gray');
        }
    });
}

// Intersection Observer for scroll animations
function initAnimations() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-slide-up');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('section').forEach(section => {
        observer.observe(section);
    });
}

// DOM Ready
document.addEventListener('DOMContentLoaded', function() {
    // Only run initNavbar if not on dashboard/admin pages
    if (!document.body.classList.contains('admin-body')) {
        initNavbar();
        initAnimations();
        closeMobileMenuOnLinkClick();
    }
});

// Export functions
window.showToast = showToast;
window.toggleMobileMenu = toggleMobileMenu;
window.scrollToSection = scrollToSection;
window.selectPlan = selectPlan;

// Store selected plan and redirect to payment
function selectPlan(plan) {
    localStorage.setItem('selectedPlan', plan);
}