
<?php

require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../backend/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

function sendResponse($success, $data = [], $message = '', $statusCode = 200)
{
    http_response_code($statusCode);

    echo json_encode([
        'success' => $success,
        'data' => $data,
        'message' => $message
    ]);

    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {

    // =====================================
    // LOAD NOTIFICATIONS
    // =====================================

    if ($action === 'list') {

        $stmt = $pdo->query("
            SELECT
                notification_id,
                event_id,
                registration_id,
                participant_id,
                title,
                message,
                COALESCE(is_read, 0) AS is_read,
                created_at
            FROM admin_notifications
            ORDER BY created_at DESC, notification_id DESC
            LIMIT 30
        ");

        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countStmt = $pdo->query("
            SELECT COUNT(*)
            FROM admin_notifications
            WHERE COALESCE(is_read, 0) = 0
        ");

        $unreadCount = (int) $countStmt->fetchColumn();

        sendResponse(true, [
            'notifications' => $notifications,
            'unread_count' => $unreadCount
        ]);
    }

    // =====================================
    // VALIDATE POST REQUESTS
    // =====================================

    if (!in_array($action, ['delete', 'delete_all'], true)) {
        sendResponse(false, [], 'Invalid notification action.', 400);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendResponse(false, [], 'Invalid request method.', 405);
    }

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        sendResponse(false, [], 'Invalid security token.', 403);
    }

    // =====================================
    // DELETE ONE NOTIFICATION
    // =====================================

    if ($action === 'delete') {

        $notificationId = filter_var(
            $_POST['notification_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$notificationId || $notificationId <= 0) {
            sendResponse(false, [], 'Invalid notification ID.', 400);
        }

        $stmt = $pdo->prepare("
            DELETE FROM admin_notifications
            WHERE notification_id = ?
        ");

        $stmt->execute([$notificationId]);
    }

    // =====================================
    // DELETE ALL NOTIFICATIONS
    // =====================================

    if ($action === 'delete_all') {

        $pdo->exec("
            DELETE FROM admin_notifications
        ");
    }

    // =====================================
    // RETURN UPDATED UNREAD COUNT
    // =====================================

    $countStmt = $pdo->query("
        SELECT COUNT(*)
        FROM admin_notifications
        WHERE COALESCE(is_read, 0) = 0
    ");

    sendResponse(true, [
        'unread_count' => (int) $countStmt->fetchColumn()
    ], 'Notification action completed successfully.');
} catch (Throwable $e) {

    error_log('EventIQ Notification Error: ' . $e->getMessage());

    sendResponse(
        false,
        [],
        'Unable to process notifications. Check the PHP error log.',
        500
    );
}
