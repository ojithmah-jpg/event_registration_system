<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>User Event View</title>


    <!-- BOOTSTRAP CSS -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- BOOTSTRAP ICONS -->

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- CUSTOM CSS -->

    <link rel="stylesheet"
        href="/event-registration-system/assets/css/testuser_viewevents.css?v=2">

</head>

<body>
    <?php include '../includes/header.php'; ?>
    <div class="container">

        <section class="event-hero">

            <span class="discover">DISCOVER YOUR NEXT EXPERIENCE</span>

            <h1>Explore Upcoming Events</h1>

            <p>Discover workshops, seminars, training programmes and exciting events. Find your next opportunity and register today</p>

        </section>


        <div class="search">

            <input type="search"
                id="eventSearch"
                class="form-control"
                placeholder="Search events by title or venue...">
        </div>
    </div>

    <section>

        <div class="event">


            <span>Find your next Event</span>

            <h2>Available Events</h2>

            <p>
                Explore the latest events published by our organizers.
            </p>
        </div>

        <div class="card" style="width: 18rem;">
            <img src="..." class="card-img-top" alt="...">
            <div class="card-body">
                <h5 class="card-title">Card title</h5>
                <p class="card-text">Some quick example text to build on the card title and make up the bulk of the card’s content.</p>
                <a href="#" class="btn btn-primary">Go somewhere</a>
            </div>
        </div>

    </section>




</body>