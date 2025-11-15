<?php
// process_forgot.php
session_start();
// include DB config (change path if needed)
include("includes/db/config2.php");

// helper to redirect back with message
function redirect_with($msg) {
    $_SESSION['fp_msg'] = $msg;
    header("Location: forgot_password.php");
    exit;
}

// basic POST validation
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_with("Invalid request method.");
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if (!$email || !$password || !$confirm) {
    redirect_with("Please fill all fields.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_with("Invalid email format.");
}

if ($password !== $confirm) {
    redirect_with("Passwords do not match.");
}

if (strlen($password) < 6) {
    redirect_with("Password must be at least 6 characters long.");
}

// secure hash
$hashed = password_hash($password, PASSWORD_DEFAULT);

// Tables and respective columns
$tables = [
    'admins' => ['id_col' => 'admin_id', 'email_col' => 'email', 'password_col' => 'password'],
    'doctors' => ['id_col' => 'doctor_id', 'email_col' => 'email', 'password_col' => 'password'],
    'patients' => ['id_col' => 'patient_id', 'email_col' => 'email', 'password_col' => 'password']
];

// iterate tables and attempt to find user
$found = false;
foreach ($tables as $table => $cfg) {
    $sql_check = "SELECT {$cfg['id_col']} FROM {$table} WHERE {$cfg['email_col']} = ? LIMIT 1";
    if ($stmt = $conn->prepare($sql_check)) {
        $stmt->bind_param('s', $email);
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            if ($res && $res->num_rows === 1) {
                $row = $res->fetch_assoc();
                $user_id = $row[$cfg['id_col']];

                // Update password for this row
                $sql_upd = "UPDATE {$table} SET {$cfg['password_col']} = ? WHERE {$cfg['id_col']} = ? LIMIT 1";
                if ($upd = $conn->prepare($sql_upd)) {
                    $upd->bind_param('si', $hashed, $user_id);
                    if ($upd->execute()) {
                        $upd->close();
                        $stmt->close();
                        $found = true;
                        redirect_with("Success: Password updated for account in '{$table}'.");
                    } else {
                        $upd->close();
                        $stmt->close();
                        redirect_with("Failed to update password (DB error).");
                    }
                } else {
                    $stmt->close();
                }
            }
            $res->close();
        }
        $stmt->close();
    }
}

// If we reach here, no matching account found
redirect_with("No account matched that email. Please check the value and try again.");
?>