<?php
// forgot_password.php
session_start();
$message = $_SESSION['fp_msg'] ?? '';
unset($_SESSION['fp_msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Forgot Password - HEALTH CONNECT</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #43cea2, #185a9d);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .card {
             width: 380px; background: rgba(255,255,255,0.15);
      padding: 35px; border-radius: 15px;
      backdrop-filter: blur(10px);
      box-shadow: 0 8px 25px rgba(0,0,0,0.2);
      color: #fff;
      animation: fadeIn 1s ease;
        }

         @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px);}
      to { opacity: 1; transform: translateY(0);}
    }

        .card h1 {
            text-align: center; 
            margin-bottom: 25px; 
            font-weight: 600;
            font-size:25px;
        }

        .message {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
        }
        .success { background:#eafaf1; color:#2e7d32; border:1px solid #c8e6c9;}
        .error   { background:#fff0f0; color:#c62828; border:1px solid #f4c7c7;}

        form {
            text-align: left;
        }

        label {
            font-size: 14px;
            font-weight: 600;
            color: #fefdfdff;
            margin-bottom: 5px;
            display: block;
        }

        input[type="text"], input[type="email"], input[type="password"] {
            width: 95%;
            padding: 10px;
            margin-bottom: 12px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 14px;
            background: #fafafa;
            outline:none;
        }

        input[type="submit"] {
           width: 100%; padding: 12px;
      background: #004d40; border: none;
      color: #fff; font-weight: 600; border-radius: 8px;
      cursor: pointer; transition: all 0.3s ease;
        }

        input[type="submit"]:hover {
              background: #00796b;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }

        .note {
            margin-top: 15px;
            font-size: 14px;
            color: #060606ff;
            text-align: center;
        }

        .links {
            margin-top: 15px;
            font-size: 13px;
            text-align: center;
        }

        .links a {
            color: #f5f8faff;
            text-decoration: none;
            font-weight: 400;
        }

        .links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="card">
    <h1>HEALTH CONNECT<br>🔑Forgot Password</h1>

    <?php if ($message): ?>
        <div class="message <?php echo (strpos($message, 'Success') !== false) ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="post" action="process_forgot.php" autocomplete="off">
       

        <label for="email">Registered Email:</label>
        <input type="email" id="email" name="email" required>

        <label for="password">New Password:</label>
        <input type="password" id="password" name="password" minlength="6" required>

        <label for="confirm_password">Confirm New Password:</label>
        <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>

        <input type="submit" value="Reset Password">
    </form>

    <div class="links">
        <a href="login.php">Back to Login</a> | 
        <a href="register.php">Register</a>
    </div>

    <p class="note">Enter the same name and email you used when creating your account.</p>
</div>

</body>
</html>