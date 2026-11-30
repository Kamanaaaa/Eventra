<?php
require_once '../config/database.php';

// Get event ID from URL
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($event_id <= 0) {
    header("Location: events.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

// Fetch event details
$stmt = $conn->prepare("SELECT e.*, u.full_name as organizer_name, u.email as organizer_email,
                        (SELECT COUNT(*) FROM bookings WHERE event_id = e.id AND payment_status = 'completed') as total_bookings,
                        (SELECT AVG(rating) FROM reviews WHERE event_id = e.id) as avg_rating,
                        (SELECT COUNT(*) FROM reviews WHERE event_id = e.id) as review_count
                        FROM events e 
                        LEFT JOIN users u ON e.organizer_id = u.id 
                        WHERE e.id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$event) {
    header("Location: events.php");
    exit();
}

// Check if user has already favorited this event
$is_favorited = false;
if(isLoggedIn()) {
    $fav_stmt = $conn->prepare("SELECT id FROM favorites WHERE user_id = ? AND event_id = ?");
    $fav_stmt->execute([$_SESSION['user_id'], $event_id]);
    $is_favorited = $fav_stmt->fetch() ? true : false;
}

// Fetch similar events (same category)
$similar_stmt = $conn->prepare("SELECT * FROM events 
                                WHERE category = ? AND id != ? AND status = 'upcoming' 
                                ORDER BY date ASC LIMIT 4");
$similar_stmt->execute([$event['category'], $event_id]);
$similar_events = $similar_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch additional media for slideshow
$media_stmt = $conn->prepare("SELECT * FROM event_media WHERE event_id = ? ORDER BY sort_order, id");
$media_stmt->execute([$event_id]);
$event_media = $media_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch reviews
$reviews_stmt = $conn->prepare("SELECT r.*, u.full_name, u.username 
                                FROM reviews r 
                                JOIN users u ON r.user_id = u.id 
                                WHERE r.event_id = ? 
                                ORDER BY r.created_at DESC LIMIT 10");
$reviews_stmt->execute([$event_id]);
$reviews = $reviews_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($event['title']); ?> - Eventra</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body {
            padding-top: 80px;
            background: var(--dark);
        }
        
        .event-detail-page {
            padding: 40px 0 80px;
        }
        
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 30px;
            font-size: 14px;
            color: var(--gray);
        }
        
        .breadcrumb a {
            color: var(--accent-gold);
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .breadcrumb a:hover {
            color: var(--primary);
        }
        
        .event-hero {
            background: var(--dark-light);
            border-radius: 24px;
            overflow: hidden;
            margin-bottom: 40px;
            border: 1px solid rgba(193, 18, 31, 0.2);
        }
        
        .event-hero-image {
            width: 100%;
            height: 500px;
            object-fit: cover;
            display: none; /* hidden — slideshow takes over */
        }

        /* ── Media Slideshow ── */
        .media-slideshow {
            position: relative;
            width: 100%;
            height: 500px;
            overflow: hidden;
            background: #000;
        }

        .slide-track {
            display: flex;
            height: 100%;
            will-change: transform;
        }

        .slide {
            flex: 0 0 100%;
            height: 100%;
            position: relative;
        }

        .slide img,
        .slide video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        /* slide-in from right animation */
        @keyframes slideInRight {
            from { transform: translateX(100%); }
            to   { transform: translateX(0); }
        }
        @keyframes slideOutLeft {
            from { transform: translateX(0); }
            to   { transform: translateX(-100%); }
        }

        .slide-entering { animation: slideInRight 0.55s cubic-bezier(.4,0,.2,1) forwards; }
        .slide-leaving  { animation: slideOutLeft  0.55s cubic-bezier(.4,0,.2,1) forwards; }

        /* Nav arrows */
        .slide-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 44px;
            height: 44px;
            background: rgba(0,0,0,0.55);
            border: none;
            border-radius: 50%;
            color: white;
            font-size: 18px;
            cursor: pointer;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background .2s;
        }
        .slide-arrow:hover { background: rgba(193,18,31,0.85); }
        .slide-arrow.prev { left: 14px; }
        .slide-arrow.next { right: 14px; }

        /* Dots */
        .slide-dots {
            position: absolute;
            bottom: 14px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 7px;
            z-index: 10;
        }
        .slide-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: rgba(255,255,255,0.45);
            border: none;
            cursor: pointer;
            transition: all .25s;
            padding: 0;
        }
        .slide-dot.active {
            background: var(--accent-gold, #DAA520);
            transform: scale(1.35);
        }

        /* Counter badge */
        .slide-counter {
            position: absolute;
            top: 14px;
            right: 14px;
            background: rgba(0,0,0,0.6);
            color: white;
            font-size: 12px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            z-index: 10;
        }
        
        .event-hero-content {
            padding: 40px;
        }
        
        .event-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 24px;
            gap: 24px;
        }
        
        .event-header-left {
            flex: 1;
        }
        
        .event-category-badge {
            display: inline-block;
            background: var(--gradient-primary);
            color: white;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 16px;
        }
        
        .event-title {
            font-size: clamp(32px, 4vw, 48px);
            margin-bottom: 16px;
            line-height: 1.2;
        }
        
        .event-meta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 24px;
            color: var(--gray);
            font-size: 15px;
        }
        
        .event-meta-row i {
            color: var(--accent-gold);
            margin-right: 8px;
        }
        
        .event-actions {
            display: flex;
            gap: 12px;
        }
        
        .btn-favorite {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: rgba(193, 18, 31, 0.1);
            border: 1px solid var(--primary);
            color: var(--primary);
            font-size: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-favorite:hover,
        .btn-favorite.active {
            background: var(--primary);
            color: white;
            transform: scale(1.1);
        }
        
        .btn-share {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: rgba(218, 165, 32, 0.1);
            border: 1px solid var(--accent-gold);
            color: var(--accent-gold);
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-share:hover {
            background: var(--accent-gold);
            color: var(--dark);
            transform: scale(1.1);
        }
        
        .event-content-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 40px;
        }
        
        .event-main-content {
            background: var(--dark-light);
            border-radius: 20px;
            padding: 40px;
            border: 1px solid rgba(193, 18, 31, 0.1);
        }
        
        .content-section {
            margin-bottom: 40px;
        }
        
        .content-section:last-child {
            margin-bottom: 0;
        }
        
        .content-section h2 {
            font-size: 28px;
            margin-bottom: 16px;
            color: var(--accent-gold);
        }
        
        .content-section p {
            color: var(--gray);
            line-height: 1.8;
            font-size: 16px;
        }
        
        .event-details-list {
            display: grid;
            gap: 16px;
        }
        
        .detail-item {
            display: flex;
            align-items: start;
            gap: 16px;
            padding: 16px;
            background: rgba(10, 10, 10, 0.3);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .detail-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
            flex-shrink: 0;
        }
        
        .detail-content h4 {
            font-size: 14px;
            color: var(--gray);
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .detail-content p {
            font-size: 16px;
            color: var(--white);
            font-weight: 600;
            margin: 0;
        }
        
        .event-sidebar {
            position: sticky;
            top: 100px;
            align-self: start;
        }
        
        .booking-card {
            background: var(--dark-light);
            border-radius: 20px;
            padding: 32px;
            border: 2px solid var(--primary);
            box-shadow: 0 10px 40px rgba(193, 18, 31, 0.3);
        }
        
        .price-display {
            text-align: center;
            margin-bottom: 24px;
            padding-bottom: 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .price-label {
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 8px;
        }
        
        .price-amount {
            font-size: 48px;
            font-weight: 900;
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1;
        }
        
        .ticket-selector {
            margin-bottom: 24px;
        }
        
        .ticket-selector label {
            display: block;
            color: var(--gray);
            font-size: 14px;
            margin-bottom: 12px;
            font-weight: 600;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 16px;
            background: rgba(10, 10, 10, 0.5);
            border-radius: 12px;
            padding: 8px;
        }
        
        .qty-btn {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: var(--gradient-primary);
            border: none;
            color: white;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .qty-btn:hover:not(:disabled) {
            transform: scale(1.1);
        }
        
        .qty-btn:disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }
        
        .qty-display {
            flex: 1;
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            color: var(--white);
        }
        
        .tickets-available {
            text-align: center;
            color: var(--gray);
            font-size: 13px;
            margin-top: 8px;
        }
        
        .total-price {
            background: rgba(193, 18, 31, 0.1);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .total-price span {
            color: var(--gray);
            font-size: 14px;
        }
        
        .total-price strong {
            font-size: 28px;
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .btn-book-now {
            width: 100%;
            padding: 18px;
            background: var(--gradient-primary);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 700;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }
        
        .btn-book-now:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(193, 18, 31, 0.5);
        }
        
        .btn-book-now:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        .organizer-card {
            background: var(--dark-light);
            border-radius: 16px;
            padding: 24px;
            margin-top: 24px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .organizer-card h3 {
            font-size: 18px;
            margin-bottom: 16px;
            color: var(--accent-gold);
        }
        
        .organizer-info {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        .organizer-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .organizer-details h4 {
            font-size: 16px;
            margin-bottom: 4px;
        }
        
        .organizer-details p {
            color: var(--gray);
            font-size: 13px;
        }
        
        .reviews-section {
            background: var(--dark-light);
            border-radius: 20px;
            padding: 40px;
            margin-top: 40px;
            border: 1px solid rgba(193, 18, 31, 0.1);
        }
        
        .reviews-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }
        
        .reviews-header h2 {
            font-size: 28px;
            color: var(--accent-gold);
        }
        
        .rating-summary {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .rating-number {
            font-size: 36px;
            font-weight: 800;
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .rating-stars {
            color: var(--accent-gold);
            font-size: 20px;
        }
        
        .review-item {
            padding: 24px;
            background: rgba(10, 10, 10, 0.3);
            border-radius: 16px;
            margin-bottom: 16px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 12px;
        }
        
        .review-user {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .review-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
        }
        
        .review-user-info h4 {
            font-size: 15px;
            margin-bottom: 2px;
        }
        
        .review-user-info p {
            color: var(--gray);
            font-size: 12px;
        }
        
        .review-rating {
            color: var(--accent-gold);
            font-size: 16px;
        }
        
        .review-comment {
            color: var(--gray);
            line-height: 1.6;
            font-size: 15px;
        }
        
        .similar-events {
            margin-top: 60px;
        }
        
        .similar-events h2 {
            font-size: 32px;
            margin-bottom: 32px;
            text-align: center;
        }
        
        .similar-events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 24px;
        }
        
        @media (max-width: 1024px) {
            .event-content-grid {
                grid-template-columns: 1fr;
            }
            
            .event-sidebar {
                position: static;
            }
        }
        
        @media (max-width: 768px) {
            .event-hero-image {
                height: 300px;
            }
            
            .event-hero-content {
                padding: 24px;
            }
            
            .event-header {
                flex-direction: column;
            }
            
            .event-main-content {
                padding: 24px;
            }
            
            .booking-card {
                padding: 24px;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="event-detail-page">
        <div class="container">
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <a href="../index.php"><i class="fas fa-home"></i> Home</a>
                <i class="fas fa-chevron-right"></i>
                <a href="events.php">Events</a>
                <i class="fas fa-chevron-right"></i>
                <span><?php echo htmlspecialchars($event['title']); ?></span>
            </div>

            <!-- Event Hero Slideshow -->
            <div class="event-hero animate-scale-in">
                <?php
                // Build slides array: cover image first, then additional media
                $slides = [];
                $slides[] = ['file_path' => $event['image'], 'media_type' => 'image'];
                foreach($event_media as $m) $slides[] = $m;
                $total_slides = count($slides);
                ?>

                <div class="media-slideshow" id="heroSlideshow" style="position:relative;">
                    <!-- Slides are injected by JS below -->

                    <?php if($total_slides > 1): ?>
                    <!-- Arrows -->
                    <button class="slide-arrow prev" onclick="changeSlide(-1)" aria-label="Previous" style="z-index:10;">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="slide-arrow next" onclick="changeSlide(1)" aria-label="Next" style="z-index:10;">
                        <i class="fas fa-chevron-right"></i>
                    </button>

                    <!-- Dots -->
                    <div class="slide-dots" id="slideDots">
                        <?php for($i=0; $i<$total_slides; $i++): ?>
                        <button class="slide-dot <?php echo $i===0?'active':''; ?>"
                                onclick="goToSlide(<?php echo $i; ?>)"
                                aria-label="Slide <?php echo $i+1; ?>"></button>
                        <?php endfor; ?>
                    </div>

                    <!-- Counter -->
                    <div class="slide-counter" id="slideCounter">1 / <?php echo $total_slides; ?></div>
                    <?php endif; ?>
                </div>

                <!-- All slides data for JS -->
                <script>
                const SLIDES = <?php echo json_encode(array_map(function($s) {
                    return ['path' => '../' . $s['file_path'], 'type' => $s['media_type']];
                }, $slides)); ?>;
                </script>
                
                <div class="event-hero-content">
                    <div class="event-header">
                        <div class="event-header-left">
                            <span class="event-category-badge">
                                <i class="fas fa-tag"></i> <?php echo htmlspecialchars($event['category']); ?>
                            </span>
                            <h1 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h1>
                            <div class="event-meta-row">
                                <span>
                                    <i class="fas fa-calendar"></i>
                                    <?php echo date('l, F d, Y', strtotime($event['date'])); ?>
                                </span>
                                <span>
                                    <i class="fas fa-clock"></i>
                                    <?php echo date('h:i A', strtotime($event['time'])); ?>
                                </span>
                                <span>
                                    <i class="fas fa-users"></i>
                                    <?php echo $event['total_bookings']; ?> attending
                                </span>
                                <?php if($event['avg_rating']): ?>
                                <span>
                                    <i class="fas fa-star"></i>
                                    <?php echo number_format($event['avg_rating'], 1); ?> (<?php echo $event['review_count']; ?>)
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="event-actions">
                            <button class="btn-favorite <?php echo $is_favorited ? 'active' : ''; ?>" 
                                    onclick="toggleFavorite(<?php echo $event_id; ?>)"
                                    id="favoriteBtn">
                                <i class="<?php echo $is_favorited ? 'fas' : 'far'; ?> fa-heart"></i>
                            </button>
                            <button class="btn-share" onclick="shareEvent()">
                                <i class="fas fa-share-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Event Content Grid -->
            <div class="event-content-grid">
                <!-- Main Content -->
                <div>
                    <div class="event-main-content">
                        <div class="content-section">
                            <h2><i class="fas fa-info-circle"></i> About This Event</h2>
                            <p><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                        </div>
                        
                        <div class="content-section">
                            <h2><i class="fas fa-map-marker-alt"></i> Location & Venue</h2>
                            <div class="event-details-list">
                                <div class="detail-item">
                                    <div class="detail-icon">
                                        <i class="fas fa-building"></i>
                                    </div>
                                    <div class="detail-content">
                                        <h4>Venue</h4>
                                        <p><?php echo htmlspecialchars($event['venue']); ?></p>
                                    </div>
                                </div>
                                
                                <div class="detail-item">
                                    <div class="detail-icon">
                                        <i class="fas fa-map-marked-alt"></i>
                                    </div>
                                    <div class="detail-content">
                                        <h4>Address</h4>
                                        <p><?php echo htmlspecialchars($event['address']); ?>, <?php echo htmlspecialchars($event['city']); ?></p>
                                    </div>
                                </div>
                                
                                <div class="detail-item">
                                    <div class="detail-icon">
                                        <i class="fas fa-calendar-alt"></i>
                                    </div>
                                    <div class="detail-content">
                                        <h4>Date & Time</h4>
                                        <p><?php echo date('F d, Y \a\t h:i A', strtotime($event['date'] . ' ' . $event['time'])); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reviews Section -->
                    <?php if(count($reviews) > 0): ?>
                    <div class="reviews-section">
                        <div class="reviews-header">
                            <h2><i class="fas fa-comments"></i> Reviews</h2>
                            <?php if($event['avg_rating']): ?>
                            <div class="rating-summary">
                                <div class="rating-number"><?php echo number_format($event['avg_rating'], 1); ?></div>
                                <div>
                                    <div class="rating-stars">
                                        <?php
                                        $rating = round($event['avg_rating']);
                                        for($i = 1; $i <= 5; $i++) {
                                            echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                        }
                                        ?>
                                    </div>
                                    <div style="font-size: 12px; color: var(--gray);">
                                        <?php echo $event['review_count']; ?> reviews
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php foreach($reviews as $review): ?>
                        <div class="review-item">
                            <div class="review-header">
                                <div class="review-user">
                                    <div class="review-avatar">
                                        <?php echo strtoupper(substr($review['full_name'], 0, 1)); ?>
                                    </div>
                                    <div class="review-user-info">
                                        <h4><?php echo htmlspecialchars($review['full_name']); ?></h4>
                                        <p><?php echo date('M d, Y', strtotime($review['created_at'])); ?></p>
                                    </div>
                                </div>
                                <div class="review-rating">
                                    <?php
                                    for($i = 1; $i <= 5; $i++) {
                                        echo $i <= $review['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                    }
                                    ?>
                                </div>
                            </div>
                            <p class="review-comment"><?php echo htmlspecialchars($review['comment']); ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Sidebar -->
                <div class="event-sidebar">
                    <!-- Booking Card -->
                    <div class="booking-card">
                        <div class="price-display">
                            <div class="price-label">Ticket Price</div>
                            <div class="price-amount">Rs. <?php echo number_format($event['price'], 0); ?></div>
                        </div>
                        
                        <div class="ticket-selector">
                            <label>Number of Tickets</label>
                            <div class="quantity-control">
                                <button class="qty-btn" onclick="changeQuantity(-1)" id="decreaseBtn">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <div class="qty-display" id="quantity">1</div>
                                <button class="qty-btn" onclick="changeQuantity(1)" id="increaseBtn">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <div class="tickets-available">
                                <?php echo $event['available_tickets']; ?> tickets available
                            </div>
                        </div>
                        
                        <div class="total-price">
                            <span>Total Price</span>
                            <strong id="totalPrice">Rs. <?php echo number_format($event['price'], 0); ?></strong>
                        </div>
                        
                        <?php if($event['available_tickets'] > 0): ?>
                            <?php if(isLoggedIn()): ?>
                                <button class="btn-book-now" onclick="bookNow()">
                                    <i class="fas fa-ticket-alt"></i> Book Now
                                </button>
                            <?php else: ?>
                                <button class="btn-book-now" onclick="window.location.href='login.php?redirect=event-detail.php?id=<?php echo $event_id; ?>'">
                                    <i class="fas fa-sign-in-alt"></i> Login to Book
                                </button>
                            <?php endif; ?>
                        <?php else: ?>
                            <button class="btn-book-now" disabled>
                                <i class="fas fa-times-circle"></i> Sold Out
                            </button>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Organizer Card -->
                    <div class="organizer-card">
                        <h3>Organized By</h3>
                        <div class="organizer-info">
                            <div class="organizer-avatar">
                                <?php echo strtoupper(substr($event['organizer_name'], 0, 1)); ?>
                            </div>
                            <div class="organizer-details">
                                <h4><?php echo htmlspecialchars($event['organizer_name']); ?></h4>
                                <p>Event Organizer</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Similar Events -->
            <?php if(count($similar_events) > 0): ?>
            <div class="similar-events">
                <h2>Similar <span class="gradient-text">Events</span></h2>
                <div class="similar-events-grid">
                    <?php foreach($similar_events as $similar): ?>
                    <div class="event-card" onclick="window.location.href='event-detail.php?id=<?php echo $similar['id']; ?>'">
                        <div class="event-image-container">
                            <img src="../<?php echo htmlspecialchars($similar['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($similar['title']); ?>" 
                                 class="event-image"
                                 onerror="this.src='https://via.placeholder.com/400x300/1C1C1C/C1121F?text=Event'">
                        </div>
                        <div class="event-content">
                            <div class="event-category"><?php echo htmlspecialchars($similar['category']); ?></div>
                            <h3 class="event-title"><?php echo htmlspecialchars($similar['title']); ?></h3>
                            <div class="event-meta">
                                <div class="event-meta-item">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo date('M d, Y', strtotime($similar['date'])); ?></span>
                                </div>
                                <div class="event-meta-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($similar['city']); ?></span>
                                </div>
                            </div>
                            <div class="event-footer">
                                <div class="event-price">Rs. <?php echo number_format($similar['price'], 0); ?></div>
                                <button class="btn-view">View</button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        const ticketPrice = <?php echo $event['price']; ?>;
        const maxTickets = <?php echo $event['available_tickets']; ?>;
        let quantity = 1;
        
        function changeQuantity(change) {
            const newQuantity = quantity + change;
            
            if(newQuantity >= 1 && newQuantity <= Math.min(maxTickets, 10)) {
                quantity = newQuantity;
                updateDisplay();
            }
        }
        
        function updateDisplay() {
            document.getElementById('quantity').textContent = quantity;
            document.getElementById('totalPrice').textContent = 'Rs. ' + Math.round(ticketPrice * quantity).toLocaleString();
            
            // Update button states
            document.getElementById('decreaseBtn').disabled = quantity <= 1;
            document.getElementById('increaseBtn').disabled = quantity >= Math.min(maxTickets, 10);
        }
        
        function bookNow() {
            window.location.href = 'checkout.php?event_id=<?php echo $event_id; ?>&quantity=' + quantity;
        }
        
        function toggleFavorite(eventId) {
            <?php if(!isLoggedIn()): ?>
                window.location.href = 'login.php?redirect=event-detail.php?id=<?php echo $event_id; ?>';
                return;
            <?php endif; ?>
            
            fetch('../api/toggle-favorite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ event_id: eventId })
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    const btn = document.getElementById('favoriteBtn');
                    const icon = btn.querySelector('i');
                    
                    if(data.favorited) {
                        btn.classList.add('active');
                        icon.classList.remove('far');
                        icon.classList.add('fas');
                    } else {
                        btn.classList.remove('active');
                        icon.classList.remove('fas');
                        icon.classList.add('far');
                    }
                }
            });
        }
        
        function shareEvent() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo addslashes($event['title']); ?>',
                    text: 'Check out this event on Eventra!',
                    url: window.location.href
                });
            } else {
                // Fallback - copy to clipboard
                navigator.clipboard.writeText(window.location.href);
                alert('Link copied to clipboard!');
            }
        }
        
        // Initialize
        updateDisplay();
    </script>

    <script>
    // ── Right-to-left Slideshow ──────────────────────────────────────────────
    if(typeof SLIDES !== 'undefined' && SLIDES.length >= 1) {
        let current   = 0;
        let animating = false;
        let autoTimer = null;
        const dots    = document.querySelectorAll('.slide-dot');
        const counter = document.getElementById('slideCounter');
        const total   = SLIDES.length;
        const ss      = document.getElementById('heroSlideshow');

        // Pre-render ALL slides into the slideshow, stack them absolutely
        // Only the active one is visible (opacity + z-index)
        const allSlideEls = [];

        SLIDES.forEach((s, i) => {
            const div = document.createElement('div');
            div.className = 'slide';
            div.style.cssText = `position:absolute;top:0;left:0;width:100%;height:100%;
                                  opacity:${i===0?1:0};z-index:${i===0?2:1};
                                  transform:translateX(${i===0?'0':'100%'});`;
            if(s.type === 'video') {
                div.innerHTML = `<video src="${s.path}" muted loop playsinline style="width:100%;height:100%;object-fit:cover;display:block;"></video>`;
            } else {
                div.innerHTML = `<img src="${s.path}" alt="Slide ${i+1}" style="width:100%;height:100%;object-fit:cover;display:block;"
                    onerror="this.src='https://via.placeholder.com/1200x500/1C1C1C/C1121F?text=Slide'">`;
            }
            ss.appendChild(div);
            allSlideEls.push(div);
        });

        // Play first video if any
        function handleVideo(idx) {
            allSlideEls.forEach((el, i) => {
                const vid = el.querySelector('video');
                if(!vid) return;
                if(i === idx) { vid.play().catch(()=>{}); }
                else          { vid.pause(); vid.currentTime = 0; }
            });
        }
        handleVideo(0);

        function goToSlide(next) {
            if(animating || next === current) return;
            animating = true;
            clearInterval(autoTimer);

            const outEl = allSlideEls[current];
            const inEl  = allSlideEls[next];

            // Position incoming off-screen to the right
            inEl.style.transform  = 'translateX(100%)';
            inEl.style.opacity    = '1';
            inEl.style.zIndex     = '3';
            outEl.style.zIndex    = '2';

            // Force reflow
            inEl.getBoundingClientRect();

            // Slide both
            inEl.style.transition  = 'transform 0.55s cubic-bezier(.4,0,.2,1)';
            outEl.style.transition = 'transform 0.55s cubic-bezier(.4,0,.2,1)';

            inEl.style.transform  = 'translateX(0)';
            outEl.style.transform = 'translateX(-100%)';

            inEl.addEventListener('transitionend', () => {
                // Clean up outgoing
                outEl.style.transition = '';
                outEl.style.transform  = 'translateX(100%)';
                outEl.style.opacity    = '0';
                outEl.style.zIndex     = '1';

                inEl.style.transition = '';
                inEl.style.zIndex     = '2';

                current   = next;
                animating = false;
                updateDots();
                handleVideo(current);
                startAuto();
            }, { once: true });
        }

        function changeSlide(dir) {
            goToSlide((current + dir + total) % total);
        }

        function updateDots() {
            dots.forEach((d, i) => d.classList.toggle('active', i === current));
            if(counter) counter.textContent = (current + 1) + ' / ' + total;
        }

        function startAuto() {
            autoTimer = setInterval(() => changeSlide(1), 4500);
        }

        // Pause on hover
        ss.addEventListener('mouseenter', () => clearInterval(autoTimer));
        ss.addEventListener('mouseleave', startAuto);

        // Touch swipe
        let touchStartX = 0;
        ss.addEventListener('touchstart', e => { touchStartX = e.touches[0].clientX; }, { passive: true });
        ss.addEventListener('touchend',   e => {
            const diff = touchStartX - e.changedTouches[0].clientX;
            if(Math.abs(diff) > 50) changeSlide(diff > 0 ? 1 : -1);
        });

        startAuto();
    }
    </script>
</body>
</html>