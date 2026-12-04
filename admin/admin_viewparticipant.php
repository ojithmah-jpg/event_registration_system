
<?php

session_start();

require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/admin_auth.php';

// =====================================
// INITIALIZE VARIABLES
// =====================================

$search = trim($_GET['search'] ?? '');

$participants = [];
$totalParticipants = 0;
$message = "";

// =====================================
// RETRIEVE PARTICIPANTS
// =====================================

try {

    $sql = "
        SELECT
            participant_id,
            fullname,
            email,
            phone,
            organization
        FROM participants
    ";

    $params = [];

    // SEARCH PARTICIPANTS

    if ($search !== '') {

        $sql .= "
            WHERE fullname LIKE :search
            OR email LIKE :search
            OR phone LIKE :search
            OR organization LIKE :search
        ";

        $params[':search'] = "%$search%";

    }

    $sql .= " ORDER BY participant_id DESC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    $participants = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalParticipants = count($participants);

} catch (PDOException $e) {

    error_log($e->getMessage());

    $message = "";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Participants | EventIQ Admin</title>

    <!-- Bootstrap CSS -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
<link rel="stylesheet" href="/event-registration-system/assets/css/admin_viewparticipant.css">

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


            <!-- ERROR MESSAGE -->

            <?php if ($message !== ""): ?>

                <div class="alert alert-danger alert-dismissible fade show"
                     role="alert">

                    <?php echo htmlspecialchars($message); ?>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                    </button>

                </div>

            <?php endif; ?>


            <!-- =====================================
                 PARTICIPANT SUMMARY
            ====================================== -->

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
                        Participants available in the system
                    </p>

                </div>

            </div>


            <!-- =====================================
                 PARTICIPANT TABLE CARD
            ====================================== -->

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


                <!-- =====================================
                     SEARCH SECTION
                ====================================== -->

                <form method="GET"
                      action=""
                      class="search-form">

                    <div class="row g-3 align-items-end">

                        <div class="col-lg-9 col-md-8">

                            <label class="form-label"
                                   for="search">

                                Search Participants

                            </label>

                            <div class="search-box">

                                <i class="bi bi-search"></i>

                                <input type="text"
                                       name="search"
                                       id="search"
                                       class="form-control"
                                       placeholder="Search by name, email, phone or organization..."
                                       value="<?php echo htmlspecialchars($search); ?>">

                            </div>

                        </div>


                        <div class="col-lg-3 col-md-4">

                            <div class="search-buttons">

                                <button type="submit"
                                        class="btn-search">

                                    <i class="bi bi-search"></i>

                                    Search

                                </button>

                                <a href="admin_viewparticipants.php"
                                   class="btn-reset"
                                   title="Reset Search">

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

                    <table class="table participant-table align-middle">

                        <thead>

                            <tr>

                                <th>PARTICIPANT ID</th>

                                <th>PARTICIPANT NAME</th>

                                <th>EMAIL ADDRESS</th>

                                <th>PHONE NUMBER</th>

                                <th>ORGANIZATION</th>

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


                                        <!-- EMAIL -->

                                        <td>

                                            <?php echo htmlspecialchars($participant['email']); ?>

                                        </td>


                                        <!-- PHONE -->

                                        <td>

                                            <?php echo htmlspecialchars($participant['phone'] ?? 'N/A'); ?>

                                        </td>


                                        <!-- ORGANIZATION -->

                                        <td>

                                            <?php echo htmlspecialchars($participant['organization'] ?? 'N/A'); ?>

                                        </td>


                                        <!-- ACTION -->

                                        <td>

                                            <a href="admin_participantdetails.php?id=<?php echo (int)$participant['participant_id']; ?>"
                                               class="btn-view"
                                               title="View Participant Details">

                                                <i class="bi bi-eye"></i>

                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="6"
                                        class="empty-state">

                                        <i class="bi bi-person-x"></i>

                                        <h5>No Participants Found</h5>

                                        <p>
                                            No participants match your search.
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

                    participant(s)

                </div>

            </div>

        </div>

    </main>


    <!-- BOOTSTRAP JAVASCRIPT -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
