<?php

require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../backend/db.php';

// ==========================================
// HELPER FUNCTION
// ==========================================

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// ==========================================
// INITIALIZE SESSION AND CSRF TOKEN
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ==========================================
// DELETE EVENT
// ==========================================

$deleteMessage = '';
$deleteMessageType = 'info';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['delete_event'])
) {
    $eventId = filter_input(
        INPUT_POST,
        'event_id',
        FILTER_VALIDATE_INT
    );

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !$eventId ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        $deleteMessage = 'Invalid delete request.';
        $deleteMessageType = 'danger';
    } else {
        try {
            // CHECK EXISTING REGISTRATIONS

            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM registrations
                WHERE event_id = ?
            ");

            $stmt->execute([$eventId]);
            $registrationCount = (int)$stmt->fetchColumn();

            // CHECK EXISTING PAYMENTS

            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM payments
                WHERE event_id = ?
            ");

            $stmt->execute([$eventId]);
            $paymentCount = (int)$stmt->fetchColumn();

            // PREVENT DELETION IF RELATED RECORDS EXIST

            if ($registrationCount > 0 || $paymentCount > 0) {
                $deleteMessage =
                    'This event cannot be deleted because registrations or payment records already exist.';

                $deleteMessageType = 'warning';
            } else {
                // DELETE EVENT

                $stmt = $pdo->prepare("
                    DELETE FROM events
                    WHERE event_id = ?
                ");

                $stmt->execute([$eventId]);

                if ($stmt->rowCount() > 0) {
                    $deleteMessage = 'Event deleted successfully.';
                    $deleteMessageType = 'success';
                } else {
                    $deleteMessage = 'Event not found.';
                    $deleteMessageType = 'warning';
                }
            }
        } catch (PDOException $ex) {
            error_log('EventIQ Delete Error: ' . $ex->getMessage());

            $deleteMessage = 'Unable to delete this event.';
            $deleteMessageType = 'danger';
        }
    }
}

// ==========================================
// INITIALIZE DASHBOARD VARIABLES
// ==========================================

$totalEvents = 0;
$totalParticipants = 0;
$totalRegistrations = 0;
$totalAttendance = 0;
$totalCertificates = 0;

$recentEvents = [];
$registrationOverview = [];

$dashboardError = '';

// ==========================================
// FETCH DASHBOARD DATA
// ==========================================

try {
    // 1. TOTAL EVENTS

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM events
    ");

    $totalEvents = (int)$stmt->fetchColumn();

    // 2. TOTAL REGISTERED PARTICIPANTS

    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT participant_id)
        FROM registrations
        WHERE status IS NULL OR status <> 'Cancelled'
    ");

    $totalParticipants = (int)$stmt->fetchColumn();

    // 3. TOTAL REGISTRATIONS

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM registrations
        WHERE status IS NULL OR status <> 'Cancelled'
    ");

    $totalRegistrations = (int)$stmt->fetchColumn();

    // 4. TOTAL ATTENDANCE

    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT registration_id)
        FROM attendance
    ");

    $totalAttendance = (int)$stmt->fetchColumn();

    // 5. TOTAL VALID CERTIFICATES

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM certificates
        WHERE certificate_status = 'Valid'
    ");

    $totalCertificates = (int)$stmt->fetchColumn();

    // 6. RECENT EVENTS

    $stmt = $pdo->query("
        SELECT
            event_id,
            title,
            event_date,
            registration_deadline,
            venue,
            status,
            CASE
                WHEN status = 'Draft'
                    THEN 'Draft'
                WHEN event_date < CURDATE()
                    THEN 'Event Closed'
                WHEN registration_deadline < CURDATE()
                    THEN 'Registration Closed'
                ELSE status
            END AS display_status
        FROM events
        ORDER BY event_id DESC
        LIMIT 5
    ");

    $recentEvents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 7. REGISTRATION OVERVIEW

    $stmt = $pdo->query("
        SELECT
            e.event_id,
            e.title,
            COUNT(DISTINCT r.registration_id) AS total_registrations
        FROM events e
        LEFT JOIN registrations r
            ON e.event_id = r.event_id
            AND (
                r.status IS NULL
                OR r.status <> 'Cancelled'
            )
        GROUP BY
            e.event_id,
            e.title
        ORDER BY e.event_id DESC
        LIMIT 5
    ");

    $registrationOverview = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    error_log('EventIQ Dashboard Error: ' . $ex->getMessage());

    $dashboardError =
        'Unable to load dashboard information. Please check your database structure.';
}

// ==========================================
// CHART CALCULATIONS
// ==========================================

// MAXIMUM REGISTRATION COUNT

$maxRegistrations = 1;

foreach ($registrationOverview as $item) {
    $maxRegistrations = max(
        $maxRegistrations,
        (int)$item['total_registrations']
    );
}

// ATTENDANCE DOUGHNUT CALCULATIONS

$totalAttended = min(
    $totalAttendance,
    $totalRegistrations
);

$totalNotAttended = max(
    0,
    $totalRegistrations - $totalAttended
);

$attendancePercentage = $totalRegistrations > 0
    ? round(($totalAttended / $totalRegistrations) * 100)
    : 0;

// ==========================================
// EVENT STATUS CLASS
// ==========================================

function getStatusClass($status)
{
    $status = strtolower(trim((string)$status));

    if ($status === 'published') {
        return 'status-published';
    }

    if ($status === 'draft') {
        return 'status-draft';
    }

    if ($status === 'registration closed') {
        return 'status-registration-closed';
    }

    if ($status === 'event closed') {
        return 'status-event-closed';
    }

    return 'status-other';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta
        name="csrf-token"
        content="<?= e($_SESSION['csrf_token']) ?>">

    <title>Dashboard | Admin | EventIQ</title>

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="../assets/bootstrap/css/bootstrap.min.css">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="../assets/bootstrap/icons/bootstrap-icons.min.css">

    <!-- Custom Dashboard CSS -->
    <link
        rel="stylesheet"
        href="../assets/css/admin_dashboard.css?v=17">
</head>

<body>

    <?php include '../includes/admin_sidenavbar.php'; ?>

    <div class="main-content">

        <!-- =====================================
             TOP HEADER
        ====================================== -->

        <div class="dashboard-header">
            <div>
                <span class="page-label">
                    EVENTIQ ADMIN PANEL
                </span>

                <h2>Admin Dashboard</h2>

                <p>
                    Oversee event management and administrative operations.
                </p>
            </div>

            <div class="header-actions">
                <div class="notification-wrapper">
                    <button
                        class="notification-btn"
                        type="button"
                        id="notificationButton"
                        aria-label="Notifications"
                        aria-expanded="false">

                        <i class="bi bi-bell"></i>

                        <span
                            class="notification-count"
                            id="notificationCount"
                            style="display:none;">
                            0
                        </span>
                    </button>

                    <div
                        class="notification-dropdown"
                        id="notificationDropdown"
                        style="display:none;">

                        <div class="notification-header">
                            <h6>Notifications</h6>

                            <button
                                type="button"
                                id="deleteAllNotifications">
                                Clear All
                            </button>
                        </div>

                        <div
                            class="notification-list"
                            id="notificationList">

                            <p class="notification-loading">
                                Loading notifications...
                            </p>
                        </div>
                    </div>
                </div>

                <div class="admin-profile">
                    <div class="profile-avatar">A</div>

                    <div>
                        <h6>Administrator</h6>
                    </div>
                </div>
            </div>
        </div>

        <!-- =====================================
             PAGE TITLE
        ====================================== -->

        <div class="section-heading">
            <div>
                <h4>Dashboard Overview</h4>
            </div>

            <a href="admin_summery.php" class="add-event-btn">
                <i class="bi bi-plus-lg"></i>
                Summary Reports
            </a>
        </div>

        <!-- =====================================
             DELETE MESSAGE
        ====================================== -->

        <?php if (!empty($deleteMessage)): ?>
            <div class="alert alert-<?= e($deleteMessageType) ?>">
                <?= e($deleteMessage) ?>
            </div>
        <?php endif; ?>

        <!-- DATABASE ERROR -->

        <?php if (!empty($dashboardError)): ?>
            <div class="dashboard-error">
                <i class="bi bi-exclamation-triangle"></i>
                <?= e($dashboardError) ?>
            </div>
        <?php endif; ?>

        <!-- =====================================
             STATISTICS CARDS
        ====================================== -->

        <div class="row g-4 stats-section">

            <!-- TOTAL EVENTS -->

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon purple">
                            <i class="bi bi-calendar-event"></i>
                        </div>

                        <span class="stat-label">Events</span>
                    </div>

                    <h3 class="data-number">
                        <?= number_format($totalEvents) ?>
                    </h3>

                    <strong>Total Events</strong>
                </div>
            </div>

            <!-- TOTAL PARTICIPANTS -->

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon blue">
                            <i class="bi bi-people"></i>
                        </div>

                        <span class="stat-label">Participants</span>
                    </div>

                    <h3 class="data-number">
                        <?= number_format($totalParticipants) ?>
                    </h3>

                    <strong>Registered Participants</strong>
                </div>
            </div>

            <!-- TOTAL ATTENDANCE -->

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon green">
                            <i class="bi bi-person-check"></i>
                        </div>

                        <span class="stat-label">Attendance</span>
                    </div>

                    <h3 class="data-number">
                        <?= number_format($totalAttendance) ?>
                    </h3>

                    <strong>Total Attendees</strong>
                </div>
            </div>

            <!-- TOTAL CERTIFICATES -->

            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon orange">
                            <i class="bi bi-award"></i>
                        </div>

                        <span class="stat-label">Certificates</span>
                    </div>

                    <h3 class="data-number">
                        <?= number_format($totalCertificates) ?>
                    </h3>

                    <strong>Certificates Issued</strong>
                </div>
            </div>
        </div>

        <!-- =====================================
             RECENT EVENTS
        ====================================== -->

        <div class="row g-4 dashboard-content">
            <div class="col-12">
                <div class="dashboard-panel">
                    <div class="panel-header">
                        <div>
                            <h5>Recent Events</h5>
                        </div>

                        <a
                            href="../user/user_viewevents.php"
                            class="view-all">

                            View All
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table dashboard-table">
                            <thead>
                                <tr>
                                    <th>Event Name</th>
                                    <th>Date</th>
                                    <th>Venue</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (!empty($recentEvents)): ?>
                                    <?php foreach ($recentEvents as $event): ?>
                                        <tr>
                                            <!-- EVENT NAME -->
                                            <td>
                                                <strong>
                                                    <?= e($event['title']) ?>
                                                </strong>
                                            </td>

                                            <!-- EVENT DATE -->
                                            <td class="event-date">
                                                <?= !empty($event['event_date'])
                                                    ? date(
                                                        'd M Y',
                                                        strtotime($event['event_date'])
                                                    )
                                                    : 'Not specified'
                                                ?>
                                            </td>

                                            <!-- VENUE -->
                                            <td>
                                                <?= e(
                                                    $event['venue'] ?: 'Not specified'
                                                ) ?>
                                            </td>

                                            <!-- EVENT STATUS -->
                                            <td>
                                                <span class="event-status <?= getStatusClass($event['display_status']) ?>">
                                                    <?= e($event['display_status']) ?>
                                                </span>
                                            </td>

                                            <!-- DELETE ACTION ONLY -->
                                            <td>
                                                <form
                                                    method="POST"
                                                    action=""
                                                    onsubmit="return confirm('Are you sure you want to delete this event?');">

                                                    <input
                                                        type="hidden"
                                                        name="event_id"
                                                        value="<?= (int)$event['event_id'] ?>">

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= e($_SESSION['csrf_token']) ?>">

                                                    <button
                                                        type="submit"
                                                        name="delete_event"
                                                        class="event-action delete-action"
                                                        title="Delete Event"
                                                        aria-label="Delete Event">

                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            No events available.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (empty($recentEvents)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="bi bi-calendar2-x"></i>
                            </div>

                            <h6>No event details available</h6>
                            <p>Create your first event to see it here.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- =====================================
             REGISTRATION AND ATTENDANCE CHARTS
        ====================================== -->

        <div class="row g-4 bottom-section">

            <!-- REGISTRATION BAR CHART -->

            <div class="col-lg-6">
                <div class="dashboard-panel bottom-panel">
                    <div class="panel-header">
                        <div>
                            <h5>Registration Overview</h5>
                        </div>

                        <i class="bi bi-bar-chart-fill overview-icon"></i>
                    </div>

                    <?php if (!empty($registrationOverview)): ?>
                        <div class="chart-container">
                            <div class="registration-chart">
                                <?php foreach ($registrationOverview as $item): ?>
                                    <?php
                                    $count = (int)$item['total_registrations'];
                                    $barHeight = ($count / $maxRegistrations) * 75;
                                    ?>

                                    <div class="registration-bar-item">
                                        <span class="registration-bar-value">
                                            <?= number_format($count) ?>
                                        </span>

                                        <div
                                            class="registration-bar"
                                            style="height: <?= $barHeight ?>%;"
                                            title="<?= e($item['title']) ?>: <?= $count ?> registrations">
                                        </div>

                                        <span class="registration-bar-label">
                                            <?= e($item['title']) ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="chart-empty">
                            <i class="bi bi-bar-chart"></i>
                            No registration data available.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ATTENDANCE DOUGHNUT CHART -->

            <div class="col-lg-6">
                <div class="dashboard-panel bottom-panel">
                    <div class="panel-header">
                        <div>
                            <h5>Attendance Overview</h5>
                        </div>

                        <i class="bi bi-pie-chart-fill overview-icon"></i>
                    </div>

                    <?php if ($totalRegistrations > 0): ?>
                        <div class="attendance-chart-wrapper">

                            <!-- DOUGHNUT CHART -->

                            <div
                                class="attendance-doughnut"
                                style="background: conic-gradient(
                                    #172554 0% <?= $attendancePercentage ?>%,
                                    #A78BFA <?= $attendancePercentage ?>% 100%
                                )">

                                <div class="doughnut-center">
                                    <h3>
                                        <?= $attendancePercentage ?>%
                                    </h3>

                                    <span>Attendance</span>
                                </div>
                            </div>

                            <!-- CHART LEGEND -->

                            <div class="attendance-legend">
                                <div class="legend-item">
                                    <span class="legend-color legend-attended"></span>
                                    <span>Attended</span>

                                    <strong>
                                        <?= number_format($totalAttended) ?>
                                    </strong>
                                </div>

                                <div class="legend-item">
                                    <span class="legend-color legend-pending"></span>
                                    <span>Not Attended</span>

                                    <strong>
                                        <?= number_format($totalNotAttended) ?>
                                    </strong>
                                </div>

                                <div class="legend-item">
                                    <span
                                        class="legend-color"
                                        style="background:#E2E8F0;">
                                    </span>

                                    <span>Total Registered</span>

                                    <strong>
                                        <?= number_format($totalRegistrations) ?>
                                    </strong>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="chart-empty">
                            <i class="bi bi-pie-chart"></i>
                            No attendance data available.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT -->
    <script src="/event-registration-system/assets/js/admin_notification.js"></script>

</body>

</html>