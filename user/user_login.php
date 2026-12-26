<?php

// =====================================
// SESSION CONFIGURATION
// =====================================

if (session_status() === PHP_SESSION_NONE) {

    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax'
    ]);

    session_start();
}

require_once __DIR__ . '/../backend/db.php';

$error = "";
$success = "";


// =====================================
// CHECK EXISTING USER SESSION
// =====================================

if (isset($_SESSION['user_id'])) {

    header("Location: user_homelogin.php");
    exit();
}


// =====================================
// CHECK SIGNUP SUCCESS MESSAGE
// =====================================

if (isset($_SESSION['user_signup_success'])) {

    $success = $_SESSION['user_signup_success'];

    unset($_SESSION['user_signup_success']);
}


// =====================================
// GENERATE CSRF TOKEN
// =====================================

if (empty($_SESSION['user_login_token'])) {

    $_SESSION['user_login_token'] = bin2hex(random_bytes(32));
}


// =====================================
// CHECK LOGIN FORM SUBMISSION
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';


    // =====================================
    // CSRF VALIDATION
    // =====================================

    if (
        empty($csrf_token) ||
        !hash_equals($_SESSION['user_login_token'], $csrf_token)
    ) {

        $error = "Invalid request. Please refresh the page and try again.";
    }

    // =====================================
    // FORM VALIDATION
    // =====================================

    elseif ($email === "" || $password === "") {

        $error = "Please enter your email address and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";
    } else {

        try {

            // =====================================
            // GET USER AND PARTICIPANT DETAILS
            // =====================================

            $login_sql = "
                SELECT
                    u.user_id,
                    u.full_name,
                    u.email,
                    u.password,
                    p.participant_id

                FROM user u

                INNER JOIN participants p
                    ON p.email = u.email

                WHERE u.email = :email

                LIMIT 1
            ";

            $login_stmt = $pdo->prepare($login_sql);

            $login_stmt->execute([
                ':email' => $email
            ]);

            $user = $login_stmt->fetch(PDO::FETCH_ASSOC);


            // =====================================
            // VERIFY PASSWORD AND PARTICIPANT
            // =====================================

            if (
                $user &&
                !empty($user['participant_id']) &&
                password_verify($password, $user['password'])
            ) {

                // =====================================
                // REGENERATE SESSION ID
                // =====================================

                session_regenerate_id(true);


                // =====================================
                // CREATE PARTICIPANT SESSION
                // =====================================

                // IMPORTANT:
                // Store participant_id, NOT user_id.

                $_SESSION['user_id'] = (int) $user['participant_id'];

                $_SESSION['user_name'] = $user['full_name'];

                $_SESSION['user_email'] = $user['email'];


                // Remove login CSRF token
                unset($_SESSION['user_login_token']);


                // =====================================
                // REDIRECT TO USER DASHBOARD
                // =====================================

                header("Location: user_homelogin.php");
                exit();
            } else {

                $error = "Invalid email address or password.";
            }
        } catch (PDOException $e) {

            error_log("User Login Error: " . $e->getMessage());

            $error = "Login failed. Please try again later.";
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

    <title>Login | User | EventIQ</title>

    <!-- BOOTSTRAP -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet">

    <!-- CUSTOM CSS -->

    <link
        rel="stylesheet"
        href="/event-registration-system/assets/css/user_login.css?v=<?php echo time(); ?>">

</head>

<body>

    <main class="login-page">

        <div class="login-wrapper">


            <!-- LEFT WELCOME SECTION -->

            <section class="login-welcome">

                <div class="welcome-content">

                    <span class="welcome-label">

                        <i class="bi bi-stars"></i>

                        EVENTIQ REGISTRATION PORTAL

                    </span>

                    <h1>

                        Manage.<br>

                        Organize.<br>

                        <span>Lead.</span>

                    </h1>

                    <p class="welcome-description">

                        Welcome to the EventIQ registration
                        portal. Manage events, monitor registrations
                        and create memorable event experiences.

                    </p>


                    <!-- FEATURES -->

                    <div class="welcome-features">

                        <div class="feature-item">

                            <div class="feature-icon">

                                <i class="bi bi-calendar-event"></i>

                            </div>

                            <div>

                                <h6>Event Management</h6>

                                <p>Create and manage exciting events.</p>

                            </div>

                        </div>


                        <div class="feature-item">

                            <div class="feature-icon">

                                <i class="bi bi-people"></i>

                            </div>

                            <div>

                                <h6>Participant Management</h6>

                                <p>Manage registrations and participants.</p>

                            </div>

                        </div>


                        <div class="feature-item">

                            <div class="feature-icon">

                                <i class="bi bi-bar-chart-line"></i>

                            </div>

                            <div>

                                <h6>Reports and Analytics</h6>

                                <p>Monitor event performance and attendance.</p>

                            </div>

                        </div>

                    </div>


                    <!-- DECORATIVE CIRCLES -->

                    <div class="welcome-decoration decoration-one"></div>

                    <div class="welcome-decoration decoration-two"></div>

                </div>


                <div class="welcome-bottom">

                    <span>
                        Empowering smarter event management with EventIQ.
                    </span>

                </div>

            </section>


            <!-- RIGHT LOGIN SECTION -->

            <section class="login-form-section">

                <div class="login-card">


                    <!-- LOGO -->

                    <div class="login-logo">

                        <div class="logo-icon">E</div>

                        <span>

                            Event<span class="logo-purple">IQ</span>

                        </span>

                    </div>


                    <!-- HEADING -->

                    <div class="login-heading">

                        <h2>Welcome Back!</h2>

                        <p>

                            Sign in to access your registration dashboard.

                        </p>

                        <div class="heading-line"></div>

                    </div>


                    <!-- SUCCESS MESSAGE -->

                    <?php if ($success !== ""): ?>

                        <div class="alert alert-success" role="alert">

                            <i class="bi bi-check-circle"></i>

                            <?php echo htmlspecialchars(
                                $success,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>

                        </div>

                    <?php endif; ?>


                    <!-- ERROR MESSAGE -->

                    <?php if ($error !== ""): ?>

                        <div
                            class="alert alert-danger"
                            id="login-message"
                            role="alert">

                            <i class="bi bi-exclamation-circle"></i>

                            <?php echo htmlspecialchars(
                                $error,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>

                        </div>

                    <?php else: ?>

                        <div
                            class="alert alert-danger"
                            id="login-message"
                            role="alert"
                            hidden></div>

                    <?php endif; ?>


                    <!-- LOGIN FORM -->

                    <form
                        action=""
                        method="POST"
                        id="loginForm"
                        novalidate>


                        <!-- CSRF TOKEN -->

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo htmlspecialchars(
                                        $_SESSION['user_login_token'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>">


                        <!-- EMAIL -->

                        <div class="form-group">

                            <label for="email">
                                Email Address
                            </label>

                            <div class="input-box">

                                <i class="bi bi-envelope input-icon"></i>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    placeholder="Enter your email"
                                    autocomplete="username"
                                    maxlength="150"
                                    value="<?php echo htmlspecialchars(
                                                $_POST['email'] ?? '',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>"
                                    required>

                            </div>

                        </div>


                        <!-- PASSWORD -->

                        <div class="form-group">

                            <label for="password">
                                Password
                            </label>

                            <div class="input-box">

                                <i class="bi bi-lock input-icon"></i>

                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    placeholder="Enter your password"
                                    autocomplete="current-password"
                                    required>

                                <i
                                    class="bi bi-eye toggle-password"
                                    id="togglePassword"
                                    role="button"
                                    tabindex="0"
                                    aria-label="Show password"></i>

                            </div>

                        </div>


                        <!-- LOGIN OPTIONS -->

                        <div class="login-options">

                            <div class="remember-me">

                                <input
                                    type="checkbox"
                                    id="remember"
                                    name="remember">

                                <label for="remember">
                                    Remember me
                                </label>

                            </div>

                        </div>


                        <!-- LOGIN BUTTON -->

                        <button
                            type="submit"
                            class="login-button">

                            <span>Login to Dashboard</span>

                            <i class="bi bi-arrow-right"></i>

                        </button>


                    </form>


                    <!-- DIVIDER -->

                    <div class="login-divider">

                        <span>Secure User Access</span>

                    </div>


                    <!-- REGISTER -->

                    <div class="signup-text">

                        Don't have an account?

                        <a href="user_signup.php">
                            Create Account
                        </a>

                    </div>


                    <!-- SECURITY FOOTER -->

                    <div class="login-security">

                        <i class="bi bi-shield-lock"></i>

                        <span>
                            © 2026 EventIQ. All rights reserved.
                        </span>

                    </div>

                </div>

            </section>

        </div>

    </main>


    <!-- EXTERNAL JAVASCRIPT -->

    <script src="../assets/js/user_login.js"></script>

</body>

</html>