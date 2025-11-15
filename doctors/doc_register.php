<?php
session_start();

// --- 1. Database Configuration ---
$host = 'localhost';
$db   = 'health';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// --- 2. Fetch specialties dynamically ---
try {
    $stmt = $pdo->query("SELECT specialty_id, name FROM specialties ORDER BY name ASC");
    $specialties = $stmt->fetchAll();
} catch (\PDOException $e) {
    $specialties = [];
    $_SESSION['register_error'] = "Failed to load specialties.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Doctor Registration - Health Connect</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
:root {
    --primary-color: #8b5cf6;
    --accent-color: #ec4899;
    --secondary-color: #3b82f6;
    --text-color: #fff;
    --shadow-md: rgba(0,0,0,0.2) 0px 4px 12px;
    --transition: 0.3s ease-in-out;
}
* { margin:0; padding:0; box-sizing:border-box; font-family: 'Inter', sans-serif; }
html, body { height:100%; overflow:hidden; }

/* Animated Background */
.bg-animation {
    position: fixed; top:0; left:0; width:100%; height:100%;
    background: linear-gradient(120deg, var(--primary-color), var(--accent-color), var(--secondary-color), var(--primary-color));
    background-size: 400% 400%;
    animation: gradientMove 12s ease infinite;
    z-index: -1;
}
@keyframes gradientMove {
    0%{background-position:0% 50%;}
    50%{background-position:100% 50%;}
    100%{background-position:0% 50%;}
}

/* Form Container */
.registration-container {
    position: absolute;
    top:50%; left:50%;
    transform: translate(-50%, -50%);
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(14px);
    padding:25px;
    max-width:380px;
    width:90%;
    border-radius:16px;
    box-shadow: var(--shadow-md);
    text-align:center;
    color: var(--text-color);
    display: flex;
    flex-direction: column;
    gap:12px;
    overflow-y: auto;
    max-height:90vh;
    animation: slideUp 0.8s ease forwards;
    opacity: 0;
}
@keyframes slideUp {
    from {opacity:0; transform: translate(-50%, -60%);}
    to {opacity:1; transform: translate(-50%, -50%);}
}
.registration-container h2 { font-size:20px; margin-bottom:10px; font-weight:600; }

/* Form Fields */
.form-group { width:100%; text-align:left; }
.form-group label { display:block; margin-bottom:5px; font-weight:500; font-size:14px; }
.form-group input,
.form-group select,
.form-group textarea {
    width:100%;
    padding:10px 12px;
    border-radius:10px;
    border:none;
    outline:none;
    font-size:14px;
    transition: var(--transition);
}
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus { box-shadow: 0 0 0 2px var(--accent-color); }

/* Button */
.btn-primary {
    background: var(--accent-color);
    color:#fff;
    padding:12px 0;
    width:100%;
    border:none;
    border-radius:10px;
    font-size:15px;
    font-weight:600;
    cursor:pointer;
    transition: var(--transition);
}
.btn-primary:hover { background: var(--secondary-color); }

/* Links */
.registration-container p { margin-top:5px; font-size:13px; text-align:center; }
.registration-container a { color:#fff; text-decoration:underline; }
.registration-container a:hover { color: var(--accent-color); }

/* Error message */
.error-msg {
    background: rgba(255,0,80,0.2);
    padding:8px;
    border-radius:8px;
    font-size:13px;
    text-align:center;
}

/* Scrollbar */
.registration-container::-webkit-scrollbar { width:6px; }
.registration-container::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.3); border-radius:3px; }
.registration-container::-webkit-scrollbar-track { background: transparent; }

/* Responsive */
@media(max-width:480px){
    .registration-container { padding:20px; border-radius:12px; }
    .registration-container h2 { font-size:18px; }
}
</style>
</head>
<body>

<div class="bg-animation"></div>

<div class="registration-container">
    <h2>Doctor Registration</h2>

    <?php if(isset($_SESSION['register_error'])): ?>
        <div class="error-msg"><?= $_SESSION['register_error']; unset($_SESSION['register_error']); ?></div>
    <?php endif; ?>

    <form action="doctor_register_process.php" method="POST" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:12px;">
        
        <div class="form-group">
            <label for="first_name">First Name *</label>
            <input type="text" id="first_name" name="first_name" required>
        </div>

        <div class="form-group">
            <label for="last_name">Last Name *</label>
            <input type="text" id="last_name" name="last_name" required>
        </div>

        <div class="form-group">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" required minlength="8">
        </div>

        <div class="form-group">
            <label for="specialty_id">Specialty *</label>
            <select id="specialty_id" name="specialty_id" required>
                <option value="" disabled selected>Select Specialty</option>
                <?php foreach($specialties as $specialty): ?>
                    <option value="<?= $specialty['specialty_id'] ?>"><?= htmlspecialchars($specialty['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="title">Title / Designation</label>
            <input type="text" id="title" name="title">
        </div>

        <div class="form-group">
            <label for="bio">Biography</label>
            <textarea id="bio" name="bio" rows="3"></textarea>
        </div>

        <div class="form-group">
            <label for="consultation_fee">Consultation Fee ($)</label>
            <input type="number" id="consultation_fee" name="consultation_fee" min="0">
        </div>

        <div class="form-group">
            <label for="phone_number">Phone Number *</label>
            <input type="tel" id="phone_number" name="phone_number" required>
        </div>

        <div class="form-group">
            <label for="availability_status">Availability Status</label>
            <select id="availability_status" name="availability_status">
                <option value="Available">Available</option>
                <option value="Not Available">Not Available</option>
            </select>
        </div>

        <div class="form-group">
            <label for="image_url">Profile Image</label>
            <input type="file" id="image_url" name="image_url" accept="image/*">
        </div>

        <button type="submit" class="btn-primary">Register Doctor</button>
        <p>Already have an account? <a href="../login.php">Login here</a>.</p>
    </form>
</div>

</body>
</html>