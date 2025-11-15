<?php
session_start();

// Database config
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_name = trim($_POST['admin_name']);
    $email      = trim($_POST['email']);
    $password   = $_POST['password'];

    // Validate required fields
    if (!$admin_name || !$email || !$password) {
        $_SESSION['register_error'] = "Please fill all required fields.";
        header("Location: admin_register.php");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['register_error'] = "Invalid email format.";
        header("Location: admin_register.php");
        exit();
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT admin_id FROM admins WHERE email = :email");
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        $_SESSION['register_error'] = "Email is already registered.";
        header("Location: admin_register.php");
        exit();
    }

    // Password hashing
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    // Insert into database
    $insert_sql = "INSERT INTO admins (admin_name, email, password, created_at)
                   VALUES (:admin_name, :email, :password, NOW())";
    $stmt = $pdo->prepare($insert_sql);
    $stmt->execute([
        ':admin_name' => $admin_name,
        ':email'      => $email,
        ':password'   => $hashed_password,
    ]);

    $_SESSION['register_success'] = "Admin registered successfully!";
    header("Location: ../login.php");
    exit();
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
    <h2>Admin Registration</h2>

    <?php if(isset($_SESSION['register_error'])): ?>
        <div class="error-msg"><?= $_SESSION['register_error']; unset($_SESSION['register_error']); ?></div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:12px;">
        
        <div class="form-group">
            <label for="admin_name">Admin Name *</label>
            <input type="text" id="admin_name" name="admin_name" required>
        </div>

      

        <div class="form-group">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="form-group">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" required minlength="8">
        </div>

      

      

        

        <button type="submit" class="btn-primary">Register Admin</button>
        <p>Already have an account? <a href="../login.php">Login here</a>.</p>
    </form>
</div>

</body>
</html>