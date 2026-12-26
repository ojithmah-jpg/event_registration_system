<?php
session_start();

require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/admin_auth.php';

// =====================================
// INITIALIZE VARIABLES
// =====================================

$message = "";
$messageType = "success";

$title = "";
$description = "";
$event_date = "";
$event_time = "";
$venue = "";
$registration_deadline = "";
$max_participants = "";
$ticket_price = "0.00";
$status = "Published";

// =====================================
// CHECK FORM SUBMISSION
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // GET FORM VALUES

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $event_date = $_POST['event_date'] ?? '';
    $event_time = $_POST['event_time'] ?? '';
    $venue = trim($_POST['venue'] ?? '');
    $registration_deadline = $_POST['registration_deadline'] ?? '';
    $max_participants = $_POST['max_participants'] ?? '';
    $ticket_price = trim($_POST['ticket_price'] ?? '');
    $status = $_POST['status'] ?? 'Published';

    // =====================================
    // FORM VALIDATION
    // =====================================

    if (
        $title === '' ||
        $description === '' ||
        $event_date === '' ||
        $event_time === '' ||
        $venue === '' ||
        $registration_deadline === '' ||
        filter_var($max_participants, FILTER_VALIDATE_INT) === false ||
        (int)$max_participants < 1 ||
        (int)$max_participants > 100000 ||
        !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $ticket_price) ||
        (float)$ticket_price < 0 ||
        (float)$ticket_price > 99999999.99 ||
        !in_array($status, ['Published', 'Draft'], true)
    ) {
        $message = "Please complete all required fields correctly.";
        $messageType = "danger";
    } elseif ($event_date < date('Y-m-d')) {
        $message = "Event date cannot be in the past.";
        $messageType = "danger";
    } elseif ($registration_deadline < date('Y-m-d')) {
        $message = "Registration deadline cannot be in the past.";
        $messageType = "danger";
    } elseif ($registration_deadline > $event_date) {
        $message = "Registration deadline cannot be after the event date.";
        $messageType = "danger";
    }

    // =====================================
    // EVENT IMAGE UPLOAD
    // =====================================

    $imagePath = "";
    $uploadedFile = "";

    if ($message === "" && isset($_FILES['event_image'])) {

        if ($_FILES['event_image']['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES['event_image']['error'] !== UPLOAD_ERR_OK) {
                $message = "Image upload failed. Please try again.";
                $messageType = "danger";
            } elseif ($_FILES['event_image']['size'] > 5 * 1024 * 1024) {
                $message = "Image size must not exceed 5MB.";
                $messageType = "danger";
            } else {
                $imageInfo = getimagesize($_FILES['event_image']['tmp_name']);

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (
                    $imageInfo === false ||
                    !isset($allowedTypes[$imageInfo['mime']])
                ) {
                    $message = "Please upload a valid JPG, PNG or WEBP image.";
                    $messageType = "danger";
                } else {
                    $extension = $allowedTypes[$imageInfo['mime']];
                    $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
                    $uploadDirectory = __DIR__ . '/../assets/images/events/';

                    if (!is_dir($uploadDirectory)) {
                        if (!mkdir($uploadDirectory, 0755, true)) {
                            $message = "Unable to create image upload folder.";
                            $messageType = "danger";
                        }
                    }

                    if ($message === "") {
                        $uploadedFile = $uploadDirectory . $fileName;

                        if (
                            move_uploaded_file(
                                $_FILES['event_image']['tmp_name'],
                                $uploadedFile
                            )
                        ) {
                            $imagePath = 'assets/images/events/' . $fileName;
                        } else {
                            $message = "Unable to save the uploaded image.";
                            $messageType = "danger";
                        }
                    }
                }
            }
        }
    }

    // =====================================
    // SAVE EVENT AND CREATE NOTIFICATIONS
    // =====================================

    if ($message === "") {

        try {

            // START DATABASE TRANSACTION

            $pdo->beginTransaction();

            // INSERT EVENT DETAILS

            $sql = "INSERT INTO events
                    (
                        title,
                        description,
                        event_date,
                        event_time,
                        venue,
                        registration_deadline,
                        max_participants,
                        ticket_price,
                        status,
                        image
                    )
                    VALUES
                    (
                        :title,
                        :description,
                        :event_date,
                        :event_time,
                        :venue,
                        :registration_deadline,
                        :max_participants,
                        :ticket_price,
                        :status,
                        :image
                    )";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':title' => $title,
                ':description' => $description,
                ':event_date' => $event_date,
                ':event_time' => $event_time,
                ':venue' => $venue,
                ':registration_deadline' => $registration_deadline,
                ':max_participants' => (int)$max_participants,
                ':ticket_price' => $ticket_price,
                ':status' => $status,
                ':image' => $imagePath
            ]);

            // GET THE NEWLY CREATED EVENT ID

            $eventId = (int)$pdo->lastInsertId();

            // =====================================
            // CREATE PARTICIPANT NOTIFICATIONS
            // =====================================

            if ($status === 'Published') {

                $notificationTitle = "New Event Published";

                $notificationMessage = "A new event, " . $title .
                    ", has been published. Event date: " .
                    date('d M Y', strtotime($event_date)) .
                    ". Venue: " . $venue . ".";

                // SEND NOTIFICATIONS TO ALL PARTICIPANTS

                $notificationSql = "INSERT INTO notifications
                                    (
                                        participant_id,
                                        event_id,
                                        title,
                                        message,
                                        is_read
                                    )
                                    SELECT
                                        participant_id,
                                        :event_id,
                                        :notification_title,
                                        :notification_message,
                                        0
                                    FROM participants";

                $notificationStmt = $pdo->prepare($notificationSql);

                $notificationStmt->execute([
                    ':event_id' => $eventId,
                    ':notification_title' => $notificationTitle,
                    ':notification_message' => $notificationMessage
                ]);
            }

            // COMMIT DATABASE TRANSACTION

            $pdo->commit();

            // =====================================
            // SUCCESS MESSAGE
            // =====================================

            if ($status === 'Published') {
                $message = "Event created successfully! Notifications have been sent to participants.";
            } else {
                $message = "Event saved successfully as a draft.";
            }

            $messageType = "success";

            // CLEAR FORM VALUES

            $title = "";
            $description = "";
            $event_date = "";
            $event_time = "";
            $venue = "";
            $registration_deadline = "";
            $max_participants = "";
            $ticket_price = "0.00";
            $status = "Published";
            $imagePath = "";
        } catch (PDOException $e) {

            // ROLLBACK DATABASE TRANSACTION

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // DELETE IMAGE IF DATABASE OPERATION FAILS

            if ($uploadedFile !== "" && file_exists($uploadedFile)) {
                unlink($uploadedFile);
            }

            // LOG DATABASE ERROR

            error_log("Event Creation Error: " . $e->getMessage());

            $message = "Unable to save the event. Please try again.";
            $messageType = "danger";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Event | Admin | EventIQ</title>

    <!-- BOOTSTRAP CSS -->
    <link rel="stylesheet" href="../assets/bootstrap/css/bootstrap.min.css">

    <!-- BOOTSTRAP ICONS -->
    <link rel="stylesheet" href="../assets/bootstrap/icons/bootstrap-icons.min.css">

    <!-- CUSTOM CSS -->
    <link rel="stylesheet" href="/event-registration-system/assets/css/admin_createevent.css?v=104">
</head>

<body>

    <!-- ADMIN SIDEBAR -->
    <?php include __DIR__ . '/../includes/admin_sidenavbar.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="event-page">

            <!-- PAGE HEADER -->
            <div class="event-header">
                <div>
                    <span class="page-label">
                        EVENTIQ ADMIN PANEL
                    </span>
                    <h1>Create New Event</h1>
                    <p>Manage Your Events, Create New Experiences</p>
                </div>

                <a href="../user/user_viewevents.php" class="btn-back">
                    <i class="bi bi-arrow-left"></i>
                    Back to Events
                </a>
            </div>

            <!-- SUCCESS / ERROR MESSAGE -->
            <?php if ($message !== ""): ?>
                <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>

                    <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Close">
                    </button>
                </div>
            <?php endif; ?>

            <!-- EVENT FORM CARD -->
            <div class="event-form-card">

                <!-- FORM HEADING -->
                <div class="form-heading">
                    <div class="form-icon">
                        <i class="bi bi-calendar-plus"></i>
                    </div>
                    <div>
                        <h2>Event Information</h2>
                    </div>
                </div>

                <!-- EVENT FORM -->
                <form method="POST"
                    action=""
                    id="eventForm"
                    enctype="multipart/form-data"
                    novalidate>

                    <!-- BASIC INFORMATION -->
                    <div class="form-section">
                        <h3>
                            <i class="bi bi-info-circle"></i>
                            Basic Information
                        </h3>

                        <!-- EVENT TITLE -->
                        <div class="mb-4">
                            <label class="form-label" for="title">
                                Event Title *
                            </label>

                            <input type="text"
                                class="form-control"
                                name="title"
                                id="title"
                                maxlength="150"
                                placeholder="Enter event title"
                                value="<?php echo htmlspecialchars($title); ?>"
                                required>

                            <div class="invalid-feedback">
                                Please enter an event title.
                            </div>
                        </div>

                        <!-- DESCRIPTION -->
                        <div class="mb-4">
                            <label class="form-label" for="description">
                                Event Description *
                            </label>

                            <textarea class="form-control"
                                name="description"
                                id="description"
                                rows="4"
                                placeholder="Describe your event..."
                                required><?php echo htmlspecialchars($description); ?></textarea>

                            <div class="invalid-feedback">
                                Please enter the event description.
                            </div>
                        </div>

                        <!-- EVENT IMAGE -->
                        <div class="mb-4">
                            <label class="form-label" for="event_image">
                                Event Image
                            </label>

                            <input type="file"
                                class="form-control"
                                name="event_image"
                                id="event_image"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                            <div class="form-text">
                                Upload JPG, JPEG, PNG or WEBP.
                                Maximum image size: 5MB.
                            </div>

                            <!-- IMAGE PREVIEW -->
                            <div class="image-preview-container mt-3">
                                <img id="imagePreview"
                                    src=""
                                    alt="Event Image Preview"
                                    style="display:none;">
                            </div>
                        </div>
                    </div>

                    <!-- SCHEDULE AND LOCATION -->
                    <div class="form-section">
                        <h3>
                            <i class="bi bi-calendar-event"></i>
                            Schedule & Location
                        </h3>

                        <div class="row g-4">

                            <!-- EVENT DATE -->
                            <div class="col-md-6">
                                <label class="form-label" for="event_date">
                                    Event Date *
                                </label>

                                <input type="date"
                                    class="form-control"
                                    name="event_date"
                                    id="event_date"
                                    min="<?php echo date('Y-m-d'); ?>"
                                    value="<?php echo htmlspecialchars($event_date); ?>"
                                    required>

                                <div class="invalid-feedback">
                                    Select a valid event date.
                                </div>
                            </div>

                            <!-- EVENT TIME -->
                            <div class="col-md-6">
                                <label class="form-label" for="event_time">
                                    Event Time *
                                </label>

                                <input type="time"
                                    class="form-control"
                                    name="event_time"
                                    id="event_time"
                                    value="<?php echo htmlspecialchars($event_time); ?>"
                                    required>

                                <div class="invalid-feedback">
                                    Select an event time.
                                </div>
                            </div>

                            <!-- VENUE -->
                            <div class="col-md-6">
                                <label class="form-label" for="venue">
                                    Venue *
                                </label>

                                <input type="text"
                                    class="form-control"
                                    name="venue"
                                    id="venue"
                                    maxlength="180"
                                    placeholder="Enter event location"
                                    value="<?php echo htmlspecialchars($venue); ?>"
                                    required>

                                <div class="invalid-feedback">
                                    Enter the event venue.
                                </div>
                            </div>

                            <!-- REGISTRATION DEADLINE -->
                            <div class="col-md-6">
                                <label class="form-label" for="registration_deadline">
                                    Registration Deadline *
                                </label>

                                <input type="date"
                                    class="form-control"
                                    name="registration_deadline"
                                    id="registration_deadline"
                                    min="<?php echo date('Y-m-d'); ?>"
                                    value="<?php echo htmlspecialchars($registration_deadline); ?>"
                                    required>

                                <div class="invalid-feedback">
                                    Select a valid registration deadline.
                                </div>
                            </div>

                            <!-- MAXIMUM PARTICIPANTS -->
                            <div class="col-md-6">
                                <label class="form-label" for="max_participants">
                                    Maximum Participants *
                                </label>

                                <input type="number"
                                    class="form-control"
                                    name="max_participants"
                                    id="max_participants"
                                    min="1"
                                    max="100000"
                                    step="1"
                                    placeholder="e.g. 100"
                                    value="<?php echo htmlspecialchars($max_participants); ?>"
                                    required>

                                <div class="invalid-feedback">
                                    Enter a valid participant capacity.
                                </div>
                            </div>

                            <!-- TICKET PRICE -->
                            <div class="col-md-6">
                                <label class="form-label" for="ticket_price">
                                    Ticket Price (LKR) *
                                </label>

                                <div class="input-group">
                                    <span class="input-group-text">
                                        LKR
                                    </span>

                                    <input type="number"
                                        class="form-control"
                                        name="ticket_price"
                                        id="ticket_price"
                                        min="0"
                                        max="99999999.99"
                                        step="0.01"
                                        placeholder="Enter ticket price"
                                        value="<?php echo htmlspecialchars($ticket_price); ?>"
                                        required>
                                </div>

                                <div class="invalid-feedback">
                                    Please enter a valid ticket price.
                                </div>
                            </div>

                            <!-- EVENT STATUS -->
                            <div class="col-md-6">
                                <label class="form-label" for="status">
                                    Event Status *
                                </label>

                                <select class="form-select"
                                    name="status"
                                    id="status"
                                    required>

                                    <option value="Published"
                                        <?php echo $status === 'Published' ? 'selected' : ''; ?>>
                                        Published
                                    </option>

                                    <option value="Draft"
                                        <?php echo $status === 'Draft' ? 'selected' : ''; ?>>
                                        Draft
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- FORM BUTTONS -->
                    <div class="form-actions">
                        <button type="reset" class="btn-clear">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            Clear Form
                        </button>

                        <button type="submit" class="btn-publish">
                            <i class="bi bi-check-circle"></i>
                            Create Event
                        </button>

                        <a href="admin_manageevent.php" class="btn-publish">
                            <i class="bi bi-calendar-check"></i>
                            Manage Event
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- BOOTSTRAP JAVASCRIPT -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <!-- CREATE EVENT JAVASCRIPT -->
    <script src="/event-registration-system/assets/js/create_event.js?v=1"></script>

</body>

</html>