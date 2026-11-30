<?php
// Session and helper functions are already loaded from database.php
// Detect if we're in /pages/ or in the root
$in_pages = strpos($_SERVER['PHP_SELF'], '/pages/') !== false || 
            strpos($_SERVER['PHP_SELF'], '/admin/')  !== false;
$root  = $in_pages ? '../' : '';
$pages = $in_pages ? ''    : 'pages/';
?>

<style>
.btn-admin-nav {
    padding: 8px 18px;
    background: linear-gradient(135deg, #DAA520, #B8860B);
    color: #0A0A0A !important;
    border-radius: 10px;
    font-weight: 700;
    font-size: 14px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: all 0.3s ease;
}
.btn-admin-nav:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(218,165,32,0.45);
}
</style>

<nav class="navbar" id="navbar">
    <div class="nav-wrapper">
        <a href="<?php echo $root; ?>index.php" class="logo">
            <i class="fas fa-calendar-star"></i> Eventra
        </a>
        
        <ul class="nav-menu" id="navMenu">
            <li><a href="<?php echo $root; ?>index.php#home" class="nav-link" data-section="home">Home</a></li>
            <li><a href="<?php echo $pages; ?>events.php" class="nav-link">Browse Events</a></li>
            <li><a href="<?php echo $root; ?>index.php#categories" class="nav-link" data-section="categories">Categories</a></li>
            <li><a href="<?php echo $pages; ?>about.php" class="nav-link">About</a></li>
            
            <li class="nav-search-wrapper">
                <form action="<?php echo $pages; ?>events.php" method="GET" style="margin: 0;">
                    <input type="text" 
                           name="search" 
                           class="nav-search-input" 
                           placeholder="Quick search...">
                    <button type="submit" class="nav-search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </li>
            
            <li class="mobile-only-auth">
                <div class="mobile-auth-divider"></div>
                <?php if(isLoggedIn()): ?>
                    <?php if(isAdmin()): ?>
                        <a href="<?php echo $root; ?>admin/index.php" class="nav-link mobile-auth-link" style="color: var(--accent-gold);">
                            <i class="fas fa-shield-alt"></i> Admin Panel
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo $pages; ?>dashboard.php" class="nav-link mobile-auth-link">
                        <i class="fas fa-user-circle"></i> Dashboard
                    </a>
                    <a href="<?php echo $pages; ?>logout.php" class="btn btn-primary mobile-auth-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="<?php echo $pages; ?>login.php" class="nav-link mobile-auth-link">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                    <a href="<?php echo $pages; ?>register.php" class="btn btn-primary mobile-auth-btn">
                        <i class="fas fa-user-plus"></i> Sign Up
                    </a>
                <?php endif; ?>
            </li>
        </ul>
        
        <div class="nav-auth desktop-only">
            <?php if(isLoggedIn()): ?>
                <?php if(isAdmin()): ?>
                    <a href="<?php echo $root; ?>admin/index.php" class="btn btn-admin-nav">
                        <i class="fas fa-shield-alt"></i> Admin Panel
                    </a>
                <?php endif; ?>
                <a href="<?php echo $pages; ?>dashboard.php" class="nav-link">Dashboard</a>
                <a href="<?php echo $pages; ?>logout.php" class="btn btn-primary">Logout</a>
            <?php else: ?>
                <a href="<?php echo $pages; ?>login.php" class="nav-link">Login</a>
                <a href="<?php echo $pages; ?>register.php" class="btn btn-primary">Sign Up</a>
            <?php endif; ?>
        </div>
        
        <button class="mobile-menu-toggle" id="mobileToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</nav>

<script src="<?php echo $root; ?>assets/js/main.js"></script>