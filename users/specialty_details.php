<?php
session_start();
include("../includes/db/config2.php");

if(!isset($_SESSION['user_id'])){
    header("location:../login.php");
    exit;

    
}

if (!isset($_GET['id'])) {
    die("Specialty not found.");
}

$specialty_id = intval($_GET['id']);

// Fetch specialty details
$stmt = $conn->prepare("SELECT * FROM specialties WHERE specialty_id=?");
$stmt->bind_param("i", $specialty_id);
$stmt->execute();
$specialty = $stmt->get_result()->fetch_assoc();

if (!$specialty) die("Specialty not found.");

// Handle appointment booking form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $patient_id = $_SESSION['user_id'] ?? null; // Assuming login system
    $doctor_id = $_POST['doctor_id'] ?? null; // If choosing doctor
    $date = $_POST['appointment_date'];
    $time = $_POST['appointment_time'];
    $purpose = $_POST['purpose_of_visit'];

    if ($patient_id && $date && $time && $purpose) {
        $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, purpose_of_visit, status, booked_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
        $stmt->bind_param("iisss", $patient_id, $doctor_id, $date, $time, $purpose);
        if ($stmt->execute()) {
            $success = "Appointment booked successfully!";
        } else {
            $error = "Error: " . $conn->error;
        }
    } else {
        $error = "Please fill all required fields.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
     <link rel="stylesheet" href="../includes/styles/style.css">
    <title><?php echo htmlspecialchars($specialty['name']); ?> - Details</title>
    <style>
        body { font-family: Arial; margin: 0; }
        .box1 {
            padding:20px;
            margin:20px;
        }
        .box { max-width: 600px; margin: auto; padding: 20px; border: 1px solid #ccc; border-radius: 8px; box-shadow: 0px 3px 7px rgba(0,0,0,0.6); }
        .success { color: green; }
        .error { color: red; }
        label { display: block; margin-top: 10px; }
        input, textarea, select { width: 100%; padding: 8px; margin-top: 5px; }
        button { margin-top: 15px; padding: 10px; background: #28a745; color: white; border: none; border-radius: 5px; }
        button:hover { background: #218838; }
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
   <div class="box1">
     <div class="box">
        <h2><?php echo htmlspecialchars($specialty['name']); ?></h2>
        <p><?php echo nl2br(htmlspecialchars($specialty['description'])); ?></p>

        <h3>Book Appointment</h3>
        <?php if(isset($success)) echo "<p class='success'>$success</p>"; ?>
        <?php if(isset($error)) echo "<p class='error'>$error</p>"; ?>

        <form method="POST">
            <label for="appointment_date">Appointment Date:</label>
            <input type="date" name="appointment_date" required>

            <label for="appointment_time">Appointment Time:</label>
            <input type="time" name="appointment_time" required>

            <label for="purpose_of_visit">Purpose of Visit:</label>
            <textarea name="purpose_of_visit" required></textarea>

            <!-- Doctor selection (optional if specialty has multiple doctors) -->
            <label for="doctor_id">Select Doctor (Optional):</label>
            <select name="doctor_id">
                <option value="">Any available</option>
                <?php
                $doctors = $conn->query("SELECT doctor_id, first_name FROM doctors WHERE specialty_id=$specialty_id");
                while($doc = $doctors->fetch_assoc()) {
                    echo "<option value='{$doc['doctor_id']}'>{$doc['first_name']}</option>";
                }
                ?>
            </select>

            <button type="submit">Book Appointment</button>
        </form>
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