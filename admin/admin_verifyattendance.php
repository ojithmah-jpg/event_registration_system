
<?php

session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../backend/db.php';

function sendResponse(bool $success, string $message, array $data = []): void
{
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Invalid request method.');
}

$qr_token = trim($_POST['qr_code'] ?? '');

if (!preg_match('/^REG-\d{4}-\d{3}$/', $qr_token)) {
    sendResponse(false, 'Invalid QR code format.');
}

try {
    $pdo->beginTransaction();

    // Find and lock the registration associated with the QR token.
    $stmt = $pdo->prepare("
        SELECT
            r.registration_id,
            r.status,
            p.fullname,
            p.email,
            e.title AS event_title,
            q.qr_token
        FROM qr_codes q
        INNER JOIN registrations r
            ON q.registration_id = r.registration_id
        INNER JOIN participants p
            ON r.participant_id = p.participant_id
        INNER JOIN events e
            ON r.event_id = e.event_id
        WHERE q.qr_token = ?
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([$qr_token]);
    $registration = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$registration) {
        $pdo->rollBack();
        sendResponse(false, 'QR code not found. Registration is invalid.');
    }

    // Check cancelled registration.
    if ($registration['status'] === 'Cancelled') {
        $pdo->rollBack();
        sendResponse(false, 'This registration has been cancelled.');
    }

    // Check existing attendance.
    $checkAttendance = $pdo->prepare("
        SELECT attendance_id
        FROM attendance_records
        WHERE registration_id = ?
        LIMIT 1
    ");

    $checkAttendance->execute([
        $registration['registration_id']
    ]);

    if ($checkAttendance->fetch()) {
        $pdo->rollBack();
        sendResponse(false, 'This participant has already been marked as attended.');
    }

    // Record attendance.
    $insertAttendance = $pdo->prepare("
        INSERT INTO attendance_records (registration_id)
        VALUES (?)
    ");

    $insertAttendance->execute([
        $registration['registration_id']
    ]);

    // Update registration status.
    $updateRegistration = $pdo->prepare("
        UPDATE registrations
        SET status = 'Attended'
        WHERE registration_id = ?
    ");

    $updateRegistration->execute([
        $registration['registration_id']
    ]);

    $pdo->commit();

    sendResponse(
        true,
        'Attendance recorded successfully!',
        [
            'registration_id' => $registration['registration_id'],
            'participant_name' => $registration['fullname'],
            'participant_email' => $registration['email'],
            'event_title' => $registration['event_title'],
            'qr_token' => $registration['qr_token'],
            'attended_at' => date('Y-m-d H:i:s')
        ]
    );
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    sendResponse(false, 'Unable to record attendance. Please try again.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    sendResponse(false, 'An unexpected error occurred.');
}

?>
