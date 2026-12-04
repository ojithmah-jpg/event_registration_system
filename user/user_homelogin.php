
<?php
session_start();

if (!isset($_SESSION['participant_id'])) {
    header("Location: user_login.php");
    exit();
}

$user_name = htmlspecialchars($_SESSION['participant_name']);
?>
<div class="welcome-section">
    <h1>Hello, <?php echo $user_name; ?>! 👋</h1>
    <p>Welcome back to EVENTIQ. Explore upcoming events and manage your registrations.</p>
</div>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Dashboard | EVENTIQ</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="/event-registration-system/assets/css/user_homelogin.css">

</head>

<body>

    

    <!-- MAIN DASHBOARD -->

    <div class="container dashboard-container">


       

        <!-- DASHBOARD OVERVIEW -->

        <div class="summary-section">

            <h4 class="section-heading">My Dashboard Overview</h4>

            <p class="section-description">
                Overview of your event activities and achievements.
            </p>

            <div class="row g-3">

                <!-- REGISTERED EVENTS -->

                <div class="col-lg-4 col-md-6">

                    <div class="summary-card">

                        <div class="summary-icon">
                            <i class="bi bi-calendar-check"></i>
                        </div>

                        <h3>--</h3>

                        <p>Total Registered Events</p>

                    </div>

                </div>


                <!-- ATTENDED EVENTS -->

                <div class="col-lg-4 col-md-6">

                    <div class="summary-card">

                        <div class="summary-icon">
                            <i class="bi bi-person-check"></i>
                        </div>

                        <h3>--</h3>

                        <p>Events Attended</p>

                    </div>

                </div>


                <!-- CERTIFICATES -->

                <div class="col-lg-4 col-md-6">

                    <div class="summary-card">

                        <div class="summary-icon">
                            <i class="bi bi-award"></i>
                        </div>

                        <h3>--</h3>

                        <p>Available Certificates</p>

                    </div>

                </div>

            </div>

        </div>


        <!-- MY REGISTERED EVENTS -->

        <div class="events-section" id="registered-events">

            <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">

                <div>

                    <h4 class="section-heading">My Registered Events</h4>

                    <p class="section-description">
                        View and manage your registered event details.
                    </p>

                </div>

                <a href="homepage.php" class="btn-outline-purple mb-3">
                    <i class="bi bi-plus-lg"></i>
                    Browse Events
                </a>

            </div>


            <!-- EMPTY EVENT AREA -->

            <div class="event-container">

                <div class="event-placeholder">

                    <i class="bi bi-calendar2-event"></i>

                    <h5>No Registered Events Yet</h5>

                    <p>
                        Your registered events will appear here.
                        Explore available events and register to participate.
                    </p>

                </div>

            </div>


            <!-- EVENT DETAILS STRUCTURE -->

            <div class="event-details-box">

                <div class="event-details-header">

                    <h5>
                        <i class="bi bi-calendar-event"></i>
                        Event Details
                    </h5>

                </div>

                <div class="row">

                    <div class="col-md-4">

                        <div class="event-info">
                            <i class="bi bi-calendar3"></i>
                            <span>Event Date</span>
                        </div>

                        <div class="event-info">
                            <i class="bi bi-clock"></i>
                            <span>Event Time</span>
                        </div>

                    </div>

                    <div class="col-md-4">

                        <div class="event-info">
                            <i class="bi bi-geo-alt"></i>
                            <span>Event Venue</span>
                        </div>

                        <div class="event-info">
                            <i class="bi bi-person-check"></i>
                            <span>Registration Status</span>
                        </div>

                    </div>

                    <div class="col-md-4">

                        <div class="event-info">
                            <i class="bi bi-clipboard-check"></i>
                            <span>Attendance Status</span>
                        </div>

                        <div class="event-info">
                            <i class="bi bi-ticket-perforated"></i>
                            <span>Registration Details</span>
                        </div>

                    </div>

                </div>

                <hr>

                <div class="text-end">

                    <button class="btn-purple" type="button" disabled>
                        <i class="bi bi-eye"></i>
                        View Details
                    </button>

                </div>

            </div>

        </div>


        <!-- MY CERTIFICATES -->

        <div class="certificate-section" id="certificates">

            <h4 class="section-heading">
                <i class="bi bi-award purple-icon"></i>
                My Certificates
            </h4>

            <p class="section-description">
                View and download certificates for successfully attended events.
            </p>


            <div class="row g-3">

                <!-- CERTIFICATE CARD 1 -->

                <div class="col-lg-6">

                    <div class="certificate-card">

                        <div class="certificate-icon">
                            <i class="bi bi-file-earmark-pdf"></i>
                        </div>

                        <h5>Event Certificate</h5>

                        <p>Certificate of Participation</p>

                        <div class="certificate-label">
                            <i class="bi bi-check-circle-fill"></i>
                            Certificate Status
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                            <span class="text-muted small">
                                <i class="bi bi-calendar3"></i>
                                Event Date
                            </span>

                            <button class="btn-purple" type="button" disabled>
                                <i class="bi bi-download"></i>
                                Download Certificate
                            </button>

                        </div>

                    </div>

                </div>


                <!-- CERTIFICATE CARD 2 -->

                <div class="col-lg-6">

                    <div class="certificate-card">

                        <div class="certificate-icon">
                            <i class="bi bi-award"></i>
                        </div>

                        <h5>Event Certificate</h5>

                        <p>Certificate of Participation</p>

                        <div class="certificate-label">
                            <i class="bi bi-check-circle-fill"></i>
                            Certificate Status
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                            <span class="text-muted small">
                                <i class="bi bi-calendar3"></i>
                                Event Date
                            </span>

                            <button class="btn-purple" type="button" disabled>
                                <i class="bi bi-download"></i>
                                Download Certificate
                            </button>

                        </div>

                    </div>

                </div>

            </div>


            <!-- CERTIFICATE EMPTY AREA -->

            <div class="certificate-placeholder mt-4">

                <i class="bi bi-file-earmark-check"></i>

                <h5>Certificate Download Area</h5>

                <p>
                    Your eligible event certificates will be displayed here.
                    Certificates are available after attendance verification.
                </p>

            </div>


            <!-- INFORMATION -->

            <div class="information-box">

                <i class="bi bi-info-circle-fill"></i>

                <strong>Important Information:</strong>

                Certificates can only be downloaded by participants
                who have successfully attended the event and whose
                attendance has been verified by the organizer.

            </div>

        </div>

    </div>


    <!-- FOOTER -->

    <footer>

        <p>
            © 2026 EVENTIQ - Event Registration and Attendance Management System
        </p>

        <small>
            Making Event Management Simple and Efficient.
        </small>

    </footer>


    <!-- BOOTSTRAP JS -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
