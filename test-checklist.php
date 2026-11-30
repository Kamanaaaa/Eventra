<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testing Checklist - Eventra</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #0f172a; color: #e5e7eb; padding: 40px; }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { font-size: 42px; margin-bottom: 32px; background: linear-gradient(135deg, #C1121F, #DAA520); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .section { background: #1e293b; padding: 30px; margin-bottom: 24px; border-radius: 16px; border-left: 4px solid #C1121F; }
        .section h2 { font-size: 24px; margin-bottom: 20px; color: #DAA520; }
        .checklist { list-style: none; }
        .checklist li { padding: 12px 0; border-bottom: 1px solid #334155; display: flex; align-items: center; gap: 12px; }
        .checklist li:last-child { border-bottom: none; }
        input[type="checkbox"] { width: 20px; height: 20px; accent-color: #22c55e; cursor: pointer; }
        .status { padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .status-pass { background: rgba(34, 197, 94, 0.2); color: #22c55e; }
        .status-fail { background: rgba(239, 68, 68, 0.2); color: #ef4444; }
        .status-pending { background: rgba(245, 158, 11, 0.2); color: #f59e0b; }
        .btn { background: linear-gradient(135deg, #C1121F, #8B0000); color: white; padding: 12px 32px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-block; margin-top: 16px; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(193, 18, 31, 0.4); }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 Eventra Testing Checklist</h1>

        <!-- Homepage Tests -->
        <div class="section">
            <h2>🏠 Homepage</h2>
            <ul class="checklist">
                <li><input type="checkbox" id="test1"> <label for="test1">Slideshow auto-advances every 5 seconds</label></li>
                <li><input type="checkbox" id="test2"> <label for="test2">Arrow buttons navigate slides correctly</label></li>
                <li><input type="checkbox" id="test3"> <label for="test3">Dot indicators work and highlight active slide</label></li>
                <li><input type="checkbox" id="test4"> <label for="test4">Search bar in navbar works</label></li>
                <li><input type="checkbox" id="test5"> <label for="test5">Floating search bar filters events</label></li>
                <li><input type="checkbox" id="test6"> <label for="test6">Category cards clickable and redirect correctly</label></li>
                <li><input type="checkbox" id="test7"> <label for="test7">Horizontal event scroll works smoothly</label></li>
                <li><input type="checkbox" id="test8"> <label for="test8">All event images load properly</label></li>
                <li><input type="checkbox" id="test9"> <label for="test9">Footer links work</label></li>
                <li><input type="checkbox" id="test10"> <label for="test10">Mobile menu toggles correctly</label></li>
            </ul>
            <a href="../index.php" class="btn" target="_blank">Test Homepage →</a>
        </div>

        <!-- Authentication Tests -->
        <div class="section">
            <h2>🔐 Authentication</h2>
            <ul class="checklist">
                <li><input type="checkbox" id="auth1"> <label for="auth1">Registration creates new user</label></li>
                <li><input type="checkbox" id="auth2"> <label for="auth2">Email validation works (no duplicates)</label></li>
                <li><input type="checkbox" id="auth3"> <label for="auth3">Password validation (min 6 characters)</label></li>
                <li><input type="checkbox" id="auth4"> <label for="auth4">Password toggle (show/hide) works</label></li>
                <li><input type="checkbox" id="auth5"> <label for="auth5">Login with correct credentials works</label></li>
                <li><input type="checkbox" id="auth6"> <label for="auth6">Login with wrong credentials shows error</label></li>
                <li><input type="checkbox" id="auth7"> <label for="auth7">Remember me checkbox saves email</label></li>
                <li><input type="checkbox" id="auth8"> <label for="auth8">Logout clears session</label></li>
                <li><input type="checkbox" id="auth9"> <label for="auth9">Navbar shows Login/Logout based on status</label></li>
            </ul>
            <a href="pages/register.php" class="btn" target="_blank">Test Registration →</a>
            <a href="pages/login.php" class="btn" target="_blank">Test Login →</a>
        </div>

        <!-- Events Tests -->
        <div class="section">
            <h2>🎫 Events Browsing</h2>
            <ul class="checklist">
                <li><input type="checkbox" id="event1"> <label for="event1">All events display on events page</label></li>
                <li><input type="checkbox" id="event2"> <label for="event2">Search by keyword filters correctly</label></li>
                <li><input type="checkbox" id="event3"> <label for="event3">Category filter works</label></li>
                <li><input type="checkbox" id="event4"> <label for="event4">Location filter works</label></li>
                <li><input type="checkbox" id="event5"> <label for="event5">Date filter works</label></li>
                <li><input type="checkbox" id="event6"> <label for="event6">Sorting (date, price, popular) works</label></li>
                <li><input type="checkbox" id="event7"> <label for="event7">Active filter tags display correctly</label></li>
                <li><input type="checkbox" id="event8"> <label for="event8">Clear filters button resets all</label></li>
                <li><input type="checkbox" id="event9"> <label for="event9">Event cards are clickable</label></li>
                <li><input type="checkbox" id="event10"> <label for="event10">"View Details" button navigates to detail page</label></li>
            </ul>
            <a href="pages/events.php" class="btn" target="_blank">Test Events Page →</a>
        </div>

        <!-- Event Detail Tests -->
        <div class="section">
            <h2>📋 Event Detail Page</h2>
            <ul class="checklist">
                <li><input type="checkbox" id="detail1"> <label for="detail1">Event info displays correctly</label></li>
                <li><input type="checkbox" id="detail2"> <label for="detail2">Ticket quantity selector works (+/-)</label></li>
                <li><input type="checkbox" id="detail3"> <label for="detail3">Total price updates with quantity</label></li>
                <li><input type="checkbox" id="detail4"> <label for="detail4">Max quantity limited to available tickets</label></li>
                <li><input type="checkbox" id="detail5"> <label for="detail5">Favorite button toggles (if logged in)</label></li>
                <li><input type="checkbox" id="detail6"> <label for="detail6">Share button works</label></li>
                <li><input type="checkbox" id="detail7"> <label for="detail7">Similar events display</label></li>
                <li><input type="checkbox" id="detail8"> <label for="detail8">Reviews display (if any exist)</label></li>
                <li><input type="checkbox" id="detail9"> <label for="detail9">Book Now requires login</label></li>
                <li><input type="checkbox" id="detail10"> <label for="detail10">Sold out events disable booking</label></li>
            </ul>
        </div>

        <!-- Booking Tests -->
        <div class="section">
            <h2>💳 Checkout & Booking</h2>
            <ul class="checklist">
                <li><input type="checkbox" id="book1"> <label for="book1">Order summary displays correctly</label></li>
                <li><input type="checkbox" id="book2"> <label for="book2">Service fee calculated (10%)</label></li>
                <li><input type="checkbox" id="book3"> <label for="book3">Total amount correct</label></li>
                <li><input type="checkbox" id="book4"> <label for="book4">Payment method selection works</label></li>
                <li><input type="checkbox" id="book5"> <label for="book5">Card number validation (16 digits)</label></li>
                <li><input type="checkbox" id="book6"> <label for="book6">Expiry date formatting works (MM/YY)</label></li>
                <li><input type="checkbox" id="book7"> <label for="book7">CVV validation (3-4 digits)</label></li>
                <li><input type="checkbox" id="book8"> <label for="book8">Form validation shows errors</label></li>
                <li><input type="checkbox" id="book9"> <label for="book9">Successful payment creates booking</label></li>
                <li><input type="checkbox" id="book10"> <label for="book10">Available tickets decrease after booking</label></li>
            </ul>
        </div>

        <!-- Confirmation Tests -->
        <div class="section">
            <h2>🎟️ Booking Confirmation</h2>
            <ul class="checklist">
                <li><input type="checkbox" id="conf1"> <label for="conf1">Horizontal ticket displays correctly</label></li>
                <li><input type="checkbox" id="conf2"> <label for="conf2">Ticket code generated uniquely</label></li>
                <li><input type="checkbox" id="conf3"> <label for="conf3">QR code placeholder shows</label></li>
                <li><input type="checkbox" id="conf4"> <label for="conf4">All booking details correct</label></li>
                <li><input type="checkbox" id="conf5"> <label for="conf5">Print button opens print dialog</label></li>
                <li><input type="checkbox" id="conf6"> <label for="conf6">Print layout looks good</label></li>
                <li><input type="checkbox" id="conf7"> <label for="conf7">"My Dashboard" button works</label></li>
                <li><input type="checkbox" id="conf8"> <label for="conf8">"Back to Home" button works</label></li>
            </ul>
        </div>

        <!-- Dashboard Tests -->
        <div class="section">
            <h2>📊 User Dashboard</h2>
            <ul class="checklist">
                <li><input type="checkbox" id="dash1"> <label for="dash1">Statistics cards show correct numbers</label></li>
                <li><input type="checkbox" id="dash2"> <label for="dash2">All bookings display</label></li>
                <li><input type="checkbox" id="dash3"> <label for="dash3">Tab filters work (All/Upcoming/Past)</label></li>
                <li><input type="checkbox" id="dash4"> <label for="dash4">View Ticket button navigates correctly</label></li>
                <li><input type="checkbox" id="dash5"> <label for="dash5">Event Info button works</label></li>
                <li><input type="checkbox" id="dash6"> <label for="dash6">Favorite events display</label></li>
                <li><input type="checkbox" id="dash7"> <label for="dash7">Empty state shows when no bookings</label></li>
            </ul>
            <a href="pages/dashboard.php" class="btn" target="_blank">Test Dashboard →</a>
        </div>

        <!-- Admin Tests -->
        <div class="section">
            <h2>⚙️ Admin Panel</h2>
            <ul class="checklist">
                <li><input type="checkbox" id="admin1"> <label for="admin1">Admin login works (admin@eventhub.com)</label></li>
                <li><input type="checkbox" id="admin2"> <label for="admin2">Statistics display correctly</label></li>
                <li><input type="checkbox" id="admin3"> <label for="admin3">Recent bookings table shows data</label></li>
                <li><input type="checkbox" id="admin4"> <label for="admin4">Low ticket alerts work</label></li>
                <li><input type="checkbox" id="admin5"> <label for="admin5">Add Event form works</label></li>
                <li><input type="checkbox" id="admin6"> <label for="admin6">Image upload saves to /uploads/</label></li>
                <li><input type="checkbox" id="admin7"> <label for="admin7">New event appears on site immediately</label></li>
                <li><input type="checkbox" id="admin8"> <label for="admin8">Manage Events page lists all events</label></li>
                <li><input type="checkbox" id="admin9"> <label for="admin9">Edit Event loads data correctly</label></li>
                <li><input type="checkbox" id="admin10"> <label for="admin10">Edit saves changes</label></li>
                <li><input type="checkbox" id="admin11"> <label for="admin11">Delete works (only without bookings)</label></li>
                <li><input type="checkbox" id="admin12"> <label for="admin12">Search/filter in Manage Events works</label></li>
            </ul>
            <a href="admin/index.php" class="btn" target="_blank">Test Admin Panel →</a>
        </div>

        <!-- Mobile Responsive Tests -->
        <div class="section">
            <h2>📱 Mobile Responsiveness</h2>
            <ul class="checklist">
                <li><input type="checkbox" id="mobile1"> <label for="mobile1">Hamburger menu appears on mobile</label></li>
                <li><input type="checkbox" id="mobile2"> <label for="mobile2">Mobile menu slides from left</label></li>
                <li><input type="checkbox" id="mobile3"> <label for="mobile3">Login/SignUp visible in mobile menu</label></li>
                <li><input type="checkbox" id="mobile4"> <label for="mobile4">Slideshow works on mobile</label></li>
                <li><input type="checkbox" id="mobile5"> <label for="mobile5">Swipe gesture works on carousel</label></li>
                <li><input type="checkbox" id="mobile6"> <label for="mobile6">Search inputs stack vertically</label></li>
                <li><input type="checkbox" id="mobile7"> <label for="mobile7">Event cards stack on mobile</label></li>
                <li><input type="checkbox" id="mobile8"> <label for="mobile8">Ticket is readable on mobile</label></li>
                <li><input type="checkbox" id="mobile9"> <label for="mobile9">All buttons are tap-friendly</label></li>
                <li><input type="checkbox" id="mobile10"> <label for="mobile10">No horizontal scrolling</label></li>
            </ul>
            <p style="margin-top: 16px; color: #94a3b8;">💡 Test using Chrome DevTools (F12 → Toggle Device Toolbar)</p>
        </div>

        <!-- Performance Tests -->
        <div class="section">
            <h2>⚡ Performance</h2>
            <ul class="checklist">
                <li><input type="checkbox" id="perf1"> <label for="perf1">Homepage loads in under 3 seconds</label></li>
                <li><input type="checkbox" id="perf2"> <label for="perf2">Images load without breaking layout</label></li>
                <li><input type="checkbox" id="perf3"> <label for="perf3">Animations are smooth (60fps)</label></li>
                <li><input type="checkbox" id="perf4"> <label for="perf4">No console errors (F12 → Console)</label></li>
                <li><input type="checkbox" id="perf5"> <label for="perf5">Database queries are fast</label></li>
            </ul>
        </div>

        <!-- Security Tests -->
        <div class="section">
            <h2>🔒 Security</h2>
            <ul class="checklist">
                <li><input type="checkbox" id="sec1"> <label for="sec1">SQL injection prevented (prepared statements used)</label></li>
                <li><input type="checkbox" id="sec2"> <label for="sec2">XSS prevented (htmlspecialchars used)</label></li>
                <li><input type="checkbox" id="sec3"> <label for="sec3">Passwords are hashed (not plain text)</label></li>
                <li><input type="checkbox" id="sec4"> <label for="sec4">Admin pages require authentication</label></li>
                <li><input type="checkbox" id="sec5"> <label for="sec5">Uploaded files are validated</label></li>
                <li><input type="checkbox" id="sec6"> <label for="sec6">Session timeout works</label></li>
            </ul>
        </div>

        <!-- Browser Compatibility -->
        <div class="section">
            <h2>🌐 Browser Compatibility</h2>
            <ul class="checklist">
                <li><input type="checkbox" id="browser1"> <label for="browser1">Works in Chrome</label></li>
                <li><input type="checkbox" id="browser2"> <label for="browser2">Works in Firefox</label></li>
                <li><input type="checkbox" id="browser3"> <label for="browser3">Works in Edge</label></li>
                <li><input type="checkbox" id="browser4"> <label for="browser4">Works in Safari (if available)</label></li>
            </ul>
        </div>

        <div style="text-align: center; margin-top: 60px; padding: 40px; background: linear-gradient(135deg, #C1121F, #DAA520); border-radius: 20px;">
            <h2 style="font-size: 32px; margin-bottom: 16px; color: white;">✅ Testing Complete?</h2>
            <p style="color: white; opacity: 0.9; margin-bottom: 24px;">Once all items are checked, your site is ready for deployment!</p>
            <a href="index.php" class="btn" style="background: white; color: #C1121F;">Go to Homepage →</a>
        </div>
    </div>

    <script>
        // Save checkbox state to localStorage
        const checkboxes = document.querySelectorAll('input[type="checkbox"]');
        
        checkboxes.forEach(cb => {
            // Load saved state
            const saved = localStorage.getItem(cb.id);
            if(saved === 'true') cb.checked = true;
            
            // Save on change
            cb.addEventListener('change', function() {
                localStorage.setItem(this.id, this.checked);
                updateProgress();
            });
        });
        
        function updateProgress() {
            const total = checkboxes.length;
            const checked = document.querySelectorAll('input[type="checkbox"]:checked').length;
            const percent = Math.round((checked / total) * 100);
            console.log(`Progress: ${checked}/${total} (${percent}%)`);
        }
        
        updateProgress();
    </script>
</body>
</html>