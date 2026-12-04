
<?php

session_start();

require_once __DIR__ . '/../backend/db.php';

$error = "";
$success = "";


// =====================================
// CHECK SIGNUP SUCCESS MESSAGE
// =====================================

if (isset($_SESSION['signup_success'])) {

    $success = $_SESSION['signup_success'];

    unset($_SESSION['signup_success']);

}


// =====================================
// CHECK LOGIN FORM SUBMISSION
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';


    // =====================================
    // PHP FORM VALIDATION
    // =====================================

    if ($email === "" || $password === "") {

        $error = "Please enter your email address and password.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } else {

        try {

            // =====================================
            // CHECK PARTICIPANT EMAIL
            // =====================================

            $login_sql = "SELECT participant_id,
                                 full_name,
                                 email,
                                 password
                          FROM participant
                          WHERE email = :email
                          LIMIT 1";

            $login_stmt = $pdo->prepare($login_sql);

            $login_stmt->execute([
                ':email' => $email
            ]);

            $participant = $login_stmt->fetch(PDO::FETCH_ASSOC);


            // =====================================
            // VERIFY EMAIL AND PASSWORD
            // =====================================

            if ($participant && password_verify(
                $password,
                $participant['password']
            )) {

                // =====================================
                // CREATE LOGIN SESSION
                // =====================================

                session_regenerate_id(true);

                $_SESSION['participant_id'] =
                    $participant['participant_id'];

                $_SESSION['participant_name'] =
                    $participant['full_name'];

                $_SESSION['participant_email'] =
                    $participant['email'];


                // =====================================
                // REDIRECT AFTER SUCCESSFUL LOGIN
                // =====================================
header("Location: user_homelogin.php");
exit();

            } else {

                $error = "Invalid email address or password.";

            }

        } catch (PDOException $e) {

            error_log("Login Error: " . $e->getMessage());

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

    <title>Login | EventIQ</title>

    <!-- BOOTSTRAP -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- CUSTOM CSS -->

    <link rel="stylesheet"
          href="/event-registration-system/assets/css/user_login.css">

</head>

<body>

    <!-- HEADER -->

    <?php include '../includes/header.php'; ?>


    <main class="login-page">

        <div class="login-wrapper">


            <!-- LEFT WELCOME SECTION -->

            <section class="login-welcome">

                <div class="welcome-content">

                    <span class="welcome-label">
                        <i class="bi bi-stars"></i>
                        YOUR EVENT EXPERIENCE STARTS HERE
                    </span>

                    <h1>
                        Discover.<br>
                        Register.<br>
                        <span>Experience.</span>
                    </h1>

                    <p class="welcome-description">
                        Your gateway to unforgettable events.
                        Explore exciting experiences, connect with
                        people and create amazing memories.
                    </p>


                    <!-- FEATURES -->

                    <div class="welcome-features">

                        <div class="feature-item">

                            <div class="feature-icon">
                                <i class="bi bi-calendar-event"></i>
                            </div>

                            <div>
                                <h6>Explore Amazing Events</h6>
                                <p>Discover events that inspire you.</p>
                            </div>

                        </div>


                        <div class="feature-item">

                            <div class="feature-icon">
                                <i class="bi bi-lightning-charge"></i>
                            </div>

                            <div>
                                <h6>Easy Registration</h6>
                                <p>Register for your favourite events.</p>
                            </div>

                        </div>


                        <div class="feature-item">

                            <div class="feature-icon">
                                <i class="bi bi-award"></i>
                            </div>

                            <div>
                                <h6>Memorable Experiences</h6>
                                <p>Make every event unforgettable.</p>
                            </div>

                        </div>

                    </div>


                    <!-- DECORATIVE CIRCLES -->

                    <div class="welcome-decoration decoration-one"></div>

                    <div class="welcome-decoration decoration-two"></div>

                </div>


                <div class="welcome-bottom">
                    <span>Discover your next experience with EventIQ.</span>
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
                            Sign in to continue your EventIQ journey.
                        </p>

                        <div class="heading-line"></div>

                    </div>


                    <!-- SUCCESS MESSAGE -->

                    <?php if ($success !== ""): ?>

                        <div class="alert alert-success"
                             role="alert">

                            <i class="bi bi-check-circle"></i>

                            <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>

                        </div>

                    <?php endif; ?>


                    <!-- ERROR MESSAGE -->

                    <?php if ($error !== ""): ?>

                        <div class="alert alert-danger"
                             id="login-message"
                             role="alert">

                            <i class="bi bi-exclamation-circle"></i>

                            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>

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


                        <!-- EMAIL -->

                        <div class="form-group">

                            <label for="email">Email Address</label>

                            <div class="input-box">

                                <i class="bi bi-envelope input-icon"></i>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    placeholder="Enter your email address"
                                    autocomplete="email"
                                    maxlength="150"
                                    value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    required
                                >

                            </div>

                        </div>


                        <!-- PASSWORD -->

                        <div class="form-group">

                            <label for="password">Password</label>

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


                        <!-- REMEMBER ME -->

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

                            <span>Login to Account</span>

                            <i class="bi bi-arrow-right"></i>

                        </button>


                    </form>


                    <!-- DIVIDER -->

                    <div class="login-divider">

                        <span>Welcome to EventIQ</span>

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

                        <i class="bi bi-shield-check"></i>

                        <span>
                            © 2026 EventIQ. All rights reserved.
                        </span>

                    </div>

                </div>

            </section>

        </div>

    </main>


    <!-- FOOTER -->

    <?php include '../includes/footer.php'; ?>


    <!-- EXTERNAL JAVASCRIPT -->

    <script src="../assets/js/user_login.js"></script>

</body>

</html>
