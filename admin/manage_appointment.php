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

// handle deletion
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM appointments WHERE appointment_id=?");
    $stmt->bind_param("i", $del_id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['flash_success'] = "Appointment deleted successfully.";
    header("Location: manage_appointment.php");
    exit;
}

// fetch all appointments with patient & doctor names
$sql = "SELECT a.*, 
            p.first_name AS patient_fname, p.last_name AS patient_lname,
            d.title AS doctor_title, d.first_name AS doctor_fname, d.last_name AS doctor_lname
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id=p.patient_id
        LEFT JOIN doctors d ON a.doctor_id=d.doctor_id
        ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$result = $conn->query($sql);
$appointments = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Appointments - Health Connect</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root{--primary-color:#007bff;--light-bg:#f8f9fa;}
body{background:var(--light-bg);font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;}
.card{border:none;border-radius:.5rem;box-shadow:0 0.125rem 0.25rem rgba(0,0,0,0.075);}
.table thead {background: var(--primary-color); color:#fff;}
</style>
</head>
<body>

<nav class="navbar admin-header sticky-top bg-white border-bottom">
    <div class="container-fluid mx-4 d-flex justify-content-between align-items-center">
        <div><a class="navbar-brand fw-bold text-dark" href="dashboard.php">Health Connect - Admin</a></div>
        <div class="d-flex">
            <a class="btn btn-primary btn-sm" href="appointment_add.php"><i class="fas fa-plus"></i> Add Appointment</a>
        </div>
    </div>
</nav>

<div class="container-fluid py-4">
    <div class="card p-3">
        <h4 class="mb-3">Manage Appointments</h4>

        <?php if (isset($_SESSION['flash_success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?></div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($appointments): ?>
                        <?php foreach($appointments as $a): ?>
                        <tr>
                            <td><?= $a['appointment_id']; ?></td>
                            <td><?= e($a['patient_fname'].' '.$a['patient_lname']); ?></td>
                            <td><?= e($a['doctor_title'].' '.$a['doctor_fname'].' '.$a['doctor_lname']); ?></td>
                            <td><?= e($a['appointment_date']); ?></td>
                            <td><?= e($a['appointment_time']); ?></td>
                            <td><?= e($a['purpose_of_visit']); ?></td>
                            <td><?= ucfirst(e($a['status'])); ?></td>
                            <td>
                                <a class="btn btn-outline-primary btn-sm" href="appointment_view.php?id=<?= $a['appointment_id']; ?>"><i class="fas fa-eye"></i></a>
                                <a class="btn btn-outline-warning btn-sm" href="appointment_edit.php?id=<?= $a['appointment_id']; ?>"><i class="fas fa-edit"></i></a>
                                <a class="btn btn-outline-danger btn-sm" href="manage_appointment.php?delete=<?= $a['appointment_id']; ?>" onclick="return confirm('Are you sure to delete this appointment?');"><i class="fas fa-trash-alt"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="8" class="text-center">No appointments found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>