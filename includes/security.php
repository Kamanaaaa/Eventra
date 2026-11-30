<?php
// CSRF Protection
function generateCSRFToken() {
    if(!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Rate Limiting (Simple)
function checkRateLimit($action, $max_attempts = 5, $time_window = 300) {
    $key = $action . '_' . $_SERVER['REMOTE_ADDR'];
    
    if(!isset($_SESSION['rate_limit'][$key])) {
        $_SESSION['rate_limit'][$key] = [
            'attempts' => 0,
            'first_attempt' => time()
        ];
    }
    
    $data = &$_SESSION['rate_limit'][$key];
    
    // Reset if time window passed
    if(time() - $data['first_attempt'] > $time_window) {
        $data['attempts'] = 0;
        $data['first_attempt'] = time();
    }
    
    $data['attempts']++;
    
    return $data['attempts'] <= $max_attempts;
}

// Input Validation
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    return preg_match('/^[0-9+\-\s()]{10,20}$/', $phone);
}

function validateDate($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

// SQL Injection Prevention (Always use prepared statements!)
// XSS Prevention (Always use htmlspecialchars!)
?>