
<?php
require_once __DIR__ . '/admin_auth.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | EventIQ</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Custom CSS -->
   <link rel="stylesheet" href="/event-registration-system/assets/css/admin_dashboard.css">
</head>

<body>

<?php include '../includes/admin_sidenavbar.php'; ?>

<div class="main-content">

    <!-- TOP HEADER -->
    <div class="dashboard-header">
        <div>
            <h2>Admin Dashboard</h2>
            <p>Welcome back! Manage your events and monitor activities.</p>
        </div>

        <div class="header-actions">
            <button class="notification-btn" type="button" aria-label="Notifications">
                <i class="bi bi-bell"></i>
            </button>

            <div class="admin-profile">
                <div class="profile-avatar">A</div>
                <div>
                    <h6>Administrator</h6>
                    <span>System Admin</span>
                </div>
            </div>
        </div>
    </div>

    <!-- PAGE TITLE -->
    <div class="section-heading">
        <div>
            <h4>Dashboard Overview</h4>
            <p>Overview of your event management system.</p>
        </div>

        <a href="admin_event.php" class="add-event-btn">
            <i class="bi bi-plus-lg"></i>
            Create Certificate Templates
        </a>
    </div>

    <!-- STATISTICS CARDS -->
    <div class="row g-4 stats-section">

        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon purple">
                        <i class="bi bi-calendar-event"></i>
                    </div>
                    <span class="stat-label">Events</span>
                </div>
                <h3>--</h3>
                <p>Total Events</p>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon blue">
                        <i class="bi bi-people"></i>
                    </div>
                    <span class="stat-label">Participants</span>
                </div>
                <h3>--</h3>
                <p>Total Registrations</p>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon green">
                        <i class="bi bi-person-check"></i>
                    </div>
                    <span class="stat-label">Attendance</span>
                </div>
                <h3>--</h3>
                <p>Total Attendees</p>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="stat-top">
                    <div class="stat-icon orange">
                        <i class="bi bi-award"></i>
                    </div>
                    <span class="stat-label">Certificates</span>
                </div>
                <h3>--</h3>
                <p>Certificates Issued</p>
            </div>
        </div>

    </div>

    <!-- MAIN DASHBOARD CONTENT -->
    <div class="row g-4 dashboard-content">

        <!-- RECENT EVENTS -->
        <div class="col-xl-8">
            <div class="dashboard-panel">

                <div class="panel-header">
                    <div>
                        <h5>Recent Events</h5>
                        <p>Manage and monitor your events.</p>
                    </div>

                    <a href="admin_event.php" class="view-all">
                        View All <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table dashboard-table">
                        <thead>
                            <tr>
                                <th>Event Name</th>
                                <th>Date</th>
                                <th>Venue</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <!-- Event details will be displayed here later -->
                        </tbody>
                    </table>
                </div>

                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="bi bi-calendar2-x"></i>
                    </div>
                    <h6>No event details available</h6>
                    <p>Event information will appear here.</p>
                </div>

            </div>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="col-xl-4">
            <div class="dashboard-panel quick-panel">

                <div class="panel-header">
                    <div>
                        <h5>Quick Actions</h5>
                        <p>Access important functions.</p>
                    </div>
                </div>

                <div class="quick-actions">

                    <a href="admin_event.php" class="quick-action">
                        <div class="quick-icon purple">
                            <i class="bi bi-plus-circle"></i>
                        </div>
                        <div>
                            <h6>Create Event</h6>
                            <span>Add a new event</span>
                        </div>
                        <i class="bi bi-chevron-right arrow"></i>
                    </a>

                    <a href="admin_viewparticipants.php" class="quick-action">
                        <div class="quick-icon blue">
                            <i class="bi bi-people"></i>
                        </div>
                        <div>
                            <h6>View Participants</h6>
                            <span>Manage participants</span>
                        </div>
                        <i class="bi bi-chevron-right arrow"></i>
                    </a>

                    <a href="admin_qrscanner.php" class="quick-action">
                        <div class="quick-icon green">
                            <i class="bi bi-qr-code-scan"></i>
                        </div>
                        <div>
                            <h6>Scan QR Code</h6>
                            <span>Manage event attendance</span>
                        </div>
                        <i class="bi bi-chevron-right arrow"></i>
                    </a>

                    <a href="admin_generatecertificate.php" class="quick-action">
                        <div class="quick-icon orange">
                            <i class="bi bi-award"></i>
                        </div>
                        <div>
                            <h6>Generate Certificates</h6>
                            <span>Manage certificates</span>
                        </div>
                        <i class="bi bi-chevron-right arrow"></i>
                    </a>

                    <a href="admin_report.php" class="quick-action">
                        <div class="quick-icon pink">
                            <i class="bi bi-bar-chart"></i>
                        </div>
                        <div>
                            <h6>Summary Reports</h6>
                            <span>View event reports</span>
                        </div>
                        <i class="bi bi-chevron-right arrow"></i>
                    </a>

                </div>
            </div>
        </div>

    </div>

    <!-- BOTTOM SECTION -->
    <div class="row g-4 bottom-section">

        <div class="col-lg-6">
            <div class="dashboard-panel bottom-panel">
                <div class="panel-header">
                    <div>
                        <h5>Registration Overview</h5>
                        <p>Participant registration summary.</p>
                    </div>
                    <i class="bi bi-people overview-icon"></i>
                </div>

                <div class="chart-placeholder">
                    <i class="bi bi-bar-chart-line"></i>
                    <p>Registration chart will appear here.</p>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="dashboard-panel bottom-panel">
                <div class="panel-header">
                    <div>
                        <h5>Attendance Overview</h5>
                        <p>Event attendance summary.</p>
                    </div>
                    <i class="bi bi-pie-chart overview-icon"></i>
                </div>

                <div class="chart-placeholder">
                    <i class="bi bi-pie-chart"></i>
                    <p>Attendance chart will appear here.</p>
                </div>
            </div>
        </div>

    </div>

</div>

</body>
</html>
