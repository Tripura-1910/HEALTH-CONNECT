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

// --- 2. Form Submission Handling ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Required fields
    $first_name         = trim($_POST['first_name']);
    $last_name          = trim($_POST['last_name']);
    $email              = trim($_POST['email']);
    $password           = $_POST['password'];
    $specialty_id       = $_POST['specialty_id'];
    $title              = trim($_POST['title'] ?? '');
    $bio                = trim($_POST['bio'] ?? '');
    $consultation_fee   = floatval($_POST['consultation_fee'] ?? 0);
    $phone_number       = trim($_POST['phone_number']);
    $availability_status= $_POST['availability_status'] ?? 'Available';
    
    // Validate required fields
    if (!$first_name || !$last_name || !$email || !$password || !$specialty_id || !$phone_number) {
        $_SESSION['register_error'] = "Please fill all required fields.";
        header("Location: doctor_registration.php");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['register_error'] = "Invalid email format.";
        header("Location: doctor_registration.php");
        exit();
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT doctor_id FROM doctors WHERE email = :email");
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        $_SESSION['register_error'] = "Email is already registered.";
        header("Location: doctor_registration.php");
        exit();
    }

    // Password hashing
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    // Handle Image Upload
    $image_url = null;
    if (isset($_FILES['image_url']) && $_FILES['image_url']['error'] === UPLOAD_ERR_OK) {
        $file_tmp   = $_FILES['image_url']['tmp_name'];
        $file_name  = basename($_FILES['image_url']['name']);
        $file_ext   = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed    = ['jpg','jpeg','png','webp'];

        if (!in_array($file_ext, $allowed)) {
            $_SESSION['register_error'] = "Invalid image type. Allowed: jpg, jpeg, png, webp.";
            header("Location: doctor_registration.php");
            exit();
        }

        // Rename file to avoid collisions
        $new_file_name = 'doctor_'.time().'_'.rand(1000,9999).'.'.$file_ext;
        $upload_dir = '../includes/images/'; // Ensure this folder exists with 755/775 permissions
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0775, true); }

        $destination = $upload_dir . $new_file_name;
        if (move_uploaded_file($file_tmp, $destination)) {
            $image_url = $destination;
        }
    }

    // Insert into database
    $insert_sql = "INSERT INTO doctors 
        (specialty_id, first_name, last_name, email, password, title, bio, consultation_fee, image_url, phone_number, availability_status)
        VALUES 
        (:specialty_id, :first_name, :last_name, :email, :password, :title, :bio, :consultation_fee, :image_url, :phone_number, :availability_status)";

    $stmt = $pdo->prepare($insert_sql);
    $stmt->execute([
        ':specialty_id' => $specialty_id,
        ':first_name' => $first_name,
        ':last_name' => $last_name,
        ':email' => $email,
        ':password' => $hashed_password,
        ':title' => $title,
        ':bio' => $bio,
        ':consultation_fee' => $consultation_fee,
        ':image_url' => $image_url,
        ':phone_number' => $phone_number,
        ':availability_status' => $availability_status
    ]);

    $_SESSION['register_success'] = "Doctor registered successfully!";
    header("Location: ../login.php");
    exit();
}
?>