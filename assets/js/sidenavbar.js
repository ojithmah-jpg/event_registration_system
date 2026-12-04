
const sidebar = document.getElementById('adminSidebar');
const openBtn = document.getElementById('openSidebar');
const closeBtn = document.getElementById('closeSidebar');
const overlay = document.getElementById('sidebarOverlay');

// Open sidebar
openBtn.addEventListener('click', () => {
    sidebar.classList.add('show');
    overlay.classList.add('show');
});

// Close sidebar
function closeSidebar() {
    sidebar.classList.remove('show');
    overlay.classList.remove('show');
}

closeBtn.addEventListener('click', closeSidebar);
overlay.addEventListener('click', closeSidebar);

// Active menu selection for UI demonstration
document.querySelectorAll('.sidebar-link').forEach(link => {
    link.addEventListener('click', function () {
        document.querySelectorAll('.sidebar-link')
            .forEach(item => item.classList.remove('active'));

        this.classList.add('active');

        if (window.innerWidth <= 768) {
            closeSidebar();
        }
    });
});
