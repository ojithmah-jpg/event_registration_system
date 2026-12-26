<?php
session_start();

require_once __DIR__ . '/../backend/db.php';

// =====================================
// VALIDATE EVENT ID
// =====================================

$event_id = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);

if (!$event_id || $event_id <= 0) {
    die('Invalid event selection.');
}

// =====================================
// VALIDATE PAYMENT ID
// =====================================

$payment_id = filter_input(INPUT_GET, 'payment_id', FILTER_VALIDATE_INT);

if (!$payment_id || $payment_id <= 0) {
    die('Invalid payment reference. Please complete payment first.');
}

// Verify payment belongs to current session.
if (
    (int)($_SESSION['payment_id'] ?? 0) !== $payment_id ||
    (int)($_SESSION['payment_event_id'] ?? 0) !== $event_id
) {
    die('Payment verification failed.');
}

// =====================================
// RETRIEVE EVENT
// =====================================

$stmt = $pdo->prepare("
    SELECT *
    FROM events
    WHERE event_id = ?
      AND status = 'Published'
      AND registration_deadline >= CURDATE()
      AND event_date >= CURDATE()
    LIMIT 1
");

$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    die('This event is unavailable for registration.');
}

// =====================================
// VERIFY PAYMENT RECORD
// =====================================

$stmt = $pdo->prepare("
    SELECT *
    FROM payments
    WHERE payment_id = ?
      AND event_id = ?
      AND payment_status = 'Pending'
      AND expires_at > NOW()
    LIMIT 1
");

$stmt->execute([$payment_id, $event_id]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    die('Your payment reservation has expired or is invalid. Please try again.');
}

// =====================================
// VERIFY PAYMENT QUANTITY
// =====================================

$paymentCount = (int)$payment['ticket_count'];

if (
    $paymentCount < 1 ||
    $paymentCount !== (int)($_SESSION['payment_ticket_count'] ?? 0)
) {
    die('Payment quantity verification failed.');
}

// =====================================
// CHECK EVENT CAPACITY
// =====================================

// Count confirmed registrations.
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM registrations
    WHERE event_id = ?
      AND status <> 'Cancelled'
");

$stmt->execute([$event_id]);
$registeredCount = (int)$stmt->fetchColumn();

// Count other active pending reservations.
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(ticket_count), 0)
    FROM payments
    WHERE event_id = ?
      AND payment_status = 'Pending'
      AND expires_at > NOW()
      AND payment_id <> ?
");

$stmt->execute([$event_id, $payment_id]);
$otherPendingCount = (int)$stmt->fetchColumn();

$totalReserved = $registeredCount + $otherPendingCount;

$remainingSeats = max(
    0,
    (int)$event['max_participants'] - $totalReserved
);

if ($paymentCount > $remainingSeats) {
    die('Not enough available seats for your registration.');
}

$maxRegistrationCount = min(
    $paymentCount,
    $remainingSeats
);

// =====================================
// CSRF TOKEN
// =====================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Registration | User | EventiQ</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="/event-registration-system/assets/css/user_registration.css?v=5">
</head>

<body>

    <?php include __DIR__ . '/../includes/header.php'; ?>

    <main class="registration-section">

        <div class="registration-container">

            <!-- PAGE HEADING -->
            <div class="page-heading">

                <span class="section-label">EVENT REGISTRATION</span>

                <h1>Participant <span>Registration</span></h1>

                <p>
                    Complete the details of all participants included
                    in your ticket payment.
                </p>

            </div>

            <!-- SELECTED EVENT -->
            <section class="registration-card selected-event">

                <span class="section-label">SELECTED EVENT</span>

                <h2>
                    <?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>
                </h2>

                <div class="event-details">

                    <p>
                        <strong>Event Date:</strong>
                        <?= htmlspecialchars($event['event_date']) ?>
                    </p>

                    <p>
                        <strong>Event Time:</strong>
                        <?= htmlspecialchars($event['event_time']) ?>
                    </p>

                    <p>
                        <strong>Venue:</strong>
                        <?= htmlspecialchars($event['venue']) ?>
                    </p>

                    <p>
                        <strong>Available Seats:</strong>
                        <?= $remainingSeats ?>
                    </p>

                </div>

            </section>

            <!-- REGISTRATION CARD -->
            <section class="registration-card">

                <div class="form-heading">

                    <div>

                        <span class="section-label">JOIN THE EVENT</span>

                        <h2>Participant Details</h2>

                        <p>
                            Enter the details of every participant.
                            Each participant will receive an individual QR code.
                        </p>

                    </div>

                    <div class="form-icon" aria-hidden="true">👥</div>

                </div>

                <!-- PAYMENT SUMMARY -->
                <div class="alert alert-primary">

                    <strong>Payment Confirmed for Registration:</strong>

                    <div class="mt-2">

                        <p class="mb-1">
                            Paid Tickets:
                            <strong><?= $paymentCount ?></strong>
                        </p>

                        <p class="mb-1">
                            Required Participants:
                            <strong><?= $paymentCount ?></strong>
                        </p>

                        <p class="mb-0">
                            Payment Reference:
                            <strong>#<?= $payment_id ?></strong>
                        </p>

                    </div>

                    <small class="d-block mt-2">
                        Please enter exactly <?= $paymentCount ?> participant(s).
                    </small>

                </div>

                <!-- PROGRESS -->
                <div class="progress-wrapper">

                    <div class="progress-heading">

                        <span>Registration Progress</span>

                        <strong id="progressPercentage">0%</strong>

                    </div>

                    <div class="progress-track">

                        <div id="registrationProgress"></div>

                    </div>

                    <div class="progress-footer">

                        <span id="progressStatus">Let's get started!</span>

                        <span id="participantCount">
                            0 / <?= $paymentCount ?> participants
                        </span>

                    </div>

                </div>

                <!-- REGISTRATION FORM -->
                <form
                    id="registrationForm"
                    method="POST"
                    action="process_registration.php"
                    novalidate>

                    <!-- CSRF -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <!-- EVENT -->
                    <input
                        type="hidden"
                        name="event_id"
                        value="<?= $event_id ?>">

                    <!-- PAYMENT -->
                    <input
                        type="hidden"
                        name="payment_id"
                        value="<?= $payment_id ?>">

                    <!-- LIMITS -->
                    <input
                        type="hidden"
                        id="maxParticipants"
                        value="<?= $maxRegistrationCount ?>">

                    <input
                        type="hidden"
                        id="paymentCount"
                        value="<?= $paymentCount ?>">

                    <div id="participantsContainer">

                        <!-- FIRST PARTICIPANT -->
                        <div class="participant-card" data-participant>

                            <div class="participant-card-heading">

                                <div>

                                    <span class="section-label">MAIN PARTICIPANT</span>

                                    <h3>Participant 1</h3>

                                </div>

                                <span class="participant-number">01</span>

                            </div>

                            <div class="form-grid">

                                <div class="form-group">

                                    <label for="participant0Fullname">
                                        Full Name <span>*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="participant0Fullname"
                                        name="participants[0][fullname]"
                                        placeholder="Enter full name"
                                        maxlength="150"
                                        minlength="2"
                                        autocomplete="name"
                                        data-field="fullname"
                                        required>

                                    <small class="error-message"></small>

                                </div>

                                <div class="form-group">

                                    <label for="participant0Email">
                                        Email Address <span>*</span>
                                    </label>

                                    <input
                                        type="email"
                                        id="participant0Email"
                                        name="participants[0][email]"
                                        placeholder="example@gmail.com"
                                        maxlength="150"
                                        autocomplete="email"
                                        title="Please enter a valid Gmail address ending with @gmail.com."
                                        data-field="email"
                                        required>

                                    <small class="error-message"></small>

                                </div>

                                <div class="form-group">

                                    <label for="participant0Phone">
                                        Phone Number <span>*</span>
                                    </label>

                                    <input
                                        type="tel"
                                        id="participant0Phone"
                                        name="participants[0][phone]"
                                        placeholder="0771234567"
                                        maxlength="20"
                                        autocomplete="tel"
                                        data-field="phone"
                                        required>

                                    <small class="error-message"></small>

                                </div>

                            </div>

                            <input
                                type="hidden"
                                name="participants[0][qr_token]"
                                data-qr-token>

                            <input
                                type="hidden"
                                name="participants[0][qr_image_data]"
                                data-qr-image>

                        </div>

                    </div>

                    <!-- ADD PARTICIPANT -->
                    <div class="add-participant-wrapper">

                        <button
                            type="button"
                            id="addParticipantButton"
                            class="add-participant-btn">

                            + Add Another Participant

                        </button>

                        <p>
                            You can register a maximum of <?= $paymentCount ?> participant(s),
                            based on your paid tickets.
                        </p>

                    </div>

                    <!-- SUMMARY -->
                    <div class="participant-summary">

                        <div>

                            <span>Total Participants</span>

                            <h3 id="totalParticipants">1</h3>

                        </div>

                        <div class="summary-description">

                            <?= $paymentCount ?> paid ticket(s) required.

                        </div>

                    </div>

                    <!-- TERMS -->
                    <div class="terms-wrapper">

                        <input
                            type="checkbox"
                            id="terms"
                            name="terms"
                            value="1"
                            required>

                        <label for="terms">

                            I agree to the event registration terms
                            and conditions.

                            <span>*</span>

                        </label>

                    </div>

                    <!-- SUBMIT -->
                    <button
                        type="submit"
                        id="submitButton"
                        class="register-btn">

                        Confirm Registration &amp; Generate QR Codes

                        <span>→</span>

                    </button>

                    <p class="secure-note">

                        Your registration details will be securely processed.
                        Each participant receives an individual QR code.

                    </p>

                    <p
                        id="formError"
                        class="error-message"
                        role="alert"
                        aria-live="polite">
                    </p>

                </form>

            </section>

        </div>

    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="../assets/js/qr_generator.js"></script>

    <script src="../assets/js/user_registration.js?v=6"></script>

</body>

</html>