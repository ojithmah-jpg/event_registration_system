<?php
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../backend/db.php';

// ==========================================
// START SESSION
// ==========================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==========================================
// CSRF TOKEN
// ==========================================
if (empty($_SESSION['special_award_csrf'])) {
    $_SESSION['special_award_csrf'] = bin2hex(random_bytes(32));
}

// ==========================================
// HELPER FUNCTION
// ==========================================
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// ==========================================
// GET EVENTS WITH ATTENDANCE
// ==========================================
$event_sql = "
    SELECT DISTINCT
        e.event_id,
        e.title,
        e.event_date
    FROM events e
    INNER JOIN registrations r
        ON e.event_id = r.event_id
    INNER JOIN attendance a
        ON r.registration_id = a.registration_id
    WHERE r.status = 'Attended'
    ORDER BY e.event_date DESC
";

$event_stmt = $pdo->prepare($event_sql);
$event_stmt->execute();
$events = $event_stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// GET SELECTED EVENT
// ==========================================
$selected_event_id = 0;

if (
    isset($_GET['event_id']) &&
    filter_var($_GET['event_id'], FILTER_VALIDATE_INT) !== false
) {
    $selected_event_id = (int)$_GET['event_id'];
}

// ==========================================
// GET ATTENDED PARTICIPANTS
// ==========================================
$participants = [];

if ($selected_event_id > 0) {
    $participant_sql = "
        SELECT DISTINCT
            r.registration_id,
            p.participant_id,
            p.fullname,
            p.email,
            e.title,
            e.event_date
        FROM registrations r
        INNER JOIN participants p
            ON r.participant_id = p.participant_id
        INNER JOIN events e
            ON r.event_id = e.event_id
        INNER JOIN attendance a
            ON r.registration_id = a.registration_id
        WHERE r.event_id = ?
          AND r.status = 'Attended'
        ORDER BY p.fullname ASC
    ";

    $participant_stmt = $pdo->prepare($participant_sql);
    $participant_stmt->execute([$selected_event_id]);
    $participants = $participant_stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Special Awards | Admin | EVENTIQ </title>

    <!-- Bootstrap -->
    <link rel="stylesheet" href="../assets/bootstrap/css/bootstrap.min.css">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="../assets/bootstrap/icons/bootstrap-icons.min.css">
    <!-- Custom CSS -->
    <link
        rel="stylesheet"
        href="../assets/css/admin_special_awards.css?v=6">
</head>

<body>
    <?php require_once __DIR__ . '/../includes/admin_sidenavbar.php'; ?>

    <main class="special-awards-page">

        <!-- PAGE HEADER -->
        <div class="page-heading">
            <div>
                <span class="page-label">
                    EVENTIQ ADMIN PANEL
                </span>

                <h2>
                    <i class="bi bi-award"></i>
                    Special Awards
                </h2>

                <p>
                    Create and customize special award certificates
                    for participants who attended your events.
                </p>
            </div>
        </div>

        <!-- FORM CARD -->
        <div class="award-card">
            <div class="card-heading">
                <div class="heading-icon">
                    <i class="bi bi-patch-check"></i>
                </div>

                <div>
                    <h4>Create Special Award</h4>
                    <p>
                        Customize certificate details before issuing.
                    </p>
                </div>
            </div>

            <form
                id="awardForm"
                method="POST"
                action="admin_save_award.php"
                autocomplete="off">

                <!-- CSRF TOKEN -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo e($_SESSION['special_award_csrf']); ?>">

                <!-- UNIQUE CERTIFICATE CODE -->
                <input
                    type="hidden"
                    name="certificate_code"
                    id="certificate_code"
                    value="">

                <!-- PARTICIPANT INFORMATION -->
                <h5 class="section-title">
                    <i class="bi bi-calendar-event"></i>
                    Participant Information
                </h5>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="event_id" class="form-label">
                            Select Event <span class="text-danger">*</span>
                        </label>

                        <select
                            name="event_id"
                            id="event_id"
                            class="form-select"
                            required>

                            <option value="">
                                Select an event
                            </option>

                            <?php foreach ($events as $event): ?>
                                <option
                                    value="<?php echo (int)$event['event_id']; ?>"
                                    <?php echo ($selected_event_id === (int)$event['event_id']) ? 'selected' : ''; ?>>
                                    <?php echo e($event['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label
                            for="registration_id"
                            class="form-label">
                            Attended Participant
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            name="registration_id"
                            id="registration_id"
                            class="form-select"
                            required
                            <?php echo empty($participants) ? 'disabled' : ''; ?>>

                            <option value="">
                                <?php echo $selected_event_id > 0
                                    ? 'Select an attended participant'
                                    : 'Select an event first'; ?>
                            </option>

                            <?php foreach ($participants as $participant): ?>
                                <option
                                    value="<?php echo (int)$participant['registration_id']; ?>"
                                    data-name="<?php echo e($participant['fullname']); ?>"
                                    data-event="<?php echo e($participant['title']); ?>">
                                    <?php echo e($participant['fullname']); ?>
                                    (<?php echo e($participant['email']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- CERTIFICATE CUSTOMIZATION -->
                <h5 class="section-title mt-4">
                    <i class="bi bi-pencil-square"></i>
                    Certificate Customization
                </h5>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label
                            for="certificate_heading"
                            class="form-label">
                            Certificate Heading
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="certificate_heading"
                            id="certificate_heading"
                            class="form-control"
                            value="CERTIFICATE"
                            minlength="3"
                            maxlength="200"
                            required>
                    </div>

                    <div class="col-md-6">
                        <label
                            for="award_title"
                            class="form-label">
                            Award Title
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="award_title"
                            id="award_title"
                            class="form-control"
                            placeholder="Example: Best Presenter Award"
                            minlength="3"
                            maxlength="200"
                            required>
                    </div>

                    <div class="col-12">
                        <label
                            for="achievement_description"
                            class="form-label">
                            Achievement Description
                        </label>

                        <textarea
                            name="achievement_description"
                            id="achievement_description"
                            class="form-control"
                            rows="3"
                            maxlength="1000"
                            placeholder="Enter the reason for presenting this award..."></textarea>

                        <small class="text-muted">
                            Maximum 1000 characters.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label
                            for="recipient_name"
                            class="form-label">
                            Recipient Name
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="recipient_name"
                            id="recipient_name"
                            class="form-control"
                            placeholder="Participant name"
                            minlength="2"
                            maxlength="150"
                            required
                            readonly>
                    </div>

                    <div class="col-md-6">
                        <label
                            for="event_name"
                            class="form-label">
                            Event Name
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="event_name"
                            id="event_name"
                            class="form-control"
                            readonly
                            required>
                    </div>

                    <div class="col-md-6">
                        <label
                            for="signatory_name"
                            class="form-label">
                            Signatory Name
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="signatory_name"
                            id="signatory_name"
                            class="form-control"
                            placeholder="Enter signatory name"
                            minlength="2"
                            maxlength="150"
                            required>
                    </div>

                    <!-- COMPULSORY SIGNATORY DESIGNATION -->
                    <div class="col-md-6">
                        <label
                            for="signatory_designation"
                            class="form-label">
                            Signatory Designation
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="signatory_designation"
                            id="signatory_designation"
                            class="form-control"
                            placeholder="Example: Event Organizer"
                            minlength="2"
                            maxlength="150"
                            required>

                        <small class="text-muted">
                            Signatory designation is required.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label
                            for="issue_date"
                            class="form-label">
                            Issue Date
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="date"
                            name="issue_date"
                            id="issue_date"
                            class="form-control"
                            value="<?php echo date('Y-m-d'); ?>"
                            min="2000-01-01"
                            max="<?php echo date('Y-m-d'); ?>"
                            required>
                    </div>
                </div>

                <!-- ACTION BUTTONS -->
                <div class="form-actions">
                    <button
                        type="button"
                        class="btn-preview"
                        id="previewButton">
                        <i class="bi bi-eye"></i>
                        Preview Certificate
                    </button>

                    <button
                        type="button"
                        class="btn-download"
                        id="downloadButton">
                        <i class="bi bi-download"></i>
                        Download PDF
                    </button>
                </div>
            </form>
        </div>

        <!-- CERTIFICATE PREVIEW -->
        <div class="preview-card" id="previewSection">
            <div class="preview-heading">
                <h4>
                    <i class="bi bi-award"></i>
                    Certificate Preview
                </h4>

                <span>PREVIEW</span>
            </div>

            <div class="certificate-wrapper">
                <div class="certificate">
                    <div class="certificate-inner">
                        <div class="certificate-brand">
                            <div class="brand-symbol">
                                <i class="bi bi-hexagon-fill"></i>
                            </div>

                            <h2>EVENTIQ</h2>
                            <p>
                                EVENT REGISTRATION AND MANAGEMENT
                            </p>
                        </div>

                        <div class="certificate-title-section">
                            <h1 id="previewHeading">
                                CERTIFICATE
                            </h1>

                            <h3>OF SPECIAL RECOGNITION</h3>

                            <p>
                                THIS CERTIFICATE IS PROUDLY PRESENTED TO
                            </p>
                        </div>

                        <div class="award-medal">
                            <div class="medal-circle">
                                <i class="bi bi-trophy-fill"></i>
                                <strong>EVENTIQ</strong>
                                <span>AWARD</span>

                                <div class="medal-stars">
                                    ★ ★ ★
                                </div>
                            </div>
                        </div>

                        <div
                            class="certificate-recipient"
                            id="previewRecipient">
                            Recipient Name
                        </div>

                        <div class="recipient-line"></div>

                        <p class="certificate-description">
                            In recognition of outstanding achievement
                        </p>

                        <h3
                            class="certificate-event"
                            id="previewAward">
                            SPECIAL AWARD
                        </h3>

                        <p
                            class="certificate-achievement"
                            id="previewDescription">
                            Achievement description will appear here.
                        </p>

                        <div class="certificate-event-details">
                            <span>Event:</span>
                            <strong id="previewEvent">
                                Event Name
                            </strong>
                        </div>

                        <div class="certificate-footer">
                            <div class="certificate-signature">
                                <div
                                    class="signature-handwritten"
                                    id="previewSignatory">
                                    Signatory Name
                                </div>

                                <div class="signature-line"></div>

                                <strong>
                                    AUTHORIZED SIGNATORY
                                </strong>

                                <span id="previewDesignation">
                                    EVENTIQ
                                </span>
                            </div>

                            <div class="certificate-qr">
                                <img
                                    id="previewQRCode"
                                    src=""
                                    alt="Special Award Verification QR Code"
                                    style="display: none;">

                                <strong>
                                    SCAN TO VERIFY
                                </strong>

                                <span>EVENTIQ</span>
                            </div>

                            <div class="certificate-details">
                                <p>
                                    Certificate ID:
                                    <strong id="previewCertificateCode">
                                        GENERATED AFTER PREVIEW
                                    </strong>
                                </p>

                                <p>
                                    Issue Date:
                                    <strong id="previewDate">
                                        <?php echo date('d F Y'); ?>
                                    </strong>
                                </p>

                                <p>
                                    Status:
                                    <strong>Preview</strong>
                                </p>
                            </div>

                            <div class="certificate-signature organizer-signature">
                                <div class="signature-handwritten">
                                    EventiQ
                                </div>

                                <div class="signature-line"></div>

                                <strong>
                                    EVENT ORGANIZER
                                </strong>

                                <span>EVENTIQ</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- FORM VALIDATION -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const form = document.getElementById("awardForm");
            const eventSelect = document.getElementById("event_id");
            const participantSelect = document.getElementById("registration_id");

            const heading = document.getElementById("certificate_heading");
            const awardTitle = document.getElementById("award_title");
            const recipient = document.getElementById("recipient_name");
            const eventName = document.getElementById("event_name");
            const signatory = document.getElementById("signatory_name");
            const designation = document.getElementById("signatory_designation");
            const description = document.getElementById("achievement_description");
            const issueDate = document.getElementById("issue_date");

            const namePattern = /^[\p{L}\p{M}][\p{L}\p{M} .'-]*$/u;
            const today = new Date();

            const localToday = [
                today.getFullYear(),
                String(today.getMonth() + 1).padStart(2, "0"),
                String(today.getDate()).padStart(2, "0")
            ].join("-");

            issueDate.max = localToday;

            // =====================================
            // TRIM INPUT VALUES
            // =====================================
            function trimInputs() {
                [
                    heading,
                    awardTitle,
                    recipient,
                    eventName,
                    signatory,
                    designation,
                    description
                ].forEach(function(field) {
                    field.value = field.value.trim();
                });
            }

            // =====================================
            // CUSTOM VALIDATION
            // =====================================
            form.addEventListener("submit", function(event) {
                trimInputs();

                if (!eventSelect.value) {
                    event.preventDefault();
                    alert("Please select an event.");
                    eventSelect.focus();
                    return;
                }

                if (
                    participantSelect.disabled ||
                    !participantSelect.value
                ) {
                    event.preventDefault();
                    alert("Please select an attended participant.");
                    participantSelect.focus();
                    return;
                }

                if (
                    heading.value.length < 3 ||
                    heading.value.length > 200
                ) {
                    event.preventDefault();
                    alert("Certificate heading must contain 3 to 200 characters.");
                    heading.focus();
                    return;
                }

                if (
                    awardTitle.value.length < 3 ||
                    awardTitle.value.length > 200
                ) {
                    event.preventDefault();
                    alert("Award title must contain 3 to 200 characters.");
                    awardTitle.focus();
                    return;
                }

                if (
                    recipient.value.length < 2 ||
                    !namePattern.test(recipient.value)
                ) {
                    event.preventDefault();
                    alert("Please select a valid recipient.");
                    recipient.focus();
                    return;
                }

                if (!eventName.value.trim()) {
                    event.preventDefault();
                    alert("Event name is missing. Please select the event again.");
                    eventSelect.focus();
                    return;
                }

                if (
                    signatory.value.length < 2 ||
                    !namePattern.test(signatory.value)
                ) {
                    event.preventDefault();
                    alert("Please enter a valid signatory name.");
                    signatory.focus();
                    return;
                }

                // =====================================
                // SIGNATORY DESIGNATION VALIDATION
                // =====================================
                if (
                    designation.value.length < 2 ||
                    designation.value.length > 150
                ) {
                    event.preventDefault();
                    alert("Signatory Designation is compulsory. Please enter a designation between 2 and 150 characters.");
                    designation.focus();
                    return;
                }

                if (description.value.length > 1000) {
                    event.preventDefault();
                    alert("Achievement description cannot exceed 1000 characters.");
                    description.focus();
                    return;
                }

                if (
                    !issueDate.value ||
                    issueDate.value < "2000-01-01" ||
                    issueDate.value > localToday
                ) {
                    event.preventDefault();
                    alert("Please select a valid issue date. Future dates are not allowed.");
                    issueDate.focus();
                    return;
                }

                if (!form.checkValidity()) {
                    event.preventDefault();
                    form.reportValidity();
                    return;
                }
            });
        });
    </script>

    <!-- EXISTING JAVASCRIPT -->
    <script src="../assets/js/admin_special_awards.js?v=2"></script>
</body>

</html>