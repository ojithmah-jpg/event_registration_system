
<?php

session_start();

require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/admin_auth.php';

// =====================================
// INITIALIZE VARIABLES
// =====================================

$search = trim($_GET['search'] ?? '');
$selectedEvent = $_GET['event_id'] ?? '';

$participants = [];
$events = [];

$totalParticipants = 0;
$eligibleCount = 0;
$generatedCount = 0;

$message = "";
$messageType = "success";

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
// RETRIEVE PARTICIPANTS
// =====================================

try {

    $sql = "
        SELECT
            r.registration_id,
            p.participant_id,
            p.fullname,
            p.email,
            e.event_id,
            e.title,
            a.attendance_id,
            c.certificate_id

        FROM registrations r

        INNER JOIN participants p
            ON r.participant_id = p.participant_id

        INNER JOIN events e
            ON r.event_id = e.event_id

        LEFT JOIN attendance_records a
            ON r.registration_id = a.registration_id

        LEFT JOIN certificates c
            ON r.registration_id = c.registration_id

        WHERE 1 = 1
    ";

    $params = [];

    // FILTER BY EVENT

    if ($selectedEvent !== '') {

        $sql .= " AND e.event_id = :event_id";

        $params[':event_id'] = $selectedEvent;

    }

    // SEARCH PARTICIPANTS

    if ($search !== '') {

        $sql .= "
            AND (
                p.fullname LIKE :search
                OR p.email LIKE :search
                OR e.title LIKE :search
            )
        ";

        $params[':search'] = "%$search%";

    }

    $sql .= " ORDER BY r.registration_id DESC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    $participants = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalParticipants = count($participants);

    // =====================================
    // CALCULATE CERTIFICATE SUMMARY
    // =====================================

    foreach ($participants as $participant) {

        if (!empty($participant['attendance_id'])) {

            $eligibleCount++;

        }

        if (!empty($participant['certificate_id'])) {

            $generatedCount++;

        }

    }

} catch (PDOException $e) {

    error_log($e->getMessage());

    $message = "";
    $messageType = "danger";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Generate Certificates | EventIQ Admin</title>

    <!-- Bootstrap CSS -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->

    <link rel="stylesheet"
          href="/event-registration-system/assets/css/admin_certificate.css">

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
                        Manage and generate certificates for participants
                        who have successfully attended your events.
                    </p>

                </div>

                <a href="admin_manageevent.php" class="btn-back">

                    <i class="bi bi-arrow-left"></i>

                    Back to Events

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
                 CERTIFICATE SUMMARY
            ====================================== -->

            <div class="summary-grid">

                <!-- TOTAL PARTICIPANTS -->

                <div class="summary-card">

                    <div class="summary-icon purple-icon">

                        <i class="bi bi-people-fill"></i>

                    </div>

                    <div>

                        <span>Total Participants</span>

                        <h2><?php echo $totalParticipants; ?></h2>

                        <p>Registered participants</p>

                    </div>

                </div>


                <!-- ELIGIBLE PARTICIPANTS -->

                <div class="summary-card">

                    <div class="summary-icon green-icon">

                        <i class="bi bi-person-check-fill"></i>

                    </div>

                    <div>

                        <span>Eligible Participants</span>

                        <h2><?php echo $eligibleCount; ?></h2>

                        <p>Participants with attendance records</p>

                    </div>

                </div>


                <!-- GENERATED CERTIFICATES -->

                <div class="summary-card">

                    <div class="summary-icon blue-icon">

                        <i class="bi bi-award-fill"></i>

                    </div>

                    <div>

                        <span>Generated Certificates</span>

                        <h2><?php echo $generatedCount; ?></h2>

                        <p>Certificates already generated</p>

                    </div>

                </div>

            </div>


            <!-- =====================================
                 CERTIFICATE TABLE CARD
            ====================================== -->

            <div class="certificate-card">

                <!-- CARD HEADING -->

                <div class="card-heading">

                    <div class="heading-icon">

                        <i class="bi bi-patch-check-fill"></i>

                    </div>

                    <div>

                        <h2>Participant Certificate Information</h2>

                        <p>
                            View attendance eligibility and certificate generation status.
                        </p>

                    </div>

                </div>


                <!-- =====================================
                     SEARCH AND FILTER
                ====================================== -->

                <form method="GET"
                      action=""
                      class="search-form">

                    <div class="row g-3 align-items-end">

                        <!-- SEARCH -->

                        <div class="col-lg-6 col-md-12">

                            <label for="search" class="form-label">

                                Search Participants

                            </label>

                            <div class="search-box">

                                <i class="bi bi-search"></i>

                                <input type="text"
                                       name="search"
                                       id="search"
                                       class="form-control"
                                       placeholder="Search by name, email or event..."
                                       value="<?php echo htmlspecialchars($search); ?>">

                            </div>

                        </div>


                        <!-- EVENT FILTER -->

                        <div class="col-lg-4 col-md-8">

                            <label for="event_id" class="form-label">

                                Filter by Event

                            </label>

                            <select name="event_id"
                                    id="event_id"
                                    class="form-select">

                                <option value="">All Events</option>

                                <?php foreach ($events as $event): ?>

                                    <option value="<?php echo (int)$event['event_id']; ?>"
                                        <?php echo ((string)$selectedEvent === (string)$event['event_id']) ? 'selected' : ''; ?>>

                                        <?php echo htmlspecialchars($event['title']); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- BUTTONS -->

                        <div class="col-lg-2 col-md-4">

                            <div class="search-buttons">

                                <button type="submit" class="btn-search">

                                    <i class="bi bi-search"></i>

                                    Search

                                </button>

                                <a href="admin_certificate.php"
                                   class="btn-reset"
                                   title="Reset Filters">

                                    <i class="bi bi-arrow-counterclockwise"></i>

                                </a>

                            </div>

                        </div>

                    </div>

                </form>


                <!-- =====================================
                     PARTICIPANT TABLE
                ====================================== -->

                <div class="table-responsive">

                    <table class="table certificate-table align-middle">

                        <thead>

                            <tr>

                                <th>REGISTRATION ID</th>

                                <th>PARTICIPANT NAME</th>

                                <th>EVENT NAME</th>

                                <th>EMAIL ADDRESS</th>

                                <th>ATTENDANCE STATUS</th>

                                <th>CERTIFICATE STATUS</th>

                                <th>ACTION</th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php if (!empty($participants)): ?>

                                <?php foreach ($participants as $participant): ?>

                                    <tr>

                                        <!-- REGISTRATION ID -->

                                        <td>

                                            <span class="registration-id">

                                                #<?php echo (int)$participant['registration_id']; ?>

                                            </span>

                                        </td>


                                        <!-- PARTICIPANT NAME -->

                                        <td>

                                            <div class="participant-name">

                                                <div class="participant-avatar">

                                                    <?php

                                                    echo strtoupper(
                                                        substr(
                                                            $participant['fullname'],
                                                            0,
                                                            1
                                                        )
                                                    );

                                                    ?>

                                                </div>

                                                <span>

                                                    <?php echo htmlspecialchars($participant['fullname']); ?>

                                                </span>

                                            </div>

                                        </td>


                                        <!-- EVENT NAME -->

                                        <td>

                                            <?php echo htmlspecialchars($participant['title']); ?>

                                        </td>


                                        <!-- EMAIL -->

                                        <td>

                                            <?php echo htmlspecialchars($participant['email']); ?>

                                        </td>


                                        <!-- ATTENDANCE STATUS -->

                                        <td>

                                            <?php if (!empty($participant['attendance_id'])): ?>

                                                <span class="status-badge attended">

                                                    <i class="bi bi-check-circle-fill"></i>

                                                    Attended

                                                </span>

                                            <?php else: ?>

                                                <span class="status-badge not-attended">

                                                    <i class="bi bi-x-circle-fill"></i>

                                                    Not Attended

                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- CERTIFICATE STATUS -->

                                        <td>

                                            <?php if (!empty($participant['certificate_id'])): ?>

                                                <span class="status-badge generated">

                                                    <i class="bi bi-patch-check-fill"></i>

                                                    Generated

                                                </span>

                                            <?php elseif (!empty($participant['attendance_id'])): ?>

                                                <span class="status-badge pending">

                                                    <i class="bi bi-clock-fill"></i>

                                                    Pending

                                                </span>

                                            <?php else: ?>

                                                <span class="status-badge not-eligible">

                                                    <i class="bi bi-lock-fill"></i>

                                                    Not Eligible

                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- ACTION -->

                                        <td>

                                            <?php if (!empty($participant['attendance_id']) && empty($participant['certificate_id'])): ?>

                                                <a href="admin_generatecertificate.php?registration_id=<?php echo (int)$participant['registration_id']; ?>"
                                                   class="btn-generate"
                                                   title="Generate Certificate">

                                                    <i class="bi bi-award"></i>

                                                </a>

                                            <?php elseif (!empty($participant['certificate_id'])): ?>

                                                <a href="admin_generatecertificate.php?registration_id=<?php echo (int)$participant['registration_id']; ?>"
                                                   class="btn-view"
                                                   title="View Certificate">

                                                    <i class="bi bi-eye"></i>

                                                </a>

                                            <?php else: ?>

                                                <span class="btn-disabled"
                                                      title="Participant is not eligible">

                                                    <i class="bi bi-lock"></i>

                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="7" class="empty-state">

                                        <i class="bi bi-award"></i>

                                        <h5>No Participants Found</h5>

                                        <p>
                                            No participants match your search or selected event.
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

                    <strong><?php echo $totalParticipants; ?></strong>

                    participant(s)

                </div>

            </div>

        </div>

    </main>


    <!-- BOOTSTRAP JAVASCRIPT -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>
