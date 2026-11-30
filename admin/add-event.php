<?php
require_once '../config/database.php';

if(!isLoggedIn() || !isAdmin()) {
    header("Location: ../pages/login.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

$success = '';
$errors = [];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $category = sanitize($_POST['category']);
    $venue = sanitize($_POST['venue']);
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    $date = $_POST['date'];
    $time = $_POST['time'];
    $price = floatval($_POST['price']);
    $total_tickets = intval($_POST['total_tickets']);
    $featured = isset($_POST['featured']) ? 1 : 0;
    
    // Validation
    if(empty($title)) $errors[] = "Title is required";
    if(empty($description)) $errors[] = "Description is required";
    if(empty($venue)) $errors[] = "Venue is required";
    if(empty($date) || empty($time)) $errors[] = "Date and time are required";
    if($price < 0) $errors[] = "Price must be valid";
    if($total_tickets <= 0) $errors[] = "Total tickets must be greater than 0";
    
    // Handle image upload
    $image_path = '';
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if(!in_array($ext, $allowed)) {
            $errors[] = "Only JPG, JPEG, PNG, GIF, and WEBP files are allowed";
        } else {
            $new_filename = 'event_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $upload_path = '../uploads/' . $new_filename;
            
            if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image_path = 'uploads/' . $new_filename;
            } else {
                $errors[] = "Failed to upload image";
            }
        }
    } else {
        $errors[] = "Event image is required";
    }
    
    if(empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO events 
            (title, description, category, image, venue, address, city, date, time, organizer_id, price, total_tickets, available_tickets, featured, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'upcoming')");
        
        if($stmt->execute([
            $title, $description, $category, $image_path, $venue, $address, $city, $date, $time, 
            $_SESSION['user_id'], $price, $total_tickets, $total_tickets, $featured
        ])) {
            $success = "Event created successfully!";
        } else {
            $errors[] = "Failed to create event";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Event - Eventra Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body {
            padding-top: 80px;
            background: var(--dark);
        }
        
        .admin-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px 100px;
        }
        
        .page-header {
            margin-bottom: 40px;
        }
        
        .page-header h1 {
            font-size: 42px;
            margin-bottom: 8px;
        }
        
        .page-header p {
            color: var(--gray);
            font-size: 16px;
        }
        
        .form-card {
            background: var(--dark-light);
            border-radius: 24px;
            padding: 40px;
            border: 1px solid rgba(193, 18, 31, 0.2);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--light);
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group label i {
            color: var(--accent-gold);
            margin-right: 8px;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 16px;
            background: rgba(10, 10, 10, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: var(--white);
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(193, 18, 31, 0.15);
            background: rgba(10, 10, 10, 0.8);
        }
        
        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }
        
        .image-upload-area {
            border: 2px dashed rgba(255, 255, 255, 0.2);
            border-radius: 16px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: rgba(10, 10, 10, 0.3);
        }
        
        .image-upload-area:hover {
            border-color: var(--primary);
            background: rgba(193, 18, 31, 0.1);
        }
        
        .image-upload-area i {
            font-size: 48px;
            color: var(--gray);
            margin-bottom: 16px;
        }
        
        .image-upload-area p {
            color: var(--gray);
            font-size: 14px;
        }
        
        .image-preview {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 16px;
            margin-top: 16px;
            display: none;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: var(--primary);
        }
        
        .checkbox-group label {
            margin-bottom: 0;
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
        
        .alert-danger {
            background: rgba(220, 38, 38, 0.1);
            border: 1px solid rgba(220, 38, 38, 0.3);
            color: #fca5a5;
        }
        
        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.3);
            color: #86efac;
        }
        
        .submit-btn {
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
        
        .submit-btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(193, 18, 31, 0.5);
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-card {
                padding: 24px;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="admin-container">
        <div class="page-header">
            <h1>Add New <span class="gradient-text">Event</span></h1>
            <p>Create and publish a new event</p>
        </div>

        <?php if(!empty($errors)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <div>
                <?php foreach($errors as $error): ?>
                <div><?php echo $error; ?></div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo $success; ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data" class="form-card">
            <div class="form-grid">
                <div class="form-group">
                    <label for="title"><i class="fas fa-heading"></i> Event Title</label>
                    <input type="text" id="title" name="title" class="form-control" 
                           placeholder="Enter event title" required>
                </div>
                
                <div class="form-group">
                    <label for="category"><i class="fas fa-tag"></i> Category</label>
                    <select id="category" name="category" class="form-control" required>
                        <option value="">Select Category</option>
                        <option value="Music">Music</option>
                        <option value="Sports">Sports</option>
                        <option value="Comedy">Comedy</option>
                        <option value="Workshop">Workshop</option>
                        <option value="Conference">Conference</option>
                        <option value="Arts">Arts</option>
                        <option value="Food & Drink">Food & Drink</option>
                        <option value="Festival">Festival</option>
                    </select>
                </div>
            </div>

            <div class="form-group full-width">
                <label for="description"><i class="fas fa-align-left"></i> Description</label>
                <textarea id="description" name="description" class="form-control" 
                          placeholder="Describe the event..." required></textarea>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="venue"><i class="fas fa-building"></i> Venue</label>
                    <input type="text" id="venue" name="venue" class="form-control" 
                           placeholder="Venue name" required>
                </div>
                
                <div class="form-group">
                    <label for="address"><i class="fas fa-map-marker-alt"></i> Address</label>
                    <input type="text" id="address" name="address" class="form-control" 
                           placeholder="Full address" required>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="city"><i class="fas fa-city"></i> City</label>
                    <select id="city" name="city" class="form-control" required>
                        <option value="">-- Select City --</option>
                        <option value="Kathmandu">Kathmandu</option>
                        <option value="Pokhara">Pokhara</option>
                        <option value="Lalitpur">Lalitpur</option>
                        <option value="Bhaktapur">Bhaktapur</option>
                        <option value="Chitwan">Chitwan</option>
                        <option value="Lumbini">Lumbini</option>
                        <option value="Biratnagar">Biratnagar</option>
                        <option value="Birgunj">Birgunj</option>
                        <option value="Dharan">Dharan</option>
                        <option value="Butwal">Butwal</option>
                        <option value="Hetauda">Hetauda</option>
                        <option value="Janakpur">Janakpur</option>
                        <option value="Nepalgunj">Nepalgunj</option>
                        <option value="Dhangadhi">Dhangadhi</option>
                        <option value="Ilam">Ilam</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="date"><i class="fas fa-calendar"></i> Date</label>
                    <input type="date" id="date" name="date" class="form-control" 
                           min="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="time"><i class="fas fa-clock"></i> Time</label>
                    <input type="time" id="time" name="time" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="price"><i class="fas fa-rupee-sign"></i> Price (Rs.)</label>
                    <input type="number" id="price" name="price" class="form-control" 
                           step="0.01" min="0" placeholder="0.00" required>
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="total_tickets"><i class="fas fa-tickets"></i> Total Tickets</label>
                    <input type="number" id="total_tickets" name="total_tickets" class="form-control" 
                           min="1" placeholder="100" required>
                </div>
                
                <div class="form-group">
                    <label>Featured Event</label>
                    <div class="checkbox-group">
                        <input type="checkbox" id="featured" name="featured" value="1">
                        <label for="featured">Mark as featured event (shows on homepage carousel)</label>
                    </div>
                </div>
            </div>

            <div class="form-group full-width">
                <label><i class="fas fa-image"></i> Event Image</label>
                <div class="image-upload-area" onclick="document.getElementById('image').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Click to upload event image</p>
                    <p style="font-size: 12px; margin-top: 8px;">JPG, PNG, GIF, or WEBP (Max 5MB)</p>
                </div>
                <input type="file" id="image" name="image" accept="image/*" 
                       style="display: none;" required onchange="previewImage(event)">
                <img id="imagePreview" class="image-preview" alt="Preview">
            </div>

            <button type="submit" class="submit-btn">
                <i class="fas fa-plus-circle"></i> Create Event
            </button>
        </form>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        function previewImage(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('imagePreview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        }
        
        // Set minimum date to today
        document.getElementById('date').min = new Date().toISOString().split('T')[0];
    </script>
</body>
</html>