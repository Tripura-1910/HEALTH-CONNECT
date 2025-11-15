<?php
session_start();
include("../includes/db/config2.php");

// Optional: restrict access
// if(!isset($_SESSION['user_id'])){
//     header('Location: ../login.php');
//     exit;
// }

$message = '';

if(isset($_POST['submit'])){
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $phone_number = $_POST['phone_number'];
    $date_of_birth = $_POST['date_of_birth'];
    $address = $_POST['address'];
    $gender = $_POST['gender'];

    // Handle avatar upload
    $avatar_url = '';
    if(isset($_FILES['avatar_url']) && $_FILES['avatar_url']['error'] == 0){
        $ext = pathinfo($_FILES['avatar_url']['name'], PATHINFO_EXTENSION);
        $avatar_name = uniqid('patient_').'.'.$ext;
        $upload_dir = '../includes/images/';
        if(!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        move_uploaded_file($_FILES['avatar_url']['tmp_name'], $upload_dir.$avatar_name);
        $avatar_url = '../includes/images/'.$avatar_name;
    }

    $created_at = date('Y-m-d H:i:s');

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO patients (first_name, last_name, email, password, phone_number, date_of_birth, address, gender, avatar_url, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssss", $first_name, $last_name, $email, $password, $phone_number, $date_of_birth, $address, $gender, $avatar_url, $created_at);

    if($stmt->execute()){
        $message = "Patient added successfully!";
    } else {
        $message = "Error: ".$conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Patient - Health Connect</title>
<style>
     :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --light-bg: #f8f9fa;
            --white-bg: #ffffff;
            --header-height: 60px;
        }
body {
    font-family: Arial, sans-serif;
    background: #f5f5f5;
    margin: 0;
    padding: 0;
   
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}
 .admin-header { background-color: var(--white-bg); border-bottom: 1px solid #dee2e6; height: var(--header-height); }
        .nav-link { font-weight: 500; color: var(--secondary-color) !important; padding: 1.1rem 1rem; border-bottom: 3px solid transparent; }
        .nav-link.active-link { color: var(--primary-color) !important; border-bottom-color: var(--primary-color); }
.card {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    width: 900px;
    display: flex;
    gap: 30px;
}

.card h2 {
    width: 100%;
    text-align: center;
    margin-bottom: 20px;
    color: #2c3e50;
}

form {
    display: flex;
    flex-direction: row;
    flex: 1;
    gap: 20px;
}

.form-left, .form-right {
    display: flex;
    flex-direction: column;
    gap: 12px;
    flex: 1;
}

form label {
    font-weight: 600;
}

form input, form select, form textarea {
    padding: 10px;
    border-radius: 6px;
    border: 1px solid #ccc;
}

form button {
    margin-top: 20px;
    padding: 12px 20px;
    background: #27ae60;
    color: #fff;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: 0.3s;
}

form button:hover {
    background: #1e8449;
}

.message {
    text-align: center;
    color: green;
    font-weight: bold;
    margin-bottom: 10px;
}

.bodymajor
{
    justify-items:center;
    padding:20px;
    margin:20px;
}

@media(max-width: 900px){
    .card { flex-direction: column; width: 90%; }
}
</style>
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg admin-header sticky-top">
    <div class="container-fluid mx-4">
        <a class="navbar-brand fw-bold text-dark" href="#">Health Connect <span class="text-secondary">- Admin Panel</span></a>
        <div class="collapse navbar-collapse justify-content-center" id="navbarNav">
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="doctors.php"><i class="fas fa-user-md"></i> Doctors</a></li>
                <li class="nav-item"><a class="nav-link" href="patients.php"><i class="fas fa-users"></i> Patients</a></li>
                <li class="nav-item"><a class="nav-link" href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
            </ul>
        </div>

        <div class="d-flex align-items-center">
            <input type="search" class="form-control me-2" placeholder="Search doctor or patient...">
            <span class="navbar-text me-3 text-secondary">Admin</span>
                <a class="btn btn-outline-danger btn-sm" href="../logout.php" onclick="return confirm('Are you sure you wanna logout?');">Logout</a>
        </div>
    </div>
</nav>
<div class="bodymajor">
    <div class="card">
    <form method="POST" enctype="multipart/form-data">
        <h2>Add New Patient</h2>
        <?php if($message != ''): ?>
            <p class="message"><?= $message ?></p>
        <?php endif; ?>

        <div class="form-left">
            <label for="first_name">First Name</label>
            <input type="text" name="first_name" required>

            <label for="last_name">Last Name</label>
            <input type="text" name="last_name" required>

            <label for="email">Email</label>
            <input type="email" name="email" required>

            <label for="password">Password</label>
            <input type="password" name="password" required>

            <label for="phone_number">Phone Number</label>
            <input type="text" name="phone_number" required>
        </div>

        <div class="form-right">
            <label for="date_of_birth">Date of Birth</label>
            <input type="date" name="date_of_birth" required>

            <label for="gender">Gender</label>
            <select name="gender" required>
                <option value="">Select Gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
            </select>

            <label for="address">Address</label>
            <textarea name="address" rows="4" required></textarea>

            <label for="avatar_url">Avatar Image</label>
            <input type="file" name="avatar_url" accept="image/*">

            <button type="submit" name="submit">Add Patient</button>
        </div>
    </form>
</div>
</div>
</body>
</html>