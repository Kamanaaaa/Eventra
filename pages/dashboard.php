<?php
require_once '../config/database.php';

if(!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

// Fetch user's bookings with event details
$stmt = $conn->prepare("SELECT b.*, e.title, e.date, e.time, e.venue, e.city, e.category, e.image
                        FROM bookings b
                        JOIN events e ON b.event_id = e.id
                        WHERE b.user_id = ?
                        ORDER BY b.booking_date DESC");
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_bookings = count($bookings);
$upcoming_events = 0;
$past_events = 0;
$total_spent = 0;

foreach($bookings as $booking) {
    if(strtotime($booking['date']) >= strtotime('today')) {
        $upcoming_events++;
    } else {
        $past_events++;
    }
    if($booking['payment_status'] === 'completed') {
        $total_spent += $booking['total_amount'];
    }
}

// Fetch user's favorite events
$fav_stmt = $conn->prepare("SELECT e.* FROM favorites f
                            JOIN events e ON f.event_id = e.id
                            WHERE f.user_id = ?
                            ORDER BY f.created_at DESC
                            LIMIT 6");
$fav_stmt->execute([$_SESSION['user_id']]);
$favorites = $fav_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - Eventra</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body {
            padding-top: 80px;
            background: var(--dark);
        }
        
        .dashboard-page {
            padding: 40px 0 100px;
        }
        
        .dashboard-header {
            margin-bottom: 40px;
        }
        
        .dashboard-header h1 {
            font-size: 42px;
            margin-bottom: 8px;
        }
        
        .dashboard-header p {
            color: var(--gray);
            font-size: 16px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
            margin-bottom: 50px;
        }
        
        .stat-card {
            background: var(--dark-light);
            padding: 30px;
            border-radius: 20px;
            border: 1px solid rgba(193, 18, 31, 0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--gradient-primary);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(193, 18, 31, 0.3);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
            margin-bottom: 16px;
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: 800;
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 8px;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .section-title {
            font-size: 28px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .section-title i {
            color: var(--accent-gold);
        }
        
        .tabs {
            display: flex;
            gap: 16px;
            margin-bottom: 32px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }
        
        .tab {
            padding: 12px 24px;
            background: transparent;
            border: none;
            color: var(--gray);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            position: relative;
            transition: all 0.3s ease;
        }
        
        .tab.active {
            color: var(--accent-gold);
        }
        
        .tab.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 2px;
            background: var(--gradient-primary);
        }
        
        .tab:hover {
            color: var(--primary);
        }
        
        .bookings-grid {
            display: grid;
            gap: 24px;
        }
        
        .booking-card {
            background: var(--dark-light);
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
            display: grid;
            grid-template-columns: 250px 1fr auto;
            gap: 24px;
        }
        
        .booking-card:hover {
            border-color: var(--primary);
            box-shadow: 0 10px 30px rgba(193, 18, 31, 0.2);
        }
        
        .booking-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        
        .booking-details {
            padding: 24px 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .booking-header {
            margin-bottom: 16px;
        }
        
        .booking-category {
            display: inline-block;
            background: rgba(193, 18, 31, 0.2);
            color: var(--accent-gold);
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .booking-title {
            font-size: 22px;
            margin-bottom: 8px;
            font-weight: 700;
        }
        
        .booking-meta {
            display: flex;
            flex-direction: column;
            gap: 8px;
            color: var(--gray);
            font-size: 14px;
        }
        
        .booking-meta i {
            color: var(--primary);
            width: 18px;
        }
        
        .booking-actions {
            padding: 24px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 12px;
            border-left: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .booking-status {
            text-align: center;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .status-completed {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
            border: 1px solid rgba(34, 197, 94, 0.3);
        }
        
        .status-pending {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        
        .booking-price {
            font-size: 28px;
            font-weight: 800;
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-align: center;
            margin-bottom: 12px;
        }
        
        .btn-small {
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-view-ticket {
            background: var(--gradient-primary);
            color: white;
            border: none;
        }
        
        .btn-view-ticket:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(193, 18, 31, 0.4);
        }
        
        .btn-event-details {
            background: transparent;
            border: 1px solid var(--gray);
            color: var(--gray);
        }
        
        .btn-event-details:hover {
            border-color: var(--primary);
            color: var(--primary);
        }
        
        .empty-state {
            text-align: center;
            padding: 80px 20px;
        }
        
        .empty-state i {
            font-size: 80px;
            color: var(--gray);
            opacity: 0.3;
            margin-bottom: 24px;
        }
        
        .empty-state h3 {
            font-size: 24px;
            margin-bottom: 12px;
            color: var(--light);
        }
        
        .empty-state p {
            color: var(--gray);
            margin-bottom: 24px;
        }
        
        .favorites-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 24px;
            margin-top: 32px;
        }
        
        @media (max-width: 1024px) {
            .booking-card {
                grid-template-columns: 1fr;
            }
            
            .booking-actions {
                border-left: none;
                border-top: 1px solid rgba(255, 255, 255, 0.05);
                flex-direction: row;
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .tabs {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .tab {
                white-space: nowrap;
            }
            
            .booking-details {
                padding: 16px;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="dashboard-page">
        <div class="container">
            <!-- Header -->
            <div class="dashboard-header">
                <h1>Welcome back, <span class="gradient-text"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>!</h1>
                <p>Manage your bookings and explore upcoming events</p>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-ticket-alt"></i>
                    </div>
                    <div class="stat-value"><?php echo $total_bookings; ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-value"><?php echo $upcoming_events; ?></div>
                    <div class="stat-label">Upcoming Events</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="stat-value"><?php echo count($favorites); ?></div>
                    <div class="stat-label">Favorite Events</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-value">Rs. <?php echo number_format($total_spent, 0); ?></div>
                    <div class="stat-label">Total Spent</div>
                </div>
            </div>

            <!-- My Bookings Section -->
            <div>
                <h2 class="section-title">
                    <i class="fas fa-list"></i> My Bookings
                </h2>

                <!-- Tabs -->
                <div class="tabs">
                    <button class="tab active" onclick="showTab('all')">
                        All Bookings (<?php echo $total_bookings; ?>)
                    </button>
                    <button class="tab" onclick="showTab('upcoming')">
                        Upcoming (<?php echo $upcoming_events; ?>)
                    </button>
                    <button class="tab" onclick="showTab('past')">
                        Past Events (<?php echo $past_events; ?>)
                    </button>
                </div>

                <!-- Bookings Grid -->
                <?php if(count($bookings) > 0): ?>
                <div class="bookings-grid" id="bookingsContainer">
                    <?php foreach($bookings as $booking): ?>
                    <div class="booking-card" data-status="<?php echo strtotime($booking['date']) >= strtotime('today') ? 'upcoming' : 'past'; ?>">
                        <img src="../<?php echo htmlspecialchars($booking['image']); ?>" 
                             alt="<?php echo htmlspecialchars($booking['title']); ?>" 
                             class="booking-image"
                             onerror="this.src='https://via.placeholder.com/300x200/1C1C1C/C1121F?text=Event'">
                        
                        <div class="booking-details">
                            <div class="booking-header">
                                <span class="booking-category">
                                    <?php echo htmlspecialchars($booking['category']); ?>
                                </span>
                                <h3 class="booking-title"><?php echo htmlspecialchars($booking['title']); ?></h3>
                            </div>
                            
                            <div class="booking-meta">
                                <div>
                                    <i class="fas fa-calendar"></i>
                                    <?php echo date('l, F d, Y', strtotime($booking['date'])); ?>
                                </div>
                                <div>
                                    <i class="fas fa-clock"></i>
                                    <?php echo date('h:i A', strtotime($booking['time'])); ?>
                                </div>
                                <div>
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($booking['venue']); ?>, <?php echo htmlspecialchars($booking['city']); ?>
                                </div>
                                <div>
                                    <i class="fas fa-ticket-alt"></i>
                                    <?php echo $booking['quantity']; ?> Ticket(s)
                                </div>
                                <div>
                                    <i class="fas fa-credit-card"></i>
                                    <?php echo $booking['transaction_id']; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="booking-actions">
                            <div class="booking-status status-<?php echo $booking['payment_status']; ?>">
                                <i class="fas fa-check-circle"></i> <?php echo ucfirst($booking['payment_status']); ?>
                            </div>
                            
                            <div class="booking-price">
                                Rs. <?php echo number_format($booking['total_amount'], 0); ?>
                            </div>
                            
                            <a href="booking-confirmation.php?booking_id=<?php echo $booking['id']; ?>" class="btn-small btn-view-ticket">
                                <i class="fas fa-ticket-alt"></i> View Ticket
                            </a>
                            
                            <a href="event-detail.php?id=<?php echo $booking['event_id']; ?>" class="btn-small btn-event-details">
                                <i class="fas fa-info-circle"></i> Event Info
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-ticket-alt"></i>
                    <h3>No Bookings Yet</h3>
                    <p>You haven't booked any events. Start exploring!</p>
                    <a href="events.php" class="btn btn-primary">
                        <i class="fas fa-search"></i> Browse Events
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Favorites Section -->
            <?php if(count($favorites) > 0): ?>
            <div style="margin-top: 60px;">
                <h2 class="section-title">
                    <i class="fas fa-heart"></i> My Favorite Events
                </h2>
                
                <div class="favorites-grid">
                    <?php foreach($favorites as $fav): ?>
                    <div class="event-card" onclick="window.location.href='event-detail.php?id=<?php echo $fav['id']; ?>'">
                        <div class="event-image-container">
                            <img src="../<?php echo htmlspecialchars($fav['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($fav['title']); ?>" 
                                 class="event-image"
                                 onerror="this.src='https://via.placeholder.com/300x200/1C1C1C/C1121F?text=Event'">
                        </div>
                        <div class="event-content">
                            <div class="event-category"><?php echo htmlspecialchars($fav['category']); ?></div>
                            <h3 class="event-title"><?php echo htmlspecialchars($fav['title']); ?></h3>
                            <div class="event-meta">
                                <div class="event-meta-item">
                                    <i class="fas fa-calendar"></i>
                                    <span><?php echo date('M d, Y', strtotime($fav['date'])); ?></span>
                                </div>
                                <div class="event-meta-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars($fav['city']); ?></span>
                                </div>
                            </div>
                            <div class="event-footer">
                                <div class="event-price">Rs. <?php echo number_format($fav['price'], 0); ?></div>
                                <button class="btn-view">View Details</button>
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
        function showTab(status) {
            // Update active tab
            document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
            event.target.classList.add('active');
            
            // Filter bookings
            const bookings = document.querySelectorAll('.booking-card');
            bookings.forEach(booking => {
                if(status === 'all') {
                    booking.style.display = 'grid';
                } else {
                    const bookingStatus = booking.getAttribute('data-status');
                    booking.style.display = bookingStatus === status ? 'grid' : 'none';
                }
            });
        }
    </script>
</body>
</html>