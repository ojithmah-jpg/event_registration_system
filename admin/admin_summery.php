<?php
require_once __DIR__ . '/admin_auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Summary Reports | Event Management</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="/event-registration-system/assets/css/admin_summery.css">
</head>

<body>

<?php include '../includes/admin_sidenavbar.php'; ?>

<div class="main-content">

    <!-- PAGE HEADER -->
    <div class="page-header">
        <div>
            <h2>Summary Reports</h2>
            <p>View and analyze event registration and attendance reports.</p>
        </div>

        <button class="btn-export">
            <i class="bi bi-download"></i>
            Export Report
        </button>
    </div>

    <!-- SUMMARY CARDS STRUCTURE -->
    <div class="row g-4 summary-cards">

        <div class="col-xl-3 col-md-6">
            <div class="summary-card">
                <div class="card-icon purple">
                    <i class="bi bi-calendar-event"></i>
                </div>
                <div class="card-content">
                    <p>Total Events</p>
                    <h3>--</h3>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="summary-card">
                <div class="card-icon blue">
                    <i class="bi bi-people"></i>
                </div>
                <div class="card-content">
                    <p>Total Registered</p>
                    <h3>--</h3>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="summary-card">
                <div class="card-icon green">
                    <i class="bi bi-person-check"></i>
                </div>
                <div class="card-content">
                    <p>Total Attended</p>
                    <h3>--</h3>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="summary-card">
                <div class="card-icon orange">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <div class="card-content">
                    <p>Attendance Rate</p>
                    <h3>--</h3>
                </div>
            </div>
        </div>

    </div>

    <!-- EVENT REPORT SECTION -->
    <div class="report-container">

        <div class="report-heading">
            <div>
                <h4>Event Attendance Report</h4>
                <p>View registration and attendance information for events.</p>
            </div>

            <div class="filter-box">
                <i class="bi bi-funnel"></i>
                <select>
                    <option selected>Filter by Event</option>
                </select>
            </div>
        </div>

        <!-- REPORT TABLE STRUCTURE -->
        <div class="table-responsive">
            <table class="table report-table">

                <thead>
                    <tr>
                        <th>Event Name</th>
                        <th>Event Date</th>
                        <th>Registered</th>
                        <th>Attended</th>
                        <th>Attendance Rate</th>
                        <th>Performance</th>
                    </tr>
                </thead>

                <tbody>
                    <!-- Report records will be displayed here later -->
                </tbody>

            </table>
        </div>

        <div class="report-footer">
            <span>Event report details</span>
            <span><i class="bi bi-info-circle"></i> Attendance summary</span>
        </div>

    </div>

    <!-- REPORT INFORMATION SECTION -->
    <div class="info-card">
        <div class="info-icon">
            <i class="bi bi-file-earmark-bar-graph"></i>
        </div>

        <div>
            <h5>Report Information</h5>
            <p>
                This section provides an overview of event registrations,
                participant attendance, and event performance.
            </p>
        </div>
    </div>

</div>

</body>
</html>
