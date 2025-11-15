<?php
// doctors.php
session_start();
include '../includes/db/config2.php';

// helper
function e($s){ return htmlspecialchars($s ?? '', ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }

// fetch doctors and a primary specialty name if available
$sql = "
SELECT d.doctor_id, d.first_name, d.bio, d.image_url,
       s.name AS specialty_name
FROM doctors d
LEFT JOIN specialties s ON s.specialty_id = d.specialty_id
ORDER BY d.first_name";
$res = $conn->query($sql);

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Doctors</title>
<link rel="stylesheet" href="../includes/styles/style.css">
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{font-family:system-ui,Arial;margin:0px;background:#f4f6f8;color:#222}
.container{max-width:1100px;margin-bottom:30px;}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px}
.card{background:#fff;padding:14px;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,.06)}
.card h3{margin:0 0 6px}
.card p{color:#555;margin:6px 0}
.badge{display:inline-block;padding:6px 8px;border-radius:8px;font-weight:700;font-size:13px}
.badge.available{background:#e6f7ec;color:#096c2f}
.badge.unavailable{background:#fff1f1;color:#a30000;border:1px solid #ffd0d0}
.link{display:inline-block;margin-top:10px;text-decoration:none;padding:8px 10px;border-radius:8px;background:#2f8f6b;color:#fff}
 .link:hover { background: #167a55ff; }
.small{font-size:13px;color:#666;margin-top:8px}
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
<div class="container">
  <h1>Doctors</h1>
  <p class="small">Click a doctor to view details and book an appointment.</p>

  <div class="grid">
    <?php while($d = $res->fetch_assoc()):
        $doctor_id = (int)$d['doctor_id'];

        // quick availability check: is there any active availability and any free slot in next 7 days?
        $avail_stmt = $conn->prepare("
            SELECT COUNT(*) AS cnt FROM doctor_availability da
            WHERE da.doctor_id = ? AND da.is_active = 1
        ");
        $avail_stmt->bind_param('i', $doctor_id);
        $avail_stmt->execute();
        $cnt = $avail_stmt->get_result()->fetch_assoc()['cnt'] ?? 0;
        $avail_stmt->close();

        // if no recurring availability configured => show unavailable
        $is_available = ($cnt > 0);
    ?>
      <div class="card">
        <h3><?php echo e($d['first_name']); ?></h3>
        <div class="small"><strong>Specialty:</strong> <?php echo e($d['specialty_name'] ?: '—'); ?></div>
        <p><?php echo e(strlen($d['bio'])>140 ? substr($d['bio'],0,140).'...' : $d['bio']); ?></p>

        <?php if ($is_available): ?>
          <span class="badge available">Available</span>
        <?php else: ?>
          <span class="badge unavailable">Not available</span>
        <?php endif; ?>

        <div>
          <a class="link" href="doctor.php?id=<?php echo $doctor_id; ?>">View doctor</a>
          <?php if (isset($_SESSION['user_id'])) : ?>
        <a class="link" href="rating_module.php?doctor_id=<?php echo $doctor_id; ?>">Rate doctor</a>
        <?php endif; ?>
           
        </div>
      </div>
    <?php endwhile; ?>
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