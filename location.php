<?php
session_start();
// locations.php
// Sample data for demonstration
$locations = [
    [
        'name' => 'Sunrise Hospital',
        'address' => '123 Medical Street',
        'city' => 'Kochi',
        'state' => 'Kerala',
        'zip' => '682001',
        'phone' => '+91 484 123 4567'
    ],
    [
        'name' => 'Green Valley Clinic',
        'address' => '45 Health Avenue',
        'city' => 'Trivandrum',
        'state' => 'Kerala',
        'zip' => '695001',
        'phone' => '+91 471 987 6543'
    ],
    [
        'name' => 'Riverfront Medical Center',
        'address' => '78 River Road',
        'city' => 'Kozhikode',
        'state' => 'Kerala',
        'zip' => '673001',
        'phone' => '+91 495 567 8901'
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hospital Locations</title>
<style>
:root{
  --bg:#f6f8fb;
  --card:#ffffff;
  --accent:#0f766e;
  --muted:#6b7280;
  --shadow:0 4px 16px rgba(0,0,0,0.06);
  font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
}
body{margin:0;background:var(--bg);color:#111827;line-height:1.5}
.container{max-width:1100px;margin:28px auto;padding:20px}
.majory {
    padding:20px;
    margin:20px;
}
.header{margin-bottom:24px}
.header h1{font-size:26px;color:var(--accent);margin:0}
.header p{color:var(--muted);font-size:14px;margin-top:4px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:18px}
.card{background:var(--card);padding:18px;border-radius:12px;box-shadow:var(--shadow)}
.card h2{margin:0 0 6px 0;font-size:18px;color:var(--accent)}
.card p{margin:2px 0;font-size:14px;color:var(--muted)}
.map-placeholder{
    width:100%;
    height:140px;
    background:#e6f0ef;
    display:flex;
    align-items:center;
    justify-content:center;
    color:var(--accent);
    font-weight:600;
    border-radius:8px;
    margin-top:10px;
    font-size:14px;
}
@media(max-width:600px){.grid{grid-template-columns:1fr}}
</style>
<link rel="stylesheet" href="includes/styles/style.css">
</head>
<body>
    
<header class="main-header">
    <div class="container header-content">
        <a href="/" class="logo">
            <img src="includes/images/download.webp" alt="Hospital Logo">
            <span class="brand-name">HEALTH CONNECT</span>
        </a>
        <nav class="primary-nav">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="users/specialties.php">Medical Specialties</a></li>
                <li><a href="users/doctors.php">Find a Doctor</a></li>
                <li><a href="users/user_booking.php">My Bookings</a></li>
                <?php if(isset($_SESSION['user_id'])) : ?>
                <li><a href="user_prescriptions.php">Prescriptions</a></li>
                <?php endif; ?>
                <li><a href="location.php">Locations</a></li>
                <li><a href="about.php">About Us</a></li>
            </ul>
        </nav>
        <div class="auth-buttons">
            <?php if(isset($_SESSION['user_id'])) : ?>
            <a href="users/profile.php" class="btn btn-login">Profile</a>
            <a href="logout.php" class="btn btn-register" onclick="return confirm('Do you want to logout?');">Logout</a>
            <?php else : ?>
            <a href="login.php" class="btn btn-login">Login</a>
            <a href="register.php" class="btn btn-register">Register</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<div class="majory">
    <div class="container">
    <div class="header">
        <h1>Our Hospital Locations</h1>
        <p>Find the nearest hospital or clinic in your city.</p>
    </div>

    <div class="grid">
        <?php foreach($locations as $loc): ?>
        <div class="card">
            <h2><?=htmlspecialchars($loc['name'])?></h2>
            <p><?=htmlspecialchars($loc['address'])?></p>
            <p><?=htmlspecialchars($loc['city'])?>, <?=htmlspecialchars($loc['state'])?> - <?=htmlspecialchars($loc['zip'])?></p>
            <p>Phone: <?=htmlspecialchars($loc['phone'])?></p>
            <div class="map-placeholder">Map goes here</div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
</div>
<footer class="main-footer">
    <div class="container footer-grid">
        <div class="footer-info">
            <h4>Healing Hands Hospital</h4>
            <p>123 Medical Plaza, City, 10001</p>
            <p>Phone: (555) 123-4567</p>
            <p>Email: info@hospital.com</p>
        </div>
        <div class="footer-links">
            <h4>Quick Links</h4>
            <ul>
                <li><a href="/faqs">FAQs</a></li>
                <li><a href="/careers">Careers</a></li>
                <li><a href="/news">Hospital News</a></li>
            </ul>
        </div>
        <div class="footer-legal">
            <h4>Legal</h4>
            <ul>
                <li><a href="/privacy">Privacy Policy</a></li>
                <li><a href="/terms">Terms of Service</a></li>
            </ul>
        </div>
    </div>
    <div class="copyright-bar">
        <p>&copy; 2025 Healing Hands Hospital. All rights reserved.</p>
        <div class="social-media">
            <a href="#"><img src="/img/icon-fb.svg" alt="Facebook"></a>
            <a href="#"><img src="/img/icon-x.svg" alt="Twitter/X"></a>
        </div>
    </div>
</footer>
</body>
</html>