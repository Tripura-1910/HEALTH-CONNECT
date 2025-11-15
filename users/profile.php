<?php
session_start();
require_once '../includes/db/config2.php';

// --- REQUIRE LOGIN (adjust to your auth system) ---
if (!isset($_SESSION['user_id'])) {
    // redirect to login if not logged in
    header('Location: ../login.php');
    exit;
}

$patient_id = (int) $_SESSION['user_id'];
$errors = [];
$success = '';

// Helper: sanitize text for output
function e($s) { return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// Handle POST update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // collect and trim inputs
    $first_name   = trim($_POST['first_name'] ?? '');
    $last_name    = trim($_POST['last_name'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $date_of_birth = trim($_POST['date_of_birth'] ?? '');
    $address      = trim($_POST['address'] ?? '');
    $gender       = trim($_POST['gender'] ?? '');
    $new_password = $_POST['new_password'] ?? ''; // do not trim password spaces if you don't want to

    // basic validation
    if ($first_name === '') $errors[] = 'First name is required.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if ($new_password !== '' && strlen($new_password) < 6) $errors[] = 'New password must be at least 6 characters.';

    // If no validation errors, update DB
    if (empty($errors)) {
        // Start building update query dynamically (so password only updated when provided)
        $fields = [];
        $params = [];
        $types  = '';

        $fields[] = "first_name = ?";
        $params[] = $first_name; $types .= 's';

        $fields[] = "last_name = ?";
        $params[] = $last_name; $types .= 's';

        $fields[] = "email = ?";
        $params[] = $email; $types .= 's';

        $fields[] = "phone_number = ?";
        $params[] = $phone_number; $types .= 's';

        $fields[] = "date_of_birth = ?";
        $params[] = ($date_of_birth === '' ? null : $date_of_birth); $types .= 's';

        $fields[] = "address = ?";
        $params[] = $address; $types .= 's';

        $fields[] = "gender = ?";
        $params[] = $gender; $types .= 's';

        if ($new_password !== '') {
            // hash the new password
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $fields[] = "password = ?";
            $params[] = $hash; $types .= 's';
        }

        // set updated_at
        $fields[] = "updated_at = NOW()";

        $sql = "UPDATE patients SET " . implode(', ', $fields) . " WHERE patient_id = ?";
        // prepare
        if ($stmt = $conn->prepare($sql)) {
            // bind params if any (filter out the 'updated_at' literal which has no placeholder)
            // params currently in $params; append patient_id
            $params[] = $patient_id;
            $types .= 'i';

            // Prepare bind_param call
            $bind_names[] = $types;
            for ($i = 0; $i < count($params); $i++) {
                $bind_names[] = &$params[$i];
            }
            // Use call_user_func_array for bind_param
            call_user_func_array(array($stmt, 'bind_param'), $bind_names);

            if ($stmt->execute()) {
                $success = 'Profile updated successfully.';
            } else {
                // handle duplicate email error
                if ($conn->errno === 1062) {
                    $errors[] = 'Email is already used by another account.';
                } else {
                    $errors[] = 'Database error: ' . $stmt->error;
                }
            }
            $stmt->close();
        } else {
            $errors[] = 'Failed to prepare statement: ' . $conn->error;
        }
    }
}

// Fetch current user data (always fetch fresh to display latest values)
$user = null;
$sql = "SELECT patient_id, first_name, last_name, email, phone_number, date_of_birth, address, gender,created_at FROM patients WHERE patient_id = ? LIMIT 1";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param('i', $patient_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res->fetch_assoc();
    $stmt->close();
}

if (!$user) {
    die("Patient not found.");
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>My Profile</title>
<link rel="stylesheet" href="../includes/styles/style.css">
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
/* Simple plain CSS — adjust to your theme */
:root{--max:900px;--accent:#2f8f6b}
body{font-family:system-ui,-apple-system,Segoe UI,Roboto,'Helvetica Neue',Arial;margin:0;background:#f6f7f9;color:#222}
.container1{max-width:var(--max);margin:0 auto;background:#fff;padding:20px;border-radius:8px;box-shadow:0 6px 18px rgba(0,0,0,.06)}
h1{margin-top:0;font-size:20px}
.form-row{display:flex;gap:12px;margin-bottom:12px}
.form-row .col{flex:1}
label{display:block;font-weight:600;margin-bottom:6px;font-size:13px}
input[type="text"],input[type="email"],input[type="date"],input[type="password"],select,textarea{
  width:100%;padding:10px;border:1px solid #d9dbe0;border-radius:6px;font-size:14px;background:#fff;
}
textarea{min-height:80px;resize:vertical}
.button{display:inline-block;padding:10px 14px;border-radius:8px;background:var(--accent);color:#fff;text-decoration:none;border:none;cursor:pointer}
.msg{padding:10px;border-radius:6px;margin-bottom:12px}
.error{background:#ffecec;color:#b00020;border:1px solid #f5c6c6}
.success{background:#ecfff4;color:#046b35;border:1px solid #c7efd6}
.small{font-size:13px;color:#666;margin-top:6px}
.meta{font-size:13px;color:#666;margin-bottom:10px}
.note{font-size:13px;color:#555;padding:8px;background:#fbfbfb;border-radius:6px;border:1px solid #eee;margin-bottom:12px}
@media (max-width:600px){.form-row{flex-direction:column}}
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
<div class="container1">
  <h1>My Profile</h1>

  <?php if (!empty($errors)): ?>
    <div class="msg error">
      <strong>There were problems:</strong>
      <ul style="margin:8px 0 0 18px;padding:0"><?php foreach ($errors as $er) echo '<li>'.e($er).'</li>'; ?></ul>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="msg success"><?php echo e($success); ?></div>
  <?php endif; ?>

  <div class="meta">Member since: <?php echo e($user['created_at']); ?></div>

  <form method="post" action="profile.php" autocomplete="off">
    <div class="form-row">
      <div class="col">
        <label for="first_name">First name</label>
        <input id="first_name" name="first_name" type="text" value="<?php echo e($user['first_name']); ?>" required>
      </div>
      <div class="col">
        <label for="last_name">Last name</label>
        <input id="last_name" name="last_name" type="text" value="<?php echo e($user['last_name']); ?>">
      </div>
    </div>

    <div class="form-row">
      <div class="col">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="<?php echo e($user['email']); ?>" required>
      </div>
      <div class="col">
        <label for="phone_number">Phone number</label>
        <input id="phone_number" name="phone_number" type="text" value="<?php echo e($user['phone_number']); ?>">
      </div>
    </div>

    <div class="form-row">
      <div class="col">
        <label for="date_of_birth">Date of birth</label>
        <input id="date_of_birth" name="date_of_birth" type="date" value="<?php echo e($user['date_of_birth']); ?>">
      </div>
      <div class="col">
        <label for="gender">Gender</label>
        <select id="gender" name="gender">
          <option value="">-- Select --</option>
          <option value="Male" <?php if($user['gender']=='Male') echo 'selected';?>>Male</option>
          <option value="Female" <?php if($user['gender']=='Female') echo 'selected';?>>Female</option>
          <option value="Other" <?php if($user['gender']=='Other') echo 'selected';?>>Other</option>
        </select>
      </div>
    </div>

    <div>
      <label for="address">Address</label>
      <textarea id="address" name="address"><?php echo e($user['address']); ?></textarea>
    </div>

    <div class="note">
      <strong>Change password</strong><br>
      Leave the "New password" field blank if you don't want to change your password.
    </div>

    <div class="form-row">
      <div class="col">
        <label for="new_password">New password</label>
        <input id="new_password" name="new_password" type="password" placeholder="•••••• (min 6 chars)">
      </div>
      <div class="col" style="align-self:end">
        <button type="submit" class="button">Save changes</button>
      </div>
    </div>

  </form>

  <div class="small"></div>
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