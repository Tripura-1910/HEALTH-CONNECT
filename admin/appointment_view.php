<?php
session_start();
include("../includes/db/config2.php");

// fallback mysqli connection if config2.php didn't set $conn
if (!isset($conn) || !($conn instanceof mysqli)) {
    $db_host = 'localhost';
    $db_user = 'root';
    $db_pass = '';
    $db_name = 'health';
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    if ($conn->connect_errno) die("DB connect failed: " . $conn->connect_error);
}

function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// get appointment_id
$appointment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($appointment_id <= 0) {
    header("Location: appointments.php");
    exit;
}

// fetch appointment with patient & doctor
$sql = "SELECT a.*, 
               p.first_name AS patient_fname, p.last_name AS patient_lname,
               d.title AS doctor_title, d.first_name AS doctor_fname, d.last_name AS doctor_lname
        FROM appointments a
        JOIN patients p ON a.patient_id = p.patient_id
        JOIN doctors d ON a.doctor_id = d.doctor_id
        WHERE a.appointment_id = ? LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $appointment_id);
$stmt->execute();
$res = $stmt->get_result();
$appointment = $res->fetch_assoc();
$stmt->close();

if (!$appointment) {
    $_SESSION['flash_error'] = "Appointment not found.";
    header("Location: appointments.php");
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Appointment - Health Connect</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root{--primary-color:#007bff;--light-bg:#f8f9fa;}
body{background:var(--light-bg);font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;}
.card{border:none;border-radius:.5rem;box-shadow:0 0.125rem 0.25rem rgba(0,0,0,0.075);}
</style>
</head>
<body>

<nav class="navbar admin-header sticky-top bg-white border-bottom">
    <div class="container-fluid mx-4 d-flex justify-content-between align-items-center">
        <div><a class="navbar-brand fw-bold text-dark" href="dashboard.php">Health Connect - Admin</a></div>
        <div class="d-flex">
            <a class="btn btn-outline-primary btn-sm me-2" href="appointment_edit.php?id=<?php echo $appointment_id; ?>"><i class="fas fa-edit"></i> Edit</a>
            <a class="btn btn-outline-danger btn-sm" href="appointments.php">Back</a>
        </div>
    </div>
</nav>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-8">
            <div class="card p-3 mb-4">
                <h4 class="mb-3">Appointment Details</h4>
                <div class="mb-2"><strong>Appointment ID:</strong> <?php echo (int)$appointment['appointment_id']; ?></div>
                <div class="mb-2"><strong>Patient:</strong> <?php echo e($appointment['patient_fname'] . ' ' . $appointment['patient_lname']); ?></div>
                <div class="mb-2"><strong>Doctor:</strong> <?php echo e($appointment['doctor_title'] . ' ' . $appointment['doctor_fname'] . ' ' . $appointment['doctor_lname']); ?></div>
                <div class="mb-2"><strong>Date & Time:</strong> <?php echo e(date('M d, Y', strtotime($appointment['appointment_date'])) . ' at ' . date('h:i A', strtotime($appointment['appointment_time']))); ?></div>
                <div class="mb-2"><strong>Status:</strong> 
                    <?php 
                        $status_class = strtolower($appointment['status']);
                        $badge_color = 'secondary';
                        if($status_class=='approved') $badge_color='success';
                        elseif($status_class=='pending') $badge_color='warning';
                        elseif($status_class=='completed') $badge_color='primary';
                        echo '<span class="badge bg-'.$badge_color.'">'.e($appointment['status']).'</span>';
                    ?>
                </div>
                <div class="mb-2"><strong>Purpose of Visit:</strong> <?php echo e($appointment['purpose_of_visit']); ?></div>
                <div class="mb-2"><strong>Updated At:</strong> <?php echo e(!empty($appointment['updated_at']) ? date('M d, Y h:i A', strtotime($appointment['updated_at'])) : '—'); ?></div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card p-3">
                <h5 class="mb-3">Quick Actions</h5>
                <a href="appointment_edit.php?id=<?php echo $appointment_id; ?>" class="btn btn-primary btn-sm w-100 mb-2"><i class="fas fa-edit me-1"></i> Edit Appointment</a>
                <a href="appointments.php" class="btn btn-outline-secondary btn-sm w-100"><i class="fas fa-arrow-left me-1"></i> Back to List</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>