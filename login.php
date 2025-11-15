<?php
session_start();

// --- 1. Database Configuration (Your actual credentials) ---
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

// --- 2. Login logic remains the same ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'];

    if (!$email || empty($password)) {
        $_SESSION['login_error'] = "Please enter a valid email and password.";
        header("Location:login.php");
        exit();
    }
    
    $user_roles = [
        'admins' => ['table' => 'admins', 'id_col' => 'admin_id', 'dashboard' => 'admin/dashboard.php', 'role' => 'admin'],
        'doctors' => ['table' => 'doctors', 'id_col' => 'doctor_id', 'dashboard' => 'doctors/dashboard.php', 'role' => 'doctor'],
        'patients' => ['table' => 'patients', 'id_col' => 'patient_id', 'dashboard' => 'index.php', 'role' => 'patient'],
    ];

    $authenticated = false;
    
    foreach ($user_roles as $role_key => $details) {
        $sql = "SELECT {$details['id_col']}, password FROM {$details['table']} WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user[$details['id_col']];
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = $details['role'];
          

            header("Location: " . $details['dashboard']);
            $authenticated = true;
            exit();
        }
    }

    if (!$authenticated) {
        $_SESSION['login_error'] = "Invalid email or password.";
        header("Location:login.php");
        exit();
    }
} 
?>



<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Health Connect</title>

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

/* --- Animated Background --- */
.bg-animation {
    position: fixed;
    top:0; left:0;
    width:100%; height:100%;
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

/* --- Login Container --- */
.login-container {
    position: absolute;
    top:50%; left:50%;
    transform: translate(-50%, -50%);
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(16px);
    padding:50px;
    max-width:400px;
    width: 90%;
    border-radius:20px;
    box-shadow: var(--shadow-md);
    text-align:center;
    color: var(--text-color);
    animation: slideUp 0.8s ease forwards;
    opacity: 0;
}

@keyframes slideUp {
    from {opacity:0; transform: translate(-50%, -60%);}
    to {opacity:1; transform: translate(-50%, -50%);}
}

.login-container h2 {
    font-size:28px;
    margin-bottom:30px;
    font-weight:600;
}

/* --- Form Styles --- */
.form-group { margin-bottom:20px; text-align:left; }
.form-group label { display:block; margin-bottom:6px; font-weight:500; }
.form-group input {
    width:100%;
    padding:12px 16px;
    border-radius:12px;
    border:none;
    outline:none;
    font-size:16px;
    transition: var(--transition);
}
.form-group input:focus { box-shadow: 0 0 0 2px var(--accent-color); }

/* --- Button --- */
.btn-primary {
    background: var(--accent-color);
    color:#fff;
    padding:14px 0;
    width:100%;
    border:none;
    border-radius:12px;
    font-size:16px;
    font-weight:600;
    cursor:pointer;
    transition: var(--transition);
}
.btn-primary:hover { background: var(--secondary-color); }

/* --- Links --- */
.login-container p { margin-top:15px; font-size:14px; }
.login-container a { color:#fff; text-decoration:underline; transition: var(--transition); }
.login-container a:hover { color: var(--accent-color); }

/* --- Error message --- */
.login-container .error-msg {
    background: rgba(255,0,80,0.2);
    padding:10px;
    border-radius:10px;
    margin-bottom:15px;
    font-size:14px;
}

/* --- Responsive --- */
@media(max-width:480px){
    .login-container { padding:30px; border-radius:16px; }
    .login-container h2 { font-size:24px; }
}
</style>
</head>

<body>
<div class="bg-animation"></div>

<div class="login-container">
    <h2>Sign In</h2>

    <?php if(isset($_SESSION['login_error'])): ?>
        <div class="error-msg"><?= $_SESSION['login_error']; unset($_SESSION['login_error']); ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="you@example.com" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="" required>
        </div>

        <button type="submit" class="btn-primary">Login</button>

        <p>New patient? <a href="register.php">Register</a></p>
         <p>New doctor? <a href="doctors/doc_register.php">Register</a></p>
        <p><a href="forgot_password.php">Forgot Password?</a></p>
    </form>
</div>

</body>
</html>