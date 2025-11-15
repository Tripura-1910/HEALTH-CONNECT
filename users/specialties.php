<?php
session_start();
include("../includes/db/config2.php"); // DB connection


$sql = "SELECT * FROM specialties";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Specialties</title>
    <link rel="stylesheet" href="../includes/styles/style.css">
    <style>
       body{font-family:system-ui,Arial;margin:0px;background:#f4f6f8;color:#222}

        .container1 { width: 90%; margin: 20px; display: flex; flex-wrap: wrap; gap: 20px; }
        .card {
            background:#fff;
            border-radius: 8px;
            padding: 15px;
            width: 250px;
            text-align: center;
           box-shadow:0 6px 18px rgba(0,0,0,.06);
        }
        .card h3 { margin: 0 0 10px; }
        .card p { font-size: 14px; color: #555; }
        .btn2 {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 12px;
            background: #2f8f6b;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        .btn2:hover { background: #167a55ff; }
    </style>
</head>
<body>
     <header class="main-header">
       <div class="container header-content">
            <a href="/" class="logo">
                <img src="../includes/images/download.webp" alt="Hospital Logo">
                <span class="brand-name">HEALTH CONNECT</span>
            </a>
            
            <nav class="primary-nav">
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="specialties.php">Medical Specialties</a></li>
                    <li><a href="doctors.php">Find a Doctor</a></li>
                    <li><a href="user_booking.php">My Bookings</a></li>
                    <?php if(isset($_SESSION['user_id'])) : ?>
                <li><a href="user_prescriptions.php">Prescriptions</a></li>
                <?php endif; ?>
                    <li><a href="../location.php">Locations</a></li>
                    <li><a href="../about.php">About Us</a></li>
                </ul>
            </nav>

            <div class="auth-buttons">
                <?php if(isset($_SESSION['user_id'])) : ?>
               
                 <a href="../logout.php" class="btn btn-register" onclick="return confirm('Do you want to logout?');">Logout</a>
                    <?php else : ?>
                <a href="../login.php" class="btn btn-login">Login</a>
                <a href="../register.php" class="btn btn-register">Register</a>
                <?php endif; ?>
                </div>
        </div>
    </header>
    <h2 style="text-align:center;">Our Specialties</h2>
    <div class="container1">
        <?php while($row = $result->fetch_assoc()) { ?>
            <div class="card">
                <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                <p><?php echo substr($row['description'], 0, 100); ?>...</p>
                <a class="btn2" href="specialty_details.php?id=<?php echo $row['specialty_id']; ?>">View & Book</a>
            </div>
        <?php } ?>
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