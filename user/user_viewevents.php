<?php
session_start();

require_once __DIR__ . '/../backend/db.php';

// =====================================
// RETRIEVE PUBLISHED UPCOMING EVENTS
// PREVENT DUPLICATE EVENT DISPLAY
// =====================================

$sql = "SELECT *
        FROM events
        WHERE status = 'Published'
        AND event_date >= CURDATE()
        AND registration_deadline >= CURDATE()
        AND event_id IN (
            SELECT MIN(event_id)
            FROM events
            WHERE status = 'Published'
            AND event_date >= CURDATE()
            AND registration_deadline >= CURDATE()
            GROUP BY title, event_date, event_time, venue
        )
        ORDER BY event_date ASC, event_time ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// HTML ESCAPE FUNCTION
// =====================================

/**
 * Safely escape HTML output.
 *
 * @param mixed $value Value to escape.
 * @return string Escaped HTML string.
 */
function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Events | User | EventIQ</title>

    <!-- BOOTSTRAP CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- CUSTOM CSS -->
    <link rel="stylesheet" href="/event-registration-system/assets/css/user_viewevents.css?v=2">
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <!-- =====================================
         HERO SECTION
    ====================================== -->

    <section class="events-hero">
        <div class="container">
            <span class="hero-label">DISCOVER YOUR NEXT EXPERIENCE</span>

            <h1>Explore Upcoming Events</h1>

            <p>
                Discover workshops, seminars, training programmes
                and exciting events. Find your next opportunity
                and register today.
            </p>

            <!-- EVENT SEARCH -->
            <div class="search-box">
                <input
                    type="search"
                    id="eventSearch"
                    class="form-control"
                    placeholder="Search events by title or venue...">
            </div>
        </div>
    </section>

    <!-- =====================================
         EVENT SECTION
    ====================================== -->

    <section class="events-section">
        <div class="container">

            <!-- SECTION HEADING -->
            <div class="section-heading">
                <div>
                    <span class="section-label">FIND YOUR NEXT EVENT</span>
                    <h2>Available Events</h2>
                    <p>Explore the latest events published by our organizers.</p>
                </div>

                <span class="event-count">
                    <?php echo count($events); ?> Events Available
                </span>
            </div>

            <!-- EVENT CARDS -->
            <div class="row g-4" id="eventContainer">

                <?php if (count($events) > 0): ?>

                    <?php foreach ($events as $event): ?>

                        <div class="col-lg-4 col-md-6 event-item">
                            <div class="event-card h-100">

                                <!-- EVENT IMAGE -->
                                <div class="event-image-container">
                                    <?php
                                    $imageFile = $event['image'] ?? '';
                                    $imageFullPath = __DIR__ . '/../' . $imageFile;
                                    $imageURL = '/event-registration-system/' . ltrim($imageFile, '/');
                                    ?>

                                    <?php if (!empty($imageFile) && is_file($imageFullPath)): ?>

                                        <img
                                            src="<?php echo h($imageURL); ?>"
                                            alt="<?php echo h($event['title']); ?>"
                                            class="event-image">

                                    <?php else: ?>

                                        <div class="event-image-placeholder">
                                            <span>No Event Image</span>
                                        </div>

                                    <?php endif; ?>
                                </div>

                                <!-- EVENT CARD HEADER -->
                                <div class="event-card-header">
                                    <span class="event-badge">UPCOMING EVENT</span>

                                    <div class="event-date">
                                        <?php echo h(date('d M Y', strtotime($event['event_date']))); ?>
                                    </div>
                                </div>

                                <!-- EVENT CARD BODY -->
                                <div class="event-card-body">

                                    <!-- EVENT TITLE -->
                                    <h3><?php echo h($event['title']); ?></h3>

                                    <!-- EVENT DESCRIPTION -->
                                    <p class="event-description">
                                        <?php echo nl2br(h($event['description'])); ?>
                                    </p>

                                    <!-- EVENT INFORMATION -->
                                    <div class="event-info">

                                        <!-- EVENT TIME -->
                                        <div class="info-item">
                                            <span class="info-icon">◷</span>

                                            <div>
                                                <small>Event Time</small>
                                                <strong>
                                                    <?php echo h(date('h:i A', strtotime($event['event_time']))); ?>
                                                </strong>
                                            </div>
                                        </div>

                                        <!-- VENUE -->
                                        <div class="info-item">
                                            <span class="info-icon">⌖</span>

                                            <div>
                                                <small>Venue</small>
                                                <strong><?php echo h($event['venue']); ?></strong>
                                            </div>
                                        </div>

                                        <!-- REGISTRATION DEADLINE -->
                                        <div class="info-item">
                                            <span class="info-icon">▣</span>

                                            <div>
                                                <small>Registration Deadline</small>
                                                <strong>
                                                    <?php echo h(date('d M Y', strtotime($event['registration_deadline']))); ?>
                                                </strong>
                                            </div>
                                        </div>

                                        <!-- MAXIMUM PARTICIPANTS -->
                                        <div class="info-item">
                                            <span class="info-icon">♙</span>

                                            <div>
                                                <small>Maximum Participants</small>
                                                <strong><?php echo (int) $event['max_participants']; ?></strong>
                                            </div>
                                        </div>

                                    </div>

                                    <!-- TICKET PRICE BANNER -->
                                    <div class="ticket-price-banner">
                                        <div class="ticket-price-details">
                                            <span class="ticket-price-label">TICKET PRICE</span>

                                            <strong class="ticket-price-value">
                                                <?php if ((float) $event['ticket_price'] == 0): ?>
                                                    FREE
                                                <?php else: ?>
                                                    LKR <?php echo number_format((float) $event['ticket_price'], 2); ?>
                                                <?php endif; ?>
                                            </strong>
                                        </div>

                                        <div class="ticket-icon">
                                            <i class="bi bi-ticket-perforated"></i>
                                        </div>
                                    </div>

                                </div>

                                <!-- REGISTER BUTTON -->
                                <div class="event-card-footer">
                                    <a
                                        href="user_payment.php?event_id=<?php echo (int) $event['event_id']; ?>"
                                        class="register-btn">
                                        BUY TICKETS
                                    </a>
                                </div>

                            </div>
                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <!-- NO EVENTS AVAILABLE -->
                    <div class="col-12">
                        <div class="empty-events">
                            <div class="empty-icon">✦</div>

                            <h3>No Events Available</h3>

                            <p>
                                There are currently no published upcoming events.
                                Please check again later.
                            </p>
                        </div>
                    </div>

                <?php endif; ?>

            </div>

            <!-- NO SEARCH RESULTS -->
            <div id="noSearchResults" class="empty-events" hidden>
                <h3>No Matching Events</h3>
                <p>Try searching with another event title or venue.</p>
            </div>

        </div>
    </section>

    <!-- BOOTSTRAP JAVASCRIPT -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <!-- EVENT SEARCH JAVASCRIPT -->
    <script src="../assets/js/user_viewevents.js"></script>

    <!-- FOOTER -->
    <?php include '../includes/footer.php'; ?>

</body>

</html>