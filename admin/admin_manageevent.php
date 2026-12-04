
<?php
session_start();

require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/admin_auth.php';
// =====================================
// DATABASE CONNECTION
// =====================================

if (isset($pdo) && $pdo instanceof PDO) {
    $db = $pdo;
} elseif (isset($conn) && $conn instanceof PDO) {
    $db = $conn;
} else {
    die("Database connection failed. Check backend/db.php");
}

$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$message = "";
$error = "";

// =====================================
// CSRF TOKEN
// =====================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// =====================================
// IMAGE SETTINGS
// =====================================

$uploadDirectory = __DIR__ . '/../assets/images/events/';
$imageDatabasePath = 'assets/images/events/';

if (!is_dir($uploadDirectory)) {
    mkdir($uploadDirectory, 0777, true);
}

// =====================================
// UPDATE EVENT
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_event'])) {

    $newImage = null;

    try {

        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            throw new Exception("Invalid request. Please try again.");
        }

        $eventId = filter_var($_POST['event_id'] ?? '', FILTER_VALIDATE_INT);

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $eventDate = $_POST['event_date'] ?? '';
        $eventTime = $_POST['event_time'] ?? '';
        $venue = trim($_POST['venue'] ?? '');
        $deadline = $_POST['registration_deadline'] ?? '';
        $maxParticipants = (int)($_POST['max_participants'] ?? 0);
        $status = $_POST['status'] ?? 'Draft';

        if (
            !$eventId ||
            $title === '' ||
            $description === '' ||
            $eventDate === '' ||
            $eventTime === '' ||
            $venue === '' ||
            $deadline === '' ||
            $maxParticipants <= 0
        ) {
            throw new Exception("Please complete all required fields.");
        }

        if (!in_array($status, ['Published', 'Draft'], true)) {
            throw new Exception("Invalid event status.");
        }

        // GET CURRENT EVENT

        $stmt = $db->prepare(
            "SELECT image FROM events WHERE event_id = ?"
        );

        $stmt->execute([$eventId]);

        $currentEvent = $stmt->fetch();

        if (!$currentEvent) {
            throw new Exception("Event not found.");
        }

        // =====================================
        // IMAGE UPLOAD
        // =====================================

        if (
            isset($_FILES['image']) &&
            $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("Image upload failed.");
            }

            if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                throw new Exception("Image must be smaller than 5MB.");
            }

            $imageInfo = getimagesize($_FILES['image']['tmp_name']);

            if ($imageInfo === false) {
                throw new Exception("Please upload a valid image.");
            }

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            $mime = $imageInfo['mime'];

            if (!isset($allowedTypes[$mime])) {
                throw new Exception("Only JPG, PNG and WEBP images are allowed.");
            }

            $filename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];

            $destination = $uploadDirectory . $filename;

            if (!move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                throw new Exception("Unable to save uploaded image.");
            }

            $newImage = $imageDatabasePath . $filename;
        }

        $image = $newImage ?? $currentEvent['image'];

        // =====================================
        // UPDATE DATABASE
        // =====================================

        $stmt = $db->prepare("
            UPDATE events
            SET
                title = ?,
                description = ?,
                event_date = ?,
                event_time = ?,
                venue = ?,
                registration_deadline = ?,
                max_participants = ?,
                status = ?,
                image = ?
            WHERE event_id = ?
        ");

        $stmt->execute([
            $title,
            $description,
            $eventDate,
            $eventTime,
            $venue,
            $deadline,
            $maxParticipants,
            $status,
            $image,
            $eventId
        ]);

        // REMOVE OLD IMAGE

        if ($newImage && !empty($currentEvent['image'])) {

            $oldImage = __DIR__ . '/../' . $currentEvent['image'];

            if (
                strpos($currentEvent['image'], $imageDatabasePath) === 0 &&
                is_file($oldImage)
            ) {
                unlink($oldImage);
            }
        }

        header("Location: admin_manageevent.php?updated=1");
        exit();

    } catch (Throwable $e) {

        if ($newImage && is_file($uploadDirectory . basename($newImage))) {
            unlink($uploadDirectory . basename($newImage));
        }

        $error = $e->getMessage();
    }
}

// =====================================
// DELETE EVENT
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_event'])) {

    try {

        // CSRF VALIDATION

        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            throw new Exception("Invalid request. Please try again.");
        }

        // GET EVENT ID DIRECTLY FROM POST

        $eventId = filter_var(
            $_POST['event_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($eventId === false || $eventId === null || $eventId <= 0) {
            throw new Exception("Invalid event ID. Please select the event again.");
        }

        // CHECK EVENT EXISTS

        $stmt = $db->prepare("
            SELECT event_id, image
            FROM events
            WHERE event_id = ?
        ");

        $stmt->execute([$eventId]);

        $event = $stmt->fetch();

        if (!$event) {
            throw new Exception("The selected event does not exist.");
        }

        // DELETE EVENT

        $stmt = $db->prepare("
            DELETE FROM events
            WHERE event_id = ?
        ");

        $stmt->execute([$eventId]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception("The event could not be deleted.");
        }

        // DELETE EVENT IMAGE

        if (!empty($event['image'])) {

            $oldImage = __DIR__ . '/../' . $event['image'];

            if (
                strpos($event['image'], $imageDatabasePath) === 0 &&
                is_file($oldImage)
            ) {
                unlink($oldImage);
            }
        }

        header("Location: admin_manageevent.php?deleted=1");
        exit();

    } catch (PDOException $e) {

        if ($e->getCode() === '23000') {
            $error = "This event cannot be deleted because it has related registrations or attendance records.";
        } else {
            $error = "Database error: " . $e->getMessage();
        }

    } catch (Throwable $e) {

        $error = $e->getMessage();
    }
}

// =====================================
// LOAD EVENT FOR EDITING
// =====================================

$editEvent = null;

if (isset($_GET['edit'])) {

    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($editId && $editId > 0) {

        $stmt = $db->prepare(
            "SELECT * FROM events WHERE event_id = ?"
        );

        $stmt->execute([$editId]);

        $editEvent = $stmt->fetch();

        if (!$editEvent) {
            $error = "Event not found.";
        }

    } else {
        $error = "Invalid event ID.";
    }
}

// =====================================
// FETCH EVENTS
// =====================================

$stmt = $db->query("
    SELECT *
    FROM events
    ORDER BY event_id DESC
");

$events = $stmt->fetchAll();

// =====================================
// SUCCESS MESSAGES
// =====================================

if (isset($_GET['updated'])) {
    $message = "Event updated successfully!";
}

if (isset($_GET['deleted'])) {
    $message = "Event deleted successfully!";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Events</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet"
          href="/event-registration-system/assets/css/admin_manageevent.css">

</head>

<body>

<?php include __DIR__ . '/../includes/admin_sidenavbar.php'; ?>

<main class="main-content">

    <div class="container-fluid">

        <!-- PAGE HEADER -->

        <div class="page-header">

            <span class="page-label">EVENT MANAGEMENT</span>

            <h2>Manage Events</h2>

            <p>View, update and manage your events.</p>

        </div>

        <!-- SUCCESS MESSAGE -->

        <?php if ($message): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle-fill me-2"></i>

                <?= htmlspecialchars($message) ?>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"></button>

            </div>

        <?php endif; ?>

        <!-- ERROR MESSAGE -->

        <?php if ($error): ?>

            <div class="alert alert-danger alert-dismissible fade show">

                <i class="bi bi-exclamation-circle-fill me-2"></i>

                <?= htmlspecialchars($error) ?>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"></button>

            </div>

        <?php endif; ?>


        <!-- =====================================
             EDIT EVENT FORM
        ====================================== -->

        <?php if ($editEvent): ?>

            <div class="card event-form-card mb-4">

                <div class="card-body">

                    <div class="form-heading">

                        <div class="form-icon">
                            <i class="bi bi-pencil-square"></i>
                        </div>

                        <div>
                            <h4>Update Event</h4>
                            <p>Modify your event information below.</p>
                        </div>

                    </div>

                    <form method="POST"
                          action="admin_manageevent.php"
                          enctype="multipart/form-data">

                        <input type="hidden"
                               name="update_event"
                               value="1">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                        <input type="hidden"
                               name="event_id"
                               value="<?= (int)$editEvent['event_id'] ?>">

                        <div class="mb-3">

                            <label class="form-label">Event Title</label>

                            <input type="text"
                                   name="title"
                                   class="form-control"
                                   value="<?= htmlspecialchars($editEvent['title']) ?>"
                                   required>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">Description</label>

                            <textarea name="description"
                                      class="form-control"
                                      rows="3"
                                      required><?= htmlspecialchars($editEvent['description']) ?></textarea>

                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label class="form-label">Event Date</label>

                                <input type="date"
                                       name="event_date"
                                       class="form-control"
                                       value="<?= htmlspecialchars($editEvent['event_date']) ?>"
                                       required>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label">Event Time</label>

                                <input type="time"
                                       name="event_time"
                                       class="form-control"
                                       value="<?= htmlspecialchars(substr($editEvent['event_time'], 0, 5)) ?>"
                                       required>

                            </div>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">Venue</label>

                            <input type="text"
                                   name="venue"
                                   class="form-control"
                                   value="<?= htmlspecialchars($editEvent['venue']) ?>"
                                   required>

                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label class="form-label">Registration Deadline</label>

                                <input type="date"
                                       name="registration_deadline"
                                       class="form-control"
                                       value="<?= htmlspecialchars($editEvent['registration_deadline']) ?>"
                                       required>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label class="form-label">Maximum Participants</label>

                                <input type="number"
                                       name="max_participants"
                                       class="form-control"
                                       min="1"
                                       value="<?= (int)$editEvent['max_participants'] ?>"
                                       required>

                            </div>

                        </div>

                        <!-- STATUS -->

                        <div class="mb-3">

                            <label class="form-label">Event Status</label>

                            <select name="status" class="form-select" required>

                                <option value="Published"
                                    <?= $editEvent['status'] === 'Published' ? 'selected' : '' ?>>
                                    Published
                                </option>

                                <option value="Draft"
                                    <?= $editEvent['status'] === 'Draft' ? 'selected' : '' ?>>
                                    Draft
                                </option>

                            </select>

                        </div>

                        <!-- IMAGE -->

                        <div class="mb-3">

                            <label class="form-label">Change Event Image</label>

                            <input type="file"
                                   name="image"
                                   id="eventImage"
                                   class="form-control"
                                   accept="image/jpeg,image/png,image/webp">

                            <?php if (!empty($editEvent['image'])): ?>

                                <p class="small text-muted mt-2 mb-2">
                                    Current event image
                                </p>

                                <img src="../<?= htmlspecialchars($editEvent['image']) ?>"
                                     class="current-event-image mt-2"
                                     alt="Current event image">

                            <?php endif; ?>

                            <div>

                                <img id="imagePreview"
                                     class="current-event-image mt-3"
                                     alt="New image preview"
                                     style="display:none;">

                            </div>

                            <small class="text-muted">
                                JPG, PNG or WEBP. Maximum size: 5MB.
                            </small>

                        </div>

                        <!-- FORM BUTTONS -->

                        <div class="form-actions">

                            <a href="admin_manageevent.php"
                               class="btn btn-cancel">

                                <i class="bi bi-x-circle"></i>
                                Cancel

                            </a>

                            <button type="submit"
                                    class="btn btn-update">

                                <i class="bi bi-check-circle"></i>
                                Update Event

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        <?php endif; ?>


        <!-- =====================================
             EVENTS TABLE
        ====================================== -->

        <div class="card event-table-card">

            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

                    <div>

                        <h4 class="mb-1">All Events</h4>

                        <p class="text-muted small mb-0">
                            Manage your created events.
                        </p>

                    </div>

                    <input type="text"
                           id="searchEvent"
                           class="form-control search-box"
                           placeholder="Search events...">

                </div>

                <div class="table-responsive">

                    <table class="table align-middle" id="eventsTable">

                        <thead>

                            <tr>
                                <th>Image</th>
                                <th>Event Title</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Venue</th>
                                <th>Participants</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if (count($events) > 0): ?>

                            <?php foreach ($events as $event): ?>

                                <tr>

                                    <td>

                                        <?php if (!empty($event['image'])): ?>

                                            <img src="../<?= htmlspecialchars($event['image']) ?>"
                                                 class="event-thumbnail"
                                                 alt="Event image">

                                        <?php else: ?>

                                            <span class="text-muted small">No image</span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <strong class="event-title">
                                            <?= htmlspecialchars($event['title']) ?>
                                        </strong>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars($event['event_date']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($event['event_time']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($event['venue']) ?>
                                    </td>

                                    <td>

                                        <span class="capacity-badge">
                                            <?= (int)$event['max_participants'] ?>
                                        </span>

                                    </td>

                                    <td>

                                        <span class="status-badge <?= $event['status'] === 'Published' ? 'published' : 'draft' ?>">

                                            <?= htmlspecialchars($event['status']) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <div class="action-buttons">

                                            <!-- EDIT BUTTON -->

                                            <a href="admin_manageevent.php?edit=<?= (int)$event['event_id'] ?>"
                                               class="btn btn-edit">

                                                <i class="bi bi-pencil-square"></i>
                                                Edit

                                            </a>

                                            <!-- DELETE BUTTON -->

                                            <button type="button"
                                                    class="btn btn-delete"
                                                    data-event-id="<?= (int)$event['event_id'] ?>"
                                                    data-event-title="<?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>"
                                                    onclick="
                                                        document.getElementById('deleteEventId').value = this.dataset.eventId;
                                                        document.getElementById('deleteEventTitle').textContent = this.dataset.eventTitle;
                                                    "
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteModal">

                                                <i class="bi bi-trash3"></i>
                                                Delete

                                            </button>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="8" class="text-center py-5">

                                    <i class="bi bi-calendar-x empty-icon"></i>

                                    <h5>No Events Found</h5>

                                    <p class="text-muted">
                                        There are currently no events available.
                                    </p>

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</main>


<!-- =====================================
     DELETE CONFIRMATION MODAL
====================================== -->

<div class="modal fade"
     id="deleteModal"
     tabindex="-1"
     aria-labelledby="deleteModalLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title" id="deleteModalLabel">

                    <i class="bi bi-exclamation-triangle text-danger me-2"></i>
                    Delete Event

                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"></button>

            </div>

            <div class="modal-body">

                <p class="mb-1">

                    Are you sure you want to delete
                    <strong id="deleteEventTitle">this event</strong>?

                </p>

                <small class="text-danger">
                    This action cannot be undone.
                </small>

            </div>

            <div class="modal-footer">

                <button type="button"
                        class="btn btn-cancel"
                        data-bs-dismiss="modal">

                    <i class="bi bi-x-circle"></i>
                    Cancel

                </button>

                <!-- DELETE FORM -->

                <form method="POST"
                      action="admin_manageevent.php"
                      id="deleteEventForm">

                    <input type="hidden"
                           name="delete_event"
                           value="1">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <input type="hidden"
                           name="event_id"
                           id="deleteEventId"
                           value="">

                    <button type="submit"
                            class="btn btn-delete"
                            id="confirmDeleteButton">

                        <i class="bi bi-trash3"></i>
                        Yes, Delete

                    </button>

                </form>

            </div>

        </div>

    </div>

</div>


<!-- BOOTSTRAP JAVASCRIPT -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

<!-- CUSTOM JAVASCRIPT -->

<script src="../assets/js/admin_manageevents.js"></script>

</body>
</html>
