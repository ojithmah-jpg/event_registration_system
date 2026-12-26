
<?php

require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../backend/db.php';

header('Content-Type: application/json; charset=utf-8');

// =====================================
// VALIDATE EVENT ID
// =====================================

$event_id = filter_input(
    INPUT_GET,
    'event_id',
    FILTER_VALIDATE_INT
);

if (!$event_id || $event_id <= 0) {

    echo json_encode([
        'success' => false,
        'message' => 'Invalid event selected.',
        'participants' => []
    ]);

    exit();
}

try {

    // =====================================
    // GET ATTENDED PARTICIPANTS
    // AND THEIR ORIGINAL QR CODES
    // =====================================

    $sql = "
        SELECT DISTINCT
            r.registration_id,
            p.fullname,
            p.email,
            q.qr_token,
            q.qr_image

        FROM registrations r

        INNER JOIN participants p
            ON r.participant_id = p.participant_id

        INNER JOIN attendance a
            ON a.registration_id = r.registration_id

        LEFT JOIN qr_codes q
            ON q.registration_id = r.registration_id

        WHERE r.event_id = ?
          AND r.status = 'Attended'

        ORDER BY p.fullname ASC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([$event_id]);

    $participants = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // =====================================
    // RETURN JSON RESPONSE
    // =====================================

    echo json_encode([
        'success' => true,
        'participants' => $participants
    ]);
} catch (PDOException $e) {

    error_log(
        "Special award participant loading error: " .
            $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to load participants.',
        'participants' => []
    ]);
}
