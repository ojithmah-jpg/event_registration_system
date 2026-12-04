
<?php

session_start();

require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/admin_auth.php';


// =====================================
// INITIALIZE VARIABLES
// =====================================

$message = "";
$messageType = "success";

$selectedEvent = $_GET['event_id'] ?? '';

$certType = "";
$signatoryName = "";
$issueDate = date('Y-m-d');
$includeQR = true;

$events = [];

$totalRegistered = 0;
$totalAttended = 0;
$attendanceRate = 0;

// =====================================
// RETRIEVE EVENTS
// =====================================

try {

    $eventSql = "
        SELECT event_id, title
        FROM events
        ORDER BY event_date DESC
    ";

    $eventStmt = $pdo->prepare($eventSql);
    $eventStmt->execute();

    $events = $eventStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log($e->getMessage());

    $message = "Unable to retrieve events.";
    $messageType = "danger";

}

// =====================================
// RETRIEVE EVENT STATISTICS
// =====================================

if ($selectedEvent !== '' && ctype_digit((string)$selectedEvent)) {

    try {

        $statsSql = "
            SELECT
                COUNT(DISTINCT r.registration_id) AS total_registered,
                COUNT(DISTINCT a.registration_id) AS total_attended

            FROM registrations r

            LEFT JOIN attendance_records a
                ON r.registration_id = a.registration_id

            WHERE r.event_id = :event_id
        ";

        $statsStmt = $pdo->prepare($statsSql);

        $statsStmt->execute([
            ':event_id' => $selectedEvent
        ]);

        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

        $totalRegistered = (int)$stats['total_registered'];
        $totalAttended = (int)$stats['total_attended'];

        if ($totalRegistered > 0) {

            $attendanceRate = round(
                ($totalAttended / $totalRegistered) * 100,
                1
            );

        }

    } catch (PDOException $e) {

        error_log($e->getMessage());

        $message = "Unable to retrieve event statistics.";
        $messageType = "danger";

    }

}

// =====================================
// RETAIN FORM VALUES
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $selectedEvent = $_POST['event_id'] ?? '';
    $certType = trim($_POST['cert_type'] ?? '');
    $signatoryName = trim($_POST['signatory_name'] ?? '');
    $issueDate = $_POST['issue_date'] ?? '';

    $includeQR = isset($_POST['include_qr']);

}

// =====================================
// VALIDATE FORM
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        $selectedEvent === '' ||
        !ctype_digit((string)$selectedEvent)
    ) {

        $message = "Please select an event.";
        $messageType = "danger";

    } elseif (
        !in_array(
            $certType,
            [
                'Standard Participation',
                'Excellence Award',
                'Speaker Appreciation'
            ],
            true
        )
    ) {

        $message = "Please select a valid certificate template.";
        $messageType = "danger";

    } elseif (strlen($signatoryName) < 3) {

        $message = "Please enter a valid signatory name.";
        $messageType = "danger";

    } elseif (
        $issueDate === '' ||
        !DateTime::createFromFormat('Y-m-d', $issueDate) ||
        DateTime::createFromFormat('Y-m-d', $issueDate)->format('Y-m-d') !== $issueDate
    ) {

        $message = "Please select a valid issuance date.";
        $messageType = "danger";

    } else {

        // Certificate generation will be handled
        // by the certificate processing page.

        $message = "Certificate configuration validated successfully. Ready for certificate generation.";
        $messageType = "success";

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Generate Certificate | EventIQ Admin</title>

    <!-- Bootstrap CSS -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->

    <link rel="stylesheet" href="/event-registration-system/assets/css/admin_generatecert.css">

</head>

<body>

    <!-- =====================================
         ADMIN SIDEBAR
    ====================================== -->

    <?php
    include __DIR__ . '/../includes/admin_sidenavbar.php';
    ?>


    <!-- =====================================
         MAIN CONTENT
    ====================================== -->

    <main class="main-content">

        <div class="certificate-page">

            <!-- PAGE HEADER -->

            <div class="certificate-header">

                <div>

                    <span class="page-label">
                        EVENTIQ ADMIN PANEL
                    </span>

                    <h1>Generate Certificates</h1>

                    <p>
                        Configure and generate digital certificates
                        for verified event participants.
                    </p>

                </div>

                <a href="admin_certificate.php" class="btn-back">

                    <i class="bi bi-arrow-left"></i>

                    Back to Certificates

                </a>

            </div>


            <!-- =====================================
                 MESSAGE
            ====================================== -->

            <?php if ($message !== ""): ?>

                <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show">

                    <?php echo htmlspecialchars($message); ?>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                    </button>

                </div>

            <?php endif; ?>


            <!-- =====================================
                 CERTIFICATE GENERATION CARD
            ====================================== -->

            <div class="certificate-card">

                <!-- CARD HEADER -->

                <div class="card-heading">

                    <div class="heading-icon">

                        <i class="bi bi-award-fill"></i>

                    </div>

                    <div>

                        <h2>Certificate Generation Form</h2>

                        <p>
                            Select an event and configure certificate details.
                        </p>

                    </div>

                </div>


                <!-- =====================================
                     EVENT SUMMARY
                ====================================== -->

                <div class="metrics-grid">

                    <div class="metric-box">

                        <div class="metric-icon purple-icon">

                            <i class="bi bi-people-fill"></i>

                        </div>

                        <div>

                            <span>Total Registered</span>

                            <h3><?php echo $totalRegistered; ?></h3>

                        </div>

                    </div>


                    <div class="metric-box">

                        <div class="metric-icon green-icon">

                            <i class="bi bi-person-check-fill"></i>

                        </div>

                        <div>

                            <span>Attended (Verified)</span>

                            <h3 class="green-text">
                                <?php echo $totalAttended; ?>
                            </h3>

                        </div>

                    </div>


                    <div class="metric-box">

                        <div class="metric-icon blue-icon">

                            <i class="bi bi-graph-up-arrow"></i>

                        </div>

                        <div>

                            <span>Attendance Rate</span>

                            <h3 class="purple-text">
                                <?php echo $attendanceRate; ?>%
                            </h3>

                        </div>

                    </div>

                </div>


                <!-- =====================================
                     CERTIFICATE FORM
                ====================================== -->

                <form method="POST"
                      action="admin_generatecertificate.php?event_id=<?php echo htmlspecialchars((string)$selectedEvent); ?>"
                      id="certificateForm"
                      novalidate>

                    <!-- =====================================
                         EVENT CONTEXT
                    ====================================== -->

                    <div class="form-section">

                        <div class="section-heading">

                            <i class="bi bi-calendar-event"></i>

                            <h3>Event Context</h3>

                        </div>


                        <div class="row g-3">

                            <!-- SELECT EVENT -->

                            <div class="col-md-6">

                                <label for="event_id" class="form-label">

                                    Select Target Event <span>*</span>

                                </label>

                                <select name="event_id"
                                        id="event_id"
                                        class="form-select"
                                        required>

                                    <option value="">Choose event...</option>

                                    <?php foreach ($events as $event): ?>

                                        <option
                                            value="<?php echo (int)$event['event_id']; ?>"
                                            <?php echo ((string)$selectedEvent === (string)$event['event_id']) ? 'selected' : ''; ?>>

                                            <?php echo htmlspecialchars($event['title']); ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <div class="error-text" id="eventError">

                                    Please select an event.

                                </div>

                            </div>


                            <!-- CERTIFICATE TEMPLATE -->

                            <div class="col-md-6">

                                <label for="cert_type" class="form-label">

                                    Certificate Template <span>*</span>

                                </label>

                                <select name="cert_type"
                                        id="cert_type"
                                        class="form-select"
                                        required>

                                    <option value="">Select template...</option>

                                    <option value="Standard Participation"
                                        <?php echo $certType === 'Standard Participation' ? 'selected' : ''; ?>>

                                        Standard Participation

                                    </option>

                                    <option value="Excellence Award"
                                        <?php echo $certType === 'Excellence Award' ? 'selected' : ''; ?>>

                                        Excellence Award

                                    </option>

                                    <option value="Speaker Appreciation"
                                        <?php echo $certType === 'Speaker Appreciation' ? 'selected' : ''; ?>>

                                        Speaker Appreciation

                                    </option>

                                </select>

                                <div class="error-text" id="templateError">

                                    Please select a certificate template.

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- =====================================
                         CERTIFICATE CONFIGURATION
                    ====================================== -->

                    <div class="form-section">

                        <div class="section-heading">

                            <i class="bi bi-gear-fill"></i>

                            <h3>Certificate Configuration</h3>

                        </div>


                        <div class="row g-3">

                            <!-- SIGNATORY NAME -->

                            <div class="col-md-6">

                                <label for="signatory_name" class="form-label">

                                    Signatory Name / Title <span>*</span>

                                </label>

                                <input type="text"
                                       name="signatory_name"
                                       id="signatory_name"
                                       class="form-control"
                                       placeholder="e.g. Prof. A. B. Silva"
                                       value="<?php echo htmlspecialchars($signatoryName); ?>"
                                       required>

                                <div class="error-text" id="signatoryError">

                                    Enter a signatory name (minimum 3 characters).

                                </div>

                            </div>


                            <!-- ISSUE DATE -->

                            <div class="col-md-6">

                                <label for="issue_date" class="form-label">

                                    Issuance Date <span>*</span>

                                </label>

                                <input type="date"
                                       name="issue_date"
                                       id="issue_date"
                                       class="form-control"
                                       value="<?php echo htmlspecialchars($issueDate); ?>"
                                       required>

                                <div class="error-text" id="dateError">

                                    Please select a valid issuance date.

                                </div>

                            </div>

                        </div>


                        <!-- QR OPTION -->

                        <div class="qr-option">

                            <input type="checkbox"
                                   name="include_qr"
                                   id="include_qr"
                                   value="1"
                                   <?php echo $includeQR ? 'checked' : ''; ?>>

                            <label for="include_qr">

                                <i class="bi bi-qr-code"></i>

                                Include QR Verification Code on Certificate

                            </label>

                        </div>


                        <!-- =====================================
                             CERTIFICATE PREVIEW
                        ====================================== -->

                        <div class="preview-section">

                            <div class="preview-heading">

                                <i class="bi bi-eye"></i>

                                Certificate Preview

                            </div>

                            <div class="cert-preview-box">

                                <div class="cert-mockup">

                                    <div class="cert-decoration">

                                        <i class="bi bi-award-fill"></i>

                                    </div>

                                    <h4>EVENTIQ</h4>

                                    <h2 id="previewTitle">

                                        CERTIFICATE OF PARTICIPATION

                                    </h2>

                                    <div class="preview-line"></div>

                                    <p class="presented-text">

                                        This certificate is proudly presented to

                                    </p>

                                    <div class="cert-name">

                                        Participant Name

                                    </div>

                                    <p class="cert-description">

                                        In recognition of successful participation in

                                    </p>

                                    <h5 id="previewEvent">

                                        Selected Event

                                    </h5>

                                    <div class="certificate-footer">

                                        <div>

                                            <div class="signature-line"></div>

                                            <strong id="previewSignatory">

                                                Signatory Name

                                            </strong>

                                            <p>Authorized Signatory</p>

                                        </div>

                                        <div>

                                            <div class="signature-line"></div>

                                            <strong id="previewDate">

                                                <?php echo htmlspecialchars($issueDate); ?>

                                            </strong>

                                            <p>Issue Date</p>

                                        </div>

                                    </div>

                                    <div class="preview-qr" id="previewQR">

                                        <i class="bi bi-qr-code"></i>

                                        <span>Verification Code</span>

                                    </div>

                                </div>

                            </div>

                            <p class="preview-note">

                                <i class="bi bi-info-circle"></i>

                                This is a sample preview. Actual certificates
                                will contain the eligible participant's name
                                and unique verification details.

                            </p>

                        </div>

                    </div>


                    <!-- =====================================
                         FORM BUTTONS
                    ====================================== -->

                    <div class="button-group">

                        <a href="admin_certificate.php"
                           class="btn-cancel">

                            <i class="bi bi-x-circle"></i>

                            Cancel

                        </a>

                        <button type="submit"
                                class="btn-generate">

                            <i class="bi bi-award-fill"></i>

                            Generate Certificates

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </main>


    <!-- =====================================
         JAVASCRIPT
    ====================================== -->

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const form = document.getElementById('certificateForm');

            const eventSelect = document.getElementById('event_id');

            const certType = document.getElementById('cert_type');

            const signatory = document.getElementById('signatory_name');

            const issueDate = document.getElementById('issue_date');

            const includeQR = document.getElementById('include_qr');


            // =====================================
            // LIVE CERTIFICATE PREVIEW
            // =====================================

            const previewEvent = document.getElementById('previewEvent');

            const previewTitle = document.getElementById('previewTitle');

            const previewSignatory = document.getElementById('previewSignatory');

            const previewDate = document.getElementById('previewDate');

            const previewQR = document.getElementById('previewQR');


            // EVENT PREVIEW

            function updateEventPreview() {

                if (eventSelect.value !== '') {

                    previewEvent.textContent =
                        eventSelect.options[eventSelect.selectedIndex].text;

                } else {

                    previewEvent.textContent = 'Selected Event';

                }

            }


            // TEMPLATE PREVIEW

            function updateTemplatePreview() {

                const templates = {

                    'Standard Participation':
                        'CERTIFICATE OF PARTICIPATION',

                    'Excellence Award':
                        'CERTIFICATE OF EXCELLENCE',

                    'Speaker Appreciation':
                        'CERTIFICATE OF APPRECIATION'

                };

                previewTitle.textContent =
                    templates[certType.value] || 'CERTIFICATE OF PARTICIPATION';

            }


            // SIGNATORY PREVIEW

            function updateSignatoryPreview() {

                previewSignatory.textContent =
                    signatory.value.trim() || 'Signatory Name';

            }


            // DATE PREVIEW

            function updateDatePreview() {

                previewDate.textContent =
                    issueDate.value || 'Issue Date';

            }


            // QR PREVIEW

            function updateQRPreview() {

                previewQR.style.display =
                    includeQR.checked ? 'flex' : 'none';

            }


            eventSelect.addEventListener('change', function () {

                const url = new URL(window.location.href);

                if (eventSelect.value !== '') {

                    url.searchParams.set('event_id', eventSelect.value);

                } else {

                    url.searchParams.delete('event_id');

                }

                window.location.href = url.toString();

            });


            certType.addEventListener('change', updateTemplatePreview);

            signatory.addEventListener('input', updateSignatoryPreview);

            issueDate.addEventListener('change', updateDatePreview);

            includeQR.addEventListener('change', updateQRPreview);


            // INITIAL PREVIEW

            updateEventPreview();

            updateTemplatePreview();

            updateSignatoryPreview();

            updateDatePreview();

            updateQRPreview();


            // =====================================
            // FORM VALIDATION
            // =====================================

            form.addEventListener('submit', function (e) {

                let isValid = true;

                const eventError = document.getElementById('eventError');

                const templateError = document.getElementById('templateError');

                const signatoryError = document.getElementById('signatoryError');

                const dateError = document.getElementById('dateError');


                // EVENT VALIDATION

                if (eventSelect.value === '') {

                    eventError.style.display = 'block';

                    eventSelect.classList.add('is-invalid');

                    isValid = false;

                } else {

                    eventError.style.display = 'none';

                    eventSelect.classList.remove('is-invalid');

                }


                // TEMPLATE VALIDATION

                if (certType.value === '') {

                    templateError.style.display = 'block';

                    certType.classList.add('is-invalid');

                    isValid = false;

                } else {

                    templateError.style.display = 'none';

                    certType.classList.remove('is-invalid');

                }


                // SIGNATORY VALIDATION

                if (signatory.value.trim().length < 3) {

                    signatoryError.style.display = 'block';

                    signatory.classList.add('is-invalid');

                    isValid = false;

                } else {

                    signatoryError.style.display = 'none';

                    signatory.classList.remove('is-invalid');

                }


                // DATE VALIDATION

                if (
                    issueDate.value === '' ||
                    Number.isNaN(Date.parse(issueDate.value))
                ) {

                    dateError.style.display = 'block';

                    issueDate.classList.add('is-invalid');

                    isValid = false;

                } else {

                    dateError.style.display = 'none';

                    issueDate.classList.remove('is-invalid');

                }


                if (!isValid) {

                    e.preventDefault();

                    const firstInvalid =
                        form.querySelector('.is-invalid');

                    if (firstInvalid) {

                        firstInvalid.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });

                        firstInvalid.focus();

                    }

                }

            });

        });

    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
