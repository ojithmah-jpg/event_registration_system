 
 <?php
session_start();

require_once __DIR__ . '/../backend/db.php';
 
 
 
 
 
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

             </span>
         </div>
         <!-- EVENT CARDS -->
         <div class="row g-4" id="eventContainer">

             <div class="col-lg-4 col-md-6 event-item">
                 <div class="event-card h-100">

                     <!-- EVENT IMAGE -->
                     <div class="event-image-container">
                         <div class="event-image-placeholder">
                             <span>No Event Image</span>
                         </div>

                     </div>

                     <!-- EVENT CARD HEADER -->
                     <div class="event-card-header">
                         <span class="event-badge">UPCOMING EVENT</span>

                         <div class="event-date">

                         </div>
                     </div>
                     <!-- EVENT CARD BODY -->
                     <div class="event-card-body">

                         <!-- EVENT TITLE -->
                         <h3></h3>

                         <!-- EVENT DESCRIPTION -->
                         <p class="event-description">

                         </p>

                         <!-- EVENT INFORMATION -->
                         <div class="event-info">

                             <!-- EVENT TIME -->
                             <div class="info-item">
                                 <span class="info-icon">◷</span>

                                 <div>
                                     <small>Event Time</small>
                                     <strong>

                                     </strong>
                                 </div>
                             </div>
                             <!-- VENUE -->
                             <div class="info-item">
                                 <span class="info-icon">⌖</span>

                                 <div>
                                     <small>Venue</small>
                                     <strong> </strong>
                                 </div>
                             </div>

                             <!-- REGISTRATION DEADLINE -->
                             <div class="info-item">
                                 <span class="info-icon">▣</span>

                                 <div>
                                     <small>Registration Deadline</small>
                                     <strong>

                                     </strong>
                                 </div>
                             </div>
                             <!-- MAXIMUM PARTICIPANTS -->
                             <div class="info-item">
                                 <span class="info-icon">♙</span>

                                 <div>
                                     <small>Maximum Participants</small>
                                     <strong></strong>
                                 </div>
                             </div>

                         </div>
                         <!-- TICKET PRICE BANNER -->
                         <div class="ticket-price-banner">
                             <div class="ticket-price-details">
                                 <span class="ticket-price-label">TICKET PRICE</span>

                                 <strong class="ticket-price-value">
                                 </strong>
                             </div>

                             <div class="ticket-icon">
                                 <i class="bi bi-ticket-perforated"></i>
                             </div>
                         </div>

                     </div>
                     <!-- REGISTER BUTTON -->
                     <div class="event-card-footer">
                         <a>

                             BUY TICKETS
                         </a>
                     </div>

                 </div>
             </div>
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
 <!-- FOOTER -->
 <?php include '../includes/footer.php'; ?>

 </body>

 </html>