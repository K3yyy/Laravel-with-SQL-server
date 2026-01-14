// Hide loading when page fully loaded
window.addEventListener('load', function () {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.style.opacity = '0';
        setTimeout(() => {
            overlay.style.display = 'none';
        }, 400); // match transition duration
    }
});

// Show loading when filter form is submitted
document.getElementById('filterForm')?.addEventListener('submit', function () {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.style.display = 'flex';
        overlay.style.opacity = '1';
    }
});
