<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->connect();

// Fetch all events for carousel (featured events)
$stmt = $conn->prepare("SELECT e.*, u.full_name as organizer_name 
                        FROM events e 
                        LEFT JOIN users u ON e.organizer_id = u.id 
                        WHERE e.featured = 1 AND e.status = 'upcoming' 
                        ORDER BY e.date ASC");
$stmt->execute();
$carousel_events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all events grouped by category
$stmt = $conn->prepare("SELECT e.*, u.full_name as organizer_name, 
                        e.category as category_name
                        FROM events e 
                        LEFT JOIN users u ON e.organizer_id = u.id 
                        WHERE e.status = 'upcoming' 
                        ORDER BY e.category, e.date ASC");
$stmt->execute();
$all_events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group events by category
$events_by_category = [];
foreach($all_events as $event) {
    $cat = $event['category'] ?? 'Other';
    if(!isset($events_by_category[$cat])) {
        $events_by_category[$cat] = [];
    }
    $events_by_category[$cat][] = $event;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Eventra - Discover Amazing Events</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/animations.css">
</head>
<body>

    <!-- NAVIGATION BAR -->
<nav class="navbar" id="navbar">
    <div class="nav-wrapper">
        <!-- Logo (Far Left) -->
        <a href="index.php" class="logo">
            <i class="fas fa-calendar-star"></i> Eventra
        </a>
        
        <!-- Main Menu -->
        <ul class="nav-menu" id="navMenu">
            <li><a href="#home" class="nav-link active">Home</a></li>
            <li><a href="#categories" class="nav-link">Browse Events</a></li>
            <li><a href="#categories" class="nav-link">Categories</a></li>
            <li><a href="#" class="nav-link">About</a></li>
            
            <!-- Navbar Search -->
            <li class="nav-search-wrapper">
                <form action="pages/events.php" method="GET" style="margin: 0;">
                    <input type="text" 
                           name="search" 
                           class="nav-search-input" 
                           placeholder="Quick search...">
                    <button type="submit" class="nav-search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </li>
            
            <!-- Mobile Only: Show Login/SignUp inside menu -->
            <li class="mobile-only-auth">
                <div class="mobile-auth-divider"></div>
                <?php if(isLoggedIn()): ?>
                    <a href="pages/dashboard.php" class="nav-link mobile-auth-link">
                        <i class="fas fa-user-circle"></i> Dashboard
                    </a>
                    <a href="pages/logout.php" class="btn btn-primary mobile-auth-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="pages/login.php" class="nav-link mobile-auth-link">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                    <a href="pages/register.php" class="btn btn-primary mobile-auth-btn">
                        <i class="fas fa-user-plus"></i> Sign Up
                    </a>
                <?php endif; ?>
            </li>
        </ul>
        
        <!-- Desktop Only: Auth Buttons (Far Right) -->
        <div class="nav-auth desktop-only">
            <?php if(isLoggedIn()): ?>
                <a href="pages/dashboard.php" class="nav-link">Dashboard</a>
                <a href="pages/logout.php" class="btn btn-primary">Logout</a>
            <?php else: ?>
                <a href="pages/login.php" class="nav-link">Login</a>
                <a href="pages/register.php" class="btn btn-primary">Sign Up</a>
            <?php endif; ?>
        </div>
        
        <!-- Mobile Toggle -->
        <button class="mobile-menu-toggle" id="mobileToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</nav>

   

    

    <!-- CENTERED SLIDESHOW -->
            <section class="hero-carousel-section" id="home">
                <div class="carousel-container">
                    <div class="carousel-track" id="carouselTrack">
                        <?php foreach($carousel_events as $index => $event): ?>
                        <div class="carousel-slide <?php echo $index === 0 ? 'active' : ''; ?>" 
                            style="background-image: url('<?php echo htmlspecialchars($event['image']); ?>')">
                            <div class="carousel-content">
                                <h2 class="animate-fade-in-up">
                                    <?php echo htmlspecialchars($event['title']); ?>
                                </h2>
                                <p class="animate-fade-in-up" style="animation-delay: 0.1s;">
                                    <?php echo htmlspecialchars(substr($event['description'], 0, 150)); ?>...
                                </p>
                                
                                <div class="carousel-meta animate-fade-in-up" style="animation-delay: 0.2s;">
                                    <div class="carousel-meta-item">
                                        <i class="fas fa-calendar"></i>
                                        <span><?php echo date('M d, Y', strtotime($event['date'])); ?></span>
                                    </div>
                                    <div class="carousel-meta-item">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span><?php echo htmlspecialchars($event['city']); ?></span>
                                    </div>
                                    <div class="carousel-meta-item">
                                        <i class="fas fa-ticket-alt"></i>
                                        <span>From Rs. <?php echo number_format($event['price'], 0); ?></span>
                                    </div>
                                </div>
                                
                                <div class="carousel-cta animate-fade-in-up" style="animation-delay: 0.3s;">
                                    <a href="pages/event-detail.php?id=<?php echo $event['id']; ?>" class="btn btn-primary">
                                        <i class="fas fa-ticket-alt"></i> Book Now
                                    </a>
                                    <a href="pages/event-detail.php?id=<?php echo $event['id']; ?>" class="btn btn-secondary">
                                        <i class="fas fa-info-circle"></i> Learn More
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Navigation Arrows -->
                    <button class="carousel-arrow carousel-arrow-left" onclick="changeSlide(-1)">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="carousel-arrow carousel-arrow-right" onclick="changeSlide(1)">
                        <i class="fas fa-chevron-right"></i>
                    </button>

                    <!-- Navigation Dots -->
                    <div class="carousel-dots">
                        <?php foreach($carousel_events as $index => $event): ?>
                        <div class="carousel-dot <?php echo $index === 0 ? 'active' : ''; ?>" 
                            onclick="goToSlide(<?php echo $index; ?>)"></div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- FLOATING SEARCH BAR (Left Aligned) -->
                <div class="floating-search animate-scale-in">
                    <form action="pages/events.php" method="GET">
                        <div class="search-grid">
                            <div class="search-input-wrapper">
                                <i class="fas fa-search"></i>
                                <input type="text" name="search" class="search-input" placeholder="Search events, artists, venues...">
                            </div>
                            
                            <div class="search-input-wrapper">
                                <i class="fas fa-map-marker-alt"></i>
                                <input type="text" name="location" class="search-input" placeholder="Location">
                            </div>
                            
                            <div class="search-input-wrapper">
                                <i class="fas fa-calendar"></i>
                                <input type="date" name="date" class="search-input">
                            </div>
                            
                            <button type="submit" class="search-btn">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </form>
                </div>
            </section>

    <!-- BROWSE BY CATEGORIES -->
    <section class="category-section" id="categories">
        <div class="container">
            <div class="section-header">
                <h2>Browse by <span class="gradient-text">Category</span></h2>
                <p>Discover events that match your interests</p>
            </div>
            
            <div class="categories-grid stagger-animation">
                <div class="category-card" onclick="filterByCategory('Music')">
                    <i class="fas fa-music"></i>
                    <h3>Music</h3>
                </div>
                <div class="category-card" onclick="filterByCategory('Sports')">
                    <i class="fas fa-football-ball"></i>
                    <h3>Sports</h3>
                </div>
                <div class="category-card" onclick="filterByCategory('Comedy')">
                    <i class="fas fa-laugh"></i>
                    <h3>Comedy</h3>
                </div>
                <div class="category-card" onclick="filterByCategory('Workshop')">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <h3>Workshop</h3>
                </div>
                <div class="category-card" onclick="filterByCategory('Conference')">
                    <i class="fas fa-users"></i>
                    <h3>Conference</h3>
                </div>
                <div class="category-card" onclick="filterByCategory('Arts')">
                    <i class="fas fa-palette"></i>
                    <h3>Arts</h3>
                </div>
                <div class="category-card" onclick="filterByCategory('Food & Drink')">
                    <i class="fas fa-utensils"></i>
                    <h3>Food & Drink</h3>
                </div>
                <div class="category-card" onclick="filterByCategory('Festival')">
                    <i class="fas fa-flag"></i>
                    <h3>Festival</h3>
                </div>
            </div>
        </div>
    </section>

    <!-- EVENTS BY CATEGORY (Horizontal Scroll) -->
    <section class="events-by-category">
        <div class="container">
            <?php foreach($events_by_category as $category => $events): ?>
            <div style="margin-bottom: 60px;">
                <h2 class="category-title"><?php echo htmlspecialchars($category); ?> Events</h2>
                
                <div class="horizontal-scroll">
                    <?php foreach($events as $event): ?>
                    <div class="event-card" onclick="window.location.href='pages/event-detail.php?id=<?php echo $event['id']; ?>'">
                        <div class="event-image-container">
                            <img src="<?php echo htmlspecialchars($event['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($event['title']); ?>" 
                                 class="event-image">
                            <?php if($event['featured']): ?>
                            <span class="event-badge">Featured</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="event-content">
                            <div class="event-category">
                                <i class="fas fa-tag"></i> <?php echo htmlspecialchars($event['category']); ?>
                            </div>
                            
                            <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                            
                            <div class="event-meta">
                                <div class="event-meta-item">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo date('M d, Y', strtotime($event['date'])); ?> at <?php echo date('h:i A', strtotime($event['time'])); ?></span>
                                </div>
                                <div class="event-meta-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($event['venue']); ?>, <?php echo htmlspecialchars($event['city']); ?></span>
                                </div>
                                <div class="event-meta-item">
                                    <i class="fas fa-ticket-alt"></i>
                                    <span><?php echo $event['available_tickets']; ?> tickets left</span>
                                </div>
                            </div>
                            
                            <div class="event-footer">
                                <div class="event-price">Rs. <?php echo number_format($event['price'], 0); ?></div>
                                <button class="btn-book" onclick="event.stopPropagation(); window.location.href='pages/event-detail.php?id=<?php echo $event['id']; ?>'">
                                    Book Now
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3 class="logo"><i class="fas fa-calendar-star"></i> Eventra</h3>
                    <p>Discover and book amazing events near you.</p>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="pages/events.php">Browse Events</a></li>
                        <li><a href="#">Become an Organizer</a></li>
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Categories</h4>
                    <ul>
                        <li><a href="#">Music</a></li>
                        <li><a href="#">Sports</a></li>
                        <li><a href="#">Workshop</a></li>
                        <li><a href="#">Conference</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Follow Us</h4>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 Eventra. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- JAVASCRIPT -->
    <script src="assets/js/main.js"></script>
    <!-- Loading Screen -->
<div id="loader" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: #0A0A0A; display: flex; align-items: center; justify-content: center; z-index: 9999; transition: opacity 0.5s ease;">
    <div style="text-align: center;">
        <div style="width: 60px; height: 60px; border: 4px solid rgba(193, 18, 31, 0.2); border-top: 4px solid #C1121F; border-radius: 50%; animation: spin 1s linear infinite; margin: 0 auto 20px;"></div>
        <h3 style="color: #DAA520; font-size: 24px;">Loading Eventra...</h3>
    </div>
</div>

    <style>
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    </style>

    <script>
    window.addEventListener('load', function() {
        setTimeout(function() {
            document.getElementById('loader').style.opacity = '0';
            setTimeout(function() {
                document.getElementById('loader').style.display = 'none';
            }, 500);
        }, 1000);
    });
    </script>
</body>
</html>