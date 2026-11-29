/**
 * Laundry Management System - Core JavaScript
 * Theme: "Fresh Laundry / Premium Clean"
 * Handles responsive sidebar toggling, UI interactions, and helpers.
 */

document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    // 1. Mobile & Tablet Sidebar Drawer Toggle
    const appContainer = document.getElementById('appContainer');
    const sidebar = document.getElementById('appSidebar');
    const sidebarToggleBtn = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    function openMobileSidebar() {
        if (sidebar) sidebar.classList.add('show');
        if (sidebarOverlay) sidebarOverlay.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeMobileSidebar() {
        if (sidebar) sidebar.classList.remove('show');
        if (sidebarOverlay) sidebarOverlay.classList.remove('show');
        document.body.style.overflow = '';
    }

    if (sidebarToggleBtn) {
        sidebarToggleBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            if (sidebar && sidebar.classList.contains('show')) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }
        });
    }

    // Close mobile sidebar when clicking the backdrop overlay
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function () {
            closeMobileSidebar();
        });
    }

    // Close on Escape key press
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('show')) {
            closeMobileSidebar();
        }
    });

    // Handle window resize cleanly
    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992 && sidebar && sidebar.classList.contains('show')) {
            closeMobileSidebar();
        }
    });

    // 2. Password Visibility Toggle (Login Page)
    const togglePasswordBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');

    if (togglePasswordBtn && passwordInput && eyeIcon) {
        togglePasswordBtn.addEventListener('click', function () {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            eyeIcon.classList.toggle('fa-eye', !isPassword);
            eyeIcon.classList.toggle('fa-eye-slash', isPassword);
        });
    }

    // 3. Demo Credentials Quick Fill Helper (Login Page)
    const fillDemoBtn = document.getElementById('fillDemoCredentials');
    const emailInput = document.getElementById('email');

    if (fillDemoBtn && emailInput && passwordInput) {
        fillDemoBtn.addEventListener('click', function () {
            emailInput.value = 'admin@laundry.com';
            passwordInput.value = 'Admin@123';

            emailInput.focus();
            emailInput.classList.add('is-valid');
            passwordInput.classList.add('is-valid');
            setTimeout(function () {
                emailInput.classList.remove('is-valid');
                passwordInput.classList.remove('is-valid');
            }, 1200);
        });
    }

    // 4. Auto-dismiss alerts after 5 seconds
    const autoAlerts = document.querySelectorAll('.alert.alert-dismissible');
    autoAlerts.forEach(function (alert) {
        setTimeout(function () {
            if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                try {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                } catch (e) {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 250);
                }
            } else {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 250);
            }
        }, 5000);
    });

    // 5. Initialize Bootstrap Tooltips if available
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(function (tooltipTriggerEl) {
            new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
});
