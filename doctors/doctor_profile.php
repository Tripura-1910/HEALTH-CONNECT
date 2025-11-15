<?php
session_start();
include 'doc_nav.php';

if(!isset($_SESSION['user_id'])){
    header('location:../login.php');
    exit;
}

$doctor_id = $_SESSION['user_id'];
include '../includes/db/config2.php';

$message = '';
$message_type = '';

// Fetch doctor details
$sql = "SELECT doctor_id, first_name, last_name, title, bio, consultation_fee, phone_number, email, image_url,availability_status FROM doctors WHERE doctor_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();

// Handle updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $conn->real_escape_string($_POST['first_name']);
    $last_name = $conn->real_escape_string($_POST['last_name']);
    $title = $conn->real_escape_string($_POST['title']);
    $bio = $conn->real_escape_string($_POST['bio']);
    $phone = $conn->real_escape_string($_POST['phone_number']);
    $email = $conn->real_escape_string($_POST['email']);
    $fee = (float)$_POST['consultation_fee'];
      $status = $conn->real_escape_string($_POST['status']);

    // Handle profile image upload
  if(isset($_FILES['image_url']) && $_FILES['image_url']['error'] == 0){
    $target_dir = "../includes/images/";
    $filename = time() . "_" . basename($_FILES['image_url']['name']);
    $target_file = $target_dir . $filename;

    if(move_uploaded_file($_FILES['image_url']['tmp_name'], $target_file)){
        // store *web path* in DB (relative to the project root)
        $image_url = "../includes/images/" . $filename;
    } else {
        $image_url = $doctor['image_url']; // fallback
    }
} else {
    $image_url = $doctor['image_url']; // fallback
}

    $update_sql = "UPDATE doctors SET first_name=?, last_name=?, title=?, bio=?, phone_number=?, email=?, consultation_fee=?, image_url=?,availability_status=? WHERE doctor_id=?";
    $stmt2 = $conn->prepare($update_sql);
    $stmt2->bind_param("sssssssssi", $first_name, $last_name, $title, $bio, $phone, $email, $fee, $image_url,$status, $doctor_id);

    if($stmt2->execute()){
        $message = "Profile updated successfully!";
        $message_type = "success";
        $stmt->execute();
        $doctor = $stmt->get_result()->fetch_assoc();
    } else {
        $message = "Error updating profile: " . $stmt2->error;
        $message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Doctor Profile Dashboard</title>
<style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; margin:0; }
    .container { max-width: 1000px; margin: 50px auto; display: flex; gap: 30px; flex-wrap: wrap; }
    .profile-card { flex: 1 1 300px; background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); text-align: center; }
    .profile-card img { width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 3px solid #007bff; margin-bottom: 15px; }
    .profile-card h2 { margin: 0; color: #2c3e50; }
    .profile-card p { color: #555; margin: 5px 0; font-size: 0.95em; }
    .edit-form { flex: 2 1 600px; background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
    h1 { margin-top: 0; color: #2c3e50; text-align: left; margin-bottom: 20px; }
    form { display: flex; flex-direction: column; gap: 15px; }
    label { font-weight: 600; color: #34495e; }
    input[type=text], input[type=email], input[type=number], textarea { padding: 10px; border-radius: 6px; border: 1px solid #ccc; font-size: 1em; width: 100%; }
    textarea { min-height: 100px; resize: vertical; }
    input[type=file] { font-size: 0.9em; }
    button { padding: 12px; border-radius: 6px; background: #007bff; color: #fff; border: none; cursor: pointer; font-size: 1em; width: 150px; }
    button:hover { background: #0056b3; }
    .message { padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: bold; }
    .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    @media (max-width: 900px){ .container{ flex-direction: column; } }
</style>
</head>
<body>

<div class="container">

    <!-- Profile Summary -->
    <div class="profile-card">
        <img src="<?php echo $doctor['image_url'] ?: 'includes/images/default-doctor.png'; ?>" alt="Profile Image">
        <h2><?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?></h2>
        <p><?php echo htmlspecialchars($doctor['title']); ?></p>
        <p><?php echo htmlspecialchars($doctor['email']); ?></p>
        <p><?php echo htmlspecialchars($doctor['phone_number']); ?></p>
        <p>Consultation Fee: ₹<?php echo number_format($doctor['consultation_fee'],2); ?></p>
          <p><?php echo htmlspecialchars($doctor['availability_status']); ?></p>
    </div>

    <!-- Edit Profile Form -->
    <div class="edit-form">
        <h1>Edit Profile</h1>
        <?php if($message): ?>
            <div class="message <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <label for="image_url">Change Profile Image</label>
            <input type="file" name="image_url" id="image_url">

            <label for="first_name">First Name</label>
            <input type="text" name="first_name" value="<?php echo htmlspecialchars($doctor['first_name']); ?>" required>

            <label for="last_name">Last Name</label>
            <input type="text" name="last_name" value="<?php echo htmlspecialchars($doctor['last_name']); ?>" required>

            <label for="title">Title / Specialty</label>
            <input type="text" name="title" value="<?php echo htmlspecialchars($doctor['title']); ?>" required>

            <label for="bio">Bio</label>
            <textarea name="bio"><?php echo htmlspecialchars($doctor['bio']); ?></textarea>

            <label for="phone_number">Phone Number</label>
            <input type="text" name="phone_number" value="<?php echo htmlspecialchars($doctor['phone_number']); ?>" required>

            <label for="email">Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($doctor['email']); ?>" required>

            <label for="consultation_fee">Consultation Fee</label>
            <input type="number" name="consultation_fee" value="<?php echo $doctor['consultation_fee']; ?>" step="0.01" required>
            
              <label for="status">Status Update</label>
            <input type="status" name="status" value="<?php echo htmlspecialchars($doctor['availability_status']); ?>" required>

            <button type="submit">Update Profile</button>
        </form>
    </div>

</div>

</body>
</html>