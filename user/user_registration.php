
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Participant Registration | Event Management</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/user_registration.css">
</head>

<body>

<?php include '../includes/header.php'; ?>


<!-- REGISTRATION SECTION -->
<section class="registration-section">

    <div class="container">

        <!-- PAGE HEADING -->
        <div class="page-heading">
            <span class="section-label">EVENT REGISTRATION</span>
            <h1>Participant <span>Registration</span></h1>
            <p>Complete the form below to register for your selected event.</p>
        </div>


        <!-- REGISTRATION FORM CARD -->
        <div class="registration-card">

            <!-- FORM HEADING -->
            <div class="form-heading">

                <div>
                    <span class="section-label">JOIN THE EVENT</span>
                    <h3>Participant Details</h3>
                    <p>Please provide your personal information accurately.</p>
                </div>

                <div class="form-icon">
                    <i class="bi bi-person-plus"></i>
                </div>

            </div>


            <!-- LIVE PROGRESS BAR -->
            <div class="live-progress-wrapper">

                <div class="progress-heading">
                    <span>Registration Progress</span>
                    <strong id="progressPercentage">0%</strong>
                </div>

                <div class="progress live-progress">
                    <div
                        class="progress-bar"
                        id="registrationProgress"
                        role="progressbar"
                        style="width: 0%;"
                        aria-valuenow="0"
                        aria-valuemin="0"
                        aria-valuemax="100">
                    </div>
                </div>

                <div class="progress-footer">
                    <span id="progressStatus">Let's get started!</span>
                    <span>5 required fields</span>
                </div>

                <p class="progress-hint">
                    <i class="bi bi-lightning-charge-fill"></i>
                    Complete all required fields to reach 100%.
                </p>

            </div>


            <!-- REGISTRATION FORM -->
            <form id="registrationForm" method="POST" action="#" novalidate>

                <div class="row">

                    <!-- FULL NAME -->
                    <div class="col-md-6 mb-4">
                        <label for="fullname" class="form-label">
                            Full Name <span>*</span>
                        </label>

                        <div class="input-wrapper">
                            <i class="bi bi-person"></i>

                            <input
                                type="text"
                                class="form-control"
                                id="fullname"
                                name="fullname"
                                placeholder="Enter your full name"
                                required>
                        </div>
                    </div>


                    <!-- EMAIL -->
                    <div class="col-md-6 mb-4">
                        <label for="email" class="form-label">
                            Email Address <span>*</span>
                        </label>

                        <div class="input-wrapper">
                            <i class="bi bi-envelope"></i>

                            <input
                                type="email"
                                class="form-control"
                                id="email"
                                name="email"
                                placeholder="example@email.com"
                                required>
                        </div>
                    </div>


                    <!-- PHONE -->
                    <div class="col-md-6 mb-4">
                        <label for="phone" class="form-label">
                            Phone Number <span>*</span>
                        </label>

                        <div class="input-wrapper">
                            <i class="bi bi-telephone"></i>

                            <input
                                type="tel"
                                class="form-control"
                                id="phone"
                                name="phone"
                                placeholder="Enter your phone number"
                                required>
                        </div>
                    </div>


                    <!-- PARTICIPANT ROLE -->
                    <div class="col-md-6 mb-4">
                        <label for="role" class="form-label">
                            Participant Role <span>*</span>
                        </label>

                        <div class="input-wrapper">
                            <i class="bi bi-person-badge"></i>

                            <select
                                class="form-select"
                                id="role"
                                name="role"
                                required>

                                <option value="">Select your role</option>
                                <option value="Student">Student</option>
                                <option value="Professional">Professional</option>
                                <option value="Speaker">Speaker</option>
                                <option value="Organizer">Organizer</option>

                            </select>
                        </div>
                    </div>


                    <!-- ORGANIZATION -->
                    <div class="col-12 mb-4">
                        <label for="organization" class="form-label">
                            Organization
                            <small>(Optional)</small>
                        </label>

                        <div class="input-wrapper">
                            <i class="bi bi-building"></i>

                            <input
                                type="text"
                                class="form-control"
                                id="organization"
                                name="organization"
                                placeholder="Enter your organization">
                        </div>
                    </div>

                </div>


                <!-- TERMS AND CONDITIONS -->
                <div class="terms-wrapper mb-4">

                    <div class="form-check">

                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="terms"
                            name="terms"
                            required>

                        <label class="form-check-label" for="terms">
                            I agree to the event registration terms and conditions.
                            <span>*</span>
                        </label>

                    </div>

                </div>


                <!-- SUBMIT BUTTON -->
                <button type="submit" class="register-btn">
                    <i class="bi bi-check-circle"></i>
                    Confirm Registration & Generate QR Code 
                    <i class="bi bi-arrow-right"></i>
                </button>

                <p class="secure-note">
                    <i class="bi bi-shield-check"></i>
                    Your information will be kept secure.
                </p>

            </form>

        </div>

    </div>

</section>


<?php include '../includes/footer.php'; ?>


<!-- BOOTSTRAP JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>


</body>
</html>
