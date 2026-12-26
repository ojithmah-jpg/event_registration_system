<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Summary Reports | EventIQ Admin</title>
    <link rel="stylesheet" href="/event-registration-system/assets/css/testsummery.css?v=1">
</head>

<body>
    <main class=" main-content">
        <!-- PAGE HEADER -->
        <div class="page-header">
            <div class="page-title">
                <span class="page-label">EVENTIQ ADMIN PANEL</span>
                <h2>Summary Reports</h2>
                <p>View and analyze event registration and attendance reports.</p>
            </div>
            <!-- EXPORT BUTTONS -->
            <div class="export-buttons">
                <a class="btn-export" href="?export=csv">
                    <span class="export-icon">↓</span>
                    Export CSV
                </a>

                <a class="btn-export" href="?export=pdf">
                    <span class="export-icon">▤</span>
                    Export PDF
                </a>
            </div>
        </div>
        <!-- SUMMARY CARDS -->
        <div class="summary-cards">

            <!-- TOTAL EVENTS CARD -->
            <div class="summary-card">
                <div class="card-icon purple">
                    <span>▦</span>
                </div>
                <div class="card-content">
                    <p>Total Events</p>
                    <h3>25</h3>
                </div>
            </div>

        </div>
        <!-- TOTAL ATTENDED CARD -->
        <div class="summary-card">
            <div class="card-icon green">
                <span>✓</span>
            </div>
            <div class="card-content">
                <p>Total Attended</p>
                <h3>380</h3>
            </div>
        </div>
        <!-- ATTENDANCE RATE CARD -->
        <div class="summary-card">
            <div class="card-icon orange">
                <span>%</span>
            </div>
            <div class="card-content">
                <p>Attendance Rate</p>
                <h3>84.4%</h3>
            </div>
        </div>

        </div>

        <!-- EVENT ATTENDANCE REPORT -->
        <section class="report-container">

            <div class="report-heading">

                <div class="report-title">
                    <h4>Event Attendance Report</h4>
                    <p>View registration and attendance information for events.</p>
                </div>

            </div>
            <!-- EVENT FILTER -->
            <form method="GET" action="" class="filter-form">

                <div class="filter-box">
                    <span class="filter-icon">☰</span>

                    <select name="event_id" aria-label="Filter by event">
                        <option value="">All Events</option>
                        <option value="1">Web Development Workshop</option>
                        <option value="2">Technology Conference 2026</option>
                        <option value="3">Digital Marketing Seminar</option>
                    </select>
                </div>

                <button type="submit" class="filter-button">Filter</button>

                <a href="#" class="reset-filter">Reset</a>

            </form>

            </div>

            <!-- REPORT TABLE -->
            <div class="table-responsive">
                <table class="report-table">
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
                        <tr>
                            <td class="event-name">Web Development Workshop</td>
                            <td>20 Dec 2026</td>
                            <td>100</td>
                            <td>85</td>
                            <td class="attendance-percentage">85.0%</td>
                            <td>
                                <span class="performance-badge excellent">Excellent</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="event-name">UI/UX Design Seminar</td>
                            <td>22 Dec 2026</td>
                            <td>80</td>
                            <td>60</td>
                            <td class="attendance-percentage">75.0%</td>
                            <td>
                                <span class="performance-badge good">Good</span>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="6" class="empty-message">
                                No report records available.
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- REPORT FOOTER -->
                <div class="report-footer">
                    <span>displayed</span>
                    <span>
                        <span class="info-symbol">ⓘ</span>
                        Attendance summary
                    </span>
                </div>
        </section>
        <!-- REPORT INFORMATION -->
        <section class="info-card">
            <div class="info-icon">
                <span>▤</span>
            </div>
            <div class="info-content">
                <h5>Report Information</h5>
                <p>This section provides an overview of event registrations, participant attendance, and event performance.</p>
            </div>
        </section>
    </main>
</body>