<?php
// Start the session to catch the registration success or login state
session_start();

// Mock active session logic for demonstration. 
$is_logged_in = isset($_SESSION['user_id']) || isset($_SESSION['username']);
$display_username = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Account';

// Check for a recently created event id (flash) and load its details to reveal on the landing page
$newEventToReveal = null;

    // Load event titles and dates from the database to populate the top selects
    $eventOptions = [];
    $dateOptions = [];
    $eventDateMap = [];
    require_once __DIR__ . '/config/db.php';
    $database = new Database();
    $conn = $database->getConnection();
    $resEvents = $conn->query("SELECT title, date FROM events ORDER BY date ASC");
    if ($resEvents) {
        while ($r = $resEvents->fetch_assoc()) {
            $title = $r['title'] ?? '';
            $rawDate = $r['date'] ?? '';
            $fmtDate = $rawDate !== '' ? date('M d, Y', strtotime($rawDate)) : '';

            if (!empty($title)) {
                $eventOptions[] = $title;
                if ($fmtDate !== '') {
                    if (!isset($eventDateMap[$title])) $eventDateMap[$title] = [];
                    if (!in_array($fmtDate, $eventDateMap[$title])) $eventDateMap[$title][] = $fmtDate;
                    $dateOptions[] = $fmtDate;
                }
            }
        }
        $resEvents->free();
    }
    // unique and reindex
    $eventOptions = array_values(array_unique($eventOptions));
    $dateOptions = array_values(array_unique($dateOptions));

    // no admin orders badge here
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SM Tickets - Event Ticketing System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background-color: #000000; /* Dark Background */
        color: #ffffff;            /* Light Text */
        overflow-x: hidden;
    }
        /* Success Alert Box Styling */
        .session-alert {
        background-color: #1a3a2a;
        color: #d4edda;
        border: 1px solid #28a745;
    }

        /* ===== HEADER ===== */
        header {
            background-color: #0b0b0b;
            padding: 1rem 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 2rem;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.8rem;
            font-weight: bold;
            text-decoration: none;
            color: #333;
        }

        .logo span {
            color: #1da1f2;
        }

        .logo i {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #1da1f2, #1ab99a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .search-section {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex: 1;
        }

        .search-section input,
        .search-section select {
            padding: 0.8rem 1rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
            min-width: 180px;
            background-color: #fff;
            cursor: pointer;
            flex: 1;
        }

        .search-section input {
            cursor: text;
        }

        .search-section select {
            cursor: pointer;
        }

        .btn-go {
            padding: 0.8rem 1.5rem;
            background-color: #1ab99a;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-go:hover {
            background-color: #15a88a;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .btn-login,
        .btn-signup {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-login {
            background-color: transparent;
            color: #ffffff;
            border: 1px solid #fdfafa;
            text-decoration: none;
        }

        .btn-login:hover {
            background-color: #000000;
        }

        .btn-signup {
            background-color: #1ab99a;
            color: white;
            text-decoration: none;
        }

        .btn-signup:hover {
            background-color: #15a88a;
        }

        /* Logged In Dropdown Styling */
        .user-menu-wrapper {
            position: relative;
            display: inline-block;
        }

        .btn-user-profile {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.7rem 1.2rem;
            background-color: #f1f5f9;
            color: #1e293b;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.95rem;
            transition: all 0.2s;
        }

        .btn-user-profile:hover {
            background-color: #e2e8f0;
        }

        .user-dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 0.5rem;
            background-color: #ffffff;
            min-width: 180px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            z-index: 101;
        }

        .user-dropdown-content a {
            color: #475569;
            padding: 0.8rem 1.2rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
            transition: background-color 0.2s;
        }

        .user-dropdown-content a:hover {
            background-color: #f8fafc;
            color: #0f172a;
        }

        .user-dropdown-content a.logout-link {
            color: #ef4444;
            border-top: 1px solid #f1f5f9;
        }

        .user-dropdown-content a.logout-link:hover {
            background-color: #fef2f2;
        }

        /* Open state added via JavaScript toggling */
        .user-menu-wrapper.active .user-dropdown-content {
            display: block;
        }

        .header-icons {
            display: flex;
            gap: 1.5rem;
            font-size: 1.3rem;
            cursor: pointer;
            align-items: center;
        }

        .header-icons i {
            color: #666;
            transition: color 0.3s;
            width: 20px;
            text-align: center;
        }

        .header-icons i:hover {
            color: #1da1f2;
        }

        /* ===== SIDEBAR / NAVIGATION DRAWER ===== */
        .sidebar-overlay {
            position: fixed;
            top: 80px; 
            left: 0;
            width: 100%;
            height: calc(100vh - 80px);
            background-color: rgba(0, 0, 0, 0.3);
            z-index: 98;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .sidebar-overlay.open {
            opacity: 1;
            visibility: visible;
        }

        .sidebar-nav {
            position: fixed;
            top: 80px; 
            right: -300px;
            width: 300px;
            height: calc(100vh - 80px);
            background-color: #ffffff;
            box-shadow: -4px 0 12px rgba(0,0,0,0.1);
            z-index: 99;
            transition: right 0.3s ease-in-out;
            padding: 2rem 1.5rem;
            overflow-y: auto;
        }

        .sidebar-nav.open {
            right: 0;
        }

        .sidebar-title {
            font-size: 1.1rem;
            font-weight: bold;
            color: #0b2240;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #eee;
            padding-bottom: 0.5rem;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-item {
            margin-bottom: 0.5rem;
        }

        .sidebar-link {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.8rem 0.5rem;
            color: #4a5568;
            text-decoration: none;
            font-size: 1.1rem;
            border-radius: 6px;
            transition: background-color 0.2s, color 0.2s;
        }

        .sidebar-link:hover {
            background-color: #f7fafc;
            color: #1da1f2;
        }

        /* ===== HERO SECTION ===== */
        .hero {
            position: relative;
            height: 500px;
            background: linear-gradient(135deg, #1a2a4e 0%, #2c3e50 100%);
            overflow: hidden;
        }

        .hero-slider {
            position: relative;
            width: 100%;
            height: 100%;
        }

        .hero-slide {
            position: absolute;
            width: 100%;
            height: 100%;
            display: flex;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.5s ease-in-out, visibility 0.5s;
        }

        .hero-slide.active {
            opacity: 1;
            visibility: visible;
        }

        .hero-slide::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, rgba(26, 42, 78, 0.8) 0%, rgba(26, 42, 78, 0.3) 100%);
            z-index: 2;
        }

        .hero-slide-img {
            position: absolute;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .hero-content {
            position: relative;
            z-index: 3;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 4rem;
            color: white;
            width: 60%;
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: bold;
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .hero-subtitle {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .hero-meta {
            display: flex;
            gap: 3rem;
            margin-bottom: 2rem;
            font-size: 1.1rem;
        }

        .meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .meta-label {
            opacity: 0.8;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .meta-value {
            font-size: 1.3rem;
            font-weight: 600;
        }

        .hero-images {
            position: absolute;
            right: 0;
            top: 0;
            height: 100%;
            width: 40%;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 3;
        }

        .hero-images img {
            height: 100%;
            width: 100%;
            object-fit: cover;
        }

        /* ===== SPORTS CHAMPIONSHIP SLIDE ===== */
        .sports-branding {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .b-league-logo {
            width: 100px;
            height: 120px;
            border: 4px solid white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: 900;
            color: white;
            font-style: italic;
            clip-path: polygon(20% 0%, 100% 0%, 80% 100%, 0% 100%);
        }

        .sport-text {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .hero-title-sports {
            font-size: 3rem;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 2px;
            line-height: 1.2;
        }

        .sport-year {
            font-size: 1.8rem;
            font-weight: 600;
            color: #ffd700;
        }

        .trophy-icon {
            font-size: 4rem;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .btn-buy {
            display: inline-block;
            padding: 1rem 3rem;
            background-color: #1ab99a;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            width: fit-content;
        }

        .btn-buy:hover {
            background-color: #15a88a;
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(26, 185, 154, 0.3);
        }

        /* ===== CAROUSEL INDICATORS ===== */
        .carousel-indicators {
            position: absolute;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 0.8rem;
            z-index: 10;
        }

        .carousel-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .carousel-dot.active {
            background-color: white;
            width: 30px;
            border-radius: 6px;
        }

        /* ===== FEATURED EVENTS ===== */
        .featured-section {
            max-width: 1400px;
            margin: 4rem auto;
            padding: 0 2rem;
        }

        .section-title {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 2rem;
            color: #fcfefe;
        }

        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
        }

        .event-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
        }

        .event-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
        }

        .event-card-img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background-color: #f0f0f0;
        }

        .event-card-content {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .event-card-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #333;
        }

        .event-card-meta {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }

        .event-card-date {
            color: #1ab99a;
            font-weight: 600;
        }

        .event-card-location {
            color: #999;
        }

        .event-card-price {
            font-size: 1.1rem;
            font-weight: bold;
            color: #0e0f0f;
            margin-bottom: 1rem;
            margin-top: auto;
        }

        .event-card-button {
            width: 100%;
            padding: 0.8rem;
            background-color: #000000;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .event-card-button:hover {
            background-color: #15a88a;
        }

/* Container for the pill-shaped search */
.search-box-container {
    display: flex;
    align-items: center;
    background-color: #1a1a1a;
    border: 1px solid #444;
    border-radius: 50px;
    padding: 5px 15px;
    width: 350px;
    margin-right: 1rem;
}

.search-box-container input {
    background: transparent;
    border: none;
    color: white;
    padding: 10px;
    width: 100%;
    outline: none;
}

.btn-search-icon {
    background: #1ab99a;
    border: none;
    color: white;
    padding: 8px 15px;
    border-radius: 50%;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-search-icon:hover {
    background: #15a88a;
}

.search-filters {
    display: flex;
    gap: 0.5rem;
}

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .header-container { flex-wrap: wrap; gap: 1rem; }
            .search-section { order: 3; width: 100%; }
            .hero { height: 400px; }
            .hero-content { width: 100%; padding: 2rem; }
            .hero-images { display: none; }
            .hero-title { font-size: 2.5rem; }
        }
    </style>
</head>
<body>
<header>
    <div class="header-container">
        <a href="index.php" class="logo">
            <i class="fas fa-ticket-alt"></i>
            <span>TICKETING</span> TS
        </a>

        <!-- Search Section with new Input Field -->
        <div class="search-section">
            <input type="text" id="eventSearchInput" placeholder="Search events...">
            
            <select id="eventSelect">
                <option value="">Select events</option>
                <?php foreach ($eventOptions as $ev): ?>
                    <option value="<?php echo htmlspecialchars($ev); ?>"><?php echo htmlspecialchars($ev); ?></option>
                <?php endforeach; ?>
            </select>

            <select id="dateSelect" disabled>
                <option value="">Select date</option>
            </select>
        </div>

        <div class="header-actions">
            <?php if ($is_logged_in): ?>
                <div class="user-menu-wrapper" id="userMenuWrapper">
                    <button class="btn-user-profile" id="profileTrigger">
                        <i class="fas fa-user-circle"></i> <?php echo $display_username; ?> 
                        <i class="fas fa-chevron-down" style="font-size: 0.75rem;"></i>
                    </button>
                    <div class="user-dropdown-content">
                        <a href="tickets.php"><i class="fas fa-ticket-alt"></i> My Tickets</a>
                        <a href="profile.php"><i class="fas fa-cog"></i> Settings</a>
                        <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="auth/login.php" class="btn-login">LOGIN</a>
                <a href="auth/register.php" class="btn-signup">SIGN UP</a>
            <?php endif; ?>
        </div>

        <div class="header-icons">
            <i class="fas fa-bars" id="menuToggleBtn"></i>
        </div>
    </div>
    </header>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <nav class="sidebar-nav" id="sidebarNav">
        <h3 class="sidebar-title">Categories</h3>
        <ul class="sidebar-menu">
            <li class="sidebar-item"><a href="#" class="sidebar-link">Music</a></li>
            <li class="sidebar-item"><a href="#" class="sidebar-link">Sports</a></li>
            <li class="sidebar-item"><a href="#" class="sidebar-link">Family</a></li>
            <li class="sidebar-item"><a href="#" class="sidebar-link">Attractions</a></li>
        </ul>
    </nav>

<?php if (!empty($newEventToReveal)): ?>
    <div id="newEventModal" style="position:fixed;left:0;top:0;width:100%;height:100%;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;z-index:9999;">
        <div style="background:#fff;border-radius:12px;max-width:760px;width:90%;padding:1.25rem;box-shadow:0 20px 40px rgba(0,0,0,0.12);position:relative;">
            <button id="closeNewEventModal" style="position:absolute;right:12px;top:12px;border:none;background:transparent;font-size:1.25rem;cursor:pointer;">&times;</button>
            <h2 style="margin-top:0;margin-bottom:0.5rem;">New Event Created</h2>
            <h3 style="margin:0.25rem 0 0.5rem 0;color:#0f172a;"><?php echo htmlspecialchars($newEventToReveal['title']); ?></h3>
            <div style="color:#475569;margin-bottom:0.5rem;"><strong>Date:</strong> <?php echo htmlspecialchars($newEventToReveal['date']); ?> — <strong>Venue:</strong> <?php echo htmlspecialchars($newEventToReveal['venue']); ?></div>
            <div style="margin-bottom:0.75rem;color:#475569;"><strong>Layout:</strong> <?php echo htmlspecialchars($newEventToReveal['layout']); ?></div>
            <div style="margin-bottom:0.75rem;color:#0f172a;font-weight:700;">Ticket Tiers</div>
            <ul style="list-style:none;padding:0;margin:0 0 1rem 0;">
                <?php foreach ($newEventToReveal['tiers'] as $tierName => $price): ?>
                    <li style="padding:0.5rem 0;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;"><span><?php echo htmlspecialchars($tierName); ?></span><strong>₱<?php echo htmlspecialchars($price); ?></strong></li>
                <?php endforeach; ?>
            </ul>
            <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                <a href="event.php?id=<?php echo urlencode($newEventToReveal['id']); ?>" style="background:#0ea5e9;color:#fff;padding:0.6rem 1rem;border-radius:8px;text-decoration:none;font-weight:700;">View Event</a>
                <a href="#" id="dismissNewEvent" style="background:#e2e8f0;color:#0f172a;padding:0.6rem 1rem;border-radius:8px;text-decoration:none;font-weight:700;">Close</a>
            </div>
        </div>
    </div>
    <script>
        (function(){
            var modal = document.getElementById('newEventModal');
            var closeBtn = document.getElementById('closeNewEventModal');
            var dismiss = document.getElementById('dismissNewEvent');
            function close() { if(modal) modal.style.display = 'none'; }
            if(closeBtn) closeBtn.addEventListener('click', close);
            if(dismiss) dismiss.addEventListener('click', function(e){ e.preventDefault(); close(); });
            // also scroll to featured events section so user sees the new card
            var featured = document.querySelector('.featured-events') || document.querySelector('.hero');
            if(featured) { setTimeout(function(){ featured.scrollIntoView({behavior:'smooth', block:'start'}); }, 300); }
        })();
    </script>
<?php endif; ?>

    <?php if (isset($_SESSION['registration_success'])): ?>
        <div class="session-alert">
            <?php 
                echo $_SESSION['registration_success']; 
                unset($_SESSION['registration_success']); 
            ?>
        </div>
    <?php endif; ?>

    <section class="hero">
        <div class="hero-slider" id="heroSlider">
            <div class="hero-slide active" data-title="BABYMONSTER GHOOM" data-img="">
                <img src="img\img20.jpg" alt="Event" class="hero-slide-img">
                <div class="hero-content">
                    <h1 class="hero-title">MINIONS &<br>MONSTERS</h1>
                    <p class="hero-subtitle">2026-1 WORLD TOUR IN BATANGAS</p>
                    <div class="hero-meta">
                        <div class="meta-item">
                            <span class="meta-label">Venue</span>
                            <span class="meta-value">SM BATANGAS</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Date & Time</span>
                            <span class="meta-value">2026.10.01 at 7PM</span>
                        </div>
                    </div>
                </div>
                
            </div>
    
            <div class="hero-slide" data-title="SUMMER FESTIVAL" data-img="https://images.unsplash.com/photo-1533900298318-6b8da08a523e?w=1400&h=500&fit=crop">
                <img src="https://images.unsplash.com/photo-1533900298318-6b8da08a523e?w=1400&h=500&fit=crop" alt="Event" class="hero-slide-img">
                <div class="hero-content">
                    <h1 class="hero-title">SUMMER<br>FESTIVAL</h1>
                    <p class="hero-subtitle">MUSIC & ENTERTAINMENT 2026</p>
                    <div class="hero-meta">
                        <div class="meta-item">
                            <span class="meta-label">Venue</span>
                            <span class="meta-value">PINATUBO AMPHITHEATER</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Date & Time</span>
                            <span class="meta-value">2026.07.20 at 6PM</span>
                        </div>
                    </div>
                </div>
                
            </div>

            <div class="hero-slide" data-title="B.LEAGUE CHAMPIONSHIP FINALS" data-img="https://images.unsplash.com/photo-1546519638-68711109d298?w=1400&h=500&fit=crop">
                <img src="img/img14.jpg" alt="Event" class="hero-slide-img">
                <div class="hero-content">
                    <div class="sports-branding">
                            <div class="sport-text">
                                <h1 class="hero-title-sports">FINAL WEEK<br>MANILA</h1>
                                <div class="sport-year">2026</div>
                            </div>
                        </div>
                    <p class="hero-subtitle">B.LEAGUE CHAMPIONSHIP FINALS</p>
                    <div class="hero-meta">
                        <div class="meta-item">
                            <span class="meta-label">Venue</span>
                            <span class="meta-value">SM MEGAMALL</span>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>

        <div class="carousel-indicators" id="carouselIndicators">
            <div class="carousel-dot active" data-slide="0"></div>
            <div class="carousel-dot" data-slide="1"></div>
            <div class="carousel-dot" data-slide="2"></div>
        </div>
    </section>

    <section class="featured-section">
        <h2 class="section-title">Featured Events</h2>
        <div class="events-grid">
            <?php
            // Updated SQL query to extract image_path alongside basic event structural data
            $sql = "SELECT id, title, venue, date, image_path FROM events ORDER BY date ASC";
            $result = $conn->query($sql);

            if ($result && $result->num_rows > 0):
                while ($event = $result->fetch_assoc()):
                    // Format dates into traditional structures cleanly (e.g., Sep 10, 2026)
                    $formattedDate = ($event['date'] !== '') ? date('M d, Y', strtotime($event['date'])) : 'TBA';
                    
                    // Fallback configuration strategy: If admin uploaded a banner image, load it; else default placeholder layout
                    $eventImage = (!empty($event['image_path'])) ? htmlspecialchars($event['image_path']) : 'img/img18.jpg';

                    // Fetch pricing bounds across ticket configurations for unique ID layout mappings
                    $priceSql = "SELECT MIN(price) as min_p, MAX(price) as max_p FROM event_ticket_tiers WHERE event_id = ?";
                    $priceStmt = $conn->prepare($priceSql);
                    $minPrice = 0; 
                    $maxPrice = 0;
                    
                    if ($priceStmt) {
                        $priceStmt->bind_param('s', $event['id']);
                        $priceStmt->execute();
                        $priceResult = $priceStmt->get_result()->fetch_assoc();
                        $minPrice = $priceResult['min_p'] ?? 0;
                        $maxPrice = $priceResult['max_p'] ?? 0;
                        $priceStmt->close();
                    }
            ?>
                <div class="event-card">
                    <!-- Updated src parameter logic dynamically referencing variable layout string definitions -->
                    <img src="<?php echo $eventImage; ?>" alt="Event" class="event-card-img">
                    <div class="event-card-content">
                        <h3 class="event-card-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                        <div class="event-card-meta">
                            <span class="event-card-date"><?php echo $formattedDate; ?></span>
                            <span class="event-card-location">📍 <?php echo htmlspecialchars($event['venue']); ?></span>
                        </div>
                        <div class="event-card-price">
                            <?php if ($minPrice > 0 || $maxPrice > 0): ?>
                                ₱<?php echo number_format($minPrice, 0); ?> - ₱<?php echo number_format($maxPrice, 0); ?>
                            <?php else: ?>
                                Pricing Unavailable
                            <?php endif; ?>
                        </div>
                        <a href="event.php?id=<?php echo urlencode($event['id']); ?>" class="event-card-button" style="text-align: center; text-decoration: none;">View Details</a>
                    </div>
                </div>
            <?php 
                endwhile;
            else:
            ?>
                <p style="grid-column: 1 / -1; text-align: center; color: #777; padding: 2rem; font-size: 1.1rem;">No featured events available right now.</p>
            <?php endif; ?>
        </div>
    </section>

    <script>
        // Carousel functionality
        let currentSlide = 0;
        const slides = document.querySelectorAll('.hero-slide');
        const dots = document.querySelectorAll('.carousel-dot');
        const totalSlides = slides.length;

        function showSlide(n) {
            slides.forEach(slide => slide.classList.remove('active'));
            dots.forEach(dot => dot.classList.remove('active'));
            slides[n].classList.add('active');
            dots[n].classList.add('active');
        }

        function nextSlide() {
            currentSlide = (currentSlide + 1) % totalSlides;
            showSlide(currentSlide);
        }

        let slideInterval = setInterval(nextSlide, 5000);

        dots.forEach(dot => {
            dot.addEventListener('click', () => {
                clearInterval(slideInterval);
                currentSlide = parseInt(dot.getAttribute('data-slide'));
                showSlide(currentSlide);
                slideInterval = setInterval(nextSlide, 5000);
            });
        });

        // Sidebar Navigation
        const menuToggleBtn = document.getElementById('menuToggleBtn');
        const sidebarNav = document.getElementById('sidebarNav');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            const isOpen = sidebarNav.classList.toggle('open');
            sidebarOverlay.classList.toggle('open');
            menuToggleBtn.classList.toggle('fa-bars', !isOpen);
            menuToggleBtn.classList.toggle('fa-times', isOpen);
        }

        menuToggleBtn.addEventListener('click', toggleSidebar);
        sidebarOverlay.addEventListener('click', toggleSidebar);

        // Top Search Bar Filter Engine (selects are populated server-side)

document.addEventListener('DOMContentLoaded', () => {
    let eventDateMap = <?php echo json_encode($eventDateMap, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?> || {};
    const searchInput = document.getElementById('eventSearchInput');
    const topEventSelect = document.getElementById('eventSelect');
    const topDateSelect = document.getElementById('dateSelect');
    const featuredCards = document.querySelectorAll('.event-card');

    // Populate dates when event is selected
    const populateDates = () => {
        topDateSelect.innerHTML = '<option value="">Select date</option>';
        const selectedEvent = topEventSelect.value;
        if (selectedEvent && eventDateMap[selectedEvent]) {
            eventDateMap[selectedEvent].forEach(date => {
                const option = document.createElement('option');
                option.value = date;
                option.textContent = date;
                topDateSelect.appendChild(option);
            });
            topDateSelect.disabled = false;
        } else {
            topDateSelect.disabled = true;
        }
    };

    const filterFeaturedEvents = () => {
        const query = searchInput.value.toLowerCase();
        const eventVal = topEventSelect ? topEventSelect.value.trim() : '';
        const dateVal = topDateSelect ? topDateSelect.value.trim() : '';

        featuredCards.forEach(card => {
            const title = card.querySelector('.event-card-title')?.textContent.trim() || '';
            const date = card.querySelector('.event-card-date')?.textContent.trim() || '';
            
            const matchesSearch = title.toLowerCase().includes(query);
            const matchesEvent = !eventVal || title === eventVal;
            const matchesDate = !dateVal || date === dateVal;

            card.style.display = (matchesSearch && matchesEvent && matchesDate) ? '' : 'none';
        });
    };

    // Trigger filter on input
    searchInput.addEventListener('input', filterFeaturedEvents);
    
    // Event select listener
    if (topEventSelect) {
        topEventSelect.addEventListener('change', function() {
            populateDates();
            filterFeaturedEvents();
        });
    }

    // Date select listener
    if (topDateSelect) {
        topDateSelect.addEventListener('change', filterFeaturedEvents);
    }
});

        // JAVASCRIPT CLICK ENGINE FOR PROFILE DROPDOWN (TOGGLE & PERSIST)
        const userMenuWrapper = document.getElementById('userMenuWrapper');
        const profileTrigger = document.getElementById('profileTrigger');

        if (profileTrigger && userMenuWrapper) {
            // Toggle dropdown open/closed instantly on standard click
            profileTrigger.addEventListener('click', (e) => {
                e.stopPropagation(); // Stops immediate execution bubble closure from window listener
                userMenuWrapper.classList.toggle('active');
            });

            // Closes the menu ONLY if the user clicks anywhere else outside the menu boundary
            window.addEventListener('click', (e) => {
                if (!userMenuWrapper.contains(e.target)) {
                    userMenuWrapper.classList.remove('active');
                }
            });
        }
    </script>
</body>
</html>