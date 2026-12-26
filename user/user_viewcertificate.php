
<?php
session_start();

// ==========================================
// CHECK PARTICIPANT LOGIN
// ==========================================

if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

// ==========================================
// DATABASE CONNECTION
// ==========================================

require_once __DIR__ . '/../backend/db.php';

$participant_id = (int) $_SESSION['user_id'];

// ==========================================
// GET CERTIFICATE ID
// ==========================================

$certificate_id = filter_input(
    INPUT_GET,
    'certificate_id',
    FILTER_VALIDATE_INT
);

if (!$certificate_id) {
    die("Invalid certificate ID.");
}

// ==========================================
// RETRIEVE CERTIFICATE AND QR CODE
// ==========================================

$sql = "
    SELECT
        c.certificate_id,
        c.certificate_code,
        c.signatory_name,
        c.issue_date,
        c.certificate_status,

        p.fullname,
        p.email,

        e.title AS event_name,
        e.event_date,

        q.qr_token

    FROM certificates c

    INNER JOIN registrations r
        ON c.registration_id = r.registration_id

    INNER JOIN participants p
        ON r.participant_id = p.participant_id

    INNER JOIN events e
        ON r.event_id = e.event_id

    INNER JOIN qr_codes q
        ON q.registration_id = r.registration_id

    WHERE c.certificate_id = ?
      AND r.participant_id = ?
      AND c.certificate_status = 'Valid'

      AND EXISTS (
          SELECT 1
          FROM attendance a
          WHERE a.registration_id = r.registration_id
      )

    LIMIT 1
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $certificate_id,
    $participant_id
]);

$certificate = $stmt->fetch(PDO::FETCH_ASSOC);

// ==========================================
// CHECK CERTIFICATE ACCESS
// ==========================================

if (!$certificate) {
    http_response_code(404);
    die("Certificate not found or you do not have permission to view it.");
}

// ==========================================
// ESCAPE CERTIFICATE DETAILS
// ==========================================

$participant_name = htmlspecialchars(
    $certificate['fullname'],
    ENT_QUOTES,
    'UTF-8'
);

$event_name = htmlspecialchars(
    $certificate['event_name'],
    ENT_QUOTES,
    'UTF-8'
);

$certificate_code = htmlspecialchars(
    $certificate['certificate_code'],
    ENT_QUOTES,
    'UTF-8'
);

$signatory_name = htmlspecialchars(
    $certificate['signatory_name'] ?? 'Event Organizer',
    ENT_QUOTES,
    'UTF-8'
);

$qr_token = $certificate['qr_token'];

// ==========================================
// QR CODE IMAGE PATH
// ==========================================

$qr_filename = 'qr_' . $qr_token . '.png';

$qr_server_path = __DIR__
    . '/../assets/images/qrcodes/'
    . $qr_filename;

$qr_image_path = '../assets/images/qrcodes/'
    . rawurlencode($qr_filename);

$qr_exists = is_file($qr_server_path);

// ==========================================
// FORMAT DATES
// ==========================================

$event_date = !empty($certificate['event_date'])
    ? date('d F Y', strtotime($certificate['event_date']))
    : 'Not available';

$issue_date = !empty($certificate['issue_date'])
    ? date('d F Y', strtotime($certificate['issue_date']))
    : 'Not available';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Certificate | EVENTIQ</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="/event-registration-system/assets/css/user_viewcertificate.css?v=7"
    >

</head>

<body>

<!-- ======================================
     PAGE HEADER
====================================== -->

<div class="page-header">

    <div>

        <h2>
            <i class="bi bi-award-fill"></i>
            My Certificate
        </h2>

        <p>Your official EVENTIQ participation certificate.</p>

    </div>

    <div class="header-actions">

        <a href="user_homelogin.php" class="btn-outline">

            <i class="bi bi-arrow-left"></i>
            Back to Dashboard

        </a>

        <button
            onclick="window.print()"
            class="btn-gold"
            type="button"
        >

            <i class="bi bi-download"></i>
            Print / Save PDF

        </button>

    </div>

</div>


<!-- ======================================
     CERTIFICATE
====================================== -->

<div class="certificate-wrapper">

    <div class="certificate">

        <!-- DECORATION -->

        <div class="ribbon-decoration"></div>

        <div class="award-medal">

            <div class="medal-inner">

                <i class="bi bi-trophy-fill"></i>

                <span>
                    EVENTIQ<br>
                    AWARD
                </span>

                <div class="medal-stars">
                    ★ ★ ★
                </div>

            </div>

        </div>

        <div class="certificate-frame"></div>


        <div class="certificate-content">

            <!-- BRAND -->

            <div class="brand">

                <i class="bi bi-hexagon-fill"></i>

                <span>EVENTIQ</span>

            </div>

            <div class="brand-subtitle">
                EVENT REGISTRATION AND MANAGEMENT
            </div>


            <!-- TITLE -->

            <h1 class="certificate-title">
                Certificate
            </h1>

            <h3 class="certificate-subtitle">
                OF PARTICIPATION
            </h3>

            <p class="certificate-description">
                THIS CERTIFICATE IS PROUDLY PRESENTED TO
            </p>


            <!-- PARTICIPANT -->

            <div class="participant-name">

                <?php echo $participant_name; ?>

            </div>


            <p class="recognition-text">
                In recognition of successfully attending
            </p>


            <!-- EVENT -->

            <div class="event-name">

                <?php echo $event_name; ?>

            </div>


            <p class="event-date">

                Event Date: <?php echo $event_date; ?>

            </p>


            <p class="appreciation-message">

                We appreciate your participation and contribution.

            </p>

        </div>


        <!-- ======================================
             CERTIFICATE FOOTER
        ====================================== -->

        <div class="certificate-footer">


            <!-- LEFT SIGNATURE -->

            <div class="signature">

                <div class="handwritten-signature">
                    Thushara Pathirana
                </div>

                <div class="signature-line"></div>

                <strong>AUTHORIZED SIGNATORY</strong>

                <span>EVENTIQ</span>

            </div>


            <!-- QR CODE -->

            <div class="certificate-qr">

                <?php if ($qr_exists): ?>

                    <img
                        src="<?php echo htmlspecialchars(
                            $qr_image_path,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>"
                        alt="Participant Verification QR Code"
                        class="qr-image"
                    >

                    <strong>SCAN TO VERIFY</strong>

                    <span>EVENTIQ</span>

                <?php else: ?>

                    <div class="qr-missing">
                        QR Code unavailable
                    </div>

                <?php endif; ?>

            </div>


            <!-- CERTIFICATE DETAILS -->

            <div class="certificate-details">

                <div>
                    <strong>Certificate ID:</strong>
                    <?php echo $certificate_code; ?>
                </div>

                <div>
                    <strong>Issue Date:</strong>
                    <?php echo $issue_date; ?>
                </div>

                <div>
                    <strong>Status:</strong> Valid
                </div>

            </div>


            <!-- RIGHT SIGNATURE -->

            <div class="signature">

                <div class="handwritten-signature">
                    Devnaka Vaas
                </div>

                <div class="signature-line"></div>

                <strong>EVENT ORGANIZER</strong>

                <span>EVENTIQ</span>

            </div>


        </div>

    </div>

</div>


<!-- VERIFICATION NOTE -->

<div class="verification-note">

    This certificate was issued by EVENTIQ Event Registration
    and Attendance Management System.

</div>


</body>
</html>
