<?php
session_start();

require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/admin_auth.php';

// =====================================
// INITIALIZE VARIABLES
// =====================================

$search = trim($_GET['search'] ?? '');
$eventFilter = $_GET['event'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$registrations = [];
$events = [];
$totalRegistrations = 0;

$message = '';
$messageType = 'success';

// =====================================
// INITIALIZE CSRF TOKEN
// =====================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// =====================================
// DELETE REGISTRATION
// =====================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['delete_registration'])
) {
    $registrationId = $_POST['registration_id'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {
        $message = 'Invalid security token. Please refresh the page and try again.';
        $messageType = 'danger';
    } elseif (
        !ctype_digit((string)$registrationId) ||
        (int)$registrationId < 1
    ) {
        $message = 'Invalid registration ID.';
        $messageType = 'danger';
    } else {
        try {
            $deleteStmt = $pdo->prepare("
                DELETE FROM registrations
                WHERE registration_id = :registration_id
            ");

            $deleteStmt->execute([
                ':registration_id' => (int)$registrationId
            ]);

            if ($deleteStmt->rowCount() > 0) {
                $message = 'Registration deleted successfully.';
                $messageType = 'success';
            } else {
                $message = 'Registration not found.';
                $messageType = 'warning';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());

            $message = 'Unable to delete this registration because it may be linked to other records.';
            $messageType = 'danger';
        }
    }
}

// =====================================
// RETRIEVE EVENTS AND REGISTRATIONS
// =====================================

try {
    // =====================================
    // RETRIEVE EVENTS FOR FILTER
    // =====================================

    $eventStmt = $pdo->query("
        SELECT event_id, title
        FROM events
        ORDER BY event_date DESC
    ");

    $events = $eventStmt->fetchAll(PDO::FETCH_ASSOC);

    // =====================================
    // BUILD REGISTRATION QUERY
    // =====================================

    $sql = "
        SELECT
            r.registration_id,
            r.registration_date,
            r.status AS registration_status,
            p.participant_id,
            p.fullname,
            p.email,
            p.phone,
            e.event_id,
            e.title AS event_title
        FROM registrations r
        INNER JOIN participants p
            ON r.participant_id = p.participant_id
        INNER JOIN events e
            ON r.event_id = e.event_id
        WHERE 1 = 1
    ";

    $params = [];

    // =====================================
    // SEARCH PARTICIPANTS
    // =====================================

    if ($search !== '') {
        $sql .= "
            AND (
                p.fullname LIKE :search
                OR p.email LIKE :search
            )
        ";

        $params[':search'] = '%' . $search . '%';
    }

    // =====================================
    // EVENT FILTER
    // =====================================

    if (
        $eventFilter !== '' &&
        ctype_digit((string)$eventFilter)
    ) {
        $sql .= " AND e.event_id = :event_id";
        $params[':event_id'] = (int)$eventFilter;
    }

    // =====================================
    // STATUS FILTER
    // =====================================

    $allowedStatuses = [
        'Registered',
        'Attended'
    ];

    if (in_array($statusFilter, $allowedStatuses, true)) {
        $sql .= " AND r.status = :status";
        $params[':status'] = $statusFilter;
    }

    // =====================================
    // SORT REGISTRATIONS
    // =====================================

    $sql .= " ORDER BY r.registration_date DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalRegistrations = count($registrations);
} catch (PDOException $e) {
    error_log($e->getMessage());

    $message = 'Unable to retrieve registration information. Please try again.';
    $messageType = 'danger';
}

// =====================================
// HTML ESCAPE HELPER
// =====================================

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Registrations | Admin | EventIQ Admin</title>

    <!-- BOOTSTRAP CSS -->
    <link rel="stylesheet" href="../assets/bootstrap/css/bootstrap.min.css">

    <!-- BOOTSTRAP ICONS -->
    <link rel="stylesheet" href="../assets/bootstrap/icons/bootstrap-icons.min.css">

    <!-- CUSTOM CSS -->
    <link rel="stylesheet" href="/event-registration-system/assets/css/admin_viewregistration.css?v=7">
</head>

<body>
    <!-- =====================================
         ADMIN SIDEBAR
    ====================================== -->

    <?php include __DIR__ . '/../includes/admin_sidenavbar.php'; ?>

    <!-- =====================================
         MAIN CONTENT
    ====================================== -->

    <main class="main-content">
        <div class="registration-page">

            <!-- PAGE HEADER -->
            <div class="registration-header">
                <div>
                    <span class="page-label">
                        EVENTIQ ADMIN PANEL
                    </span>

                    <h1>View Registrations</h1>

                    <p>
                        View and manage participant registrations
                        for your events.
                    </p>
                </div>

                <a href="admin_manageevent.php" class="btn-back">
                    <i class="bi bi-arrow-left"></i>
                    Back to Events
                </a>
            </div>

            <!-- SUCCESS / ERROR MESSAGE -->
            <?php if ($message !== ''): ?>
                <div class="alert alert-<?php echo e($messageType); ?> alert-dismissible fade show">
                    <?php echo e($message); ?>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Close">
                    </button>
                </div>
            <?php endif; ?>

            <!-- REGISTRATION SUMMARY -->
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="bi bi-people"></i>
                </div>

                <div>
                    <span>Total Registrations</span>
                    <h2>
                        <?php echo $totalRegistrations; ?>
                    </h2>
                    <p>
                        Registered participants matching your filters
                    </p>
                </div>
            </div>

            <!-- REGISTRATION TABLE CARD -->
            <div class="registration-card">

                <!-- CARD HEADING -->
                <div class="card-heading">
                    <div class="heading-icon">
                        <i class="bi bi-person-lines-fill"></i>
                    </div>

                    <div>
                        <h2>Participant Registrations</h2>
                        <p>
                            Review participant information and event details.
                        </p>
                    </div>
                </div>

                <!-- SEARCH AND FILTER -->
                <form method="GET" action="" class="filter-form">
                    <div class="row g-3">

                        <!-- SEARCH -->
                        <div class="col-lg-5 col-md-12">
                            <label class="form-label">
                                Search Participants
                            </label>

                            <div class="search-box">
                                <i class="bi bi-search"></i>
                                <input
                                    type="text"
                                    name="search"
                                    class="form-control"
                                    placeholder="Search by name or email..."
                                    value="<?php echo e($search); ?>">
                            </div>
                        </div>

                        <!-- EVENT FILTER -->
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">
                                Filter by Event
                            </label>

                            <select name="event" class="form-select">
                                <option value="">
                                    All Events
                                </option>

                                <?php foreach ($events as $event): ?>
                                    <option
                                        value="<?php echo (int)$event['event_id']; ?>"
                                        <?php echo (string)$eventFilter === (string)$event['event_id'] ? 'selected' : ''; ?>>
                                        <?php echo e($event['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- STATUS FILTER -->
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">
                                Status
                            </label>

                            <select name="status" class="form-select">
                                <option value="">
                                    All Status
                                </option>
                                <option
                                    value="Registered"
                                    <?php echo $statusFilter === 'Registered' ? 'selected' : ''; ?>>
                                    Registered
                                </option>
                                <option
                                    value="Attended"
                                    <?php echo $statusFilter === 'Attended' ? 'selected' : ''; ?>>
                                    Attended
                                </option>
                            </select>
                        </div>

                        <!-- FILTER BUTTONS -->
                        <div class="col-lg-2 col-md-12 filter-buttons">
                            <button type="submit" class="btn-search">
                                <i class="bi bi-funnel"></i>
                                Filter
                            </button>

                            <!-- CLEAR FILTERS -->
                            <a
                                href="<?php echo e($_SERVER['PHP_SELF']); ?>"
                                class="btn-reset"
                                title="Clear Filters"
                                aria-label="Clear Filters">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        </div>
                    </div>
                </form>

                <!-- REGISTRATION TABLE -->
                <div class="table-responsive">
                    <table class="table registration-table align-middle">
                        <thead>
                            <tr>
                                <th>REG. ID</th>
                                <th>PARTICIPANT</th>
                                <th>EMAIL</th>
                                <th>PHONE</th>
                                <th>EVENT</th>
                                <th>REGISTRATION DATE</th>
                                <th>STATUS</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (!empty($registrations)): ?>
                                <?php foreach ($registrations as $registration): ?>
                                    <tr>
                                        <!-- REGISTRATION ID -->
                                        <td>
                                            <span class="registration-id">
                                                #<?php echo (int)$registration['registration_id']; ?>
                                            </span>
                                        </td>

                                        <!-- PARTICIPANT -->
                                        <td>
                                            <div class="participant-name">
                                                <div class="participant-avatar">
                                                    <?php
                                                    echo e(
                                                        strtoupper(
                                                            substr($registration['fullname'], 0, 1)
                                                        )
                                                    );
                                                    ?>
                                                </div>
                                                <span>
                                                    <?php echo e($registration['fullname']); ?>
                                                </span>
                                            </div>
                                        </td>

                                        <!-- EMAIL -->
                                        <td>
                                            <?php echo e($registration['email']); ?>
                                        </td>

                                        <!-- PHONE -->
                                        <td>
                                            <?php echo e($registration['phone'] ?? 'N/A'); ?>
                                        </td>

                                        <!-- EVENT -->
                                        <td>
                                            <span class="event-name">
                                                <?php echo e($registration['event_title']); ?>
                                            </span>
                                        </td>

                                        <!-- REGISTRATION DATE -->
                                        <td>
                                            <?php
                                            echo !empty($registration['registration_date'])
                                                ? e(date(
                                                    'd M Y',
                                                    strtotime($registration['registration_date'])
                                                ))
                                                : 'N/A';
                                            ?>
                                        </td>

                                        <!-- STATUS -->
                                        <td>
                                            <?php
                                            $statusClass = 'status-registered';

                                            if ($registration['registration_status'] === 'Attended') {
                                                $statusClass = 'status-attended';
                                            }
                                            ?>
                                            <span class="status-badge <?php echo e($statusClass); ?>">
                                                <?php echo e($registration['registration_status']); ?>
                                            </span>
                                        </td>

                                        <!-- DELETE BUTTON ONLY -->
                                        <td>
                                            <form
                                                method="POST"
                                                action=""
                                                class="delete-registration-form"
                                                onsubmit="return confirm('Are you sure you want to delete this registration? This action cannot be undone.');">

                                                <input
                                                    type="hidden"
                                                    name="registration_id"
                                                    value="<?php echo (int)$registration['registration_id']; ?>">

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?php echo e($csrfToken); ?>">

                                                <input
                                                    type="hidden"
                                                    name="delete_registration"
                                                    value="1">

                                                <button
                                                    type="submit"
                                                    class="btn-delete"
                                                    title="Delete Registration"
                                                    aria-label="Delete Registration">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <!-- EMPTY STATE -->
                                <tr>
                                    <td colspan="8" class="empty-state">
                                        <i class="bi bi-people"></i>
                                        <h5>No Registrations Found</h5>
                                        <p>
                                            There are no participant registrations
                                            matching your search.
                                        </p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- TABLE FOOTER -->
                <div class="table-footer">
                    Showing
                    <strong><?php echo $totalRegistrations; ?></strong>
                    registration(s)
                </div>
            </div>
        </div>
    </main>

    <!-- BOOTSTRAP JAVASCRIPT -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>