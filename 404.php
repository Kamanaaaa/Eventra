<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found | Eventra</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <style>
        body {
            background: var(--dark);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            overflow: hidden;
        }
        
        .error-container {
            text-align: center;
            padding: 40px;
            position: relative;
            z-index: 2;
        }
        
        .error-code {
            font-size: clamp(100px, 20vw, 200px);
            font-weight: 900;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1;
            margin-bottom: 24px;
            animation: glitch 2s infinite;
        }
        
        @keyframes glitch {
            0%, 100% { transform: translate(0); }
            20% { transform: translate(-2px, 2px); }
            40% { transform: translate(-2px, -2px); }
            60% { transform: translate(2px, 2px); }
            80% { transform: translate(2px, -2px); }
        }
        
        .error-title {
            font-size: 42px;
            margin-bottom: 16px;
        }
        
        .error-message {
            font-size: 18px;
            color: var(--gray);
            margin-bottom: 40px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .error-actions {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .floating-icons {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 1;
        }
        
        .floating-icon {
            position: absolute;
            font-size: 40px;
            opacity: 0.1;
            animation: float 15s infinite;
        }
        
        @keyframes float {
            0%, 100% {
                transform: translateY(0) rotate(0deg);
            }
            50% {
                transform: translateY(-100vh) rotate(360deg);
            }
        }
        
        .floating-icon:nth-child(1) { left: 10%; animation-delay: 0s; }
        .floating-icon:nth-child(2) { left: 25%; animation-delay: 2s; }
        .floating-icon:nth-child(3) { left: 40%; animation-delay: 4s; }
        .floating-icon:nth-child(4) { left: 55%; animation-delay: 6s; }
        .floating-icon:nth-child(5) { left: 70%; animation-delay: 8s; }
        .floating-icon:nth-child(6) { left: 85%; animation-delay: 10s; }
    </style>
</head>
<body>
    <div class="floating-icons">
        <i class="fas fa-ticket-alt floating-icon"></i>
        <i class="fas fa-calendar floating-icon"></i>
        <i class="fas fa-music floating-icon"></i>
        <i class="fas fa-star floating-icon"></i>
        <i class="fas fa-heart floating-icon"></i>
        <i class="fas fa-map-marker-alt floating-icon"></i>
    </div>

    <div class="error-container">
        <div class="error-code">404</div>
        <h1 class="error-title">Oops! Page Not Found</h1>
        <p class="error-message">
            The page you're looking for seems to have wandered off to another event. 
            Let's get you back on track!
        </p>
        
        <div class="error-actions">
            <a href="index.php" class="btn btn-primary">
                <i class="fas fa-home"></i> Go Home
            </a>
            <a href="pages/events.php" class="btn btn-secondary">
                <i class="fas fa-search"></i> Browse Events
            </a>
        </div>
    </div>
</body>
</html>