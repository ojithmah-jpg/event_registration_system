<?php
require_once __DIR__ . '/admin_auth.php';
include '../includes/admin_sidenavbar.php';
?>

<head>
    <title>QR Scanner | Admin | EVENTIQ</title>
    <link rel="stylesheet" href="/event-registration-system/assets/css/admin_qrscanner.css?v=7">
</head>

<main class="admin-main-content">
    <section class="scanner-page">
        <div class="scanner-container">

            <!-- PAGE HEADING -->
            <div class="scanner-heading">
                <div>
                    <span class="page-label">
                        EVENTIQ ADMIN PANEL
                    </span>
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
                        <p>
                            Verify participant registration and
                            record attendance.
                        </p>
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
                            <video id="cameraPreview" autoplay playsinline></video>

                            <div class="camera-corners">
                                <span></span>
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>
                        </div>

                        <!-- CAMERA BUTTONS -->
                        <div class="camera-controls">
                            <button type="button" id="startCamera">
                                <i class="bi bi-camera-video"></i>
                                Start Camera
                            </button>

                            <button type="button" id="stopCamera" disabled>
                                <i class="bi bi-camera-video-off"></i>
                                Stop Camera
                            </button>
                        </div>

                        <p id="cameraStatus" aria-live="polite">
                            Camera is not started.
                        </p>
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
                                Enter the QR token associated with
                                the participant's registration.
                            </p>
                        </div>

                        <form id="scannerForm" novalidate>
                            <div class="form-group" id="qrGroup">
                                <label for="qrStringInput">
                                    Registration QR Code
                                    <span>*</span>
                                </label>

                                <div class="input-wrapper">
                                    <i class="bi bi-qr-code-scan"></i>
                                    <input
                                        type="text"
                                        id="qrStringInput"
                                        name="qr_code"
                                        placeholder="Enter QR token"
                                        autocomplete="off"
                                        required>
                                </div>

                                <small class="error-message">
                                    Please enter a valid QR token.
                                </small>
                            </div>

                            <button
                                type="submit"
                                class="btn-verify"
                                id="verifyButton">
                                <i class="bi bi-shield-check"></i>
                                Verify & Record Attendance
                            </button>
                        </form>

                        <!-- ATTENDANCE STATUS -->
                        <div class="status-box">
                            <div class="status-icon">
                                <i class="bi bi-activity"></i>
                            </div>

                            <div>
                                <h4>Latest Attendance Status</h4>
                                <p id="statusOutput" aria-live="polite">
                                    Waiting for QR scan or manual entry...
                                </p>
                            </div>
                        </div>

                        <div class="scanner-note">
                            <i class="bi bi-info-circle"></i>
                            <span>
                                Only registered participants should
                                be marked as present.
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

<!-- PURE JAVASCRIPT -->
<script src="/event-registration-system/assets/js/admin_qrscanner.js?v=5"></script>
</body>

</html>