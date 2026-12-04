
<?php
session_start();

require_once __DIR__ . '/../backend/db.php';

$error = "";
$success = "";

$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$validToken = false;
$resetRecord = null;

// Check whether the token is valid
if (is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token)) {

    try {

        $tokenHash = hash('sha256', $token);

        $stmt = $pdo->prepare(
            "SELECT id, participant_id
             FROM password_resets
             WHERE token_hash = :token_hash
             AND expires_at > NOW()
             AND used_at IS NULL
             LIMIT 1"
        );

        $stmt->execute([
            ':token_hash' => $tokenHash
        ]);

        $resetRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        $validToken = (bool) $resetRecord;

    } catch (PDOException $e) {

        error_log("Reset Token Error: " . $e->getMessage());
        $error = "Unable to verify your reset link. Please try again later.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $validToken) {

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) {

        $error = "Your password must contain at least 8 characters.";

    } elseif ($password !== $confirmPassword) {

        $error = "The passwords do not match.";

    } else {

        try {

            $pdo->beginTransaction();

            // Lock and verify the reset record again
            $check = $pdo->prepare(
                "SELECT id, participant_id
                 FROM password_resets
                 WHERE id = :id
                 AND token_hash = :token_hash
                 AND expires_at > NOW()
                 AND used_at IS NULL
                 FOR UPDATE"
            );

            $check->execute([
                ':id' => $resetRecord['id'],
                ':token_hash' => hash('sha256', $token)
            ]);

            $currentReset = $check->fetch(PDO::FETCH_ASSOC);

            if (!$currentReset) {

                $pdo->rollBack();
                $validToken = false;
                $error = "This reset link has expired or has already been used.";

            } else {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Update participant password
                $update = $pdo->prepare(
                    "UPDATE participant
                     SET password = :password
                     WHERE participant_id = :participant_id"
                );

                $update->execute([
                    ':password' => $hashedPassword,
                    ':participant_id' => $currentReset['participant_id']
                ]);

                // Mark reset link as used
                $used = $pdo->prepare(
                    "UPDATE password_resets
                     SET used_at = NOW()
                     WHERE id = :id"
                );

                $used->execute([
                    ':id' => $currentReset['id']
                ]);

                $pdo->commit();

                $success = "Your password has been reset successfully. "
                         . "You can now log in using your new password.";

                $validToken = false;
            }

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("Password Update Error: " . $e->getMessage());

            $error = "Unable to update your password. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reset Password | EventIQ</title>

    <link rel="stylesheet" href="../assets/css/user_forgot_password.css">

</head>

<body>

    <main class="forgot-container">

        <div class="forgot-card">

            <div class="logo">E</div>

            <h1>Reset Password</h1>

            <p class="description">
                Create a new password for your EventIQ account.
            </p>

            <?php if ($success !== ""): ?>

                <div class="message success">
                    <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                </div>

                <a href="user_login.php" class="main-button">
                    Go to Login
                </a>

            <?php elseif (!$validToken): ?>

                <div class="message error">
                    <?php
                    echo htmlspecialchars(
                        $error !== "" ? $error : "This reset link is invalid or expired.",
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </div>

                <a href="forgot_password.php" class="main-button">
                    Request a New Reset Link
                </a>

            <?php else: ?>

                <?php if ($error !== ""): ?>
                    <div class="message error">
                        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="resetForm">

                    <input
                        type="hidden"
                        name="token"
                        value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <label for="password">New Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter new password"
                        minlength="8"
                        required
                    >

                    <label for="confirm_password">Confirm Password</label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Confirm new password"
                        minlength="8"
                        required
                    >

                    <button type="submit">
                        Reset Password
                    </button>

                </form>

            <?php endif; ?>

        </div>

    </main>

    <script src="../assets/js/user_forgotpassword.js"></script>

</body>
</html>
