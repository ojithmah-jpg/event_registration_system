
<?php include '../includes/header.php'; ?>

<link rel="stylesheet" href="/event-registration-system/assets/css/user_home.css">

<!-- =================================
     PREMIUM HERO SLIDER
================================== -->
<section class="hero-section">

    <div id="eventCarousel"
         class="carousel slide carousel-fade"
         data-bs-ride="carousel"
         data-bs-interval="5000">

        <div class="carousel-indicators">
            <button type="button" data-bs-target="#eventCarousel"
                data-bs-slide-to="0" class="active"></button>
            <button type="button" data-bs-target="#eventCarousel"
                data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#eventCarousel"
                data-bs-slide-to="2"></button>
        </div>

        <div class="carousel-inner">

            <!-- SLIDE 1 -->
            <div class="carousel-item active">
                <img src="https://images.unsplash.com/photo-1505236858219-8359eb29e329?w=2000"
                     class="hero-image" alt="Live event celebration">

                <div class="hero-gradient"></div>

                <div class="container hero-container">
                    <div class="hero-content">

                        <div class="hero-badge">
                            <span class="live-dot"></span>
                            WELCOME TO EVENTIQ
                        </div>

                        <h1>
                            Every Event Has
                            <span>A Story.</span>
                        </h1>

                        <p>
                            Discover amazing experiences, connect with people
                            and make every moment unforgettable.
                        </p>

                        <div class="hero-actions">
                            <a href="events.php" class="primary-btn">
                                Explore Events
                                <i class="bi bi-arrow-up-right"></i>
                            </a>

                            <a href="#about" class="secondary-btn">
                                Discover More
                                <i class="bi bi-play-circle"></i>
                            </a>
                        </div>

                        <div class="hero-caption">
                            <i class="bi bi-stars"></i>
                            Your experience. Your event. Your story.
                        </div>

                    </div>
                </div>
            </div>

            <!-- SLIDE 2 -->
            <div class="carousel-item">
                <img src="https://images.unsplash.com/photo-1511578314322-379afb476865?w=2000"
                     class="hero-image" alt="Professional conference">

                <div class="hero-gradient"></div>

                <div class="container hero-container">
                    <div class="hero-content">

                        <div class="hero-badge">
                            <span class="live-dot"></span>
                            SIMPLE ONLINE REGISTRATION
                        </div>

                        <h1>
                            Your Next Event,
                            <span>One Click Away.</span>
                        </h1>

                        <p>
                            Find exciting events and register effortlessly
                            through one convenient digital platform.
                        </p>

                        <div class="hero-actions">
                            <a href="events.php" class="primary-btn">
                                Register Now
                                <i class="bi bi-arrow-up-right"></i>
                            </a>

                            <a href="#features" class="secondary-btn">
                                Explore Features
                                <i class="bi bi-arrow-down-circle"></i>
                            </a>
                        </div>

                        <div class="hero-caption">
                            <i class="bi bi-lightning-charge"></i>
                            Fast, simple and convenient.
                        </div>

                    </div>
                </div>
            </div>

            <!-- SLIDE 3 -->
            <div class="carousel-item">
                <img src="https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=2000"
                     class="hero-image" alt="Event audience">

                <div class="hero-gradient"></div>

                <div class="container hero-container">
                    <div class="hero-content">

                        <div class="hero-badge">
                            <span class="live-dot"></span>
                            SMART EVENT MANAGEMENT
                        </div>

                        <h1>
                            Manage Events
                            <span>Smarter With EventiQ.</span>
                        </h1>

                        <p>
                            Simplify event management with QR attendance
                            verification and digital certificates.
                        </p>

                        <div class="hero-actions">
                            <a href="events.php" class="primary-btn">
                                Get Started
                                <i class="bi bi-arrow-up-right"></i>
                            </a>

                            <a href="#features" class="secondary-btn">
                                Learn More
                                <i class="bi bi-arrow-down-circle"></i>
                            </a>
                        </div>

                        <div class="hero-caption">
                            <i class="bi bi-shield-check"></i>
                            Smart tools for better event experiences.
                        </div>

                    </div>
                </div>
            </div>

        </div>

        <!-- SLIDER CONTROLS -->
        <button class="carousel-control-prev" type="button"
                data-bs-target="#eventCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>

        <button class="carousel-control-next" type="button"
                data-bs-target="#eventCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>

        <div class="slider-number">
            <span>01</span>
            <div class="slider-line"></div>
            <span>03</span>
        </div>

    </div>
</section>


<!-- =================================
     WELCOME SECTION
================================== -->
<section class="welcome-section">

    <div class="container">

        <div class="welcome-content">

            <span class="section-label">
                <span></span> DISCOVER EVENTIQ
            </span>

            <h2>
                Making Every Event
                <span>Effortless.</span>
            </h2>

            <p>
                EventiQ is an Event Registration and Attendance Management
                System designed to simplify event organization, participant
                registration and attendance tracking through one convenient
                digital platform.
            </p>

            <div class="welcome-decoration">
                <span></span>
                <i class="bi bi-stars"></i>
                <span></span>
            </div>

        </div>

    </div>

</section>


<!-- =================================
     FEATURES SECTION
================================== -->
<section class="features-section" id="features">

    <div class="container">

        <div class="section-heading">

            <div>
                <span class="section-label">
                    <span></span> OUR FEATURES
                </span>

                <h2>
                    Everything You Need
                    <span>In One Place.</span>
                </h2>

                <p>
                    Experience a smarter and more convenient way
                    to organize and participate in events.
                </p>
            </div>

            <a href="events.php" class="view-link">
                Explore Events <i class="bi bi-arrow-up-right"></i>
            </a>

        </div>


        <div class="row g-4">

            <!-- FEATURE 1 -->
            <div class="col-lg-4 col-md-6">

                <div class="feature-card">

                    <div class="feature-top">
                        <div class="feature-icon">
                            <i class="bi bi-calendar2-check"></i>
                        </div>

                        <span class="feature-number">01</span>
                    </div>

                    <h3>Online Registration</h3>

                    <p>
                        Discover upcoming events and complete your
                        registration quickly and easily through
                        our online platform.
                    </p>

                    <a href="events.php" class="feature-link">
                        Explore Events
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

            </div>


            <!-- FEATURE 2 -->
            <div class="col-lg-4 col-md-6">

                <div class="feature-card featured-card">

                    <div class="feature-top">
                        <div class="feature-icon">
                            <i class="bi bi-qr-code-scan"></i>
                        </div>

                        <span class="feature-number">02</span>
                    </div>

                    <h3>QR Code Attendance</h3>

                    <p>
                        Make attendance verification faster and
                        more efficient with QR code-based
                        attendance tracking.
                    </p>

                    <a href="events.php" class="feature-link">
                        Learn More
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

            </div>


            <!-- FEATURE 3 -->
            <div class="col-lg-4 col-md-6">

                <div class="feature-card">

                    <div class="feature-top">
                        <div class="feature-icon">
                            <i class="bi bi-award"></i>
                        </div>

                        <span class="feature-number">03</span>
                    </div>

                    <h3>Digital Certificates</h3>

                    <p>
                        Access and download digital certificates
                        for events you have successfully
                        attended.
                    </p>

                    <a href="events.php" class="feature-link">
                        Learn More
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

            </div>

        </div>

    </div>

</section>





<!-- =================================
     PREMIUM CTA SECTION
================================== -->
<section class="cta-section">

    <div class="cta-glow cta-glow-one"></div>
    <div class="cta-glow cta-glow-two"></div>

    <div class="container">

        <div class="cta-content">

            <div class="cta-icon">
                <i class="bi bi-stars"></i>
            </div>

            <span>YOUR EXPERIENCE STARTS HERE</span>

            <h2>
                Ready to Be Part of
                <span>Something Amazing?</span>
            </h2>

            <p>
                Discover exciting events, connect with people
                and create unforgettable memories with EventiQ.
            </p>

            <a href="events.php" class="cta-button">
                Explore Events
                <i class="bi bi-arrow-up-right"></i>
            </a>

        </div>

    </div>

</section>


<?php include '../includes/footer.php'; ?>
