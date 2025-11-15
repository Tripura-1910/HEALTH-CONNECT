<?php
session_start();
?>

<!Doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>About Us - Hospital</title>
<style>
:root{
  --bg:#f6f8fb;
  --card:#ffffff;
  --accent:#0f766e;
  --muted:#6b7280;
  --shadow:0 4px 16px rgba(0,0,0,0.06);
  font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
}
body{margin:0;background:var(--bg);color:#111827;line-height:0.5}
.container1{max-width:1000px;margin:28px auto;padding:20px}
.bodymain{
    padding:20px;
    margin:20px;
}
.header{margin-bottom:30px;text-align:center}
.header h1{font-size:28px;color:var(--accent);margin-bottom:6px}
.header p{font-size:15px;color:var(--muted)}
.section1{margin-bottom:40px}
.section1 h2{color:var(--accent);font-size:22px;margin-bottom:10px}
.section1 p{color:#374151;font-size:15px;line-height:1.6}
.cards1{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:20px}
.card1{background:var(--card);padding:18px;border-radius:12px;box-shadow:var(--shadow);text-align:center}
.card1 img{width:80px;height:80px;border-radius:50%;object-fit:cover;margin-bottom:12px}
.card1 h3{margin:0 0 6px 0;font-size:16px;color:var(--accent)}
.card1 p{margin:0;font-size:14px;color:var(--muted)}
@media(max-width:600px){.cards{grid-template-columns:1fr}}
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
<div class="bodymain">
    <div class="container1">
    <div class="header">
        <h1>About Us</h1>
        <p>Providing world-class healthcare with compassion and dedication.</p>
    </div>

    <div class="section1">
        <h2>Our Mission</h2>
        <p>To deliver exceptional healthcare services with a patient-centered approach, integrating the latest medical technologies and compassionate care to improve lives in our community.</p>
    </div>

    <div class="section1">
        <h2>Our Vision</h2>
        <p>To be recognized as a leading healthcare institution, offering innovative medical solutions, promoting wellness, and empowering our patients and community for a healthier future.</p>
    </div>

    <div class="section1">
        <h2>Our Core Values</h2>
        <p>Compassion | Integrity | Excellence | Innovation | Teamwork</p>
    </div>

    <div class="section1">
        <h2>Our Services</h2>
        <p>We provide comprehensive medical care across multiple specialties including:</p>
        <ul>
            <li>General Medicine</li>
            <li>Pediatrics</li>
            <li>Cardiology</li>
            <li>Orthopedics</li>
            <li>Neurology</li>
            <li>Gynecology</li>
            <li>Emergency & Critical Care</li>
        </ul>
    </div>

    <div class="section1">
        <h2>Meet Our Team</h2>
        <div class="cards1">
            <div class="card1">
                <img src="https://via.placeholder.com/80" alt="Dr. Smith">
                <h3>Dr. John Smith</h3>
                <p>Chief Medical Officer</p>
            </div>
            <div class="card1">
                <img src="https://via.placeholder.com/80" alt="Dr. Emily Jones">
                <h3>Dr. Emily Jones</h3>
                <p>Head of Pediatrics</p>
            </div>
            <div class="card1">
                <img src="https://via.placeholder.com/80" alt="Dr. Robert Lee">
                <h3>Dr. Robert Lee</h3>
                <p>Cardiology Specialist</p>
            </div>
            <div class="card1">
                <img src="https://via.placeholder.com/80" alt="Dr. Anita Rao">
                <h3>Dr. Anita Rao</h3>
                <p>Orthopedics Specialist</p>
            </div>
        </div>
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