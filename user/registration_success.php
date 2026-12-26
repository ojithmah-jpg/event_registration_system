
<?php

session_start();

require_once __DIR__ . '/../backend/db.php';

// =============================================
// CHECK REGISTRATION SESSION
// =============================================

if (
    empty($_SESSION['registration_ids']) ||
    empty($_SESSION['registered_event_id']) ||
    !is_array($_SESSION['registration_ids'])
) {

    header("Location: user_events.php");
    exit;

}

$eventId = (int)$_SESSION['registered_event_id'];

$registrationIds = array_values(
    array_unique(
        array_filter(
            array_map('intval', $_SESSION['registration_ids']),
            function ($id) {
                return $id > 0;
            }
        )
    )
);

if (empty($registrationIds)) {

    die("No registration records found.");

}


// =============================================
// RETRIEVE ALL PARTICIPANT REGISTRATIONS
// =============================================

$placeholders = implode(
    ',',
    array_fill(0, count($registrationIds), '?')
);

$sql = "
    SELECT
        r.registration_id,
        r.registration_date,
        r.status,

        p.fullname,
        p.email,
        p.phone,

        e.title AS event_title,
        e.event_date,
        e.event_time,
        e.venue,

        q.qr_token,
        q.qr_image

    FROM registrations r

    INNER JOIN participants p
        ON r.participant_id = p.participant_id

    INNER JOIN events e
        ON r.event_id = e.event_id

    INNER JOIN qr_codes q
        ON r.registration_id = q.registration_id

    WHERE r.registration_id IN ($placeholders)
    AND r.event_id = ?

    ORDER BY r.registration_id ASC
";

$stmt = $pdo->prepare($sql);

$params = array_merge(
    $registrationIds,
    [$eventId]
);

$stmt->execute($params);

$registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =============================================
// CHECK RESULTS
// =============================================

if (empty($registrations)) {

    die("Unable to retrieve registration details.");

}

$event = $registrations[0];

$eventTitle = $event['event_title'];

$participantTotal = count($registrations);


// Prevent another direct refresh from reusing
// the same session ticket data.

unset(
    $_SESSION['registration_ids'],
    $_SESSION['registration_id'],
    $_SESSION['registered_event_id']
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registration Successful | EventiQ</title>

    <link rel="stylesheet" href="../assets/css/registration_success.css">

</head>

<body>

<?php include '../includes/header.php'; ?>

<main class="success-container">


    <!-- SUCCESS HEADING -->

    <section class="success-heading">

        <div class="success-icon">
            &#10003;
        </div>

        <span class="success-label">
            REGISTRATION COMPLETED
        </span>

        <h1>Registration Successful!</h1>

        <p>
            Your registration has been confirmed.
            Individual QR tickets have been generated
            for every participant.
        </p>

    </section>


    <!-- EVENT INFORMATION -->

    <section class="event-information">

        <span class="information-label">
            REGISTERED EVENT
        </span>

        <h2>
            <?= htmlspecialchars($eventTitle) ?>
        </h2>

        <div class="event-information-grid">

            <div>

                <span>Event Date</span>

                <strong>
                    <?= htmlspecialchars($event['event_date']) ?>
                </strong>

            </div>

            <div>

                <span>Event Time</span>

                <strong>
                    <?= htmlspecialchars($event['event_time']) ?>
                </strong>

            </div>

            <div>

                <span>Venue</span>

                <strong>
                    <?= htmlspecialchars($event['venue']) ?>
                </strong>

            </div>

            <div>

                <span>Total Participants</span>

                <strong>
                    <?= $participantTotal ?>
                </strong>

            </div>

        </div>

    </section>


    <!-- PARTICIPANT TICKETS -->

    <section class="tickets-section">

        <div class="tickets-heading">

            <div>

                <span class="information-label">
                    YOUR EVENT TICKETS
                </span>

                <h2>Individual Participant QR Codes</h2>

            </div>

            <span class="ticket-count">
                <?= $participantTotal ?>
                <?= $participantTotal === 1
                    ? 'Participant'
                    : 'Participants' ?>
            </span>

        </div>


        <?php foreach ($registrations as $index => $registration): ?>

            <article class="ticket-card">

                <!-- TICKET HEADER -->

                <div class="ticket-top">

                    <div>

                        <span class="participant-label">

                            PARTICIPANT <?= $index + 1 ?>

                        </span>

                        <h3>
                            <?= htmlspecialchars(
                                $registration['fullname']
                            ) ?>
                        </h3>

                    </div>

                    <span class="status-badge">

                        <?= htmlspecialchars(
                            $registration['status']
                        ) ?>

                    </span>

                </div>


                <!-- TICKET CONTENT -->

                <div class="ticket-content">


                    <!-- PARTICIPANT INFORMATION -->

                    <div class="participant-details">


                        <div class="detail-item">

                            <span>Event Name</span>

                            <strong>
                                <?= htmlspecialchars(
                                    $registration['event_title']
                                ) ?>
                            </strong>

                        </div>


                        <div class="detail-item">

                            <span>Participant Name</span>

                            <strong>
                                <?= htmlspecialchars(
                                    $registration['fullname']
                                ) ?>
                            </strong>

                        </div>


                        <div class="detail-item">

                            <span>Email Address</span>

                            <strong>
                                <?= htmlspecialchars(
                                    $registration['email']
                                ) ?>
                            </strong>

                        </div>


                        <div class="detail-item">

                            <span>Phone Number</span>

                            <strong>
                                <?= htmlspecialchars(
                                    $registration['phone']
                                ) ?>
                            </strong>

                        </div>


                        <div class="detail-item">

                            <span>Registration ID</span>

                            <strong>
                                REG-<?= (int)$registration['registration_id'] ?>
                            </strong>

                        </div>


                        <div class="detail-item">

                            <span>QR Token</span>

                            <strong>
                                <?= htmlspecialchars(
                                    $registration['qr_token']
                                ) ?>
                            </strong>

                        </div>


                    </div>


                    <!-- INDIVIDUAL QR IMAGE -->

                    <div class="qr-section">

                        <img
                            src="../<?= htmlspecialchars(
                                $registration['qr_image']
                            ) ?>"
                            alt="QR Code for <?= htmlspecialchars(
                                $registration['fullname']
                            ) ?>">

                        <span>SCAN TO VERIFY</span>

                        <small>
                            Individual Entry QR Code
                        </small>

                    </div>

                </div>


                <!-- TICKET FOOTER -->

                <div class="ticket-footer">

                    <span>
                        <?= htmlspecialchars(
                            $registration['event_date']
                        ) ?>
                    </span>

                    <span>
                        EventiQ Digital Ticket
                    </span>

                </div>

            </article>

        <?php endforeach; ?>

    </section>


    <!-- ACTION BUTTONS -->

    <div class="success-actions">

        <button
            type="button"
            onclick="window.print()"
            class="print-button">

            Print All Tickets

        </button>

        <a
            href="user_events.php"
            class="home-button">

            Browse Events

        </a>

    </div>


    <p class="success-note">

        Please keep your individual QR ticket safe.
        Present the corresponding QR code when attending the event.

    </p>


</main>

<?php include '../includes/footer.php'; ?>

</body>
</html>
