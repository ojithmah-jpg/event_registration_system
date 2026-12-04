
<!-- EVENTIQ ADMIN SIDEBAR -->

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<link rel="stylesheet" href="../assets/css/admin_sidenavbar.css">

<aside class="admin-sidebar" id="adminSidebar">

    <!-- BRAND -->
    <div class="sidebar-brand">

        <div class="brand-logo">E</div>

        <div class="brand-info">
            <h4>EventiQ</h4>
            <span>ADMINISTRATION</span>
        </div>

        <button class="close-sidebar" id="closeSidebar">
            <i class="bi bi-x-lg"></i>
        </button>

    </div>

    <!-- MENU -->
    <div class="sidebar-menu-wrapper">

        <p class="menu-label">MAIN MENU</p>

        <nav class="sidebar-navigation">

            <a href="/event-registration-system/admin/admin_dashboard.php"class="sidebar-link active">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard</span>
            </a>
<a href="/event-registration-system/admin/admin_createevent.php" class="sidebar-link">
    <i class="bi bi-qr-code-scan"></i>
    <span>Manage Event</span>
</a>
            <a href="/event-registration-system/admin/admin_viewregistration.php" class="sidebar-link">
                <i class="bi bi-clipboard-check"></i>
                <span>Registrations</span>
            </a>

            <a href="/event-registration-system/admin/admin_viewparticipant.php" class="sidebar-link">
                <i class="bi bi-people"></i>
                <span>Participants</span>
            </a>

            

<a href="/event-registration-system/admin/admin_qrscanner.php" class="sidebar-link">
    <i class="bi bi-qr-code-scan"></i>
    <span>QR Attendance</span>
</a>

<a href="/event-registration-system/admin/admin_generatecert.php" class="sidebar-link">
                <i class="bi bi-award"></i>
                <span>Certificates Generation</span>
            </a>


<a href="/event-registration-system/admin/admin_certificate.php" class="sidebar-link">
                <i class="bi bi-award"></i>
                <span>Certificates</span>
            </a>

            <a href="/event-registration-system/admin/admin_summery.php" class="sidebar-link">
                <i class="bi bi-bar-chart-line"></i>
                <span>Reports & Analytics</span>
            </a>

        </nav>

        <p class="menu-label preferences-label">PREFERENCES</p>

        <nav class="sidebar-navigation">

           

            <a href="/event-registration-system/admin/admin_help.php" class="sidebar-link">
                <i class="bi bi-question-circle"></i>
                <span>Help & Support</span>
            </a>

        </nav>

    </div>

    <!-- PROFILE -->
    <div class="sidebar-profile">

        <div class="profile-avatar">
            <i class="bi bi-person-fill"></i>
        </div>

        <div class="profile-details">
            <h6>Administrator</h6>
            <span>System Admin</span>
        </div>

        <a href="admin_login.php" class="logout-btn" title="Logout">
    <i class="bi bi-box-arrow-right"></i>
</a>
    </div>

</aside>

<!-- MOBILE MENU BUTTON -->
<button class="mobile-menu-btn" id="openSidebar">
    <i class="bi bi-list"></i>
</button>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<script src="../assets/js/admin-sidebar.js"></script>
