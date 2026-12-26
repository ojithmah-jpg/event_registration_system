<?php
require_once __DIR__ . '/admin_auth.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help Page | Admin | EVENTIQ</title>

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="../assets/bootstrap/css/bootstrap.min.css">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="../assets/bootstrap/icons/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/admin_help.css?v=3">
</head>

<body>
    <?php include '../includes/admin_sidenavbar.php'; ?>

    <div class="main-content">
        <!-- PAGE HEADER -->
        <div class="page-header">
            <div>
                <h2>Help & Support</h2>
                <p>Find assistance and guidance for managing your event system.</p>
            </div>
        </div>

        <!-- SUPPORT BANNER -->
        <div class="support-banner">
            <div class="banner-content">
                <div class="banner-icon">
                    <i class="bi bi-headset"></i>
                </div>
                <div>
                    <h3>How can we help you?</h3>
                    <p>
                        Find answers to common questions and learn how to
                        use the Event Registration and Attendance Management System.
                    </p>
                </div>
            </div>
        </div>

        <!-- SUPPORT OPTIONS -->
        <div class="section-title">
            <h4>Support Categories</h4>
            <p class="explore">Explore the available help sections.</p>
        </div>

        <div class="row g-4 support-categories">
            <div class="col-lg-4 col-md-6">
                <div class="support-card">
                    <div class="support-icon purple">
                        <i class="bi bi-calendar-event"></i>
                    </div>
                    <h5>Event Management</h5>
                    <p>Get help with creating, updating and managing events.</p>
                    <a href="#faq-section">Learn More <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="support-card">
                    <div class="support-icon blue">
                        <i class="bi bi-people"></i>
                    </div>
                    <h5>Participant Management</h5>
                    <p>Learn how to view and manage participant registrations.</p>
                    <a href="#faq-section">Learn More <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="support-card">
                    <div class="support-icon green">
                        <i class="bi bi-qr-code-scan"></i>
                    </div>
                    <h5>QR Attendance</h5>
                    <p>Find guidance about QR code scanning and attendance tracking.</p>
                    <a href="#faq-section">Learn More <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="support-card">
                    <div class="support-icon orange">
                        <i class="bi bi-award"></i>
                    </div>
                    <h5>Certificate Generation</h5>
                    <p>Understand certificate eligibility and generation.</p>
                    <a href="#faq-section">Learn More <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="support-card">
                    <div class="support-icon pink">
                        <i class="bi bi-bar-chart"></i>
                    </div>
                    <h5>Summary Reports</h5>
                    <p>Get information about registration and attendance reports.</p>
                    <a href="#faq-section">Learn More <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="support-card">
                    <div class="support-icon teal">
                        <i class="bi bi-person-gear"></i>
                    </div>
                    <h5>Account & Security</h5>
                    <p>Find assistance with administrator account and login security.</p>
                    <a href="#faq-section">Learn More <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>

        <!-- FREQUENTLY ASKED QUESTIONS -->
        <div class="faq-container" id="faq-section">
            <div class="section-title">
                <h4>Frequently Asked Questions</h4>
                <p>Find answers to common questions about the system.</p>
            </div>

            <div class="accordion" id="helpAccordion">
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button"
                            data-bs-toggle="collapse" data-bs-target="#faqOne">
                            How can I create a new event?
                        </button>
                    </h2>
                    <div id="faqOne" class="accordion-collapse collapse"
                        data-bs-parent="#helpAccordion">
                        <div class="accordion-body">
                            Navigate to the Event Management section and select
                            the Create Event option. Enter the required event
                            information and save the event.
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button"
                            data-bs-toggle="collapse" data-bs-target="#faqTwo">
                            How can I view registered participants?
                        </button>
                    </h2>
                    <div id="faqTwo" class="accordion-collapse collapse"
                        data-bs-parent="#helpAccordion">
                        <div class="accordion-body">
                            Navigate to the Participant Management or
                            Registrations section to view participant information
                            associated with events.
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button"
                            data-bs-toggle="collapse" data-bs-target="#faqThree">
                            How does QR code attendance work?
                        </button>
                    </h2>
                    <div id="faqThree" class="accordion-collapse collapse"
                        data-bs-parent="#helpAccordion">
                        <div class="accordion-body">
                            Participants present their registration QR codes.
                            The administrator scans the codes to verify
                            registrations and record attendance.
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button"
                            data-bs-toggle="collapse" data-bs-target="#faqFour">
                            Who is eligible to receive a certificate?
                        </button>
                    </h2>
                    <div id="faqFour" class="accordion-collapse collapse"
                        data-bs-parent="#helpAccordion">
                        <div class="accordion-body">
                            Participants who satisfy the event attendance
                            requirements are eligible to receive certificates.
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button"
                            data-bs-toggle="collapse" data-bs-target="#faqFive">
                            How can I view event summary reports?
                        </button>
                    </h2>
                    <div id="faqFive" class="accordion-collapse collapse"
                        data-bs-parent="#helpAccordion">
                        <div class="accordion-body">
                            Navigate to the Summary Reports section to view
                            event registration and attendance information.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="help-footer">
            <p>Event Registration & Attendance Management System</p>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="../assets/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>

</html>