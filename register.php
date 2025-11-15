<?php
session_start();

// --- 1. Database Configuration ---
$host = 'localhost';
$db   = 'health'; // REPLACE WITH YOUR ACTUAL DATABASE NAME
$user = 'root';     // REPLACE WITH YOUR ACTUAL DB USER
$pass = ''; // REPLACE WITH YOUR ACTUAL DB PASSWORD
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
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}


// --- 2. Process Form Submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Check for required fields
    if (empty($_POST['first_name']) || empty($_POST['last_name']) || empty($_POST['email']) || empty($_POST['phone_number']) || empty($_POST['password'])) {
        die("Error: Please fill in all required fields.");
    }
    
    // Sanitize and validate inputs
    $firstName      = filter_input(INPUT_POST, 'first_name', FILTER_SANITIZE_SPECIAL_CHARS);
    $lastName       = filter_input(INPUT_POST, 'last_name', FILTER_SANITIZE_SPECIAL_CHARS);
    $email          = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $phoneNumber    = filter_input(INPUT_POST, 'phone_number', FILTER_SANITIZE_SPECIAL_CHARS);
    $password       = $_POST['password']; // Will be hashed below
    $gender = filter_input(INPUT_POST,'gender',FILTER_SANITIZE_SPECIAL_CHARS);
    // Optional fields
    $dob            = filter_input(INPUT_POST, 'date_of_birth', FILTER_SANITIZE_SPECIAL_CHARS);
    $address        = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_SPECIAL_CHARS);
   
    if (!$email) {
        die("Error: Invalid email format.");
    }

    // Hash the password for security (CRITICAL STEP)
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // --- 3. SQL Insertion ---
    $sql = "INSERT INTO patients (
                first_name, last_name, email, password,gender, phone_number, date_of_birth, address
            ) VALUES (
                :firstName, :lastName, :email, :passwordHash,:gender, :phoneNumber, :dob, :address
            )";

    try {
        $stmt = $pdo->prepare($sql);
        
        $stmt->bindParam(':firstName', $firstName);
        $stmt->bindParam(':lastName', $lastName);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':passwordHash', $passwordHash);
        $stmt->bindParam(':gender', $gender);
        $stmt->bindParam(':phoneNumber', $phoneNumber);
        $stmt->bindParam(':dob', $dob);
        $stmt->bindParam(':address', $address);
        

        $stmt->execute();
        
        // Registration Successful!
        $patientId = $pdo->lastInsertId();
        
        // Start a session and redirect the user
        session_start();
        $_SESSION['user_id'] = $patientId;
        $_SESSION['user_email'] = $email;
        $_SESSION['message'] = "Registration successful! Welcome to the system.";

        header("Location:index.php"); // Redirect to the user dashboard
        exit();

    } catch (\PDOException $e) {
        // Check for specific error, like duplicate email (UNIQUE constraint violation)
        if ($e->getCode() == 23000) { 
             die("Error: This email address is already registered.");
        }
        // General database error
        die("A database error occurred during registration: " . $e->getMessage());
    }

} 
?>








<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Patient Registration - Health Connect</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">

<style>
:root {
    --primary-color: #8b5cf6;
    --accent-color: #1fd2c0ff;
    --secondary-color: #9a92f8ff;
    --text-color: #fff;
     --shadow-md: rgba(0,0,0,0.2) 0px 4px 12px;
    --transition: 0.3s ease-in-out;
}

* { margin:0; padding:0; box-sizing:border-box; font-family: 'Inter', sans-serif; }
html, body { height:100%; overflow:hidden; }

/* Animated Gradient Background */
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

/* Registration Form Container - Vertical Style */
.registration-container {
    position: absolute;
    top:50%; left:50%;
    transform: translate(-50%, -50%);
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(14px);
    padding:25px 25px;
    max-width:350px;
    width:90%;
    border-radius:16px;
    box-shadow: var(--shadow-md);
    text-align:center;
    color: var(--text-color);
    display: flex;
    flex-direction: column;
    gap:15px; /* Space between each field */
    overflow-y: auto;
    max-height:90vh;
    animation: slideUp 0.8s ease forwards;
    opacity: 0;
}

@keyframes slideUp {
    from {opacity:0; transform: translate(-50%, -60%);}
    to {opacity:1; transform: translate(-50%, -50%);}
}

.registration-container h2 {
    font-size:20px;
    margin-bottom:10px;
    font-weight:600;
    text-align:center;
}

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

/* Error placeholder */
.error-msg {
    background: rgba(255,0,80,0.2);
    padding:8px;
    border-radius:8px;
    font-size:13px;
    text-align:center;
}

/* Scrollbar for vertical overflow */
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
    <h2>New Patient Registration</h2>

    <?php if(isset($_SESSION['register_error'])): ?>
        <div class="error-msg"><?= $_SESSION['register_error']; unset($_SESSION['register_error']); ?></div>
    <?php endif; ?>

    <form action="" method="POST" style="display:flex; flex-direction:column; gap:12px;">
        <div class="form-group">
            <label for="first_name">First Name *</label>
            <input type="text" id="first_name" name="first_name" required>
        </div>

        <div class="form-group">
            <label for="last_name">Last Name *</label>
            <input type="text" id="last_name" name="last_name" required>
        </div>

        <div class="form-group">
            <label for="dob">Date of Birth</label>
            <input type="date" id="dob" name="date_of_birth">
        </div>

        <div class="form-group">
            <label for="gender">Gender</label>
            <select id="gender" name="gender">
                <option value="" selected disabled>Select Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
                <option value="Prefer Not To Say">Prefer Not To Say</option>
            </select>
        </div>

        <div class="form-group">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="form-group">
            <label for="phone">Phone Number *</label>
            <input type="tel" id="phone" name="phone_number" required>
        </div>

        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" required minlength="8">
        </div>

        <div class="form-group">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="2"></textarea>
        </div>

        <button type="submit" class="btn-primary">Register Account</button>

        <p>* Indicates a required field.</p>
        <p>Already have an account? <a href="login.php">Login here</a>.</p>
    </form>
</div>

</body>
</html>