<?php require_once '../config/database.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Eventra</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body { padding-top: 80px; background: var(--dark); }
        .about-hero { background: var(--gradient-primary); padding: 100px 0; text-align: center; }
        .about-hero h1 { font-size: 56px; margin-bottom: 24px; }
        .about-hero p { font-size: 20px; max-width: 700px; margin: 0 auto; opacity: 0.95; }
        .about-section { padding: 80px 0; }
        .features-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; margin-top: 60px; }
        .feature-card { background: var(--dark-light); padding: 40px; border-radius: 20px; text-align: center; border: 1px solid rgba(193, 18, 31, 0.2); transition: all 0.3s ease; }
        .feature-card:hover { transform: translateY(-10px); box-shadow: 0 20px 60px rgba(193, 18, 31, 0.3); }
        .feature-icon { width: 80px; height: 80px; background: var(--gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 36px; color: white; margin: 0 auto 24px; }
        .feature-card h3 { font-size: 24px; margin-bottom: 12px; }
        .feature-card p { color: var(--gray); line-height: 1.8; }
        .stats-section { background: var(--dark-light); padding: 80px 0; margin: 80px 0; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 40px; text-align: center; }
        .stat-number { font-size: 56px; font-weight: 900; background: var(--gradient-gold); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 8px; }
        .stat-label { color: var(--gray); text-transform: uppercase; letter-spacing: 2px; font-size: 14px; }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="about-hero">
        <div class="container">
            <h1>About <span style="color: #DAA520;">Eventra</span></h1>
            <p>We're on a mission to connect people with unforgettable experiences. 
               Discover, book, and enjoy the best events happening around you.</p>
        </div>
    </div>

    <section class="about-section">
        <div class="container">
            <div style="text-align: center; max-width: 800px; margin: 0 auto 60px;">
                <h2 style="font-size: 42px; margin-bottom: 24px;">
                    Your Gateway to <span class="gradient-text">Amazing Events</span>
                </h2>
                <p style="font-size: 18px; color: var(--gray); line-height: 1.8;">
                    Eventra is a premium event discovery and booking platform that brings together event organizers 
                    and attendees. Whether you're looking for concerts, workshops, conferences, or festivals, 
                    we make it easy to find and book tickets for events you'll love.
                </p>
            </div>

            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3>Easy Discovery</h3>
                    <p>Find events that match your interests with our powerful search and filtering tools.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Secure Booking</h3>
                    <p>Book with confidence. All transactions are encrypted and your data is protected.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-ticket-alt"></i>
                    </div>
                    <h3>Instant Tickets</h3>
                    <p>Get your tickets immediately after booking. Digital or printable - your choice.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3>24/7 Support</h3>
                    <p>Our dedicated support team is always here to help you with any questions.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <h3>Curated Events</h3>
                    <p>Only the best events make it to our platform. Quality guaranteed.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3>Mobile Ready</h3>
                    <p>Access Eventra from any device, anywhere, anytime.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div>
                    <div class="stat-number">10K+</div>
                    <div class="stat-label">Events Hosted</div>
                </div>
                <div>
                    <div class="stat-number">50K+</div>
                    <div class="stat-label">Happy Customers</div>
                </div>
                <div>
                    <div class="stat-number">500+</div>
                    <div class="stat-label">Event Organizers</div>
                </div>
                <div>
                    <div class="stat-number">100+</div>
                    <div class="stat-label">Cities Covered</div>
                </div>
            </div>
        </div>
    </section>

    <section class="about-section">
        <div class="container" style="text-align: center;">
            <h2 style="font-size: 42px; margin-bottom: 24px;">
                Ready to <span class="gradient-text">Explore?</span>
            </h2>
            <p style="font-size: 18px; color: var(--gray); margin-bottom: 40px;">
                Join thousands of event-goers discovering amazing experiences
            </p>
            <a href="events.php" class="btn btn-primary" style="font-size: 18px; padding: 16px 48px;">
                <i class="fas fa-calendar"></i> Browse Events
            </a>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>
</body>
</html>