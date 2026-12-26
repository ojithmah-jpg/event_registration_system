<?php

session_start();

// ==========================================
// USER AUTHENTICATION
// ==========================================

if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

// ==========================================
// DATABASE CONNECTION
// ==========================================

require_once __DIR__ . '/../backend/db.php';

// ==========================================
// LOGGED-IN PARTICIPANT DETAILS
// ==========================================

$participant_id = (int) $_SESSION['user_id'];

$user_name = htmlspecialchars(
    $_SESSION['user_name'] ?? 'Participant',
    ENT_QUOTES,
    'UTF-8'
);

// ==========================================
// NOTIFICATION SETUP
// ==========================================

// GENERATE NOTIFICATION CSRF TOKEN

if (empty($_SESSION['notification_csrf'])) {
    $_SESSION['notification_csrf'] = bin2hex(random_bytes(32));
}

// ==========================================
// MARK ALL NOTIFICATIONS AS READ
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['mark_notifications_read'])
) {

    $csrfToken = $_POST['notification_csrf'] ?? '';

    if (
        !hash_equals(
            $_SESSION['notification_csrf'],
            $csrfToken
        )
    ) {
        http_response_code(403);
        exit("Invalid security token.");
    }

    $readSql = "
        UPDATE notifications
        SET is_read = 1
        WHERE participant_id = ?
        AND is_read = 0
    ";

    $readStmt = $pdo->prepare($readSql);
    $readStmt->execute([$participant_id]);

    header("Location: user_homelogin.php");
    exit();
}

// ==========================================
// GET UNREAD NOTIFICATION COUNT
// ==========================================

$countSql = "
    SELECT COUNT(*)
    FROM notifications
    WHERE participant_id = ?
    AND is_read = 0
";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute([$participant_id]);

$unreadNotificationCount = (int) $countStmt->fetchColumn();

// ==========================================
// GET LATEST PARTICIPANT NOTIFICATIONS
// ==========================================

$notificationSql = "
    SELECT
        notification_id,
        event_id,
        title,
        message,
        is_read,
        created_at
    FROM notifications
    WHERE participant_id = ?
    ORDER BY created_at DESC
    LIMIT 10
";

$notificationStmt = $pdo->prepare($notificationSql);
$notificationStmt->execute([$participant_id]);

$notifications = $notificationStmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// GET TOTAL REGISTERED EVENTS
// ==========================================

$registeredQuery = $pdo->prepare("
    SELECT COUNT(*)
    FROM registrations
    WHERE participant_id = ?
    AND status != 'Cancelled'
");

$registeredQuery->execute([$participant_id]);

$totalRegistered = (int) $registeredQuery->fetchColumn();

// ==========================================
// GET PARTICIPANT'S REGISTERED EVENT DETAILS
// ==========================================

$registeredEventsQuery = $pdo->prepare("

    SELECT
        r.registration_id,
        r.status AS registration_status,

        e.event_id,
        e.title AS event_name,
        e.event_date,
        e.event_time,
        e.venue,

        CASE
            WHEN EXISTS (
                SELECT 1
                FROM attendance a
                WHERE a.registration_id = r.registration_id
            )
            THEN 'Attended'
            ELSE 'Not Attended'
        END AS attendance_status

    FROM registrations r

    INNER JOIN events e
        ON r.event_id = e.event_id

    WHERE r.participant_id = ?
    AND r.status != 'Cancelled'

    ORDER BY e.event_date DESC

");

$registeredEventsQuery->execute([$participant_id]);

$registeredEvents = $registeredEventsQuery->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// GET TOTAL ATTENDED EVENTS
// ==========================================

$attendedQuery = $pdo->prepare("
    SELECT COUNT(DISTINCT r.registration_id)
    FROM registrations r
    INNER JOIN attendance a
        ON a.registration_id = r.registration_id
    WHERE r.participant_id = ?
    AND r.status != 'Cancelled'
");

$attendedQuery->execute([$participant_id]);

$totalAttended = (int) $attendedQuery->fetchColumn();

// ==========================================
// GET AVAILABLE CERTIFICATES
// ==========================================

$certificateQuery = $pdo->prepare("

    SELECT
        c.certificate_id,
        c.certificate_code,
        c.signatory_name,
        c.issue_date,
        c.certificate_status,
        c.created_at,

        r.registration_id,

        e.title AS event_name,
        e.event_date

    FROM certificates c

    INNER JOIN registrations r
        ON c.registration_id = r.registration_id

    INNER JOIN events e
        ON r.event_id = e.event_id

    WHERE r.participant_id = ?

    AND c.certificate_status = 'Valid'

    AND EXISTS (
        SELECT 1
        FROM attendance a
        WHERE a.registration_id = r.registration_id
    )

    ORDER BY c.created_at DESC

");

$certificateQuery->execute([$participant_id]);

$certificates = $certificateQuery->fetchAll(PDO::FETCH_ASSOC);

$totalCertificates = count($certificates);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Dashboard | EVENTIQ</title>

    <!-- BOOTSTRAP CSS -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet">

    <!-- CUSTOM CSS -->

    <link
        rel="stylesheet"
        href="/event-registration-system/assets/css/user_homelogin.css?v=2">

    <!-- USER NOTIFICATIONS CSS -->

    <link
        rel="stylesheet"
        href="/event-registration-system/assets/css/user_notifications.css?v=1">

</head>

<body>

    <!-- ==========================================
         WELCOME SECTION
    ========================================== -->

    <div class="welcome-section">

        <h1>
            Hello, <?php echo $user_name; ?>! 👋
        </h1>

        <p>
            Welcome back to EVENTIQ.
            Explore upcoming events and manage your registrations.
        </p>

        <a href="/event-registration-system/user/user_logout.php"
            class="logout-btn">

            <i class="bi bi-box-arrow-right"></i>
            Logout

        </a>

    </div>

    <!-- ==========================================
         MAIN DASHBOARD
    ========================================== -->

    <div class="container dashboard-container">

        <!-- ======================================
             USER NOTIFICATIONS
        ======================================= -->

        <section class="notification-section">

            <!-- NOTIFICATION HEADER -->

            <div class="notification-heading">

                <div class="notification-title">

                    <i class="bi bi-bell"></i>

                    <h2>Notifications</h2>

                    <?php if ($unreadNotificationCount > 0): ?>

                        <span class="notification-count">
                            <?php echo $unreadNotificationCount; ?>
                        </span>

                    <?php endif; ?>

                </div>

                <!-- MARK ALL AS READ -->

                <?php if ($unreadNotificationCount > 0): ?>

                    <form method="POST" action="">

                        <input
                            type="hidden"
                            name="notification_csrf"
                            value="<?php echo htmlspecialchars(
                                        $_SESSION['notification_csrf'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>">

                        <button
                            type="submit"
                            name="mark_notifications_read"
                            value="1"
                            class="mark-read-button">

                            Mark all as read

                        </button>

                    </form>

                <?php endif; ?>

            </div>

            <!-- NOTIFICATION LIST -->

            <div class="notification-list">

                <?php if (!empty($notifications)): ?>

                    <?php foreach ($notifications as $notification): ?>

                        <div class="notification-card <?php echo (int) $notification['is_read'] === 0 ? 'unread' : ''; ?>">

                            <!-- NOTIFICATION ICON -->

                            <div class="notification-icon">

                                <i class="bi bi-calendar-event"></i>

                            </div>

                            <!-- NOTIFICATION CONTENT -->

                            <div class="notification-content">

                                <div class="notification-message-heading">

                                    <h3>
                                        <?php echo htmlspecialchars(
                                            $notification['title'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>
                                    </h3>

                                    <?php if ((int) $notification['is_read'] === 0): ?>

                                        <span class="new-label">
                                            NEW
                                        </span>

                                    <?php endif; ?>

                                </div>

                                <p>
                                    <?php echo htmlspecialchars(
                                        $notification['message'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </p>

                                <!-- NOTIFICATION DATE -->

                                <span class="notification-date">

                                    <i class="bi bi-clock"></i>

                                    <?php
                                    echo date(
                                        'd M Y, h:i A',
                                        strtotime($notification['created_at'])
                                    );
                                    ?>

                                </span>

                                <!-- VIEW EVENTS LINK -->

                                <a href="user_viewevents.php"
                                    class="notification-link">

                                    Explore Events

                                    <i class="bi bi-arrow-right"></i>

                                </a>

                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <!-- EMPTY NOTIFICATION MESSAGE -->

                    <div class="notification-empty">

                        <i class="bi bi-bell-slash"></i>

                        <p>No notifications available.</p>

                    </div>

                <?php endif; ?>

            </div>

        </section>

        <!-- ======================================
             DASHBOARD OVERVIEW
        ======================================= -->

        <div class="summary-section">

            <h4 class="section-heading">
                My Dashboard Overview
            </h4>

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

                        <h3>
                            <?php echo $totalRegistered; ?>
                        </h3>

                        <p>Total Registered Events</p>

                    </div>

                </div>

                <!-- ATTENDED EVENTS -->

                <div class="col-lg-4 col-md-6">

                    <div class="summary-card">

                        <div class="summary-icon">
                            <i class="bi bi-person-check"></i>
                        </div>

                        <h3>
                            <?php echo $totalAttended; ?>
                        </h3>

                        <p>Events Attended</p>

                    </div>

                </div>

                <!-- CERTIFICATES -->

                <div class="col-lg-4 col-md-6">

                    <div class="summary-card">

                        <div class="summary-icon">
                            <i class="bi bi-award"></i>
                        </div>

                        <h3>
                            <?php echo $totalCertificates; ?>
                        </h3>

                        <p>Available Certificates</p>

                    </div>

                </div>

            </div>

        </div>

        <!-- ======================================
             MY REGISTERED EVENTS
        ======================================= -->

        <div class="events-section" id="registered-events">

            <!-- SECTION HEADER -->

            <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">

                <div>

                    <h4 class="section-heading">
                        My Registered Events
                    </h4>

                    <p class="section-description">
                        View and manage your registered event details.
                    </p>

                </div>

                <a href="homepage.php" class="btn-outline-purple mb-3">

                    <i class="bi bi-plus-lg"></i>

                    Browse Events

                </a>

            </div>

            <!-- DISPLAY REGISTERED EVENTS -->

            <?php if (!empty($registeredEvents)): ?>

                <div class="row g-3">

                    <?php foreach ($registeredEvents as $event): ?>

                        <div class="col-lg-6 col-md-12">

                            <div class="event-details-box">

                                <!-- EVENT HEADER -->

                                <div class="event-details-header">

                                    <h5>

                                        <i class="bi bi-calendar-event"></i>

                                        <?php echo htmlspecialchars(
                                            $event['event_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </h5>

                                </div>

                                <!-- EVENT INFORMATION -->

                                <div class="row g-3">

                                    <!-- EVENT DATE -->

                                    <div class="col-md-6">

                                        <div class="event-info">

                                            <i class="bi bi-calendar3"></i>

                                            <span>Event Date:</span>

                                            <?php

                                            echo !empty($event['event_date'])
                                                ? date(
                                                    'd M Y',
                                                    strtotime($event['event_date'])
                                                )
                                                : 'Not available';

                                            ?>

                                        </div>

                                    </div>

                                    <!-- EVENT TIME -->

                                    <div class="col-md-6">

                                        <div class="event-info">

                                            <i class="bi bi-clock"></i>

                                            <span>Event Time:</span>

                                            <?php

                                            echo !empty($event['event_time'])
                                                ? date(
                                                    'h:i A',
                                                    strtotime($event['event_time'])
                                                )
                                                : 'Not available';

                                            ?>

                                        </div>

                                    </div>

                                    <!-- EVENT VENUE -->

                                    <div class="col-md-6">

                                        <div class="event-info">

                                            <i class="bi bi-geo-alt"></i>

                                            <span>Event Venue:</span>

                                            <?php echo htmlspecialchars(
                                                $event['venue'] ?? 'Not available',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>

                                        </div>

                                    </div>

                                    <!-- REGISTRATION STATUS -->

                                    <div class="col-md-6">

                                        <div class="event-info">

                                            <i class="bi bi-person-check"></i>

                                            <span>Registration Status:</span>

                                            <strong>

                                                <?php echo htmlspecialchars(
                                                    $event['registration_status'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>

                                            </strong>

                                        </div>

                                    </div>

                                    <!-- ATTENDANCE STATUS -->

                                    <div class="col-md-6">

                                        <div class="event-info">

                                            <i class="bi bi-clipboard-check"></i>

                                            <span>Attendance Status:</span>

                                            <strong>

                                                <?php echo htmlspecialchars(
                                                    $event['attendance_status'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>

                                            </strong>

                                        </div>

                                    </div>

                                    <!-- REGISTRATION ID -->

                                    <div class="col-md-6">

                                        <div class="event-info">

                                            <i class="bi bi-ticket-perforated"></i>

                                            <span>Registration ID:</span>

                                            <strong>

                                                <?php echo (int) $event['registration_id']; ?>

                                            </strong>

                                        </div>

                                    </div>

                                </div>

                                <hr>

                                <!-- VIEW REGISTRATION DETAILS -->

                                <div class="text-end">

                                    <a
                                        href="user_viewregistration.php?registration_id=<?php echo (int) $event['registration_id']; ?>"
                                        class="btn-purple">

                                        <i class="bi bi-eye"></i>

                                        View Details

                                    </a>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <!-- EMPTY REGISTERED EVENTS MESSAGE -->

                <div class="event-container">

                    <div class="event-placeholder">

                        <i class="bi bi-calendar2-event"></i>

                        <h5>No Registered Events Yet</h5>

                        <p>
                            Your registered events will appear here.
                            Explore available events and register to participate.
                        </p>

                        <a href="homepage.php" class="btn-purple">

                            <i class="bi bi-plus-lg"></i>

                            Browse Events

                        </a>

                    </div>

                </div>

            <?php endif; ?>

        </div>

        <!-- ======================================
             MY CERTIFICATES
        ======================================= -->

        <div class="certificate-section" id="certificates">

            <!-- SECTION HEADING -->

            <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">

                <div>

                    <h4 class="section-heading">

                        <i class="bi bi-award purple-icon"></i>

                        My Certificates

                    </h4>

                    <p class="section-description">

                        View and download certificates for successfully attended events.

                    </p>

                </div>

                <div class="certificate-count">

                    <i class="bi bi-award"></i>

                    <?php echo $totalCertificates; ?> Certificates

                </div>

            </div>

            <!-- DYNAMIC CERTIFICATE CARDS -->

            <?php if ($totalCertificates > 0): ?>

                <div class="row g-3">

                    <?php foreach ($certificates as $certificate): ?>

                        <div class="col-lg-6 col-md-12">

                            <div class="certificate-card">

                                <!-- CARD TOP -->

                                <div class="certificate-card-top">

                                    <div class="certificate-icon">

                                        <i class="bi bi-award-fill"></i>

                                    </div>

                                    <span class="certificate-status">

                                        <i class="bi bi-check-circle-fill"></i>

                                        <?php echo htmlspecialchars(
                                            $certificate['certificate_status'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </span>

                                </div>

                                <!-- EVENT NAME -->

                                <h5>

                                    <?php echo htmlspecialchars(
                                        $certificate['event_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>

                                </h5>

                                <p>
                                    Certificate of Participation
                                </p>

                                <!-- CERTIFICATE DETAILS -->

                                <div class="certificate-details">

                                    <div>

                                        <i class="bi bi-calendar-event"></i>

                                        <span>Event Date:</span>

                                        <?php

                                        echo !empty($certificate['event_date'])
                                            ? date(
                                                'd M Y',
                                                strtotime($certificate['event_date'])
                                            )
                                            : 'Not available';

                                        ?>

                                    </div>

                                    <div>

                                        <i class="bi bi-calendar-check"></i>

                                        <span>Issue Date:</span>

                                        <?php

                                        echo !empty($certificate['issue_date'])
                                            ? date(
                                                'd M Y',
                                                strtotime($certificate['issue_date'])
                                            )
                                            : 'Not available';

                                        ?>

                                    </div>

                                    <div>

                                        <i class="bi bi-patch-check"></i>

                                        <span>Certificate ID:</span>

                                        <?php echo htmlspecialchars(
                                            $certificate['certificate_code'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>

                                    </div>

                                </div>

                                <hr>

                                <!-- VIEW CERTIFICATE BUTTON -->

                                <div class="certificate-actions">

                                    <a
                                        href="user_viewcertificate.php?certificate_id=<?php echo (int) $certificate['certificate_id']; ?>"
                                        class="btn-purple">

                                        <i class="bi bi-eye"></i>

                                        View Certificate

                                    </a>

                                </div>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <!-- EMPTY CERTIFICATE AREA -->

                <div class="certificate-placeholder mt-4">

                    <i class="bi bi-file-earmark-check"></i>

                    <h5>No Certificates Available Yet</h5>

                    <p>

                        Your certificates will appear here after you
                        successfully attend an event and your attendance
                        is verified by the organizer.

                    </p>

                </div>

            <?php endif; ?>

            <!-- INFORMATION BOX -->

            <div class="information-box mt-4">

                <i class="bi bi-info-circle-fill"></i>

                <strong>Important Information:</strong>

                Certificates are displayed only after successful attendance
                verification and certificate issuance.

            </div>

        </div>

    </div>

    <!-- ==========================================
         FOOTER
    ========================================== -->

    <footer>

        <p>

            © 2026 EVENTIQ - Event Registration and Attendance Management System

        </p>

        <small>

            Making Event Management Simple and Efficient.

        </small>

    </footer>

    <!-- BOOTSTRAP JAVASCRIPT -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>