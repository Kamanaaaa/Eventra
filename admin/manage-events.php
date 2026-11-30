<?php
require_once '../config/database.php';

if(!isLoggedIn() || !isAdmin()) {
    header("Location: ../pages/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

// Handle delete
if(isset($_GET['delete'])) {
    $event_id = (int)$_GET['delete'];
    
    // Check if event has bookings
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings WHERE event_id = ?");
    $check_stmt->execute([$event_id]);
    $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if($result['count'] > 0) {
        $_SESSION['error'] = "Cannot delete event with existing bookings!";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM events WHERE id = ?");
        if($delete_stmt->execute([$event_id])) {
            $_SESSION['success'] = "Event deleted successfully!";
        }
    }
    header("Location: manage-events.php");
    exit();
}

// Fetch all events
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';

$query = "SELECT e.*, u.full_name as organizer_name,
          (SELECT COUNT(*) FROM bookings WHERE event_id = e.id) as booking_count
          FROM events e 
          LEFT JOIN users u ON e.organizer_id = u.id WHERE 1=1";

$params = [];

if(!empty($search)) {
    $query .= " AND (e.title LIKE ? OR e.city LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if(!empty($status_filter)) {
    $query .= " AND e.status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY e.date DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - Eventra Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body {
            padding-top: 80px;
            background: var(--dark);
            -webkit-font-smoothing: antialiased;
            transform: translateZ(0);
        }
        
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px 100px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .page-header h1 {
            font-size: 42px;
        }
        
        .btn-add-event {
            padding: 14px 32px;
            background: var(--gradient-primary);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
        }
        
        .btn-add-event:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(193, 18, 31, 0.5);
        }
        
        .filters-bar {
            background: var(--dark-light);
            padding: 24px;
            border-radius: 20px;
            margin-bottom: 32px;
            border: 1px solid rgba(193, 18, 31, 0.2);
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }
        
        .filter-input {
            flex: 1;
            min-width: 250px;
            padding: 12px 16px;
            background: rgba(10, 10, 10, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: white;
            font-size: 15px;
        }
        
        .filter-input:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .filter-select {
            padding: 12px 16px;
            background: rgba(10, 10, 10, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: white;
            font-size: 15px;
            cursor: pointer;
        }
        
        .btn-filter {
            padding: 12px 24px;
            background: var(--gradient-primary);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }
        
        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.3);
            color: #86efac;
        }
        
        .alert-danger {
            background: rgba(220, 38, 38, 0.1);
            border: 1px solid rgba(220, 38, 38, 0.3);
            color: #fca5a5;
        }
        
        .events-table {
            background: var(--dark-light);
            border-radius: 20px;
            overflow: visible;
            border: 1px solid rgba(255, 255, 255, 0.05);
            will-change: auto;
        }
        
        .table-container {
            overflow-x: auto;
            border-radius: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 20px;
            overflow: hidden;
        }
        
        thead {
            background: rgba(193, 18, 31, 0.1);
        }
        
        th {
            text-align: left;
            padding: 16px 20px;
            color: var(--accent-gold);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 700;
        }
        
        td {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            color: var(--light);
        }
        
        tr:hover {
            background: rgba(193, 18, 31, 0.05);
        }
        
        .event-title-cell {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        .event-thumbnail {
            width: 80px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
        }
        
        .event-info h4 {
            font-size: 16px;
            margin-bottom: 4px;
            color: white;
        }
        
        .event-info p {
            font-size: 13px;
            color: var(--gray);
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-upcoming {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
            border: 1px solid rgba(34, 197, 94, 0.3);
        }
        
        .status-completed {
            background: rgba(100, 116, 139, 0.1);
            color: #94a3b8;
            border: 1px solid rgba(100, 116, 139, 0.3);
        }
        
        .status-cancelled {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .featured-badge {
            background: var(--gradient-gold);
            color: var(--dark);
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
            margin-left: 8px;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn-action {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        
        .btn-edit {
            background: rgba(59, 130, 246, 0.1);
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
        
        .btn-edit:hover {
            background: rgba(59, 130, 246, 0.2);
        }
        
        .btn-delete {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .btn-delete:hover {
            background: rgba(239, 68, 68, 0.2);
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
        
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .filters-bar {
                flex-direction: column;
            }
            
            .table-container {
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="admin-container">
        <div class="page-header">
            <div>
                <h1>Manage <span class="gradient-text">Events</span></h1>
                <p style="color: var(--gray); margin-top: 8px;">Edit, delete, or update events</p>
            </div>
            <a href="add-event.php" class="btn-add-event">
                <i class="fas fa-plus-circle"></i> Add New Event
            </a>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
        </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
        </div>
        <?php endif; ?>

        <!-- Filters -->
        <form method="GET" action="" class="filters-bar">
            <input type="text" 
                   name="search" 
                   class="filter-input" 
                   placeholder="Search by title or city..."
                   value="<?php echo htmlspecialchars($search); ?>">
            
            <select name="status" class="filter-select">
                <option value="">All Status</option>
                <option value="upcoming" <?php echo $status_filter === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
            
            <button type="submit" class="btn-filter">
                <i class="fas fa-filter"></i> Filter
            </button>
        </form>

        <!-- Events Table -->
        <?php if(count($events) > 0): ?>
        <div class="events-table">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Date</th>
                            <th>Location</th>
                            <th>Price</th>
                            <th>Tickets</th>
                            <th>Bookings</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($events as $event): ?>
                        <tr>
                            <td>
                                <div class="event-title-cell">
                                    <img src="../<?php echo htmlspecialchars($event['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($event['title']); ?>" 
                                         class="event-thumbnail"
                                         onerror="this.src='https://via.placeholder.com/80x60/1C1C1C/C1121F?text=Event'">
                                    <div class="event-info">
                                        <h4>
                                            <?php echo htmlspecialchars($event['title']); ?>
                                            <?php if($event['featured']): ?>
                                            <span class="featured-badge">FEATURED</span>
                                            <?php endif; ?>
                                        </h4>
                                        <p><?php echo htmlspecialchars($event['category']); ?></p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php echo date('M d, Y', strtotime($event['date'])); ?>
                                <br>
                                <span style="font-size: 12px; color: var(--gray);">
                                    <?php echo date('h:i A', strtotime($event['time'])); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($event['city']); ?></td>
                            <td style="font-weight: 700; color: var(--accent-gold);">
                                Rs. <?php echo number_format($event['price'], 0); ?>
                            </td>
                            <td>
                                <?php echo $event['available_tickets']; ?> / <?php echo $event['total_tickets']; ?>
                                <?php if($event['available_tickets'] < 50): ?>
                                <br><span style="color: #ef4444; font-size: 11px;">LOW</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight: 700;">
                                <?php echo $event['booking_count']; ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $event['status']; ?>">
                                    <?php echo ucfirst($event['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit-evnt.php?id=<?php echo $event['id']; ?>" class="btn-action btn-edit">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <button onclick="deleteEvent(<?php echo $event['id']; ?>, '<?php echo htmlspecialchars($event['title']); ?>')" 
                                            class="btn-action btn-delete">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-calendar-times"></i>
            <h3 style="color: var(--light); margin-bottom: 12px;">No Events Found</h3>
            <p style="color: var(--gray); margin-bottom: 24px;">Create your first event to get started</p>
            <a href="add-event.php" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Add New Event
            </a>
        </div>
        <?php endif; ?>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        function deleteEvent(id, title) {
            if(confirm(`Are you sure you want to delete "${title}"?\n\nThis action cannot be undone!`)) {
                window.location.href = `manage-events.php?delete=${id}`;
            }
        }
    </script>
</body>
</html>