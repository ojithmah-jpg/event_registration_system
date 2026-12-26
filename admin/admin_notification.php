
<?php

require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../backend/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

function sendResponse($success, $data = [], $message = '')
{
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
    // GET NOTIFICATIONS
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
                is_read,
                created_at
            FROM admin_notifications
            ORDER BY created_at DESC, notification_id DESC
            LIMIT 30
        ");

        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countStmt = $pdo->query("
            SELECT COUNT(*)
            FROM admin_notifications
            WHERE is_read = 0
        ");

        $unreadCount = (int)$countStmt->fetchColumn();

        sendResponse(true, [
            'notifications' => $notifications,
            'unread_count' => $unreadCount
        ]);
    }

    // =====================================
    // DELETE ONE NOTIFICATION
    // =====================================

    if ($action === 'delete') {

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendResponse(false, [], 'Invalid request method.');
        }

        $csrfToken = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $csrfToken)
        ) {
            sendResponse(false, [], 'Invalid security token.');
        }

        $notificationId = filter_var(
            $_POST['notification_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if (!$notificationId || $notificationId <= 0) {
            sendResponse(false, [], 'Invalid notification ID.');
        }

        $stmt = $pdo->prepare("
            DELETE FROM admin_notifications
            WHERE notification_id = ?
        ");

        $stmt->execute([$notificationId]);

        sendResponse(true, [], 'Notification deleted.');
    }

    // =====================================
    // DELETE ALL NOTIFICATIONS
    // =====================================

    if ($action === 'delete_all') {

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendResponse(false, [], 'Invalid request method.');
        }

        $csrfToken = $_POST['csrf_token'] ?? '';

        if (
            empty($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $csrfToken)
        ) {
            sendResponse(false, [], 'Invalid security token.');
        }

        $pdo->exec("DELETE FROM admin_notifications");

        sendResponse(true, [], 'All notifications cleared.');
    }

    sendResponse(false, [], 'Invalid action.');
} catch (Throwable $e) {

    error_log('Admin Notification Error: ' . $e->getMessage());

    http_response_code(500);

    sendResponse(false, [], 'Unable to process notifications.');
}
