<?php

session_start();

require_once __DIR__ . '/../backend/db.php';

// =====================================
// ACCEPT POST REQUESTS ONLY
// =====================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: view_events.php');
    exit;
}

// =====================================
// VALIDATE CSRF
// =====================================

if (
    empty($_POST['csrf_token']) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    die('Invalid request. Please refresh the page and try again.');
}

// =====================================
// VALIDATE EVENT ID
// =====================================

$event_id = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);

if (!$event_id || $event_id <= 0) {
    die('Invalid event selection.');
}

// =====================================
// VALIDATE PAYMENT ID
// =====================================

$payment_id = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);

if (!$payment_id || $payment_id <= 0) {
    die('Invalid payment reference.');
}

// =====================================
// VERIFY PAYMENT SESSION
// =====================================

if (
    (int)($_SESSION['payment_id'] ?? 0) !== $payment_id ||
    (int)($_SESSION['payment_event_id'] ?? 0) !== $event_id
) {
    die('Payment verification failed.');
}

// =====================================
// VALIDATE PARTICIPANTS
// =====================================

$participants = $_POST['participants'] ?? [];

if (!is_array($participants) || count($participants) < 1) {
    die('Please enter at least one participant.');
}

if (count($participants) > 10) {
    die('Maximum participant limit exceeded.');
}

if (array_keys($participants) !== range(0, count($participants) - 1)) {
    die('Invalid participant information.');
}

// =====================================
// VALIDATE TERMS
// =====================================

if (($_POST['terms'] ?? '') !== '1') {
    die('Please accept the terms and conditions.');
}

$registrationCount = count($participants);

$qrDirectory = __DIR__ . '/../assets/images/qrcodes/';

$createdFiles = [];
$successfulRegistrations = [];

try {

    // =====================================
    // START DATABASE TRANSACTION
    // =====================================

    $pdo->beginTransaction();

    // =====================================
    // VERIFY EVENT AND LOCK
    // =====================================

    $stmt = $pdo->prepare("
        SELECT *
        FROM events
        WHERE event_id = ?
          AND status = 'Published'
          AND registration_deadline >= CURDATE()
          AND event_date >= CURDATE()
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([$event_id]);

    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$event) {
        throw new Exception('This event is no longer available.');
    }

    // =====================================
    // VERIFY PAYMENT RECORD
    // =====================================

    $paymentStmt = $pdo->prepare("
        SELECT *
        FROM payments
        WHERE payment_id = ?
          AND event_id = ?
          AND payment_status = 'Pending'
          AND expires_at > NOW()
        LIMIT 1
        FOR UPDATE
    ");

    $paymentStmt->execute([
        $payment_id,
        $event_id
    ]);

    $payment = $paymentStmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        throw new Exception(
            'Payment is invalid, expired or already processed.'
        );
    }

    // =====================================
    // VERIFY PAYMENT COUNT
    // =====================================

    $paymentCount = (int)$payment['ticket_count'];

    if ($paymentCount < 1) {
        throw new Exception('Invalid payment quantity.');
    }

    if (
        $paymentCount !==
        (int)($_SESSION['payment_ticket_count'] ?? 0)
    ) {
        throw new Exception('Payment quantity verification failed.');
    }

    // =====================================
    // COMPARE PAYMENT AND REGISTRATION
    // =====================================

    if ($registrationCount !== $paymentCount) {
        throw new Exception(
            'Ticket quantity mismatch! You paid for ' .
                $paymentCount .
                ' ticket(s), but submitted ' .
                $registrationCount .
                ' participant(s). Please register exactly ' .
                $paymentCount .
                ' participant(s).'
        );
    }

    // =====================================
    // CHECK AVAILABLE EVENT CAPACITY
    // =====================================

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM registrations
        WHERE event_id = ?
          AND status <> 'Cancelled'
    ");

    $stmt->execute([$event_id]);

    $registeredCount = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(ticket_count), 0)
        FROM payments
        WHERE event_id = ?
          AND payment_status = 'Pending'
          AND expires_at > NOW()
          AND payment_id <> ?
    ");

    $stmt->execute([
        $event_id,
        $payment_id
    ]);

    $otherPendingCount = (int)$stmt->fetchColumn();

    $totalReserved = $registeredCount + $otherPendingCount;

    $remainingSeats =
        (int)$event['max_participants'] - $totalReserved;

    if ($remainingSeats < 0) {
        throw new Exception('Event capacity has been exceeded.');
    }

    if ($registrationCount > $remainingSeats) {
        throw new Exception(
            'Not enough available seats for all participants.'
        );
    }

    // =====================================
    // CREATE QR DIRECTORY
    // =====================================

    if (
        !is_dir($qrDirectory) &&
        !mkdir($qrDirectory, 0755, true)
    ) {
        throw new Exception('Unable to create QR code directory.');
    }

    // =====================================
    // PREPARE SQL STATEMENTS
    // =====================================

    $findParticipant = $pdo->prepare("
        SELECT participant_id
        FROM participants
        WHERE email = ?
        LIMIT 1
    ");

    $insertParticipant = $pdo->prepare("
        INSERT INTO participants
            (fullname, email, phone)
        VALUES (?, ?, ?)
    ");

    $updateParticipant = $pdo->prepare("
        UPDATE participants
        SET fullname = ?, phone = ?
        WHERE participant_id = ?
    ");

    $checkRegistration = $pdo->prepare("
        SELECT registration_id
        FROM registrations
        WHERE participant_id = ?
          AND event_id = ?
          AND status <> 'Cancelled'
        LIMIT 1
    ");

    $insertRegistration = $pdo->prepare("
        INSERT INTO registrations
            (participant_id, event_id, registration_date, status)
        VALUES (?, ?, NOW(), 'Registered')
    ");

    $insertQR = $pdo->prepare("
        INSERT INTO qr_codes
            (registration_id, qr_token, qr_image)
        VALUES (?, ?, ?)
    ");

    $checkQRToken = $pdo->prepare("
        SELECT qr_token
        FROM qr_codes
        WHERE qr_token = ?
        LIMIT 1
    ");

    // =====================================
    // PREPARE ADMIN NOTIFICATION
    // =====================================

    // Each participant receives a separate notification.
    // participant_id and registration_id are included
    // to satisfy the notification table structure.

    $notificationStmt = $pdo->prepare("
        INSERT INTO admin_notifications
            (
                event_id,
                registration_id,
                participant_id,
                title,
                message,
                is_read,
                created_at
            )
        VALUES (?, ?, ?, ?, ?, 0, NOW())
    ");

    // =====================================
    // PROCESS EACH PARTICIPANT
    // =====================================

    $submittedEmails = [];
    $submittedQRTokens = [];

    foreach ($participants as $participant) {

        $fullname = trim($participant['fullname'] ?? '');

        $email = strtolower(
            trim($participant['email'] ?? '')
        );

        $phone = trim($participant['phone'] ?? '');

        $qrToken = strtoupper(
            trim($participant['qr_token'] ?? '')
        );

        $qrImageData = $participant['qr_image_data'] ?? '';

        // =====================================
        // VALIDATE NAME
        // =====================================

        if (
            strlen($fullname) < 2 ||
            strlen($fullname) > 150 ||
            !preg_match(
                "/^[\p{L}\p{M} .'-]+$/u",
                $fullname
            )
        ) {
            throw new Exception('Invalid participant name.');
        }

        // =====================================
        // VALIDATE GMAIL ADDRESS
        // =====================================

        if (
            strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !preg_match(
                '/^[a-zA-Z0-9._%+-]+@gmail\.com$/i',
                $email
            )
        ) {
            throw new Exception(
                'Please enter a valid Gmail address ending with @gmail.com.'
            );
        }

        // =====================================
        // VALIDATE PHONE
        // =====================================

        $normalizedPhone = preg_replace(
            '/[\s-]/',
            '',
            $phone
        );

        if (
            strlen($phone) > 20 ||
            !preg_match(
                '/^(?:\+94|0)?7[0-9]{8}$/',
                $normalizedPhone
            )
        ) {
            throw new Exception('Invalid Sri Lankan phone number.');
        }

        // =====================================
        // CHECK DUPLICATE EMAIL
        // =====================================

        if (isset($submittedEmails[$email])) {
            throw new Exception(
                'The same email address cannot be entered twice.'
            );
        }

        $submittedEmails[$email] = true;

        // =====================================
        // VALIDATE QR TOKEN
        // =====================================

        if (!preg_match('/^REG-\d{4}-\d{3}$/', $qrToken)) {
            throw new Exception('Invalid QR code token.');
        }

        if (isset($submittedQRTokens[$qrToken])) {
            throw new Exception('Duplicate QR code token detected.');
        }

        $submittedQRTokens[$qrToken] = true;

        $checkQRToken->execute([$qrToken]);

        if ($checkQRToken->fetch()) {
            throw new Exception(
                'This QR code token already exists. Please try again.'
            );
        }

        // =====================================
        // VALIDATE QR IMAGE
        // =====================================

        if (
            !is_string($qrImageData) ||
            !preg_match(
                '#^data:image/png;base64,([A-Za-z0-9+/]+={0,2})$#',
                $qrImageData,
                $imageMatches
            )
        ) {
            throw new Exception('Invalid QR code image.');
        }

        $imageBinary = base64_decode(
            $imageMatches[1],
            true
        );

        $imageInfo = $imageBinary !== false
            ? @getimagesizefromstring($imageBinary)
            : false;

        if (
            $imageBinary === false ||
            strlen($imageBinary) > 500000 ||
            $imageInfo === false ||
            $imageInfo[2] !== IMAGETYPE_PNG
        ) {
            throw new Exception('Unable to process QR code image.');
        }

        // =====================================
        // FIND EXISTING PARTICIPANT
        // =====================================

        $findParticipant->execute([$email]);

        $existingParticipant = $findParticipant->fetch(
            PDO::FETCH_ASSOC
        );

        if ($existingParticipant) {

            $participantId = (int)$existingParticipant['participant_id'];

            $updateParticipant->execute([
                $fullname,
                $phone,
                $participantId
            ]);
        } else {

            $insertParticipant->execute([
                $fullname,
                $email,
                $phone
            ]);

            $participantId = (int)$pdo->lastInsertId();
        }

        // =====================================
        // CHECK EXISTING REGISTRATION
        // =====================================

        $checkRegistration->execute([
            $participantId,
            $event_id
        ]);

        if ($checkRegistration->fetch()) {
            throw new Exception(
                $fullname .
                    ' is already registered for this event.'
            );
        }

        // =====================================
        // CREATE REGISTRATION
        // =====================================

        $insertRegistration->execute([
            $participantId,
            $event_id
        ]);

        $registrationId = (int)$pdo->lastInsertId();

        // =====================================
        // SAVE QR IMAGE
        // =====================================

        $filename = 'qr_' . $qrToken . '.png';

        $filePath = $qrDirectory . $filename;

        if (
            file_put_contents(
                $filePath,
                $imageBinary,
                LOCK_EX
            ) === false
        ) {
            throw new Exception('Unable to save QR code.');
        }

        $createdFiles[] = $filePath;

        $relativePath =
            'assets/images/qrcodes/' . $filename;

        // =====================================
        // SAVE QR INFORMATION
        // =====================================

        $insertQR->execute([
            $registrationId,
            $qrToken,
            $relativePath
        ]);

        // =====================================
        // CREATE ADMIN NOTIFICATION
        // =====================================

        $notificationTitle = 'New Event Registration';

        $notificationMessage =
            $fullname .
            ' successfully registered for "' .
            $event['title'] .
            '".';

        $notificationStmt->execute([
            $event_id,
            $registrationId,
            $participantId,
            $notificationTitle,
            $notificationMessage
        ]);

        // =====================================
        // STORE SUCCESSFUL REGISTRATION
        // =====================================

        $successfulRegistrations[] = [
            'participant_name' => $fullname,
            'participant_id' => $participantId,
            'registration_id' => $registrationId,
            'event_name' => $event['title'],
            'qr_token' => $qrToken,
            'qr_image' => $relativePath
        ];
    }

    // =====================================
    // UPDATE PAYMENT STATUS
    // =====================================

    $updatePayment = $pdo->prepare("
        UPDATE payments
        SET payment_status = 'Paid'
        WHERE payment_id = ?
          AND payment_status = 'Pending'
    ");

    $updatePayment->execute([$payment_id]);

    if ($updatePayment->rowCount() !== 1) {
        throw new Exception(
            'Unable to complete the payment record.'
        );
    }

    // =====================================
    // COMMIT TRANSACTION
    // =====================================

    $pdo->commit();

    // Clear completed payment session.
    unset(
        $_SESSION['payment_id'],
        $_SESSION['payment_event_id'],
        $_SESSION['payment_ticket_count'],
        $_SESSION['payment_amount']
    );

    // Generate a fresh CSRF token for future forms.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Remove created QR files if registration fails.
    foreach ($createdFiles as $file) {

        if (is_file($file)) {
            unlink($file);
        }
    }

    die('Registration failed: ' .
        htmlspecialchars(
            $e->getMessage(),
            ENT_QUOTES,
            'UTF-8'
        ));
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registration Successful | EventiQ</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

</head>

<body>

    <div class="container py-5">

        <div class="text-center mb-4">

            <h1 class="text-success">
                Registration Successful!
            </h1>

            <p>
                Your payment and participant registrations
                have been processed successfully.
            </p>

            <p class="fw-bold">
                Total Registered Participants:
                <?= count($successfulRegistrations) ?>
            </p>

        </div>

        <?php foreach ($successfulRegistrations as $registration): ?>

            <div class="card mb-4 mx-auto" style="max-width:450px;">

                <div class="card-body text-center">

                    <h5>
                        <?= htmlspecialchars(
                            $registration['participant_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </h5>

                    <p>
                        Event:
                        <?= htmlspecialchars(
                            $registration['event_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <img
                        src="/event-registration-system/<?= htmlspecialchars(
                                                            $registration['qr_image'],
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        ) ?>"
                        alt="Participant QR Code"
                        width="200"
                        height="200">

                    <p class="text-muted mt-2">
                        Individual Participant QR Ticket
                    </p>

                    <button
                        type="button"
                        class="btn btn-primary"
                        onclick="window.print()">

                        Print QR Ticket

                    </button>

                </div>

            </div>

        <?php endforeach; ?>

        <div class="text-center">

            <a href="view_events.php" class="btn btn-outline-primary">
                Back to Events
            </a>

        </div>

    </div>

</body>

</html>