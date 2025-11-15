<?php
include ("../includes/db/config2.php");
$doctor_id = $_SESSION['user_id'];

$sql = "SELECT doctor_id, first_name, last_name, title, bio, consultation_fee, phone_number, email, image_url FROM doctors WHERE doctor_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Doctor Panel</title>
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: #f9f9f9;
    }

    /* Navbar */
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #0062cc;
      color: white;
      padding: 14px 25px;
      box-shadow: 0 3px 8px rgba(0,0,0,0.2);
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .navbar .logo {
      font-size: 20px;
      font-weight: bold;
      letter-spacing: 1px;
    }

    .navbar ul {
      list-style: none;
      display: flex;
      gap: 20px;
      margin: 0;
      padding: 0;
    }

    .navbar ul li a {
      text-decoration: none;
      color: white;
      font-size: 16px;
      font-weight: 500;
      transition: 0.3s;
      padding: 6px 12px;
      border-radius: 6px;
    }

    .navbar ul li a:hover {
      background: rgba(255, 255, 255, 0.25);
    }

    .profile {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .profile img {
      width: 35px;
      height: 35px;
      border-radius: 50%;
      border: 2px solid white;
    }

    .profile span {
      font-size: 14px;
      font-weight: 500;
    }

    /* Mobile Menu */
    @media (max-width: 768px) {
      .navbar {
        flex-wrap: wrap;
      }

      .navbar ul {
        flex-direction: column;
        width: 100%;
        display: none;
        background: #0056b3;
        padding: 10px 0;
      }

      .navbar ul.show {
        display: flex;
      }

      .menu-toggle {
        font-size: 22px;
        cursor: pointer;
        display: block;
      }
    }

    @media (width>700px) {
      .menu-toggle {
        display:none;
      }
    }
  </style>
</head>
<body>

  <div class="navbar">
    <div class="logo">🏥 Doctor Panel</div>
    <span class="menu-toggle" onclick="toggleMenu()">☰</span>
    <ul id="menu">
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="appointments.php">Appointments</a></li>
      <li><a href="availability.php">Availability</a></li>
      <li><a href="patients.php">Patients</a></li>
     <li><a href="../logout.php" onclick="return confirm('Do you want to logout?');">Logout</a></li>
    </ul>
    <div class="profile">
    <a href="doctor_profile.php"> <img src="<?php echo $doctor['image_url'] ?: 'includes/images/default-doctor.png'; ?>" alt="Profile Image"></a>
       
      <span><?php  ?></span>
    </div>
  </div>

  <script>
    function toggleMenu() {
      document.getElementById("menu").classList.toggle("show");
    }
  </script>

</body>
</html>
