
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
// CHECK EXISTING ADMIN SESSION
// =====================================

if (isset($_SESSION['admin_id'])) {

    header("Location: admin_dashboard.php");
    exit();

}


// =====================================
// CHECK SIGNUP SUCCESS MESSAGE
// =====================================

if (isset($_SESSION['admin_signup_success'])) {

    $success = $_SESSION['admin_signup_success'];

    unset($_SESSION['admin_signup_success']);

}


// =====================================
// GENERATE CSRF TOKEN
// =====================================

if (empty($_SESSION['admin_login_token'])) {

    $_SESSION['admin_login_token'] = bin2hex(random_bytes(32));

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
        !hash_equals($_SESSION['admin_login_token'], $csrf_token)
    ) {

        $error = "Invalid request. Please refresh the page and try again.";

    }

    // =====================================
    // FORM VALIDATION
    // =====================================

    elseif ($email === "" || $password === "") {

        $error = "Please enter your email address and password.";

    }

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    }

    else {

        try {

            // =====================================
            // CHECK ADMIN EMAIL
            // =====================================

            $login_sql = "SELECT admin_id,
                                 full_name,
                                 email,
                                 password
                          FROM Admin
                          WHERE email = :email
                          LIMIT 1";

            $login_stmt = $pdo->prepare($login_sql);

            $login_stmt->execute([
                ':email' => $email
            ]);

            $admin = $login_stmt->fetch(PDO::FETCH_ASSOC);


            // =====================================
            // VERIFY ADMIN PASSWORD
            // =====================================

            if (
                $admin &&
                password_verify($password, $admin['password'])
            ) {

                // =====================================
                // REGENERATE SESSION ID
                // =====================================

                session_regenerate_id(true);


                // =====================================
                // CREATE ADMIN SESSION
                // =====================================

                $_SESSION['admin_id'] = $admin['admin_id'];

                $_SESSION['admin_name'] = $admin['full_name'];

                $_SESSION['admin_email'] = $admin['email'];


                // Remove login CSRF token
                unset($_SESSION['admin_login_token']);


                // =====================================
                // REDIRECT TO ADMIN DASHBOARD
                // =====================================

                header("Location: admin_dashboard.php");
                exit();

            } else {

                $error = "Invalid email address or password.";

            }

        } catch (PDOException $e) {

            error_log("Admin Login Error: " . $e->getMessage());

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

    <title>Admin Login | EventIQ</title>

    <!-- BOOTSTRAP -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- CUSTOM CSS -->

    <link rel="stylesheet"
          href="/event-registration-system/assets/css/admin_login.css">

</head>

<body>

    <main class="login-page">

        <div class="login-wrapper">


            <!-- LEFT WELCOME SECTION -->

            <section class="login-welcome">

                <div class="welcome-content">

                    <span class="welcome-label">

                        <i class="bi bi-stars"></i>

                        EVENTIQ ADMINISTRATION PORTAL

                    </span>

                    <h1>

                        Manage.<br>

                        Organize.<br>

                        <span>Lead.</span>

                    </h1>

                    <p class="welcome-description">

                        Welcome to the EventIQ administration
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

                            Sign in to access your administration dashboard.

                        </p>

                        <div class="heading-line"></div>

                    </div>


                    <!-- SUCCESS MESSAGE -->

                    <?php if ($success !== ""): ?>

                        <div class="alert alert-success"
                             role="alert">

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

                        <div class="alert alert-danger"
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

                        <div class="alert alert-danger"
                             id="login-message"
                             role="alert"
                             hidden>

                        </div>

                    <?php endif; ?>


                    <!-- LOGIN FORM -->

                    <form action=""
                          method="POST"
                          id="loginForm"
                          novalidate>


                        <!-- CSRF TOKEN -->

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo htmlspecialchars(
                                $_SESSION['admin_login_token'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>"
                        >


                        <!-- EMAIL -->

                        <div class="form-group">

                            <label for="email">
                                Admin Email Address
                            </label>

                            <div class="input-box">

                                <i class="bi bi-envelope input-icon"></i>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    placeholder="Enter your admin email"
                                    autocomplete="username"
                                    maxlength="150"
                                    value="<?php echo htmlspecialchars(
                                        $_POST['email'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>"
                                    required
                                >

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
                                    required
                                >

                                <i
                                    class="bi bi-eye toggle-password"
                                    id="togglePassword"
                                    role="button"
                                    tabindex="0"
                                    aria-label="Show password"
                                ></i>

                            </div>

                        </div>


                        <!-- LOGIN OPTIONS -->

                        <div class="login-options">

                            <div class="remember-me">

                                <input
                                    type="checkbox"
                                    id="remember"
                                    name="remember"
                                >

                                <label for="remember">
                                    Remember me
                                </label>

                            </div>

                        </div>


                        <!-- LOGIN BUTTON -->

                        <button type="submit"
                                class="login-button">

                            <span>Login to Dashboard</span>

                            <i class="bi bi-arrow-right"></i>

                        </button>


                    </form>


                    <!-- DIVIDER -->

                    <div class="login-divider">

                        <span>Secure Admin Access</span>

                    </div>


                    <!-- REGISTER -->

                    <div class="signup-text">

                        Don't have an admin account?

                        <a href="admin_signup.php">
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
