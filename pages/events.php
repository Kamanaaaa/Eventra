<?php
require_once '../config/database.php';
$db = new Database();
$conn = $db->connect();

// Get filter parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$location = isset($_GET['location']) ? sanitize($_GET['location']) : '';
$date = isset($_GET['date']) ? sanitize($_GET['date']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'date_asc';

// Build query
$query = "SELECT e.*, u.full_name as organizer_name, 
          (SELECT COUNT(*) FROM bookings WHERE event_id = e.id AND payment_status = 'completed') as bookings_count
          FROM events e 
          LEFT JOIN users u ON e.organizer_id = u.id 
          WHERE e.status = 'upcoming'";

$params = [];

// Apply filters
if(!empty($search)) {
    $query .= " AND (e.title LIKE ? OR e.description LIKE ? OR e.venue LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if(!empty($category)) {
    $query .= " AND e.category = ?";
    $params[] = $category;
}

if(!empty($location)) {
    $query .= " AND (e.city LIKE ? OR e.address LIKE ?)";
    $locationTerm = "%$location%";
    $params[] = $locationTerm;
    $params[] = $locationTerm;
}

if(!empty($date)) {
    $query .= " AND DATE(e.date) = ?";
    $params[] = $date;
}

// Apply sorting
switch($sort) {
    case 'date_asc':
        $query .= " ORDER BY e.date ASC, e.time ASC";
        break;
    case 'date_desc':
        $query .= " ORDER BY e.date DESC, e.time DESC";
        break;
    case 'price_asc':
        $query .= " ORDER BY e.price ASC";
        break;
    case 'price_desc':
        $query .= " ORDER BY e.price DESC";
        break;
    case 'popular':
        $query .= " ORDER BY bookings_count DESC, e.date ASC";
        break;
    default:
        $query .= " ORDER BY e.date ASC";
}

$stmt = $conn->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all categories for filter
$categories_stmt = $conn->prepare("SELECT DISTINCT category FROM events WHERE category IS NOT NULL ORDER BY category");
$categories_stmt->execute();
$all_categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

// Nepali cities for location filter
$all_cities = [
    ['city' => 'Kathmandu'],
    ['city' => 'Pokhara'],
    ['city' => 'Lalitpur'],
    ['city' => 'Bhaktapur'],
    ['city' => 'Chitwan'],
    ['city' => 'Lumbini'],
    ['city' => 'Biratnagar'],
    ['city' => 'Birgunj'],
    ['city' => 'Dharan'],
    ['city' => 'Butwal'],
    ['city' => 'Hetauda'],
    ['city' => 'Janakpur'],
    ['city' => 'Nepalgunj'],
    ['city' => 'Dhangadhi'],
    ['city' => 'Ilam'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Events - Eventra</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body {
            padding-top: 80px;
        }
        
        .events-page {
            min-height: 100vh;
            background: var(--dark);
            padding: 60px 0;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .page-header h1 {
            font-size: clamp(36px, 5vw, 56px);
            margin-bottom: 16px;
        }
        
        .page-header p {
            font-size: 18px;
            color: var(--gray);
        }
        
        .filters-bar {
            background: var(--dark-light);
            padding: 24px;
            border-radius: 20px;
            margin-bottom: 40px;
            border: 1px solid rgba(193, 18, 31, 0.2);
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
            gap: 16px;
            align-items: end;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .filter-group label {
            color: var(--gray);
            font-size: 14px;
            font-weight: 500;
        }
        
        .filter-group label i {
            color: var(--accent-gold);
            margin-right: 6px;
        }
        
        .filter-input,
        .filter-select {
            padding: 12px 16px;
            background: rgba(10, 10, 10, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: var(--white);
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        .filter-input:focus,
        .filter-select:focus {
            outline: none;
            border-color: var(--primary);
            background: rgba(10, 10, 10, 0.8);
        }
        
        .filter-select option {
            background: var(--dark-light);
            color: var(--white);
        }
        
        .filter-btn {
            padding: 12px 32px;
            background: var(--gradient-primary);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }
        
        .filter-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(193, 18, 31, 0.4);
        }
        
        .clear-filters {
            background: transparent;
            border: 2px solid var(--gray);
            color: var(--gray);
        }
        
        .clear-filters:hover {
            border-color: var(--primary);
            color: var(--primary);
        }
        
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 16px;
        }
        
        .results-count {
            font-size: 18px;
            color: var(--gray);
        }
        
        .results-count strong {
            color: var(--accent-gold);
            font-size: 24px;
        }
        
        .sort-dropdown {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .sort-dropdown label {
            color: var(--gray);
            font-size: 14px;
        }
        
        .sort-dropdown select {
            padding: 10px 16px;
            background: var(--dark-light);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            color: white;
            cursor: pointer;
        }
        
        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 30px;
            margin-bottom: 60px;
        }
        
        .event-card {
            background: var(--dark-light);
            border-radius: 20px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.4s ease;
            border: 1px solid rgba(255, 255, 255, 0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .event-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(193, 18, 31, 0.3);
            border-color: var(--primary);
        }
        
        .event-image-container {
            position: relative;
            height: 220px;
            overflow: hidden;
        }
        
        .event-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }
        
        .event-card:hover .event-image {
            transform: scale(1.1);
        }
        
        .event-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            background: var(--gradient-primary);
            color: white;
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .event-content {
            padding: 24px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .event-category {
            color: var(--accent-gold);
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .event-title {
            font-size: 20px;
            margin-bottom: 12px;
            color: white;
            font-weight: 700;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .event-meta {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 16px;
        }
        
        .event-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--gray);
            font-size: 14px;
        }
        
        .event-meta-item i {
            color: var(--primary);
            width: 16px;
        }
        
        .event-footer {
            margin-top: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .event-price {
            font-size: 26px;
            font-weight: 800;
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .btn-view {
            padding: 10px 20px;
            background: var(--gradient-primary);
            border: none;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }
        
        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(193, 18, 31, 0.4);
        }
        
        .no-results {
            text-align: center;
            padding: 80px 20px;
        }
        
        .no-results i {
            font-size: 80px;
            color: var(--gray);
            margin-bottom: 24px;
            opacity: 0.5;
        }
        
        .no-results h3 {
            font-size: 28px;
            margin-bottom: 12px;
            color: var(--light);
        }
        
        .no-results p {
            color: var(--gray);
            font-size: 16px;
            margin-bottom: 24px;
        }
        
        .active-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 24px;
        }
        
        .filter-tag {
            background: rgba(193, 18, 31, 0.2);
            border: 1px solid var(--primary);
            color: var(--accent-gold);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .filter-tag i {
            cursor: pointer;
            transition: color 0.3s ease;
        }
        
        .filter-tag i:hover {
            color: var(--primary);
        }
        
        @media (max-width: 1024px) {
            .filters-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .filter-btn {
                grid-column: 1 / -1;
            }
        }
        
        @media (max-width: 768px) {
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .events-grid {
                grid-template-columns: 1fr;
            }
            
            .results-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <!-- Include Navbar -->
    <?php include '../includes/navbar.php'; ?>

    <div class="events-page">
        <div class="container">
            <!-- Page Header -->
            <div class="page-header animate-fade-in-up">
                <h1>Discover <span class="gradient-text">Events</span></h1>
                <p>Find the perfect event for you</p>
            </div>

            <!-- Filters Bar -->
            <div class="filters-bar animate-scale-in">
                <form method="GET" action="">
                    <div class="filters-grid">
                        <div class="filter-group">
                            <label for="search">
                                <i class="fas fa-search"></i> Search Events
                            </label>
                            <input type="text" 
                                   id="search" 
                                   name="search" 
                                   class="filter-input" 
                                   placeholder="Event name, venue, keyword..."
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label for="category">
                                <i class="fas fa-tag"></i> Category
                            </label>
                            <select id="category" name="category" class="filter-select">
                                <option value="">All Categories</option>
                                <?php foreach($all_categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat['category']); ?>"
                                            <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['category']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="location">
                                <i class="fas fa-map-marker-alt"></i> Location
                            </label>
                            <select id="location" name="location" class="filter-select">
                                <option value="">All Locations</option>
                                <?php foreach($all_cities as $city): ?>
                                    <option value="<?php echo htmlspecialchars($city['city']); ?>"
                                            <?php echo $location === $city['city'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($city['city']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="date">
                                <i class="fas fa-calendar"></i> Date
                            </label>
                            <input type="date" 
                                   id="date" 
                                   name="date" 
                                   class="filter-input"
                                   value="<?php echo htmlspecialchars($date); ?>"
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <button type="submit" class="filter-btn">
                            <i class="fas fa-filter"></i> Apply
                        </button>
                    </div>
                </form>
                
                <?php if($search || $category || $location || $date): ?>
                <div style="margin-top: 16px; text-align: right;">
                    <a href="events.php" class="filter-btn clear-filters">
                        <i class="fas fa-times"></i> Clear Filters
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Active Filters Tags -->
            <?php if($search || $category || $location || $date): ?>
            <div class="active-filters">
                <?php if($search): ?>
                <div class="filter-tag">
                    <span>Search: "<?php echo htmlspecialchars($search); ?>"</span>
                    <i class="fas fa-times" onclick="removeFilter('search')"></i>
                </div>
                <?php endif; ?>
                
                <?php if($category): ?>
                <div class="filter-tag">
                    <span>Category: <?php echo htmlspecialchars($category); ?></span>
                    <i class="fas fa-times" onclick="removeFilter('category')"></i>
                </div>
                <?php endif; ?>
                
                <?php if($location): ?>
                <div class="filter-tag">
                    <span>Location: <?php echo htmlspecialchars($location); ?></span>
                    <i class="fas fa-times" onclick="removeFilter('location')"></i>
                </div>
                <?php endif; ?>
                
                <?php if($date): ?>
                <div class="filter-tag">
                    <span>Date: <?php echo date('M d, Y', strtotime($date)); ?></span>
                    <i class="fas fa-times" onclick="removeFilter('date')"></i>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Results Header -->
            <div class="results-header">
                <div class="results-count">
                    <strong><?php echo count($events); ?></strong> 
                    <?php echo count($events) === 1 ? 'event' : 'events'; ?> found
                </div>
                
                <div class="sort-dropdown">
                    <label>Sort by:</label>
                    <select id="sortSelect" onchange="sortEvents(this.value)">
                        <option value="date_asc" <?php echo $sort === 'date_asc' ? 'selected' : ''; ?>>Date (Soonest)</option>
                        <option value="date_desc" <?php echo $sort === 'date_desc' ? 'selected' : ''; ?>>Date (Latest)</option>
                        <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price (Low to High)</option>
                        <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price (High to Low)</option>
                        <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                    </select>
                </div>
            </div>

            <!-- Events Grid -->
            <?php if(count($events) > 0): ?>
            <div class="events-grid">
                <?php foreach($events as $event): ?>
                <div class="event-card" onclick="window.location.href='event-detail.php?id=<?php echo $event['id']; ?>'">
                    <div class="event-image-container">
                        <img src="../<?php echo htmlspecialchars($event['image']); ?>" 
                             alt="<?php echo htmlspecialchars($event['title']); ?>" 
                             class="event-image"
                             onerror="this.src='https://via.placeholder.com/400x300/1C1C1C/C1121F?text=Event+Image'">
                        <?php if($event['available_tickets'] < 50): ?>
                        <span class="event-badge">Few Tickets Left!</span>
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
                                <span><?php echo $event['available_tickets']; ?> tickets available</span>
                            </div>
                        </div>
                        
                        <div class="event-footer">
                            <div class="event-price">
                                Rs. <?php echo number_format($event['price'], 0); ?>
                            </div>
                            <button class="btn-view" onclick="event.stopPropagation(); window.location.href='event-detail.php?id=<?php echo $event['id']; ?>'">
                                View Details
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h3>No Events Found</h3>
                <p>We couldn't find any events matching your criteria. Try adjusting your filters.</p>
                <a href="events.php" class="btn btn-primary">
                    <i class="fas fa-redo"></i> Clear All Filters
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <script>
        function sortEvents(sortValue) {
            const url = new URL(window.location.href);
            url.searchParams.set('sort', sortValue);
            window.location.href = url.toString();
        }
        
        function removeFilter(filterName) {
            const url = new URL(window.location.href);
            url.searchParams.delete(filterName);
            window.location.href = url.toString();
        }
        
        // Set minimum date to today
        document.getElementById('date').setAttribute('min', new Date().toISOString().split('T')[0]);
    </script>
</body>
</html>