<?php
session_start();
include("../includes/db/config2.php");

// Optional: restrict access if needed
// if(!isset($_SESSION['admin_id'])){
//     header('Location: login.php');
//     exit;
// }

// Fetch specialties for dropdown
$specialties = [];
$result = $conn->query("SELECT specialty_id, name FROM specialties ORDER BY name ASC");
if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){
        $specialties[] = $row;
    }
}

$message = '';

if(isset($_POST['submit'])){
    $specialty_id = $_POST['specialty_id'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $title = $_POST['title'];
    $bio = $_POST['bio'];
    $consultation_fee = $_POST['consultation_fee'];
    $phone_number = $_POST['phone_number'];
    $availability_status = $_POST['availability_status'];
    
    // Handle image upload
    $image_url = '';
    if(isset($_FILES['image_url']) && $_FILES['image_url']['error'] == 0){
        $ext = pathinfo($_FILES['image_url']['name'], PATHINFO_EXTENSION);
        $image_name = uniqid('doctor_').'.'.$ext;
        $upload_dir = '../includes/images/';
        if(!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        move_uploaded_file($_FILES['image_url']['tmp_name'], $upload_dir.$image_name);
        $image_url = '../includes/images/'.$image_name;
    }

    $created_at = date('Y-m-d H:i:s');

    $stmt = $conn->prepare("INSERT INTO doctors (specialty_id, first_name, last_name, email, password, title, bio, consultation_fee, phone_number, rating, availability_status, image_url, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?)");
    $stmt->bind_param("issssssdsiss", $specialty_id, $first_name, $last_name, $email, $password, $title, $bio, $consultation_fee, $phone_number, $availability_status, $image_url, $created_at);

    if($stmt->execute()){
        $message = "Doctor added successfully!";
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<title>Add Doctor - Health Connect</title>
<style>
 :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --light-bg: #f8f9fa;
            --white-bg: #ffffff;
            --header-height: 60px;
        }
 body { background-color: var(--light-bg); font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0;
    padding: 0;
    justify-content:center;
   
    min-height: 100vh }
        .admin-header { background-color: var(--white-bg); border-bottom: 1px solid #dee2e6; height: var(--header-height); }
        .nav-link { font-weight: 500; color: var(--secondary-color) !important; padding: 1.1rem 1rem; border-bottom: 3px solid transparent; }
        .nav-link.active-link { color: var(--primary-color) !important; border-bottom-color: var(--primary-color); }

.card {
    margin-top:20px;
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    width: 900px;
    display: flex;
    gap: 30px;
}

.bodymajor {
    padding:20px;
    margin:20px;
    justify-items:center;
}

.card h2 {
    width: 100%;
    text-align: center;
    margin-bottom: 20px;
    color: #2c3e50;
}

form {
    display: flex;
    flex-direction: column;
    flex: 1;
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
    background: #2980b9;
    color: #fff;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: 0.3s;
}

form button:hover {
    background: #1f618d;
}

.message {
    text-align: center;
    color: green;
    font-weight: bold;
    margin-bottom: 10px;
}

@media(max-width: 900px){
    .card {
        flex-direction: column;
        width: 90%;
    }
}
</style>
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
                 <li class="nav-item"><a class="nav-link" href="review_manage.php"><i class="fas fa-calendar-check"></i> Reviews</a></li>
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
        <h2>Add New Doctor</h2>
        <?php if($message != ''): ?>
            <p class="message"><?= $message ?></p>
        <?php endif; ?>
        <div class="form-left">
            <label for="specialty_id">Specialty</label>
            <select name="specialty_id" required>
                <option value="">Select Specialty</option>
                <?php foreach($specialties as $spec): ?>
                    <option value="<?= $spec['specialty_id'] ?>"><?= $spec['name'] ?></option>
                <?php endforeach; ?>
            </select>

            <label for="first_name">First Name</label>
            <input type="text" name="first_name" required>

            <label for="last_name">Last Name</label>
            <input type="text" name="last_name" required>

            <label for="email">Email</label>
            <input type="email" name="email" required>

            <label for="password">Password</label>
            <input type="password" name="password" required>
        </div>
        <div class="form-right">
            <label for="title">Title (Dr./Prof.)</label>
            <input type="text" name="title" required>

            <label for="bio">Bio</label>
            <textarea name="bio" rows="4"></textarea>

            <label for="consultation_fee">Consultation Fee</label>
            <input type="number" name="consultation_fee" step="0.01" required>

            <label for="phone_number">Phone Number</label>
            <input type="text" name="phone_number" required>

            <label for="availability_status">Availability Status</label>
            <select name="availability_status" required>
                <option value="1">Available</option>
                <option value="0">Unavailable</option>
            </select>

            <label for="image_url">Profile Image</label>
            <input type="file" name="image_url" accept="image/*">

            <button type="submit" name="submit">Add Doctor</button>
        </div>
    </form>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>