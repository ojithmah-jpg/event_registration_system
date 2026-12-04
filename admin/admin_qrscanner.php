
<?php
include '../includes/admin_sidenavbar.php';
require_once __DIR__ . '/admin_auth.php';
?>

<link rel="stylesheet" href="/event-registration-system/assets/css/admin_qrscanner.css">

<!-- MAIN CONTENT -->
<main class="admin-main-content">

    <section class="scanner-page">

        <div class="scanner-container">

            <!-- PAGE HEADING -->
            <div class="scanner-heading">
                <div>
                  

                    <h2>QR Attendance Scanner</h2>

                    <p>
                        Scan participant QR codes or enter registration
                        details manually.
                    </p>
                </div>

                <div class="scanner-mode">
                    <span class="live-dot"></span>
                    Scanner Mode
                </div>
            </div>


            <!-- SCANNER CARD -->
            <div class="scanner-card">

                <div class="scanner-card-header">
                    <div>
                        <h3>Participant Verification</h3>
                        <p>Verify participant registration and record attendance.</p>
                    </div>

                    <div class="secure-badge">
                        <i class="bi bi-shield-check"></i>
                        Secure Verification
                    </div>
                </div>


                <div class="scanner-grid">

                    <!-- CAMERA SCANNER -->
                    <div class="camera-section">

                        <div class="section-title">
                            <i class="bi bi-camera"></i>
                            QR Code Scanner
                        </div>

                        <div class="camera-feed-box">

                            <div class="camera-corners">
                                <span></span>
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>

                            <div class="camera-content">

                                <div class="camera-icon">
                                    <i class="bi bi-qr-code"></i>
                                </div>

                                <h4>Camera Scanner</h4>

                                <p>
                                    Position the participant's QR code
                                    within the scanning area.
                                </p>

                                <span class="camera-instruction">
                                    <i class="bi bi-info-circle"></i>
                                    Camera integration can be added later
                                </span>

                            </div>

                            <div class="scan-line"></div>

                        </div>

                        <div class="camera-footer">
                            <span>
                                <i class="bi bi-circle-fill"></i>
                                Camera interface
                            </span>

                            <span>Automatic scanning ready for integration</span>
                        </div>

                    </div>


                    <!-- MANUAL VERIFICATION -->
                    <div class="validation-panel">

                        <div class="section-title">
                            <i class="bi bi-keyboard"></i>
                            Manual Verification
                        </div>

                        <div class="manual-info">
                            <i class="bi bi-lightbulb"></i>

                            <p>
                                Enter the registration ID printed or
                                associated with the participant's QR code.
                            </p>
                        </div>


                        <form id="scannerForm" novalidate>

                            <div class="form-group" id="qrGroup">

                                <label for="qrStringInput">
                                    Registration QR Code <span>*</span>
                                </label>

                                <div class="input-wrapper">

                                    <i class="bi bi-qr-code-scan"></i>

                                    <input
                                        type="text"
                                        id="qrStringInput"
                                        name="qr_code"
                                        placeholder="e.g. REG-2026-069"
                                        autocomplete="off"
                                    >

                                </div>

                                <small class="error-message">
                                    Please enter a valid registration ID.
                                </small>

                            </div>


                            <button type="submit" class="btn-verify">
                                <i class="bi bi-shield-check"></i>
                                Verify & Record Attendance
                            </button>

                        </form>


                        <!-- STATUS -->
                        <div class="status-box">

                            <div class="status-icon">
                                <i class="bi bi-activity"></i>
                            </div>

                            <div>
                                <h4>Latest Attendance Status</h4>

                                <p id="statusOutput">
                                    Waiting for QR scan or manual entry...
                                </p>
                            </div>

                        </div>


                        <div class="scanner-note">
                            <i class="bi bi-info-circle"></i>

                            <span>
                                Only registered participants should be
                                marked as present.
                            </span>
                        </div>

                    </div>

                </div>

            </div>


            <!-- BOTTOM INFORMATION -->
            <div class="scanner-bottom-info">

                <div>
                    <i class="bi bi-check-circle"></i>
                    Accurate Attendance Tracking
                </div>

                <div>
                    <i class="bi bi-clock-history"></i>
                    Real-time Attendance Updates
                </div>

                <div>
                    <i class="bi bi-shield-lock"></i>
                    Secure QR Verification
                </div>

            </div>

        </div>

    </section>

</main>


<!-- JAVASCRIPT -->
<script>

const scannerForm = document.getElementById('scannerForm');
const qrInput = document.getElementById('qrStringInput');
const qrGroup = document.getElementById('qrGroup');
const statusOutput = document.getElementById('statusOutput');

scannerForm.addEventListener('submit', function(e) {

    e.preventDefault();

    const qrValue = qrInput.value.trim();

    if (qrValue === '' || !/^REG-\d{4}-\d+$/i.test(qrValue)) {

        qrGroup.classList.add('error');

        statusOutput.className = 'status-message error-status';

        statusOutput.textContent =
            'Invalid QR registration format. Please try again.';

        return;
    }

    qrGroup.classList.remove('error');

    const currentTime = new Date().toLocaleTimeString();

    statusOutput.className = 'status-message success-status';

    statusOutput.textContent =
        'QR format accepted at ' + currentTime +
        ' (Registration ID: ' + qrValue + ').';

    qrInput.value = '';

});

qrInput.addEventListener('input', function() {
    qrGroup.classList.remove('error');
});

</script>


