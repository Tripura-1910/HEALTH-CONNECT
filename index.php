

<?php
session_start();
include 'includes/db/config.php'; // your DB connection

// --- AJAX search handler ---
if(isset($_GET['search_ajax']) && isset($_GET['q'])){
    $term = trim($_GET['q']);
    if($term === ''){
        echo json_encode([]);
        exit;
    }
    $term = "%$term%";

    // Fetch doctors
    $stmt1 = $pdo->prepare("SELECT doctor_id, first_name AS title, 'Doctor' AS type FROM doctors WHERE first_name LIKE :term LIMIT 10");
    $stmt1->execute([':term'=>$term]);
    $doctors = $stmt1->fetchAll(PDO::FETCH_ASSOC);

    // Fetch specialties
    $stmt2 = $pdo->prepare("SELECT specialty_id, name AS title, 'Specialty' AS type FROM specialties WHERE name LIKE :term LIMIT 10");
    $stmt2->execute([':term'=>$term]);
    $specialties = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(array_merge($doctors,$specialties));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HEALTH CONNECT | Home</title>
<link rel="stylesheet" href="includes/styles/style.css">
<style>
/* Inline styles for search dropdown */
.search-dropdown {
    position: absolute;
    background: #fff;
    border: 1px solid #ccc;
    width: 100%;
    max-height: 200px;
    overflow-y: auto;
    z-index: 9999;
}
.search-dropdown .search-result-item {
    padding: 8px 12px;
    cursor: pointer;
}
.search-dropdown .search-result-item:hover {
    background-color: #0f766e;
    color: #fff;
}
.quick-search {position: relative;}
</style>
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
                <li><a href="users/user_prescriptions.php">Prescriptions</a></li>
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

<section class="hero-section">
    <div class="container">
        <h1 class="hero-headline">Your Health, Simplified. Book Your Appointment Online.</h1>
        <p class="hero-subtext">Access top specialists across all departments. Check real-time availability and confirm your visit in just minutes.</p>
        <a href="users/specialties.php" class="btn btn-primary btn-cta">Book Appointment Now</a>
        <div class="quick-search">
    <input type="text" id="search-input" placeholder="Search Specialty or Doctor Name">
    <div id="search-results" class="search-dropdown" style="display:none;"></div>
</div>
    </div>
</section>

<main class="main-content">
    <div class="container">
        <!-- Featured specialties -->
        <section class="section featured-specialties">
            <h2>Our Key Medical Specialties</h2>
            <div class="specialty-grid">
                <a href="" class="specialty-card">
                    <img src="includes/images/cardiology.jpg" alt="Cardiology">
                    <h3>Cardiology</h3>
                    <p>Specialists in heart and vascular health.</p>
                </a>
                <a href="" class="specialty-card">
                    <img src="includes/images/pediatrics.jpg" alt="Pediatrics">
                    <h3>Pediatrics</h3>
                    <p>Compassionate care for children of all ages.</p>
                </a>
                <a href="" class="specialty-card">
                    <img src="includes/images/othopodics.jpg" alt="Orthopedics">
                    <h3>Orthopedics</h3>
                    <p>Bone, joint, and muscle disorder treatment.</p>
                </a>
                <a href="/specialties" class="specialty-card view-all">
                    <h3>View All</h3>
                    <p>Explore our full list of departments.</p>
                </a>
            </div>
        </section>

        <hr>

        <!-- Value props -->
        <section class="section value-props">
            <h2>Why Book Your Visit With Us?</h2>
            <div class="props-grid">
                <div class="value-prop-item">
                    <img src="includes/images/241.webp" alt="24/7 Access">
                    <h3>24/7 Access</h3>
                    <p>Book or manage appointments anytime, anywhere, day or night.</p>
                </div>
                <div class="value-prop-item">
                    <img src="includes/images/realtime.png" alt="Real-Time Availability">
                    <h3>Real-Time Availability</h3>
                    <p>See actual empty slots from top doctors and confirm instantly.</p>
                </div>
                <div class="value-prop-item">
                    <img src="includes/images/security-vs-privacy-n.webp" alt="Secure & Private">
                    <h3>Secure & Private</h3>
                    <p>Your health data and medical records are handled with the highest security.</p>
                </div>
            </div>
        </section>

        <hr>

        <!-- Featured doctors -->
       <?php
// Database connection
include 'includes/db/config2.php'; // replace with your DB connection

// Fetch top-rated doctors from the table
$sql = "SELECT doctor_id, first_name, last_name, title, specialty_id, consultation_fee, image_url 
        FROM doctors 
        ORDER BY rating DESC LIMIT 6"; // assuming you have a 'rating' column
$result = $conn->query($sql);
?>

<section class="section featured-doctors">
    <h2>Meet Our Top-Rated Doctors</h2>
    <div class="doctor-grid">
        <?php if($result && $result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): 
                $full_name = htmlspecialchars($row['first_name'] . ' ' . $row['last_name']);
                $specialty = htmlspecialchars($row['title']); // or map specialty_id to name
                $image = $row['image_url'] ?: 'includes/images/doc1.webp'; 
            ?>
            <div class="doctor-card">
                <img src="<?php echo $image; ?>" alt="<?php echo $full_name; ?>">
                <h4><?php echo $full_name; ?></h4>
                <p class="specialty"><?php echo $specialty; ?></p>
                <p class="rating">⭐⭐⭐⭐⭐</p> <!-- You can replace with dynamic rating if you have it -->
                <a href="users/doctor.php?id=<?php echo $row['doctor_id']; ?>" class="btn btn-secondary">View Profile</a>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No doctors found.</p>
        <?php endif; ?>
    </div>
</section>
    </div>
</main>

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
        <p>&copy; 2025 Health Connect(tripura). All rights reserved.</p>
        <div class="social-media">
            <a href="#"><img src="/img/icon-fb.svg" alt="Facebook"></a>
            <a href="#"><img src="/img/icon-x.svg" alt="Twitter/X"></a>
        </div>
    </div>
</footer>

<script>
const searchInput = document.getElementById('search-input');
const searchResults = document.getElementById('search-results');

searchInput.addEventListener('input', function(){
    let query = this.value.trim();
    if(query.length < 2){
        searchResults.style.display = 'none';
        return;
    }

    fetch('index.php?search_ajax=1&q=' + encodeURIComponent(query))
    .then(res => res.json())
    .then(data => {
        if(!data || data.length === 0){
            searchResults.innerHTML = '<div class="search-result-item">No results found</div>';
        } else {
            searchResults.innerHTML = data.map(item => `
                <div class="search-result-item" onclick="window.location.href='${item.type==='Doctor' ? 'users/doctor.php?id='+item.doctor_id : 'users/specialties.php?id='+item.specialty_id}'">
                    <strong>${item.title}</strong> <em>(${item.type})</em>
                </div>
            `).join('');
        }
        searchResults.style.display = 'block';
    })
    .catch(err => {
        console.error('Search AJAX error:', err);
        searchResults.style.display = 'none';
    });
});

// Close dropdown if clicking outside
document.addEventListener('click', function(e){
    if(!searchInput.contains(e.target) && !searchResults.contains(e.target)){
        searchResults.style.display = 'none';
    }
});
</script>

</body>
</html>