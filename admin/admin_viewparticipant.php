<?php
session_start();

require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/admin_auth.php';

// =====================================
// PAGE URL
// =====================================

$pageUrl = $_SERVER['SCRIPT_NAME'];

// =====================================
// CSRF TOKEN
// =====================================

if (empty($_SESSION['participant_csrf'])) {
    $_SESSION['participant_csrf'] = bin2hex(random_bytes(32));
}

// =====================================
// INITIALIZE VARIABLES
// =====================================

$search = trim($_GET['search'] ?? '');
$participants = [];
$participantQrCodes = [];
$totalParticipants = 0;

$message = $_SESSION['participant_message'] ?? '';
$messageType = $_SESSION['participant_message_type'] ?? 'success';

unset(
    $_SESSION['participant_message'],
    $_SESSION['participant_message_type']
);

// =====================================
// REMOVE PARTICIPANT (SOFT DELETE)
// =====================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['remove_participant'])
) {
    $participantId = filter_var(
        $_POST['participant_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $csrfToken = $_POST['csrf_token'] ?? '';
    $search = trim($_POST['search'] ?? '');

    if (
        !$participantId ||
        empty($csrfToken) ||
        !hash_equals($_SESSION['participant_csrf'], $csrfToken)
    ) {
        $_SESSION['participant_message'] = 'Invalid request. Please try again.';
        $_SESSION['participant_message_type'] = 'danger';
    } else {
        try {
            // CHECK WHETHER PARTICIPANT EXISTS AND IS ACTIVE

            $checkStmt = $pdo->prepare("
                SELECT participant_id
                FROM participants
                WHERE participant_id = :participant_id
                AND is_active = 1
            ");

            $checkStmt->execute([
                ':participant_id' => $participantId
            ]);

            if ($checkStmt->fetch(PDO::FETCH_ASSOC)) {
                // SOFT DELETE: PRESERVE REGISTRATIONS AND CERTIFICATES

                $deleteStmt = $pdo->prepare("
                    UPDATE participants
                    SET is_active = 0
                    WHERE participant_id = :participant_id
                    AND is_active = 1
                ");

                $deleteStmt->execute([
                    ':participant_id' => $participantId
                ]);

                if ($deleteStmt->rowCount() > 0) {
                    $_SESSION['participant_message'] =
                        'Participant removed successfully.';

                    $_SESSION['participant_message_type'] = 'success';
                } else {
                    $_SESSION['participant_message'] =
                        'Unable to remove this participant.';

                    $_SESSION['participant_message_type'] = 'danger';
                }
            } else {
                $_SESSION['participant_message'] =
                    'Participant not found or already removed.';

                $_SESSION['participant_message_type'] = 'danger';
            }
        } catch (PDOException $e) {
            error_log('Participant removal error: ' . $e->getMessage());

            $_SESSION['participant_message'] =
                'An error occurred while removing the participant.';

            $_SESSION['participant_message_type'] = 'danger';
        }
    }

    // REDIRECT BACK TO THE SAME PAGE

    $redirectUrl = $pageUrl;

    if ($search !== '') {
        $redirectUrl .= '?' . http_build_query([
            'search' => $search
        ]);
    }

    header('Location: ' . $redirectUrl);
    exit;
}

// =====================================
// RETRIEVE ACTIVE PARTICIPANTS
// =====================================

try {
    $sql = "
        SELECT
            participant_id,
            fullname,
            email,
            phone
        FROM participants
        WHERE is_active = 1
    ";

    $params = [];

    if ($search !== '') {
        $sql .= "
            AND (
                fullname LIKE :search_name
                OR email LIKE :search_email
                OR phone LIKE :search_phone
            )
        ";

        $searchValue = '%' . $search . '%';

        $params[':search_name'] = $searchValue;
        $params[':search_email'] = $searchValue;
        $params[':search_phone'] = $searchValue;
    }

    $sql .= " ORDER BY participant_id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $participants = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalParticipants = count($participants);

    // =====================================
    // RETRIEVE PARTICIPANT QR CODES
    // =====================================

    if (!empty($participants)) {
        $participantIds = array_column(
            $participants,
            'participant_id'
        );

        $placeholders = implode(
            ',',
            array_fill(0, count($participantIds), '?')
        );

        $qrSql = "
            SELECT
                r.participant_id,
                q.qr_token
            FROM registrations r
            INNER JOIN qr_codes q
                ON q.registration_id = r.registration_id
            WHERE r.participant_id IN ($placeholders)
            ORDER BY r.registration_id DESC
        ";

        $qrStmt = $pdo->prepare($qrSql);
        $qrStmt->execute($participantIds);

        $qrResults = $qrStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($qrResults as $qr) {
            $participantQrCodes[$qr['participant_id']][] =
                $qr['qr_token'];
        }
    }
} catch (PDOException $e) {
    error_log('Participant retrieval error: ' . $e->getMessage());

    $message = 'Unable to retrieve participant information.';
    $messageType = 'danger';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Participants | Admin | EventIQ</title>

    <!-- BOOTSTRAP CSS -->
    <link rel="stylesheet" href="../assets/bootstrap/css/bootstrap.min.css">

    <!-- BOOTSTRAP ICONS -->
    <link rel="stylesheet" href="../assets/bootstrap/icons/bootstrap-icons.min.css">

    <!-- CUSTOM CSS -->
    <link
        rel="stylesheet"
        href="/event-registration-system/assets/css/admin_viewparticipant.css?v=13">
</head>

<body>

    <!-- ADMIN SIDEBAR -->
    <?php
    include __DIR__ . '/../includes/admin_sidenavbar.php';
    ?>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="participant-page">

            <!-- PAGE HEADER -->
            <div class="participant-header">
                <div>
                    <span class="page-label">
                        EVENTIQ ADMIN PANEL
                    </span>

                    <h1>View Participants</h1>

                    <p>
                        View and manage all participants
                        registered in your event management system.
                    </p>
                </div>

                <a href="admin_manageevent.php" class="btn-back">
                    <i class="bi bi-arrow-left"></i>
                    Back to Events
                </a>
            </div>

            <!-- MESSAGE -->
            <?php if ($message !== ''): ?>
                <div
                    class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show"
                    role="alert">

                    <?php echo htmlspecialchars($message); ?>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                    </button>
                </div>
            <?php endif; ?>

            <!-- PARTICIPANT SUMMARY -->
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="bi bi-people-fill"></i>
                </div>

                <div>
                    <span>Total Participants</span>

                    <h2>
                        <?php echo $totalParticipants; ?>
                    </h2>

                    <p>
                        Active participants available in the system
                    </p>
                </div>
            </div>

            <!-- PARTICIPANT TABLE CARD -->
            <div class="participant-card">

                <!-- CARD HEADING -->
                <div class="card-heading">
                    <div class="heading-icon">
                        <i class="bi bi-person-vcard"></i>
                    </div>

                    <div>
                        <h2>Participant Information</h2>

                        <p>
                            View participant details and contact information.
                        </p>
                    </div>
                </div>

                <!-- SEARCH SECTION -->
                <form
                    method="GET"
                    action="<?php echo htmlspecialchars($pageUrl); ?>"
                    class="search-form">

                    <div class="row g-3 align-items-end">
                        <div class="col-lg-9 col-md-8">
                            <label class="form-label" for="search">
                                Search Participants
                            </label>

                            <div class="search-box">
                                <i class="bi bi-search"></i>

                                <input
                                    type="text"
                                    name="search"
                                    id="search"
                                    class="form-control"
                                    placeholder="Search by name, email or phone..."
                                    value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>

                        <div class="col-lg-3 col-md-4">
                            <div class="search-buttons">
                                <button type="submit" class="btn-search">
                                    <i class="bi bi-search"></i>
                                    Search
                                </button>

                                <a
                                    href="<?php echo htmlspecialchars($pageUrl); ?>"
                                    class="btn-reset"
                                    title="Reset Search">

                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </form>

                <!-- PARTICIPANT TABLE -->
                <div class="table-responsive">
                    <table class="table participant-table align-middle">
                        <thead>
                            <tr>
                                <th>PARTICIPANT ID</th>
                                <th>PARTICIPANT NAME</th>
                                <th>EMAIL ADDRESS</th>
                                <th>PHONE NUMBER</th>
                                <th>QR CODE</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (!empty($participants)): ?>
                                <?php foreach ($participants as $participant): ?>
                                    <tr>

                                        <!-- PARTICIPANT ID -->
                                        <td>
                                            <span class="participant-id">
                                                #<?php echo (int)$participant['participant_id']; ?>
                                            </span>
                                        </td>

                                        <!-- PARTICIPANT NAME -->
                                        <td>
                                            <div class="participant-name">
                                                <div class="participant-avatar">
                                                    <?php
                                                    echo htmlspecialchars(
                                                        strtoupper(
                                                            substr($participant['fullname'], 0, 1)
                                                        )
                                                    );
                                                    ?>
                                                </div>

                                                <span>
                                                    <?php echo htmlspecialchars($participant['fullname']); ?>
                                                </span>
                                            </div>
                                        </td>

                                        <!-- EMAIL -->
                                        <td>
                                            <?php echo htmlspecialchars($participant['email']); ?>
                                        </td>

                                        <!-- PHONE -->
                                        <td>
                                            <?php echo htmlspecialchars($participant['phone'] ?? 'N/A'); ?>
                                        </td>

                                        <!-- QR CODE AND REGISTRATION NUMBER -->
                                        <td>
                                            <?php
                                            $participantId = $participant['participant_id'];
                                            $qrCodes = $participantQrCodes[$participantId] ?? [];
                                            ?>

                                            <?php if (!empty($qrCodes)): ?>
                                                <div class="qr-code-container">
                                                    <?php foreach ($qrCodes as $qrToken): ?>
                                                        <?php
                                                        $qrFilename = 'qr_' . $qrToken . '.png';

                                                        $qrImagePath = '../assets/images/qrcodes/' .
                                                            rawurlencode($qrFilename);
                                                        ?>

                                                        <div class="qr-item">
                                                            <a
                                                                href="<?php echo htmlspecialchars($qrImagePath); ?>"
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                title="View QR Code">

                                                                <img
                                                                    src="<?php echo htmlspecialchars($qrImagePath); ?>"
                                                                    alt="Participant QR Code"
                                                                    class="participant-qr">
                                                            </a>

                                                            <span class="qr-number">
                                                                <?php echo htmlspecialchars($qrToken); ?>
                                                            </span>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="qr-unavailable">
                                                    Not Available
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- REMOVE ACTION -->
                                        <td>
                                            <div class="action-buttons">
                                                <form
                                                    method="POST"
                                                    action="<?php echo htmlspecialchars($pageUrl); ?>"
                                                    class="remove-form"
                                                    onsubmit="return confirm('Are you sure you want to remove this participant?');">

                                                    <input
                                                        type="hidden"
                                                        name="participant_id"
                                                        value="<?php echo (int)$participant['participant_id']; ?>">

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?php echo htmlspecialchars($_SESSION['participant_csrf']); ?>">

                                                    <input
                                                        type="hidden"
                                                        name="search"
                                                        value="<?php echo htmlspecialchars($search); ?>">

                                                    <button
                                                        type="submit"
                                                        name="remove_participant"
                                                        value="1"
                                                        class="btn-remove"
                                                        title="Remove Participant">

                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="empty-state">
                                        <i class="bi bi-person-x"></i>

                                        <h5>No Participants Found</h5>

                                        <p>
                                            No active participants match your search.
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

                    <strong>
                        <?php echo $totalParticipants; ?>
                    </strong>

                    active participant(s)
                </div>
            </div>
        </div>
    </main>

    <!-- BOOTSTRAP JAVASCRIPT -->
    <script src="../assets/bootstrap/js/bootstrap.bundle.min.js"></script>

</body>

</html>