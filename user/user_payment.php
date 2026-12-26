<?php
session_start();

require_once __DIR__ . '/../backend/db.php';

// =============================================
// HELPER FUNCTIONS
// =============================================

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// =============================================
// HELPER: GET LIVE TICKET STATISTICS
// =============================================

function getTicketStatistics(PDO $pdo, int $eventId): array
{
    $sql = "
        SELECT
            (
                COALESCE(
                    (
                        SELECT COUNT(*)
                        FROM registrations r
                        WHERE r.event_id = :registered_event_id
                          AND COALESCE(r.status, 'Registered') <> 'Cancelled'
                    ),
                    0
                )
                +
                COALESCE(
                    (
                        SELECT SUM(p.ticket_count)
                        FROM payments p
                        WHERE p.event_id = :pending_event_id
                          AND p.payment_status = 'Pending'
                          AND p.expires_at > NOW()
                    ),
                    0
                )
            ) AS tickets_sold
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':registered_event_id' => $eventId,
        ':pending_event_id' => $eventId
    ]);

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return [
        'tickets_sold' => (int)($result['tickets_sold'] ?? 0)
    ];
}

// =============================================
// LIVE TICKET AVAILABILITY AJAX ENDPOINT
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'availability') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    try {
        $ajaxEventId = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);

        if (!$ajaxEventId || $ajaxEventId <= 0) {
            throw new RuntimeException('Invalid event selection.');
        }

        // GET EVENT INFORMATION
        $eventStmt = $pdo->prepare("
            SELECT
                event_id,
                max_participants,
                status,
                event_date,
                registration_deadline
            FROM events
            WHERE event_id = :event_id
            LIMIT 1
        ");

        $eventStmt->execute([':event_id' => $ajaxEventId]);
        $ajaxEvent = $eventStmt->fetch(PDO::FETCH_ASSOC);

        if (!$ajaxEvent) {
            throw new RuntimeException('Event not found.');
        }

        // CHECK REGISTRATION STATUS
        $today = date('Y-m-d');

        $registrationOpen = (
            $ajaxEvent['status'] === 'Published' &&
            $ajaxEvent['event_date'] >= $today &&
            $ajaxEvent['registration_deadline'] >= $today
        );

        // GET LATEST TICKET STATISTICS
        $statistics = getTicketStatistics($pdo, (int)$ajaxEventId);
        $ticketsSold = $statistics['tickets_sold'];
        $maxParticipants = (int)$ajaxEvent['max_participants'];

        $availableTickets = max(0, $maxParticipants - $ticketsSold);
        $maxTickets = $registrationOpen ? min(10, $availableTickets) : 0;

        // RETURN JSON
        echo json_encode([
            'success' => true,
            'event_id' => (int)$ajaxEventId,
            'tickets_sold' => $ticketsSold,
            'available_tickets' => $availableTickets,
            'max_tickets' => $maxTickets,
            'max_participants' => $maxParticipants,
            'registration_open' => $registrationOpen,
            'updated_at' => date('h:i:s A')
        ]);
    } catch (Throwable $e) {
        error_log('Live availability error: ' . $e->getMessage());

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'Unable to retrieve ticket availability.'
        ]);
    }

    exit;
}

// =============================================
// GET EVENT ID
// =============================================

$event_id = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_id = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
}

if (!$event_id || $event_id <= 0) {
    die('Invalid event selection.');
}

// =============================================
// GET EVENT DETAILS
// =============================================

$eventStmt = $pdo->prepare("
    SELECT *
    FROM events
    WHERE event_id = :event_id
");

$eventStmt->execute([':event_id' => $event_id]);
$event = $eventStmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    die('Event not found.');
}

// =============================================
// CHECK EVENT STATUS AND DATES
// =============================================

$today = date('Y-m-d');

if (
    $event['status'] !== 'Published' ||
    $event['event_date'] < $today ||
    $event['registration_deadline'] < $today
) {
    die('Registration is not available for this event.');
}

// =============================================
// EVENT INFORMATION
// =============================================

$eventTitle = $event['title'];
$ticketPrice = (float)$event['ticket_price'];
$eventDate = date('d M Y', strtotime($event['event_date']));
$eventTime = date('h:i A', strtotime($event['event_time']));
$eventVenue = $event['venue'];
$maxParticipants = (int)$event['max_participants'];

// =============================================
// INITIAL TICKET STATISTICS
// =============================================

$stats = getTicketStatistics($pdo, (int)$event_id);
$ticketsSold = $stats['tickets_sold'];
$availableTickets = max(0, $maxParticipants - $ticketsSold);
$maxTickets = min(10, $availableTickets);

// =============================================
// CHECK AVAILABILITY
// =============================================

if ($maxTickets <= 0) {
    die('Sorry! This event is fully booked or all remaining tickets are temporarily reserved.');
}

// =============================================
// CSRF TOKEN
// =============================================

if (empty($_SESSION['payment_csrf'])) {
    $_SESSION['payment_csrf'] = bin2hex(random_bytes(32));
}

$paymentError = '';

// =============================================
// PROCESS PAYMENT FORM
// =============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_submit'])) {
    try {
        // VALIDATE CSRF TOKEN
        if (
            empty($_POST['csrf_token']) ||
            empty($_SESSION['payment_csrf']) ||
            !hash_equals($_SESSION['payment_csrf'], $_POST['csrf_token'])
        ) {
            throw new RuntimeException(
                'Your session has expired. Please refresh the page and try again.'
            );
        }

        // RECHECK EVENT STATUS
        $checkEventStmt = $pdo->prepare("
            SELECT *
            FROM events
            WHERE event_id = :event_id
        ");

        $checkEventStmt->execute([':event_id' => $event_id]);
        $latestEvent = $checkEventStmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$latestEvent ||
            $latestEvent['status'] !== 'Published' ||
            $latestEvent['event_date'] < date('Y-m-d') ||
            $latestEvent['registration_deadline'] < date('Y-m-d')
        ) {
            throw new RuntimeException(
                'Registration for this event is no longer available.'
            );
        }

        // RECHECK TICKET AVAILABILITY
        $latestStats = getTicketStatistics($pdo, (int)$event_id);
        $latestSold = $latestStats['tickets_sold'];

        $latestAvailable = max(
            0,
            (int)$latestEvent['max_participants'] - $latestSold
        );

        $latestMaxTickets = min(10, $latestAvailable);

        if ($latestMaxTickets <= 0) {
            throw new RuntimeException(
                'Sorry! All tickets have just been sold or reserved.'
            );
        }

        // GET FORM VALUES
        $cardholder = trim($_POST['cardholder'] ?? '');
        $cardLastFour = trim($_POST['card_last_four'] ?? '');
        $cardBrand = trim($_POST['card_brand'] ?? '');
        $expiry = trim($_POST['expiryDate'] ?? '');

        $submittedTicketCount = filter_var(
            $_POST['ticket_count'] ?? null,
            FILTER_VALIDATE_INT
        );

        // VALIDATE CARDHOLDER NAME
        if (!preg_match("/^[a-zA-Z\s.'-]{2,100}$/", $cardholder)) {
            throw new RuntimeException('Please enter a valid cardholder name.');
        }

        // VALIDATE LAST FOUR DIGITS
        if (!preg_match('/^\d{4}$/', $cardLastFour)) {
            throw new RuntimeException('Please enter valid card details.');
        }

        // VALIDATE CARD BRAND
        if (!in_array($cardBrand, ['Visa', 'Mastercard'], true)) {
            throw new RuntimeException('Please use a supported Visa or Mastercard.');
        }

        // VALIDATE EXPIRY DATE
        if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry, $expiryMatches)) {
            throw new RuntimeException('Please enter the expiry date in MM/YY format.');
        }

        $expiryMonth = (int)$expiryMatches[1];
        $expiryYear = 2000 + (int)$expiryMatches[2];

        $expiryEnd = DateTime::createFromFormat(
            'Y-m-d',
            sprintf('%04d-%02d-01', $expiryYear, $expiryMonth)
        );

        if (!$expiryEnd) {
            throw new RuntimeException('Invalid expiry date.');
        }

        $expiryEnd->modify('last day of this month');

        if ($expiryEnd < new DateTime('today')) {
            throw new RuntimeException('Your card has expired.');
        }

        // VALIDATE TICKET QUANTITY
        if (
            !$submittedTicketCount ||
            $submittedTicketCount < 1 ||
            $submittedTicketCount > $latestMaxTickets
        ) {
            throw new RuntimeException(
                'The selected ticket quantity is no longer available. Please update your selection.'
            );
        }

        // CALCULATE TOTAL ON SERVER
        $ticketPrice = (float)$latestEvent['ticket_price'];

        $totalAmount = round($ticketPrice * $submittedTicketCount, 2);

        // CREATE PENDING PAYMENT
        $paymentSql = "
            INSERT INTO payments (
                registration_id,
                event_id,
                ticket_count,
                payment_amount,
                payment_method,
                payment_status,
                cardholder_name,
                card_brand,
                card_last_four,
                card_expiry_month,
                card_expiry_year,
                expires_at
            ) VALUES (
                NULL,
                :event_id,
                :ticket_count,
                :payment_amount,
                'Card',
                'Pending',
                :cardholder_name,
                :card_brand,
                :card_last_four,
                :expiry_month,
                :expiry_year,
                DATE_ADD(NOW(), INTERVAL 15 MINUTE)
            )
        ";

        $paymentStmt = $pdo->prepare($paymentSql);

        $paymentStmt->execute([
            ':event_id' => $event_id,
            ':ticket_count' => $submittedTicketCount,
            ':payment_amount' => $totalAmount,
            ':cardholder_name' => $cardholder,
            ':card_brand' => $cardBrand,
            ':card_last_four' => $cardLastFour,
            ':expiry_month' => $expiryMonth,
            ':expiry_year' => $expiryYear
        ]);

        // GET PAYMENT ID
        $paymentId = (int)$pdo->lastInsertId();

        // STORE PAYMENT DETAILS IN SESSION
        $_SESSION['payment_id'] = $paymentId;
        $_SESSION['payment_event_id'] = $event_id;
        $_SESSION['payment_ticket_count'] = $submittedTicketCount;
        $_SESSION['payment_amount'] = $totalAmount;

        // REMOVE CSRF TOKEN
        unset($_SESSION['payment_csrf']);

        // REDIRECT TO REGISTRATION PAGE
        header(
            'Location: user_registration.php?payment_id=' .
                $paymentId .
                '&event_id=' .
                $event_id
        );

        exit;
    } catch (RuntimeException $e) {
        $paymentError = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Payment form error: ' . $e->getMessage());

        $paymentError = 'Unable to save the payment record. Please try again.';
    }
}

// =============================================
// DEFAULT VALUES
// =============================================

$ticketCount = 1;
$totalAmount = $ticketPrice;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment | User | EventiQ</title>

    <!-- BOOTSTRAP -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- CUSTOM CSS -->
    <link rel="stylesheet" href="/event-registration-system/assets/css/user_payment.css?v=3">
</head>

<body>
    <main class="container payment-container">
        <!-- PAGE HEADING -->
        <div class="page-heading">
            <span class="heading-label">SECURE CHECKOUT</span>
            <h1>Complete Your Payment</h1>
            <p>Review your booking details and complete your ticket payment.</p>
        </div>

        <div class="row g-4">
            <!-- EVENT SUMMARY -->
            <div class="col-lg-5">
                <div class="summary-card">
                    <div class="summary-header">
                        <div>
                            <span class="section-label">YOUR SELECTED EVENT</span>
                            <h4 class="mt-2"><?php echo h($eventTitle); ?></h4>
                        </div>
                        <div class="summary-icon">
                            <i class="bi bi-calendar-event"></i>
                        </div>
                    </div>

                    <!-- EVENT DETAILS -->
                    <div class="event-information">
                        <p><strong>Event Date:</strong> <?php echo h($eventDate); ?></p>
                        <p><strong>Event Time:</strong> <?php echo h($eventTime); ?></p>
                        <p><strong>Venue:</strong> <?php echo h($eventVenue); ?></p>
                        <p><strong>Total Ticket Capacity:</strong> <?php echo $maxParticipants; ?></p>
                    </div>

                    <div class="summary-divider"></div>

                    <!-- LIVE TICKET AVAILABILITY -->
                    <span class="section-label">LIVE TICKET AVAILABILITY</span>

                    <div class="ticket-statistics">
                        <div class="ticket-stat">
                            <i class="bi bi-ticket-perforated"></i>
                            <strong id="soldTickets"><?php echo $ticketsSold; ?></strong>
                            <small>SOLD / RESERVED</small>
                        </div>

                        <div class="ticket-stat available">
                            <i class="bi bi-check-circle"></i>
                            <strong id="availableTickets"><?php echo $availableTickets; ?></strong>
                            <small>AVAILABLE</small>
                        </div>
                    </div>

                    <div class="availability-message" id="availabilityStatus" role="status" aria-live="polite">
                        <i class="bi bi-arrow-repeat"></i>
                        Checking ticket availability...
                    </div>

                    <div class="summary-divider"></div>

                    <!-- TICKET QUANTITY -->
                    <div class="ticket-heading">
                        <div>
                            <span class="section-label">TICKET DETAILS</span>
                            <h5>Ticket Quantity</h5>
                        </div>
                        <span class="ticket-icon">
                            <i class="bi bi-ticket-perforated"></i>
                        </span>
                    </div>

                    <div class="ticket-counter">
                        <button type="button" id="decreaseTicket" class="quantity-btn" aria-label="Decrease tickets">−</button>
                        <input type="number" id="ticketCount" value="1" min="1" max="<?php echo $maxTickets; ?>" readonly>
                        <button type="button" id="increaseTicket" class="quantity-btn" aria-label="Increase tickets">+</button>
                    </div>

                    <small class="ticket-hint">Maximum <?php echo $maxTickets; ?> tickets per booking.</small>

                    <div class="summary-divider"></div>

                    <!-- PRICE BREAKDOWN -->
                    <div class="price-heading">
                        <div>
                            <span class="section-label">PAYMENT DETAILS</span>
                            <h5>Price Breakdown</h5>
                        </div>
                        <span class="price-icon">
                            <i class="bi bi-receipt"></i>
                        </span>
                    </div>

                    <div class="price-details">
                        <div class="detail-row">
                            <span>Price Per Ticket</span>
                            <strong id="unitPrice">LKR <?php echo number_format($ticketPrice, 2); ?></strong>
                        </div>

                        <div class="detail-row">
                            <span>Number of Tickets</span>
                            <strong id="displayTicketCount">1</strong>
                        </div>

                        <div class="detail-row">
                            <span>Ticket Subtotal</span>
                            <strong id="ticketSubtotal">LKR <?php echo number_format($ticketPrice, 2); ?></strong>
                        </div>

                        <div class="detail-row">
                            <span>Additional Charges</span>
                            <strong id="additionalCharges">LKR 0.00</strong>
                        </div>
                    </div>

                    <div class="summary-divider"></div>

                    <!-- TOTAL -->
                    <div class="total-section">
                        <div>
                            <span>Total Amount</span>
                            <small>Amount payable</small>
                        </div>

                        <strong class="total-amount" id="totalAmount">
                            <?php echo $ticketPrice == 0 ? 'FREE' : 'LKR ' . number_format($ticketPrice, 2); ?>
                        </strong>
                    </div>

                    <div class="secure-note">
                        <i class="bi bi-shield-lock-fill"></i>
                        Secure checkout
                    </div>
                </div>
            </div>

            <!-- PAYMENT FORM -->
            <div class="col-lg-7">
                <div class="payment-form-card">
                    <div class="form-title">
                        <div class="form-title-icon">
                            <i class="bi bi-credit-card"></i>
                        </div>

                        <div>
                            <span class="section-label">PAYMENT METHOD</span>
                            <h3>Card Payment</h3>
                            <p>Secure card payment demonstration.</p>
                        </div>
                    </div>

                    <!-- PAYMENT ERROR -->
                    <?php if (!empty($paymentError)): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="bi bi-exclamation-circle-fill"></i>
                            <?php echo h($paymentError); ?>
                        </div>
                    <?php endif; ?>

                    <!-- ACCEPTED CARDS -->
                    <div class="accepted-cards">
                        <span>Accepted Cards</span>
                        <div class="card-brands">
                            <span class="visa">VISA</span>
                            <span class="mastercard">●● Mastercard</span>
                        </div>
                    </div>

                    <!-- PAYMENT FORM -->
                    <form id="paymentForm" method="POST">
                        <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo h($_SESSION['payment_csrf']); ?>">
                        <input type="hidden" name="payment_submit" value="1">
                        <input type="hidden" name="card_last_four" id="cardLastFour">
                        <input type="hidden" name="card_brand" id="cardBrand">
                        <input type="hidden" id="finalTicketCount" name="ticket_count" value="1">
                        <input type="hidden" id="finalPaymentAmount" name="total_amount" value="<?php echo number_format($ticketPrice, 2, '.', ''); ?>">
                        <input type="hidden" id="ticketPrice" value="<?php echo h($ticketPrice); ?>">
                        <input type="hidden" id="maxTickets" value="<?php echo $maxTickets; ?>">

                        <!-- CARDHOLDER -->
                        <div class="mb-4">
                            <label for="cardholder" class="form-label">Cardholder Name</label>
                            <input type="text" id="cardholder" name="cardholder" class="form-control" placeholder="Enter name on card" autocomplete="cc-name" maxlength="100" required>
                        </div>

                        <!-- CARD NUMBER -->
                        <div class="mb-4">
                            <label for="cardNumber" class="form-label">Card Number</label>
                            <input type="text" id="cardNumber" class="form-control" placeholder="0000 0000 0000 0000" maxlength="19" inputmode="numeric" autocomplete="cc-number" required>
                        </div>

                        <div class="row">
                            <!-- EXPIRY DATE -->
                            <div class="col-sm-6 mb-4">
                                <label for="expiryDate" class="form-label">Expiry Date</label>
                                <input type="text" id="expiryDate" name="expiryDate" class="form-control" placeholder="MM/YY" maxlength="5" inputmode="numeric" autocomplete="cc-exp" required>
                            </div>

                            <!-- CVV -->
                            <div class="col-sm-6 mb-4">
                                <label for="cvv" class="form-label">Security Code (CVV)</label>
                                <input type="password" id="cvv" class="form-control" placeholder="CVV" maxlength="4" inputmode="numeric" autocomplete="cc-csc" required>
                            </div>
                        </div>

                        <!-- SUBMIT -->
                        <button type="submit" class="pay-button">
                            <i class="bi bi-lock-fill"></i>
                            Continue to Secure Payment
                            <span class="button-arrow">→</span>
                        </button>

                        <p class="payment-security">
                            Your full card number and CVV are not submitted to or stored by this PHP application.
                            Connect a secure payment gateway for real transactions.
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <!-- JAVASCRIPT -->
    <script src="../assets/js/user_payment.js"></script>
</body>

</html>