<?php
require_once '../config/database.php';

if(!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if($booking_id <= 0) {
    header("Location: events.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

// Fetch booking with event and user details
$stmt = $conn->prepare("SELECT b.*, e.title, e.date, e.time, e.venue, e.city, e.category, e.image, e.organizer_id,
                        u.full_name, u.email, u.phone
                        FROM bookings b
                        JOIN events e ON b.event_id = e.id
                        JOIN users u ON b.user_id = u.id
                        WHERE b.id = ? AND b.user_id = ?");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$booking) {
    header("Location: dashboard.php");
    exit();
}

// Generate ticket code
$ticket_code = 'EVT-' . strtoupper(substr(md5($booking_id . $booking['transaction_id']), 0, 8));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed - Eventra</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body {
        padding-top: 80px;
        background: var(--dark);
    }
    
    .confirmation-page {
        padding: 60px 0 100px;
        min-height: 100vh;
    }
    
    .success-header {
        text-align: center;
        margin-bottom: 50px;
    }
    
    .success-icon {
        width: 100px;
        height: 100px;
        background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 24px;
        font-size: 48px;
        color: white;
        box-shadow: 0 10px 30px rgba(34, 197, 94, 0.4);
        animation: scaleIn 0.6s ease-out;
    }
    
    @keyframes scaleIn {
        from { transform: scale(0); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    
    .success-header h1 {
        font-size: 42px;
        margin-bottom: 12px;
        color: #22c55e;
    }
    
    .success-header p {
        font-size: 18px;
        color: var(--gray);
    }
    
    /* HORIZONTAL TICKET DESIGN */
    .ticket-container {
        max-width: 1100px;
        margin: 0 auto 40px;
        background: var(--dark-light);
        border-radius: 24px;
        overflow: hidden;
        border: 2px solid var(--primary);
        box-shadow: 0 20px 60px rgba(193, 18, 31, 0.4);
        position: relative;
    }
    
    /* Perforation Effect */
    .ticket-container::before {
        content: '';
        position: absolute;
        left: 350px;
        top: 0;
        bottom: 0;
        width: 2px;
        background-image: linear-gradient(to bottom, 
            var(--dark-light) 0%, 
            var(--dark-light) 50%, 
            transparent 50%, 
            transparent 100%);
        background-size: 2px 20px;
        z-index: 10;
    }
    
    .ticket-body {
        display: grid;
        grid-template-columns: 350px 1fr;
        min-height: 300px;
    }
    
    /* LEFT SIDE - Event Image & QR */
    .ticket-left {
        background: var(--gradient-primary);
        padding: 30px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
    }
    
    .ticket-left::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -20%;
        width: 200px;
        height: 200px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
    }
    
    .ticket-brand {
        position: relative;
        z-index: 2;
    }
    
    .ticket-brand h2 {
        color: white;
        font-size: 28px;
        margin-bottom: 4px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .ticket-brand p {
        color: rgba(255, 255, 255, 0.8);
        font-size: 14px;
    }
    
    .ticket-qr-section {
        text-align: center;
        position: relative;
        z-index: 2;
    }
    
    .qr-box {
        width: 150px;
        height: 150px;
        background: white;
        border-radius: 16px;
        margin: 0 auto 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }
    
    .qr-placeholder {
        font-size: 60px;
        color: var(--dark);
    }
    
    .ticket-code-display {
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
        border-radius: 12px;
        padding: 12px;
        margin-top: 12px;
    }
    
    .ticket-code-display label {
        display: block;
        color: rgba(255, 255, 255, 0.8);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 6px;
    }
    
    .ticket-code {
        font-size: 18px;
        font-weight: 900;
        color: white;
        letter-spacing: 3px;
        font-family: monospace;
    }
    
    /* RIGHT SIDE - Event Details */
    .ticket-right {
        padding: 40px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    
    .ticket-header {
        margin-bottom: 24px;
    }
    
    .ticket-category {
        display: inline-block;
        background: rgba(193, 18, 31, 0.2);
        color: var(--accent-gold);
        padding: 6px 16px;
        border-radius: 50px;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 12px;
    }
    
    .ticket-event-title {
        font-size: 32px;
        color: white;
        margin-bottom: 8px;
        line-height: 1.2;
    }
    
    .ticket-booking-id {
        color: var(--gray);
        font-size: 13px;
        font-family: monospace;
    }
    
    .ticket-details-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 24px;
    }
    
    .ticket-detail-item {
        background: rgba(10, 10, 10, 0.3);
        padding: 16px;
        border-radius: 12px;
        border: 1px solid rgba(255, 255, 255, 0.05);
    }
    
    .ticket-detail-item label {
        display: block;
        color: var(--gray);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 6px;
    }
    
    .ticket-detail-item span {
        display: block;
        color: white;
        font-size: 16px;
        font-weight: 600;
    }
    
    .ticket-detail-item i {
        color: var(--accent-gold);
        margin-right: 8px;
    }
    
    .ticket-price-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px;
        background: rgba(218, 165, 32, 0.1);
        border: 1px solid var(--accent-gold);
        border-radius: 12px;
        margin-bottom: 24px;
    }
    
    .ticket-price-row label {
        color: var(--gray);
        font-size: 14px;
    }
    
    .ticket-price-amount {
        font-size: 32px;
        font-weight: 900;
        background: var(--gradient-gold);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    
    .ticket-status-row {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
    
    .status-badge {
        padding: 12px;
        border-radius: 10px;
        text-align: center;
        font-size: 13px;
        font-weight: 600;
    }
    
    .status-paid {
        background: rgba(34, 197, 94, 0.1);
        color: #22c55e;
        border: 1px solid rgba(34, 197, 94, 0.3);
    }
    
    .status-transaction {
        background: rgba(218, 165, 32, 0.1);
        color: var(--accent-gold);
        border: 1px solid rgba(218, 165, 32, 0.3);
        font-family: monospace;
        font-size: 11px;
    }
    
    /* ACTION BUTTONS */
    .ticket-actions {
        display: flex;
        gap: 16px;
        justify-content: center;
        flex-wrap: wrap;
        margin-top: 30px;
    }
    
    .btn-action {
        padding: 16px 40px;
        border-radius: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        font-size: 15px;
        border: none;
    }
    
    .btn-download {
        background: var(--gradient-gold);
        color: var(--dark);
    }
    
    .btn-download:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(218, 165, 32, 0.5);
    }
    
    .btn-dashboard {
        background: var(--gradient-primary);
        color: white;
    }
    
    .btn-dashboard:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(193, 18, 31, 0.5);
    }
    
    .btn-home {
        background: transparent;
        border: 2px solid var(--gray);
        color: var(--gray);
    }
    
    .btn-home:hover {
        border-color: var(--primary);
        color: var(--primary);
    }
    
    .ticket-footer {
        text-align: center;
        padding: 20px;
        background: rgba(10, 10, 10, 0.5);
        color: var(--gray);
        font-size: 13px;
        border-top: 1px solid rgba(255, 255, 255, 0.05);
    }
    
    /* Tear Effect Circles */
    .tear-circle {
        position: absolute;
        width: 30px;
        height: 30px;
        background: var(--dark);
        border-radius: 50%;
        border: 2px solid var(--primary);
        z-index: 11;
    }
    
    .tear-top {
        top: -15px;
        left: 335px;
    }
    
    .tear-bottom {
        bottom: -15px;
        left: 335px;
    }
    
    /* Print Styles */
    @media print {
        body { 
            padding: 0; 
            background: white; 
        }
        .navbar, .footer, .ticket-actions, .success-header { 
            display: none !important; 
        }
        .ticket-container { 
            border: 2px solid #000; 
            box-shadow: none;
            page-break-inside: avoid;
        }
        .ticket-left { 
            background: #C1121F !important; 
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .ticket-detail-item { 
            background: #f5f5f5 !important; 
            border: 1px solid #ddd;
            -webkit-print-color-adjust: exact;
        }
    }
    
    /* Responsive */
    @media (max-width: 1024px) {
        .ticket-body {
            grid-template-columns: 300px 1fr;
        }
        
        .ticket-container::before {
            left: 300px;
        }
        
        .tear-top, .tear-bottom {
            left: 285px;
        }
        
        .ticket-details-grid {
            grid-template-columns: 1fr;
        }
    }
    
    @media (max-width: 768px) {
        .ticket-body {
            grid-template-columns: 1fr;
        }
        
        .ticket-container::before {
            display: none;
        }
        
        .tear-circle {
            display: none;
        }
        
        .ticket-left {
            padding: 24px;
            min-height: auto;
        }
        
        .ticket-right {
            padding: 24px;
        }
        
        .ticket-event-title {
            font-size: 24px;
        }
        
        .ticket-actions {
            flex-direction: column;
        }
        
        .btn-action {
            width: 100%;
            justify-content: center;
        }
    }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="confirmation-page">
        <div class="container">
            <div class="success-header">
                <div class="success-icon">
                    <i class="fas fa-check"></i>
                </div>
                <h1>Booking Confirmed!</h1>
                <p>Your payment was successful. Your tickets are ready.</p>
            </div>

            <div class="ticket-container" id="ticket">
    <!-- Tear Effect Circles -->
    <div class="tear-circle tear-top"></div>
    <div class="tear-circle tear-bottom"></div>
    
    <div class="ticket-body">
        <!-- LEFT SIDE: Branding & QR -->
        <div class="ticket-left">
            <div class="ticket-brand">
                <h2><i class="fas fa-calendar-star"></i> EVENTRA</h2>
                <p>Your Digital Event Ticket</p>
            </div>
            
            <div class="ticket-qr-section">
                <div class="qr-box">
                    <i class="fas fa-qrcode qr-placeholder"></i>
                </div>
                <div class="ticket-code-display">
                    <label>Ticket Code</label>
                    <div class="ticket-code"><?php echo $ticket_code; ?></div>
                </div>
            </div>
        </div>
        
        <!-- RIGHT SIDE: Event Details -->
        <div class="ticket-right">
            <div class="ticket-header">
                <span class="ticket-category">
                    <i class="fas fa-tag"></i> <?php echo htmlspecialchars($booking['category']); ?>
                </span>
                <h1 class="ticket-event-title"><?php echo htmlspecialchars($booking['title']); ?></h1>
                <p class="ticket-booking-id">
                    Booking ID: #<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?>
                </p>
            </div>
            
            <div class="ticket-details-grid">
                <div class="ticket-detail-item">
                    <label><i class="fas fa-calendar"></i> Date</label>
                    <span><?php echo date('l, F d, Y', strtotime($booking['date'])); ?></span>
                </div>
                
                <div class="ticket-detail-item">
                    <label><i class="fas fa-clock"></i> Time</label>
                    <span><?php echo date('h:i A', strtotime($booking['time'])); ?></span>
                </div>
                
                <div class="ticket-detail-item">
                    <label><i class="fas fa-map-marker-alt"></i> Venue</label>
                    <span><?php echo htmlspecialchars($booking['venue']); ?></span>
                </div>
                
                <div class="ticket-detail-item">
                    <label><i class="fas fa-city"></i> Location</label>
                    <span><?php echo htmlspecialchars($booking['city']); ?></span>
                </div>
                
                <div class="ticket-detail-item">
                    <label><i class="fas fa-user"></i> Name</label>
                    <span><?php echo htmlspecialchars($booking['full_name']); ?></span>
                </div>
                
                <div class="ticket-detail-item">
                    <label><i class="fas fa-ticket-alt"></i> Quantity</label>
                    <span><?php echo $booking['quantity']; ?> Ticket(s)</span>
                </div>
            </div>
            
            <div class="ticket-price-row">
                <label>Total Amount Paid</label>
                <div class="ticket-price-amount">Rs. <?php echo number_format($booking['total_amount'], 0); ?></div>
            </div>
            
            <div class="ticket-status-row">
                <div class="status-badge status-paid">
                    <i class="fas fa-check-circle"></i> Payment Confirmed
                </div>
                <div class="status-badge status-transaction">
                    <?php echo $booking['transaction_id']; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="ticket-footer">
        <i class="fas fa-info-circle"></i> Please present this ticket (digital or printed) at the venue entrance. Valid ID may be required for verification.
    </div>
</div>

<div class="ticket-actions">
    <button class="btn-action btn-download" onclick="window.print()">
        <i class="fas fa-download"></i> Download / Print Ticket
    </button>
    <a href="dashboard.php" class="btn-action btn-dashboard">
        <i class="fas fa-th-list"></i> My Dashboard
    </a>
    <a href="../index.php" class="btn-action btn-home">
        <i class="fas fa-home"></i> Back to Home
    </a>
</div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
</body>
</html>