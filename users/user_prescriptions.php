<?php
session_start();
include("../includes/db/config2.php");

if (!isset($_SESSION['user_id'])) {
    die("Access denied. Please login.");
}

$patient_id = $_SESSION['user_id'];

// Fetch prescriptions with doctor name
$sql = "SELECT pn.note_text, pn.created_at, d.first_name , d.last_name AS doctor_name
        FROM patient_notes pn
        JOIN doctors d ON d.doctor_id = pn.doctor_id
        WHERE pn.patient_id = ?
        ORDER BY pn.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Prescriptions</title>
    <link rel="stylesheet" href="../includes/styles/style.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f8fafc;
            margin: 0;
            padding: 0;
        }
        .con {
            padding:30px;
        }

        .containe {
            max-width: 800px;
            margin: auto;
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
            font-size: 28px;
            color: #1a3b5d;
        }

        .prescription-card {
            background: white;
            padding: 20px;
            border-radius: 14px;
            margin-bottom: 18px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.07);
            border: 1px solid #eef1f5;
            transition: 0.2s;
        }

        .prescription-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.10);
        }

        .doctor {
            font-size: 15px;
            font-weight: 600;
            color: #00826c;
            margin-bottom: 8px;
        }

        .note-text {
            font-size: 17px;
            white-space: pre-line;
            margin-bottom: 12px;
        }

        .date {
            font-size: 13px;
            color: #777;
        }

        .empty {
            text-align: center;
            margin-top: 40px;
            font-size: 18px;
            color: #999;
        }

        .header-bar {
            padding: 10px 0;
            text-align: right;
        }

        .print-btn {
            padding: 8px 12px;
            background: #0d6efd;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
        }

        @media(max-width: 600px) {
            .prescription-card { padding: 15px; }
            h2 { font-size: 24px; }
        }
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

<div class="con">
    <div class="containe">
    <div class="header-bar">
        <a class="print-btn" onclick="window.print()">🖨 Print</a>
    </div>
    <h2>My Prescription Notes</h2>

    <?php if ($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
            <div class="prescription-card">
                <div class="doctor">👨‍⚕ Prescribed by: <?= htmlspecialchars($row["first_name"]) ?> <?= htmlspecialchars($row["doctor_name"]) ?></div>
                <div class="note-text"><?= nl2br(htmlspecialchars($row["note_text"])) ?></div>
                <div class="date">🗓 <?= $row["created_at"] ?></div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty">You have no prescriptions yet.</div>
    <?php endif; ?>
</div>
                    </div>

</body>
</html>