
<?php

session_start();

require_once __DIR__ . '/../backend/db.php';
require_once __DIR__ . '/admin_auth.php';

// =====================================
// ADMIN LOGIN PROTECTION
// =====================================

// Add your admin session validation here.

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

                $imageInfo = getimagesize(
                    $_FILES['event_image']['tmp_name']
                );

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
    // SAVE EVENT INTO DATABASE
    // =====================================

    if ($message === "") {

        try {

            $sql = "INSERT INTO events
                    (
                        title,
                        description,
                        event_date,
                        event_time,
                        venue,
                        registration_deadline,
                        max_participants,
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
                        :status,
                        :image
                    )";

            // Your db.php connection variable is $conn.

            $stmt = $pdo->prepare($sql);

            $stmt->execute([

                ':title' => $title,
                ':description' => $description,
                ':event_date' => $event_date,
                ':event_time' => $event_time,
                ':venue' => $venue,
                ':registration_deadline' => $registration_deadline,
                ':max_participants' => (int)$max_participants,
                ':status' => $status,
                ':image' => $imagePath

            ]);

            // SUCCESS MESSAGE

            $message = "Event created successfully!";
            $messageType = "success";

            // CLEAR FORM VALUES

            $title = "";
            $description = "";
            $event_date = "";
            $event_time = "";
            $venue = "";
            $registration_deadline = "";
            $max_participants = "";
            $status = "Published";

            $imagePath = "";

        } catch (PDOException $e) {

            // DELETE UPLOADED IMAGE IF DATABASE INSERTION FAILS

            if ($uploadedFile !== "" && file_exists($uploadedFile)) {
                unlink($uploadedFile);
            }

            error_log($e->getMessage());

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

    <title>Create Event | EventIQ Admin</title>

    <!-- Bootstrap CSS -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->

    <link rel="stylesheet"
          href="/event-registration-system/assets/css/admin_createevent.css">

</head>

<body>

    <!-- =====================================
         ADMIN SIDEBAR
    ====================================== -->

    <?php
    include __DIR__ . '/../includes/admin_sidenavbar.php';
    ?>


    <!-- =====================================
         MAIN CONTENT
    ====================================== -->

    <main class="main-content">

        <div class="event-page">

            <!-- PAGE HEADER -->

            <div class="event-header">

                <div>

                    <span class="page-label">
                        EVENTIQ ADMIN PANEL
                    </span>

                    <h1>Create New Event</h1>

                    <p>
                        Add a new event and make it available
                        for participants.
                    </p>

                </div>

                <a href="events.php" class="btn-back">
                    <i class="bi bi-arrow-left"></i>
                    Back to Events
                </a>

            </div>


            <!-- SUCCESS / ERROR MESSAGE -->

            <?php if ($message !== ""): ?>

                <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show"
                     role="alert">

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

                        <p>
                            Enter the details of your new event below.
                        </p>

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
                                       placeholder="e.g. 100"
                                       value="<?php echo htmlspecialchars($max_participants); ?>"
                                       required>

                                <div class="invalid-feedback">
                                    Enter a valid participant capacity.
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
    <i class="bi bi-check-circle"></i>
    Manage Event
</a>
                    </div>

                </form>

            </div>

        </div>

    </main>


    <!-- =====================================
         JAVASCRIPT
    ====================================== -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <!-- IMAGE PREVIEW -->

    <script>

        const eventImage = document.getElementById("event_image");
        const imagePreview = document.getElementById("imagePreview");
        const eventForm = document.getElementById("eventForm");

        let previewUrl = null;

        if (eventImage && imagePreview) {

            eventImage.addEventListener("change", function () {

                const file = this.files[0];

                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                    previewUrl = null;
                }

                if (file) {

                    const allowedTypes = [
                        "image/jpeg",
                        "image/png",
                        "image/webp"
                    ];

                    if (!allowedTypes.includes(file.type)) {

                        alert("Please select a JPG, PNG or WEBP image.");

                        this.value = "";
                        imagePreview.style.display = "none";

                        return;
                    }

                    if (file.size > 5 * 1024 * 1024) {

                        alert("Image size must not exceed 5MB.");

                        this.value = "";
                        imagePreview.style.display = "none";

                        return;
                    }

                    previewUrl = URL.createObjectURL(file);

                    imagePreview.src = previewUrl;
                    imagePreview.style.display = "block";

                } else {

                    imagePreview.src = "";
                    imagePreview.style.display = "none";

                }

            });

            eventForm.addEventListener("reset", function () {

                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                    previewUrl = null;
                }

                imagePreview.src = "";
                imagePreview.style.display = "none";

            });

        }


        // REGISTRATION DEADLINE CANNOT EXCEED EVENT DATE

        const eventDate = document.getElementById("event_date");

        const deadline = document.getElementById("registration_deadline");

        if (eventDate && deadline) {

            eventDate.addEventListener("change", function () {

                deadline.max = this.value;

            });

            deadline.addEventListener("change", function () {

                if (eventDate.value && this.value > eventDate.value) {

                    alert("Registration deadline cannot be after the event date.");

                    this.value = "";

                }

            });

            if (eventDate.value) {
                deadline.max = eventDate.value;
            }

        }

    </script>


    <!-- EXISTING CUSTOM JAVASCRIPT -->

    <script src="/event-registration-system/assets/js/create_event.js"></script>

</body>
</html>
