<?php
require_once '../config/database.php';

// Check if user is logged in
if(!isLoggedIn()) {
    header("Location: login.php?redirect=checkout.php");
    exit();
}

// Get event and quantity from URL
$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
$quantity = isset($_GET['quantity']) ? (int)$_GET['quantity'] : 1;

if($event_id <= 0 || $quantity <= 0) {
    header("Location: events.php");
    exit();
}

$db = new Database();
$conn = $db->connect();

// Fetch event details
$stmt = $conn->prepare("SELECT e.*, u.full_name as organizer_name 
                        FROM events e 
                        LEFT JOIN users u ON e.organizer_id = u.id 
                        WHERE e.id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$event) {
    header("Location: events.php");
    exit();
}

// Check if enough tickets available
if($event['available_tickets'] < $quantity) {
    $_SESSION['error'] = "Not enough tickets available. Only {$event['available_tickets']} tickets left.";
    header("Location: event-detail.php?id=$event_id");
    exit();
}

// Calculate totals
$ticket_price = $event['price'];
$subtotal = $ticket_price * $quantity;
$service_fee = $subtotal * 0.10; // 10% service fee
$total = $subtotal + $service_fee;

// Get user details
$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->execute([$_SESSION['user_id']]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Handle form submission
$errors = [];
$success = false;

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate payment details
    $payment_method = sanitize($_POST['payment_method']);
    $allowed_methods = ['card', 'esewa', 'khalti', 'bank'];
    
    if(!in_array($payment_method, $allowed_methods)) {
        $errors[] = "Please select a valid payment method";
    }
    
    if($payment_method === 'card') {
        $cardholder_name = sanitize($_POST['cardholder_name'] ?? '');
        $card_number     = sanitize($_POST['card_number'] ?? '');
        $expiry_date     = sanitize($_POST['expiry_date'] ?? '');
        $cvv             = sanitize($_POST['cvv'] ?? '');
        if(empty($cardholder_name))                        $errors[] = "Cardholder name is required";
        if(empty($card_number) || strlen($card_number)<16) $errors[] = "Valid 16-digit card number is required";
        if(empty($expiry_date))                            $errors[] = "Expiry date is required";
        if(empty($cvv) || strlen($cvv)<3)                  $errors[] = "Valid CVV is required";
    } elseif($payment_method === 'esewa') {
        $esewa_id = sanitize($_POST['esewa_id'] ?? '');
        if(empty($esewa_id)) $errors[] = "eSewa ID (mobile number) is required";
        elseif(!preg_match('/^(97|98)\d{8}$/', $esewa_id)) $errors[] = "Enter a valid eSewa mobile number (e.g. 9812345678)";
    } elseif($payment_method === 'khalti') {
        $khalti_id = sanitize($_POST['khalti_id'] ?? '');
        if(empty($khalti_id)) $errors[] = "Khalti mobile number is required";
        elseif(!preg_match('/^(97|98)\d{8}$/', $khalti_id)) $errors[] = "Enter a valid Khalti mobile number (e.g. 9812345678)";
    } elseif($payment_method === 'bank') {
        $bank_name    = sanitize($_POST['bank_name'] ?? '');
        $account_name = sanitize($_POST['account_name'] ?? '');
        $voucher_no   = sanitize($_POST['voucher_no'] ?? '');
        if(empty($bank_name))    $errors[] = "Please select your bank";
        if(empty($account_name)) $errors[] = "Account holder name is required";
        if(empty($voucher_no))   $errors[] = "Voucher / reference number is required";
    }
    
    // If no errors, process payment
    if(empty($errors)) {
        // Start transaction
        $conn->beginTransaction();
        
        try {
            // Generate transaction ID
            $transaction_id = 'TXN' . time() . rand(1000, 9999);
            
            // Create booking
            $booking_stmt = $conn->prepare("INSERT INTO bookings 
                (user_id, event_id, quantity, total_amount, payment_status, payment_method, transaction_id) 
                VALUES (?, ?, ?, ?, 'completed', ?, ?)");
            
            $booking_stmt->execute([
                $_SESSION['user_id'],
                $event_id,
                $quantity,
                $total,
                $payment_method,
                $transaction_id
            ]);
            
            $booking_id = $conn->lastInsertId();

                // Update available tickets
                $update_stmt = $conn->prepare("UPDATE events 
                    SET available_tickets = available_tickets - ? 
                    WHERE id = ?");
                $update_stmt->execute([$quantity, $event_id]);

                // Commit transaction
                $conn->commit();

                // Send confirmation email
                require_once '../includes/email-helper.php';
                $ticket_code = 'EVT-' . strtoupper(substr(md5($booking_id . $transaction_id), 0, 8));
                sendBookingConfirmation(
                    $user['email'],
                    $user['full_name'],
                    $event['title'],
                    $booking_id,
                    $quantity,
                    $total,
                    $ticket_code
                );

                // Redirect to confirmation
                header("Location: booking-confirmation.php?booking_id=$booking_id");
                exit();
            
        } catch(Exception $e) {
            $conn->rollBack();
            $errors[] = "Payment failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Eventra</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body {
            padding-top: 80px;
            background: var(--dark);
        }
        
        .checkout-page {
            padding: 60px 0 100px;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .page-header h1 {
            font-size: 42px;
            margin-bottom: 12px;
        }
        
        .checkout-container {
            display: grid;
            grid-template-columns: 1fr 450px;
            gap: 40px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .checkout-main {
            background: var(--dark-light);
            border-radius: 20px;
            padding: 40px;
            border: 1px solid rgba(193, 18, 31, 0.2);
        }
        
        .section-title {
            font-size: 24px;
            margin-bottom: 24px;
            color: var(--accent-gold);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .form-section {
            margin-bottom: 32px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--gray);
            font-size: 14px;
            font-weight: 600;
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
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(193, 18, 31, 0.15);
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }
        
        .payment-method-btn {
            position: relative;
            cursor: pointer;
        }
        
        .payment-method-btn input[type="radio"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .payment-method-btn label {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 18px 10px;
            background: rgba(10, 10, 10, 0.3);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            gap: 10px;
        }
        
        .payment-method-btn label:hover {
            border-color: var(--primary);
            background: rgba(193, 18, 31, 0.08);
        }
        
        .payment-method-btn input[type="radio"]:checked + label {
            border-color: var(--accent-gold);
            background: rgba(218, 165, 32, 0.12);
            box-shadow: 0 0 0 3px rgba(218, 165, 32, 0.2);
        }
        
        .payment-method-btn label .pm-logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: 900;
        }
        
        .pm-esewa  { background: #5cb85c; color: white; }
        .pm-khalti { background: #5C2D8F; color: white; }
        .pm-bank   { background: #1a4fa0; color: white; }
        .pm-card   { background: linear-gradient(135deg, #C1121F, #8B0000); color: white; }
        
        .payment-method-btn label span {
            font-size: 13px;
            font-weight: 600;
            color: var(--light);
            text-align: center;
        }
        
        /* Payment detail panels */
        .payment-panel {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        .payment-panel.active { display: block; }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
        
        .esewa-notice, .khalti-notice, .bank-notice {
            padding: 16px 20px;
            border-radius: 14px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 14px;
            font-size: 14px;
            line-height: 1.6;
        }
        
        .esewa-notice  { background: rgba(92,184,92,0.1);  border: 1px solid rgba(92,184,92,0.3);  color: #a8e6a8; }
        .khalti-notice { background: rgba(92,45,143,0.15); border: 1px solid rgba(92,45,143,0.5);  color: #c9a8f0; }
        .bank-notice   { background: rgba(26,79,160,0.15); border: 1px solid rgba(26,79,160,0.5);  color: #a8c4f0; }
        
        .notice-icon { font-size: 22px; flex-shrink: 0; margin-top: 2px; }
        
        .card-icons {
            display: flex;
            gap: 8px;
            margin-bottom: 12px;
        }
        
        .card-icon {
            width: 40px;
            height: 28px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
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
        
        .order-summary {
            background: var(--dark-light);
            border-radius: 20px;
            padding: 32px;
            border: 2px solid var(--primary);
            position: sticky;
            top: 100px;
            align-self: start;
        }
        
        .summary-title {
            font-size: 24px;
            margin-bottom: 24px;
            color: var(--accent-gold);
        }
        
        .event-summary {
            background: rgba(10, 10, 10, 0.3);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 24px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .event-summary-image {
            width: 100%;
            height: 150px;
            border-radius: 12px;
            object-fit: cover;
            margin-bottom: 16px;
        }
        
        .event-summary h3 {
            font-size: 18px;
            margin-bottom: 12px;
        }
        
        .event-summary-meta {
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 14px;
            color: var(--gray);
        }
        
        .event-summary-meta i {
            color: var(--primary);
            width: 18px;
        }
        
        .price-breakdown {
            margin-bottom: 24px;
        }
        
        .price-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .price-row span:first-child {
            color: var(--gray);
        }
        
        .price-row span:last-child {
            color: var(--white);
            font-weight: 600;
        }
        
        .price-row.total {
            border-bottom: none;
            padding-top: 16px;
            font-size: 20px;
        }
        
        .price-row.total span:first-child {
            color: var(--accent-gold);
            font-weight: 700;
        }
        
        .price-row.total span:last-child {
            background: var(--gradient-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 28px;
        }
        
        .btn-complete-payment {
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
        
        .btn-complete-payment:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(193, 18, 31, 0.5);
        }
        
        .secure-badge {
            text-align: center;
            margin-top: 16px;
            font-size: 13px;
            color: var(--gray);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        
        .secure-badge i {
            color: #22c55e;
        }
        
        /* Phone prefix for eSewa / Khalti */
        .phone-prefix-wrap {
            display: flex;
            align-items: center;
            background: rgba(10, 10, 10, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        .phone-prefix-wrap:focus-within {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(193, 18, 31, 0.15);
        }
        .ph-pre {
            padding: 14px 12px;
            background: rgba(193, 18, 31, 0.15);
            color: var(--accent-gold);
            font-weight: 600;
            font-size: 13px;
            white-space: nowrap;
            border-right: 1px solid rgba(255,255,255,0.1);
            user-select: none;
        }
        .ph-inp {
            border: none !important;
            border-radius: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            flex: 1;
        }
        .ph-inp:focus { outline: none; box-shadow: none !important; border: none !important; }
        
        @media (max-width: 1024px) {
            .checkout-container {
                grid-template-columns: 1fr;
            }
            
            .order-summary {
                position: static;
                order: -1;
            }
        }
        
        @media (max-width: 768px) {
            .checkout-main {
                padding: 24px;
            }
            
            .order-summary {
                padding: 24px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .payment-methods {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="checkout-page">
        <div class="container">
            <div class="page-header">
                <h1>Complete Your <span class="gradient-text">Booking</span></h1>
                <p>Secure checkout - Your payment information is safe with us</p>
            </div>

            <div class="checkout-container">
                <!-- Main Form -->
                <div class="checkout-main">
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

                    <form method="POST" action="" id="checkoutForm">
                        <!-- Personal Information -->
                        <div class="form-section">
                            <h2 class="section-title">
                                <i class="fas fa-user"></i> Personal Information
                            </h2>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Full Name</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['full_name']); ?>" readonly>
                                </div>
                                
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="tel" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" readonly>
                            </div>
                        </div>

                        <!-- Payment Method -->
                        <div class="form-section">
                            <h2 class="section-title">
                                <i class="fas fa-wallet"></i> Payment Method
                            </h2>
                            
                            <div class="payment-methods">
                                <div class="payment-method-btn">
                                    <input type="radio" name="payment_method" id="esewa" value="esewa" checked>
                                    <label for="esewa">
                                        <div class="pm-logo pm-esewa">E</div>
                                        <span>eSewa</span>
                                    </label>
                                </div>
                                
                                <div class="payment-method-btn">
                                    <input type="radio" name="payment_method" id="khalti" value="khalti">
                                    <label for="khalti">
                                        <div class="pm-logo pm-khalti">K</div>
                                        <span>Khalti</span>
                                    </label>
                                </div>
                                
                                <div class="payment-method-btn">
                                    <input type="radio" name="payment_method" id="bank" value="bank">
                                    <label for="bank">
                                        <div class="pm-logo pm-bank"><i class="fas fa-university"></i></div>
                                        <span>Bank Transfer</span>
                                    </label>
                                </div>
                                
                                <div class="payment-method-btn">
                                    <input type="radio" name="payment_method" id="card" value="card">
                                    <label for="card">
                                        <div class="pm-logo pm-card"><i class="fas fa-credit-card"></i></div>
                                        <span>Credit Card</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- eSewa Panel -->
                        <div class="form-section payment-panel active" id="panel-esewa">
                            <h2 class="section-title"><i style="color:#5cb85c" class="fas fa-mobile-alt"></i> eSewa Details</h2>
                            <div class="esewa-notice">
                                <span class="notice-icon">📱</span>
                                <div>Enter your eSewa-registered mobile number. You will receive a payment prompt on your eSewa app to confirm the payment of <strong>Rs. <?php echo number_format($total, 0); ?></strong>.</div>
                            </div>
                            <div class="form-group">
                                <label>eSewa Mobile Number</label>
                                <div class="phone-prefix-wrap">
                                    <span class="ph-pre">🇳🇵 +977</span>
                                    <input type="text" name="esewa_id" class="form-control ph-inp"
                                           placeholder="98XXXXXXXX" maxlength="10"
                                           value="<?php echo htmlspecialchars($_POST['esewa_id'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Khalti Panel -->
                        <div class="form-section payment-panel" id="panel-khalti">
                            <h2 class="section-title"><i style="color:#9b59b6" class="fas fa-mobile-alt"></i> Khalti Details</h2>
                            <div class="khalti-notice">
                                <span class="notice-icon">💜</span>
                                <div>Enter your Khalti-registered mobile number. You will receive a payment request on Khalti for <strong>Rs. <?php echo number_format($total, 0); ?></strong>.</div>
                            </div>
                            <div class="form-group">
                                <label>Khalti Mobile Number</label>
                                <div class="phone-prefix-wrap">
                                    <span class="ph-pre">🇳🇵 +977</span>
                                    <input type="text" name="khalti_id" class="form-control ph-inp"
                                           placeholder="98XXXXXXXX" maxlength="10"
                                           value="<?php echo htmlspecialchars($_POST['khalti_id'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Bank Transfer Panel -->
                        <div class="form-section payment-panel" id="panel-bank">
                            <h2 class="section-title"><i style="color:#3498db" class="fas fa-university"></i> Bank Transfer Details</h2>
                            <div class="bank-notice">
                                <span class="notice-icon">🏦</span>
                                <div>Transfer <strong>Rs. <?php echo number_format($total, 0); ?></strong> to our account and enter your voucher/reference number below. Booking will be confirmed after verification.</div>
                            </div>
                            <div class="form-group">
                                <label>Select Your Bank</label>
                                <select name="bank_name" class="form-control">
                                    <option value="">-- Choose Bank --</option>
                                    <option value="nabil">Nabil Bank</option>
                                    <option value="nic_asia">NIC Asia Bank</option>
                                    <option value="global_ime">Global IME Bank</option>
                                    <option value="laxmi_sunrise">Laxmi Sunrise Bank</option>
                                    <option value="prabhu">Prabhu Bank</option>
                                    <option value="kumari">Kumari Bank</option>
                                    <option value="siddhartha">Siddhartha Bank</option>
                                    <option value="machhapuchchhre">Machhapuchchhre Bank</option>
                                    <option value="mega">Mega Bank</option>
                                    <option value="citizens">Citizens Bank</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Account Holder Name</label>
                                <input type="text" name="account_name" class="form-control"
                                       placeholder="Name as on bank account"
                                       value="<?php echo htmlspecialchars($_POST['account_name'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Voucher / Reference Number</label>
                                <input type="text" name="voucher_no" class="form-control"
                                       placeholder="Transaction / voucher number from your bank"
                                       value="<?php echo htmlspecialchars($_POST['voucher_no'] ?? ''); ?>">
                            </div>
                        </div>

                        <!-- Credit Card Panel -->
                        <div class="form-section payment-panel" id="panel-card">
                            <h2 class="section-title">
                                <i class="fas fa-lock"></i> Card Details
                            </h2>
                            <div class="card-icons">
                                <div class="card-icon"><i class="fab fa-cc-visa"></i></div>
                                <div class="card-icon"><i class="fab fa-cc-mastercard"></i></div>
                                <div class="card-icon"><i class="fab fa-cc-amex"></i></div>
                            </div>
                            <div class="form-group">
                                <label>Cardholder Name</label>
                                <input type="text" name="cardholder_name" class="form-control"
                                       placeholder="Name on card"
                                       value="<?php echo htmlspecialchars($_POST['cardholder_name'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Card Number</label>
                                <input type="text" name="card_number" class="form-control"
                                       placeholder="1234 5678 9012 3456" maxlength="19"
                                       value="<?php echo htmlspecialchars($_POST['card_number'] ?? ''); ?>">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Expiry Date</label>
                                    <input type="text" name="expiry_date" class="form-control"
                                           placeholder="MM/YY" maxlength="5"
                                           value="<?php echo htmlspecialchars($_POST['expiry_date'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>CVV</label>
                                    <input type="text" name="cvv" class="form-control"
                                           placeholder="123" maxlength="4"
                                           value="<?php echo htmlspecialchars($_POST['cvv'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn-complete-payment">
                            <i class="fas fa-lock"></i>
                            Complete Payment - Rs. <?php echo number_format($total, 0); ?>
                        </button>
                    </form>
                </div>

                <!-- Order Summary -->
                <div class="order-summary">
                    <h2 class="summary-title">Order Summary</h2>
                    
                    <div class="event-summary">
                        <img src="../<?php echo htmlspecialchars($event['image']); ?>" 
                             alt="<?php echo htmlspecialchars($event['title']); ?>" 
                             class="event-summary-image"
                             onerror="this.src='https://via.placeholder.com/400x200/1C1C1C/C1121F?text=Event'">
                        
                        <h3><?php echo htmlspecialchars($event['title']); ?></h3>
                        
                        <div class="event-summary-meta">
                            <div>
                                <i class="fas fa-calendar"></i>
                                <?php echo date('M d, Y', strtotime($event['date'])); ?>
                            </div>
                            <div>
                                <i class="fas fa-clock"></i>
                                <?php echo date('h:i A', strtotime($event['time'])); ?>
                            </div>
                            <div>
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars($event['venue']); ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="price-breakdown">
                        <div class="price-row">
                            <span>Ticket Price × <?php echo $quantity; ?></span>
                            <span>Rs. <?php echo number_format($subtotal, 0); ?></span>
                        </div>
                        <div class="price-row">
                            <span>Service Fee (10%)</span>
                            <span>Rs. <?php echo number_format($service_fee, 0); ?></span>
                        </div>
                        <div class="price-row total">
                            <span>Total Amount</span>
                            <span>Rs. <?php echo number_format($total, 0); ?></span>
                        </div>
                    </div>
                    
                    <div class="secure-badge">
                        <i class="fas fa-shield-alt"></i>
                        Secured by 256-bit SSL encryption
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        // Show correct panel when payment method changes
        const methods = ['esewa', 'khalti', 'bank', 'card'];
        
        function showPanel(method) {
            methods.forEach(m => {
                const panel = document.getElementById('panel-' + m);
                if(panel) panel.classList.toggle('active', m === method);
            });
        }
        
        methods.forEach(m => {
            const radio = document.getElementById(m);
            if(radio) radio.addEventListener('change', () => showPanel(m));
        });
        
        // Init on page load
        const checkedMethod = document.querySelector('input[name="payment_method"]:checked');
        if(checkedMethod) showPanel(checkedMethod.value);
        
        // Phone-only inputs (eSewa / Khalti)
        document.querySelectorAll('.ph-inp').forEach(inp => {
            inp.addEventListener('input', function() {
                this.value = this.value.replace(/\D/g, '').slice(0, 10);
            });
        });
        
        // Card number formatting (groups of 4)
        const cardInput = document.querySelector('input[name="card_number"]');
        if(cardInput) {
            cardInput.addEventListener('input', function(e) {
                let v = e.target.value.replace(/\D/g, '').slice(0, 16);
                e.target.value = v.match(/.{1,4}/g)?.join(' ') || v;
            });
        }
        
        // Expiry date formatting
        const expiryInput = document.querySelector('input[name="expiry_date"]');
        if(expiryInput) {
            expiryInput.addEventListener('input', function(e) {
                let v = e.target.value.replace(/\D/g, '');
                if(v.length >= 2) v = v.substring(0, 2) + '/' + v.substring(2, 4);
                e.target.value = v;
            });
        }
        
        // CVV numbers only
        const cvvInput = document.querySelector('input[name="cvv"]');
        if(cvvInput) {
            cvvInput.addEventListener('input', function(e) {
                e.target.value = e.target.value.replace(/\D/g, '');
            });
        }
        
        // Form validation on submit
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            const method = document.querySelector('input[name="payment_method"]:checked')?.value;
            
            if(method === 'card') {
                const cardNumber = (document.querySelector('input[name="card_number"]')?.value || '').replace(/\s/g,'');
                const cvv = document.querySelector('input[name="cvv"]')?.value || '';
                if(cardNumber.length < 16) { e.preventDefault(); alert('Please enter a valid 16-digit card number'); return false; }
                if(cvv.length < 3)         { e.preventDefault(); alert('Please enter a valid CVV'); return false; }
            } else if(method === 'esewa') {
                const id = document.querySelector('input[name="esewa_id"]')?.value || '';
                if(!/^(97|98)\d{8}$/.test(id)) { e.preventDefault(); alert('Please enter a valid eSewa mobile number (e.g. 9812345678)'); return false; }
            } else if(method === 'khalti') {
                const id = document.querySelector('input[name="khalti_id"]')?.value || '';
                if(!/^(97|98)\d{8}$/.test(id)) { e.preventDefault(); alert('Please enter a valid Khalti mobile number (e.g. 9812345678)'); return false; }
            } else if(method === 'bank') {
                const bank    = document.querySelector('select[name="bank_name"]')?.value || '';
                const acct    = document.querySelector('input[name="account_name"]')?.value || '';
                const voucher = document.querySelector('input[name="voucher_no"]')?.value || '';
                if(!bank)    { e.preventDefault(); alert('Please select your bank'); return false; }
                if(!acct)    { e.preventDefault(); alert('Please enter the account holder name'); return false; }
                if(!voucher) { e.preventDefault(); alert('Please enter your voucher/reference number'); return false; }
            }
        });
    </script>
</body>
</html>