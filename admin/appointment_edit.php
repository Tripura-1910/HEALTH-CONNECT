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

// fetch appointment
$sql = "SELECT * FROM appointments WHERE appointment_id = ? LIMIT 1";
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

// fetch all patients
$patients = $conn->query("SELECT patient_id, first_name, last_name FROM patients ORDER BY first_name ASC")->fetch_all(MYSQLI_ASSOC);

// fetch all doctors
$doctors = $conn->query("SELECT doctor_id, first_name, last_name, title FROM doctors ORDER BY first_name ASC")->fetch_all(MYSQLI_ASSOC);

$errors = [];
$success = false;

// handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id = (int)$_POST['patient_id'];
    $doctor_id = (int)$_POST['doctor_id'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $purpose = trim($_POST['purpose']);
    $status = $_POST['status'];

    if (!$patient_id) $errors[] = "Select a patient.";
    if (!$doctor_id) $errors[] = "Select a doctor.";
    if (!$appointment_date) $errors[] = "Select a date.";
    if (!$appointment_time) $errors[] = "Select time.";
    if (!$purpose) $errors[] = "Enter purpose of visit.";
    if (!$status) $errors[] = "Select status.";

    if (empty($errors)) {
        $sqlu = "UPDATE appointments SET patient_id=?, doctor_id=?, appointment_date=?, appointment_time=?, purpose_of_visit=?, status=? WHERE appointment_id=?";
        $stmt = $conn->prepare($sqlu);
        $stmt->bind_param('iissssi', $patient_id, $doctor_id, $appointment_date, $appointment_time, $purpose, $status, $appointment_id);
        if ($stmt->execute()) {
            $success = true;
        } else {
            $errors[] = "Update failed: " . $stmt->error;
        }
        $stmt->close();
    }

    if ($success) {
        $_SESSION['flash_success'] = "Appointment updated successfully.";
        header("Location: appointment_view.php?id=" . $appointment_id);
        exit;
    } else {
        // repopulate form
        $appointment['patient_id'] = $patient_id;
        $appointment['doctor_id'] = $doctor_id;
        $appointment['appointment_date'] = $appointment_date;
        $appointment['appointment_time'] = $appointment_time;
        $appointment['purpose_of_visit'] = $purpose;
        $appointment['status'] = $status;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Appointment - Health Connect</title>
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
            <a class="btn btn-outline-primary btn-sm me-2" href="appointment_view.php?id=<?php echo $appointment_id; ?>"><i class="fas fa-eye"></i> View</a>
            <a class="btn btn-outline-danger btn-sm" href="appointments.php">Back</a>
        </div>
    </div>
</nav>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-8">
            <div class="card p-3 mb-4">
                <h4 class="mb-3">Edit Appointment</h4>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form method="post" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Patient</label>
                        <select class="form-select" name="patient_id" required>
                            <option value="">-- Select Patient --</option>
                            <?php foreach($patients as $p): ?>
                                <option value="<?php echo $p['patient_id']; ?>" <?php echo ($appointment['patient_id']==$p['patient_id'])?'selected':''; ?>>
                                    <?php echo e($p['first_name'].' '.$p['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Doctor</label>
                        <select class="form-select" name="doctor_id" required>
                            <option value="">-- Select Doctor --</option>
                            <?php foreach($doctors as $d): ?>
                                <option value="<?php echo $d['doctor_id']; ?>" <?php echo ($appointment['doctor_id']==$d['doctor_id'])?'selected':''; ?>>
                                    <?php echo e($d['title'].' '.$d['first_name'].' '.$d['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Date</label>
                        <input type="date" class="form-control" name="appointment_date" value="<?php echo e($appointment['appointment_date']); ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Time</label>
                        <input type="time" class="form-control" name="appointment_time" value="<?php echo e($appointment['appointment_time']); ?>" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Purpose of Visit</label>
                        <textarea class="form-control" name="purpose" rows="3" required><?php echo e($appointment['purpose_of_visit']); ?></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <?php 
                            $statuses = ['pending','approved','completed','cancelled'];
                            foreach($statuses as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo ($appointment['status']==$s)?'selected':''; ?>><?php echo ucfirst($s); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 text-end">
                        <button class="btn btn-primary">Save Changes</button>
                        <a href="appointment_view.php?id=<?php echo $appointment_id; ?>" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card p-3">
                <div class="card-header fw-bold bg-white">Meta</div>
                <div class="card-body">
                    <div><strong>ID:</strong> <?php echo (int)$appointment['appointment_id']; ?></div>
                    <div class="mt-2"><strong>Updated at:</strong> <?php echo e(!empty($appointment['updated_at'])?date('M d, Y h:i A',strtotime($appointment['updated_at'])):'—'); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>