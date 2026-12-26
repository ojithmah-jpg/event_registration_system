
<?php

require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../backend/db.php';

header('Content-Type: application/json; charset=utf-8');

// ==========================================
// CERTIFICATE CONFIGURATION
// ==========================================

$signatory_name = 'Authorized Signatory';

// ==========================================
// JSON RESPONSE HELPER
// ==========================================

function sendResponse(bool $success, string $message, array $extra = []): void
{
    echo json_encode(
        array_merge([
            'success' => $success,
            'message' => $message
        ], $extra)
    );

    exit;
}

// ==========================================
// CHECK REQUEST METHOD
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    sendResponse(false, 'Invalid request method.');
}

// ==========================================
// GET AND VALIDATE QR TOKEN
// FORMAT: REG-YYYY-NNN
// EXAMPLE: REG-2026-483
// ==========================================

$qr_token = strtoupper(trim($_POST['qr_code'] ?? ''));

if ($qr_token === '') {
    sendResponse(false, 'Please scan or enter a QR registration token.');
}

if (!preg_match('/^REG-\d{4}-\d{3}$/', $qr_token)) {
    sendResponse(false, 'Invalid QR token. Expected format: REG-2026-483.');
}

// ==========================================
// GENERATE CERTIFICATE FUNCTION
// ==========================================

function generateCertificate($pdo, $registration_id, $signatory_name)
{
    // CHECK EXISTING CERTIFICATE

    $check = $pdo->prepare("
        SELECT certificate_id, certificate_code
        FROM certificates
        WHERE registration_id = ?
        LIMIT 1
    ");

    $check->execute([$registration_id]);
    $existing = $check->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        return $existing['certificate_code'];
    }

    // GENERATE UNIQUE CERTIFICATE CODE

    $certificate_code = 'EVQ-' . strtoupper(bin2hex(random_bytes(8)));

    // SAVE CERTIFICATE

    $insert = $pdo->prepare("
        INSERT INTO certificates (
            registration_id,
            certificate_code,
            signatory_name,
            issue_date,
            certificate_status
        )
        VALUES (?, ?, ?, CURDATE(), 'Valid')
    ");

    $insert->execute([
        $registration_id,
        $certificate_code,
        $signatory_name
    ]);

    return $certificate_code;
}

// ==========================================
// ATTENDANCE VERIFICATION
// ==========================================

try {
    $pdo->beginTransaction();

    // ======================================
    // FIND REGISTRATION USING QR TOKEN
    // ======================================

    $stmt = $pdo->prepare("
        SELECT
            r.registration_id,
            r.event_id,
            r.status,
            e.title AS event_name,
            p.fullname AS participant_name,
            p.email,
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

    // ======================================
    // CHECK REGISTRATION EXISTS
    // ======================================

    if (!$registration) {
        $pdo->rollBack();
        sendResponse(false, 'Invalid QR token. No matching registration was found.');
    }

    $registration_id = $registration['registration_id'];

    // ======================================
    // CHECK REGISTRATION STATUS
    // ======================================

    if (
        $registration['status'] !== 'Registered' &&
        $registration['status'] !== 'Attended'
    ) {
        $pdo->rollBack();

        sendResponse(
            false,
            'Participant is not eligible for attendance. Registration status: ' .
                $registration['status']
        );
    }

    // ======================================
    // CHECK EXISTING ATTENDANCE
    // ======================================

    $checkAttendance = $pdo->prepare("
        SELECT attendance_id
        FROM attendance
        WHERE registration_id = ?
        LIMIT 1
        FOR UPDATE
    ");

    $checkAttendance->execute([$registration_id]);
    $existingAttendance = $checkAttendance->fetch(PDO::FETCH_ASSOC);

    // ======================================
    // HANDLE PREVIOUSLY RECORDED ATTENDANCE
    // ======================================

    if ($existingAttendance) {
        $certificate_code = generateCertificate(
            $pdo,
            $registration_id,
            $signatory_name
        );

        $pdo->commit();

        sendResponse(
            true,
            'Attendance was already recorded for ' .
                $registration['participant_name'] .
                '. Certificate is available.',
            [
                'already_recorded' => true,
                'certificate_generated' => true,
                'certificate_code' => $certificate_code
            ]
        );
    }

    // ======================================
    // SAVE ATTENDANCE DETAILS
    // ======================================

    $attendance = $pdo->prepare("
        INSERT INTO attendance (
            registration_id,
            event_id,
            qr_token,
            event_name,
            participant_name,
            email,
            attendance_time
        )
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");

    $attendance->execute([
        $registration['registration_id'],
        $registration['event_id'],
        $registration['qr_token'],
        $registration['event_name'],
        $registration['participant_name'],
        $registration['email']
    ]);

    // ======================================
    // UPDATE REGISTRATION STATUS
    // ======================================

    if ($registration['status'] === 'Registered') {
        $update = $pdo->prepare("
            UPDATE registrations
            SET status = 'Attended'
            WHERE registration_id = ?
            AND status = 'Registered'
        ");

        $update->execute([$registration_id]);

        if ($update->rowCount() !== 1) {
            throw new Exception('Unable to update registration status.');
        }
    }

    // ======================================
    // AUTOMATIC CERTIFICATE GENERATION
    // ======================================

    $certificate_code = generateCertificate(
        $pdo,
        $registration_id,
        $signatory_name
    );

    // ======================================
    // COMMIT DATABASE CHANGES
    // ======================================

    $pdo->commit();

    // ======================================
    // SUCCESS RESPONSE
    // ======================================

    sendResponse(
        true,
        'Attendance successfully recorded! Participant: ' .
            $registration['participant_name'] .
            ' | Event: ' .
            $registration['event_name'] .
            ' | Certificate generated successfully.',
        [
            'already_recorded' => false,
            'certificate_generated' => true,
            'certificate_code' => $certificate_code
        ]
    );
} catch (Throwable $e) {

    // ======================================
    // ROLLBACK ON ERROR
    // ======================================

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);

    sendResponse(
        false,
        'Database error. Attendance and certificate could not be saved.'
    );
}

?>
