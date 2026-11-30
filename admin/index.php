<?php
require_once '../config/database.php';

// Check if user is logged in and is admin
if(!isLoggedIn() || !isAdmin()) {
    header("Location: ../pages/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

// Get statistics
$stats_stmt = $conn->prepare("SELECT 
    (SELECT COUNT(*) FROM events) as total_events,
    (SELECT COUNT(*) FROM events WHERE status = 'upcoming') as upcoming_events,
    (SELECT COUNT(*) FROM bookings WHERE payment_status = 'completed') as total_bookings,
    (SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE payment_status = 'completed') as total_revenue,
    (SELECT COUNT(*) FROM users WHERE role = 'user') as total_users");
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get recent bookings
$recent_stmt = $conn->prepare("SELECT b.*, e.title, u.full_name 
                                FROM bookings b 
                                JOIN events e ON b.event_id = e.id 
                                JOIN users u ON b.user_id = u.id 
                                ORDER BY b.booking_date DESC LIMIT 10");
$recent_stmt->execute();
$recent_bookings = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get events with low availability
$low_tickets_stmt = $conn->prepare("SELECT * FROM events 
                                    WHERE available_tickets < 50 AND status = 'upcoming' 
                                    ORDER BY available_tickets ASC LIMIT 5");
$low_tickets_stmt->execute();
$low_tickets = $low_tickets_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Eventra</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body {
            padding-top: 80px;
            background: var(--dark);
        }
        
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px 100px;
        }
        
        .admin-header {
            margin-bottom: 40px;
        }
        
        .admin-header h1 {
            font-size: 42px;
            margin-bottom: 8px;
        }
        
        .admin-header p {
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
            font-size: 42px;
            font-weight: 900;
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 8px;
            line-height: 1;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        
        .admin-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .admin-card {
            background: var(--dark-light);
            border-radius: 20px;
            padding: 30px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        
        .card-header h2 {
            font-size: 24px;
            color: var(--accent-gold);
        }
        
        .btn-view-all {
            padding: 8px 20px;
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn-view-all:hover {
            background: var(--primary);
            color: white;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 12px 16px;
            color: var(--gray);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        td {
            padding: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            color: var(--light);
            font-size: 14px;
        }
        
        tr:hover {
            background: rgba(193, 18, 31, 0.05);
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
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
        
        .alert-warning {
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.3);
            color: #f59e0b;
            padding: 16px 20px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 24px;
        }
        
        .low-tickets-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .low-ticket-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            background: rgba(10, 10, 10, 0.3);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .ticket-info h4 {
            font-size: 16px;
            margin-bottom: 4px;
        }
        
        .ticket-info p {
            color: var(--gray);
            font-size: 13px;
        }
        
        .ticket-count {
            font-size: 24px;
            font-weight: 700;
            color: #ef4444;
        }
        
        .admin-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 40px;
        }
        
        .action-card {
            background: var(--dark-light);
            padding: 30px;
            border-radius: 20px;
            border: 2px solid var(--primary);
            text-align: center;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
        }
        
        .action-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(193, 18, 31, 0.4);
        }
        
        .action-card i {
            font-size: 48px;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 16px;
        }
        
        .action-card h3 {
            font-size: 20px;
            margin-bottom: 8px;
            color: white;
        }
        
        .action-card p {
            color: var(--gray);
            font-size: 14px;
        }
        
        @media (max-width: 1024px) {
            .admin-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .admin-header h1 {
                font-size: 32px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .admin-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="admin-container">
        <div class="admin-header">
            <h1>Admin <span class="gradient-text">Dashboard</span></h1>
            <p>Manage events, bookings, and users</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar"></i>
                </div>
                <div class="stat-value"><?php echo $stats['total_events']; ?></div>
                <div class="stat-label">Total Events</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-value"><?php echo $stats['upcoming_events']; ?></div>
                <div class="stat-label">Upcoming Events</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <div class="stat-value"><?php echo $stats['total_bookings']; ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-rupee-sign"></i>
                </div>
                <div class="stat-value">Rs. <?php echo number_format($stats['total_revenue'], 0); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                <div class="stat-label">Registered Users</div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="admin-grid">
            <!-- Recent Bookings -->
            <div class="admin-card">
                <div class="card-header">
                    <h2><i class="fas fa-receipt"></i> Recent Bookings</h2>
                    <a href="#" class="btn-view-all">View All</a>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Event</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_bookings as $booking): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($booking['full_name']); ?></td>
                                <td><?php echo htmlspecialchars(substr($booking['title'], 0, 30)); ?>...</td>
                                <td>Rs. <?php echo number_format($booking['total_amount'], 0); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $booking['payment_status']; ?>">
                                        <?php echo ucfirst($booking['payment_status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Low Ticket Alerts -->
            <div class="admin-card">
                <div class="card-header">
                    <h2><i class="fas fa-exclamation-triangle"></i> Low Availability</h2>
                </div>
                
                <?php if(count($low_tickets) > 0): ?>
                <div class="low-tickets-list">
                    <?php foreach($low_tickets as $event): ?>
                    <div class="low-ticket-item">
                        <div class="ticket-info">
                            <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                            <p><?php echo $event['date']; ?> • <?php echo htmlspecialchars($event['venue']); ?></p>
                        </div>
                        <div class="ticket-count"><?php echo $event['available_tickets']; ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 40px; color: var(--gray);">
                    <i class="fas fa-check-circle" style="font-size: 48px; color: #22c55e; margin-bottom: 16px;"></i>
                    <p>All events have sufficient tickets!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="admin-actions">
            <a href="add-event.php" class="action-card">
                <i class="fas fa-plus-circle"></i>
                <h3>Add New Event</h3>
                <p>Create and publish a new event</p>
            </a>
            
            <a href="manage-events.php" class="action-card">
                <i class="fas fa-edit"></i>
                <h3>Manage Events</h3>
                <p>Edit, delete, or update events</p>
            </a>
            
            <a href="manage-users.php" class="action-card">
                <i class="fas fa-users-cog"></i>
                <h3>Manage Users</h3>
                <p>View and manage user accounts</p>
            </a>
            
            <a href="../index.php" class="action-card" style="border-color: var(--accent-gold);">
                <i class="fas fa-eye" style="background: var(--gradient-gold); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i>
                <h3>Switch to User View</h3>
                <p>Browse the site as a regular user</p>
            </a>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>