
<?php
session_start();

require_once __DIR__ . '/../backend/db.php';

$message = "";
$error = "";

// Generate CSRF token
if (empty($_SESSION['forgot_csrf'])) {
    $_SESSION['forgot_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['forgot_csrf'], $csrf)) {

        $error = "Invalid request. Please refresh the page and try again.";

    } elseif ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } else {

        try {

            $stmt = $pdo->prepare(
                "SELECT participant_id, email
                 FROM participant
                 WHERE email = :email
                 LIMIT 1"
            );

            $stmt->execute([':email' => $email]);

            $participant = $stmt->fetch(PDO::FETCH_ASSOC);

            // Use the same response whether the email exists or not.
            $message = "If an account exists with that email address, "
                     . "a password reset link will be sent.";

            if ($participant) {

                // Invalidate previous unused reset links
                $delete = $pdo->prepare(
                    "DELETE FROM password_resets
                     WHERE participant_id = :participant_id"
                );

                $delete->execute([
                    ':participant_id' => $participant['participant_id']
                ]);

                // Generate a secure random token
                $token = bin2hex(random_bytes(32));

                // Store only the token hash
                $tokenHash = hash('sha256', $token);

                $expiresAt = date(
                    'Y-m-d H:i:s',
                    time() + (30 * 60)
                );

                $insert = $pdo->prepare(
                    "INSERT INTO password_resets
                     (participant_id, token_hash, expires_at)
                     VALUES (:participant_id, :token_hash, :expires_at)"
                );

                $insert->execute([
                    ':participant_id' => $participant['participant_id'],
                    ':token_hash' => $tokenHash,
                    ':expires_at' => $expiresAt
                ]);

                // Local development URL.
                // Change this URL when deploying the website.
                $resetLink = "http://localhost/event-registration-system/user/reset_password.php?token="
                           . urlencode($token);

                $subject = "EventIQ - Password Reset";

                $emailBody = "Hello,\n\n";
                $emailBody .= "We received a request to reset your EventIQ password.\n\n";
                $emailBody .= "Click the link below to create a new password:\n";
                $emailBody .= $resetLink . "\n\n";
                $emailBody .= "This link expires in 30 minutes and can only be used once.\n\n";
                $emailBody .= "If you did not request this, you can ignore this email.\n\n";
                $emailBody .= "Regards,\nEventIQ Support";

                $headers = "From: EventIQ Support <no-reply@example.com>\r\n";
                $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

                // Send the email
                if (!mail(
                    $participant['email'],
                    $subject,
                    $emailBody,
                    $headers
                )) {
                    error_log("EventIQ password reset email could not be sent.");
                }
            }

        } catch (PDOException $e) {

            error_log("Forgot Password Error: " . $e->getMessage());

            $error = "Unable to process your request. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Forgot Password | EventIQ</title>

    <link rel="stylesheet" href="../assets/css/user_forgot_password.css">
</head>

<body>

    <main class="forgot-container">

        <div class="forgot-card">

            <div class="logo">E</div>

            <h1>Forgot Password?</h1>

            <p class="description">
                Enter your registered email address.
                We will send you a link to reset your password.
            </p>

            <?php if ($message !== ""): ?>
                <div class="message success">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ""): ?>
                <div class="message error">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="forgotForm">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION['forgot_csrf'], ENT_QUOTES, 'UTF-8'); ?>"
                >

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your registered email"
                    maxlength="150"
                    required
                >

                <button type="submit">
                    Send Reset Link
                </button>

            </form>

            <a href="user_login.php" class="back-link">
                ← Back to Login
            </a>

        </div>

    </main>

    <script src="../assets/js/user_forgotpassword.js"></script>

</body>
</html>
