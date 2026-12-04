
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether an administrator is logged in
if (!isset($_SESSION['admin_id'])) {

    // Remove any existing session data
    $_SESSION = [];

    session_destroy();

    // Redirect unauthorized users to admin login
    header("Location: /event-registration-system/admin/admin_login.php");
    exit();
}
