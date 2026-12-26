<?php

session_start();

require_once __DIR__ . '/../backend/db.php';

$error = "";

// =====================================
// INITIALIZE VARIABLES
// =====================================

$full_name = "";
$email = "";
$password = "";
$confirm_password = "";


// =====================================
// CHECK FORM SUBMISSION
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';


    // =====================================
    // PHP FORM VALIDATION
    // =====================================

    if (
        $full_name === "" ||
        $email === "" ||
        $password === "" ||
        $confirm_password === ""
    ) {

        $error = "Please fill in all fields.";
    } elseif (strlen($full_name) > 100) {

        $error = "Full name cannot exceed 100 characters.";
    } elseif (strlen($email) > 100) {

        $error = "Email address cannot exceed 100 characters.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {

        $error = "Password must contain at least 8 characters.";
    } elseif ($password !== $confirm_password) {

        $error = "Passwords do not match.";
    } else {

        try {

            // =====================================
            // CHECK DUPLICATE USER EMAIL
            // =====================================

            $check_user_sql = "
                SELECT user_id
                FROM user
                WHERE email = :email
                LIMIT 1
            ";

            $check_user_stmt = $pdo->prepare($check_user_sql);

            $check_user_stmt->execute([
                ':email' => $email
            ]);

            $existing_user = $check_user_stmt->fetch(
                PDO::FETCH_ASSOC
            );


            // =====================================
            // CHECK DUPLICATE PARTICIPANT EMAIL
            // =====================================

            $check_participant_sql = "
                SELECT participant_id
                FROM participants
                WHERE email = :email
                LIMIT 1
            ";

            $check_participant_stmt = $pdo->prepare(
                $check_participant_sql
            );

            $check_participant_stmt->execute([
                ':email' => $email
            ]);

            $existing_participant = $check_participant_stmt->fetch(
                PDO::FETCH_ASSOC
            );


            if ($existing_user || $existing_participant) {

                $error = "This email address is already registered.";
            } else {

                // =====================================
                // HASH PASSWORD
                // =====================================

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );


                // =====================================
                // START DATABASE TRANSACTION
                // =====================================

                $pdo->beginTransaction();


                // =====================================
                // INSERT USER ACCOUNT
                // =====================================

                $insert_user_sql = "
                    INSERT INTO user
                    (
                        full_name,
                        email,
                        password
                    )
                    VALUES
                    (
                        :full_name,
                        :email,
                        :password
                    )
                ";

                $insert_user_stmt = $pdo->prepare(
                    $insert_user_sql
                );

                $insert_user_stmt->execute([
                    ':full_name' => $full_name,
                    ':email' => $email,
                    ':password' => $hashed_password
                ]);


                // =====================================
                // INSERT PARTICIPANT RECORD
                // =====================================

                $insert_participant_sql = "
                    INSERT INTO participants
                    (
                        fullname,
                        email,
                        password
                    )
                    VALUES
                    (
                        :fullname,
                        :email,
                        :password
                    )
                ";

                $insert_participant_stmt = $pdo->prepare(
                    $insert_participant_sql
                );

                $insert_participant_stmt->execute([
                    ':fullname' => $full_name,
                    ':email' => $email,
                    ':password' => $hashed_password
                ]);


                // =====================================
                // COMMIT DATABASE TRANSACTION
                // =====================================

                $pdo->commit();


                // =====================================
                // SUCCESS MESSAGE
                // =====================================

                $_SESSION['user_signup_success'] =
                    "Your account has been created successfully! Please login.";

                header("Location: user_login.php");
                exit();
            }
        } catch (PDOException $e) {

            // =====================================
            // ROLLBACK DATABASE TRANSACTION
            // =====================================

            if ($pdo->inTransaction()) {

                $pdo->rollBack();
            }

            if ($e->getCode() == '23000') {

                $error = "This email address is already registered.";
            } else {

                error_log("Signup Error: " . $e->getMessage());

                $error = "Registration failed. Please try again.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Sign Up | EVENTIQ</title>

    <!-- BOOTSTRAP ICONS -->

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- CUSTOM CSS -->

    <link rel="stylesheet" href="/event-registration-system/assets/css/admin_signup.css">

</head>

<body>

    <div class="signup-wrapper">

        <!-- LEFT SECTION -->

        <div class="signup-left">

            <div class="brand-logo">

                <span>E</span>

                <h2>EVENTIQ</h2>

            </div>

            <div class="left-content">

                <span class="welcome-tag">

                    <i class="bi bi-stars"></i>

                    JOIN OUR COMMUNITY

                </span>

                <h1>
                    Be Part of
                    <span>Something</span>
                    Amazing.
                </h1>

                <p>
                    Create your account and discover exciting
                    events, workshops, seminars and experiences.
                </p>

                <div class="benefit">

                    <div class="benefit-icon">
                        <i class="bi bi-calendar-event"></i>
                    </div>

                    <div>
                        <h4>Discover Events</h4>
                        <p>Explore exciting upcoming events.</p>
                    </div>

                </div>

                <div class="benefit">

                    <div class="benefit-icon">
                        <i class="bi bi-ticket-perforated"></i>
                    </div>

                    <div>
                        <h4>Easy Registration</h4>
                        <p>Register and manage your events easily.</p>
                    </div>

                </div>

                <div class="benefit">

                    <div class="benefit-icon">
                        <i class="bi bi-award"></i>
                    </div>

                    <div>
                        <h4>Get Certificates</h4>
                        <p>Access your event certificates.</p>
                    </div>

                </div>

            </div>

            <p class="left-footer">
                © 2026 EVENTIQ. All rights reserved.
            </p>

        </div>


        <!-- RIGHT SECTION -->

        <div class="signup-right">

            <div class="signup-card">

                <div class="signup-heading">

                    <span class="heading-label">
                        GET STARTED
                    </span>

                    <h2>Create Account</h2>

                    <p>
                        Sign up to start your event journey.
                    </p>

                </div>


                <!-- ERROR MESSAGE -->

                <?php if ($error !== ""): ?>

                    <div class="alert error-alert"
                        id="signup-message"
                        role="alert">

                        <i class="bi bi-exclamation-circle"></i>

                        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>

                    </div>

                <?php else: ?>

                    <div id="signup-message"
                        class="alert error-alert"
                        role="alert"
                        hidden>
                    </div>

                <?php endif; ?>


                <!-- SIGNUP FORM -->

                <form method="POST"
                    action=""
                    id="signupForm"
                    novalidate>

                    <!-- FULL NAME -->

                    <div class="form-group">

                        <label for="full_name">Full Name</label>

                        <div class="input-box">

                            <i class="bi bi-person"></i>

                            <input
                                type="text"
                                id="full_name"
                                name="full_name"
                                placeholder="Enter your full name"
                                maxlength="100"
                                value="<?php echo htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8'); ?>"
                                required>

                        </div>

                    </div>


                    <!-- EMAIL -->

                    <div class="form-group">

                        <label for="email">Email Address</label>

                        <div class="input-box">

                            <i class="bi bi-envelope"></i>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="Enter your email address"
                                maxlength="100"
                                value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                                required>

                        </div>

                    </div>


                    <!-- PASSWORD -->

                    <div class="form-group">

                        <label for="password">Password</label>

                        <div class="input-box">

                            <i class="bi bi-lock"></i>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Create a password"
                                minlength="8"
                                required>

                        </div>

                    </div>


                    <!-- CONFIRM PASSWORD -->

                    <div class="form-group">

                        <label for="confirm_password">Confirm Password</label>

                        <div class="input-box">

                            <i class="bi bi-shield-lock"></i>

                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                placeholder="Confirm your password"
                                minlength="8"
                                required>

                        </div>

                    </div>


                    <!-- SIGNUP BUTTON -->

                    <button type="submit" class="signup-btn">

                        Create Account

                        <i class="bi bi-arrow-right"></i>

                    </button>

                </form>


                <!-- LOGIN LINK -->

                <div class="login-link">

                    Already have an account?

                    <a href="user_login.php">
                        Login
                    </a>

                </div>

            </div>

        </div>

    </div>


    <!-- EXTERNAL JAVASCRIPT -->

    <script src="../assets/js/user_signup.js"></script>

</body>

</html>