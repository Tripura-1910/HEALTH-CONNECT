<?php
session_start();
include("../includes/db/config2.php");

// Optional: require login
// if(!isset($_SESSION['user_id'])){
//     header('Location: ../login.php');
//     exit;
// }

$message = '';

// Fetch patients
$patients = [];
$pQ = $conn->query("SELECT patient_id, CONCAT(first_name, ' ', last_name) AS name, email FROM patients ORDER BY first_name, last_name");
if($pQ){
    while($r = $pQ->fetch_assoc()) $patients[] = $r;
}

// Fetch doctors along with consultation_fee for JS autofill
$doctors = [];
$dQ = $conn->query("SELECT doctor_id, CONCAT(title,' ',first_name,' ',last_name) AS name, consultation_fee FROM doctors ORDER BY first_name, last_name");
if($dQ){
    while($r = $dQ->fetch_assoc()) $doctors[] = $r;
}

if(isset($_POST['submit'])){
    $patient_id = intval($_POST['patient_id']);
    $doctor_id = intval($_POST['doctor_id']);
    $appointment_date = $_POST['appointment_date']; // YYYY-MM-DD
    $appointment_time = $_POST['appointment_time']; // HH:MM
    $status = $_POST['status'];
    $notes = trim($_POST['notes']);

    
    $updated_at = date('Y-m-d H:i:s');

    // Basic validation
    if($patient_id <= 0 || $doctor_id <= 0 || empty($appointment_date) || empty($appointment_time)){
        $message = "Please fill required fields.";
    } else {
        // Prevent double booking for same doctor at same date+time
        $stmtCheck = $conn->prepare("SELECT appointment_id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status <> 'Cancelled' LIMIT 1");
        $stmtCheck->bind_param("iss", $doctor_id, $appointment_date, $appointment_time);
        $stmtCheck->execute();
        $resCheck = $stmtCheck->get_result();
        if($resCheck->num_rows > 0){
            $message = "Selected doctor already has an appointment at that date & time. Please choose another slot.";
        } else {
            // Use transaction so both inserts (appointment + note) are atomic
            $conn->begin_transaction();

            try {
                // Insert appointment
                $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, purpose_of_visit, status, updated_at) VALUES (?, ?, ?, ?, ?, ?,?)");
                if(!$stmt) throw new Exception("Prepare failed (appointment): " . $conn->error);
                $stmt->bind_param("iisssss", $patient_id, $doctor_id, $appointment_date, $appointment_time,$notes ,$status,$updated_at);
                if(!$stmt->execute()) throw new Exception("Execute failed (appointment): " . $stmt->error);

                $appointment_id = $conn->insert_id; // newly created appointment id

                // If notes provided, insert into patient_notes table
               

                // Commit transaction
                $conn->commit();
                $message = "Appointment created successfully!";
            } catch (Exception $e) {
                $conn->rollback();
                // Log error if you have logging; for now show a safe message
                $message = "Error creating appointment: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Add Appointment - Health Connect</title>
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
        background: #f5f7fb;
        margin: 0;
        min-height: 100vh;
     
        align-items: center;
        justify-content: center;
        padding: 0;
    }
    
    .bodymajor{
        padding:20px;
        margin:20px;
        justify-items:center;

    }

            .admin-header { background-color: var(--white-bg); border-bottom: 1px solid #dee2e6; height: var(--header-height); }
        .nav-link { font-weight: 500; color: var(--secondary-color) !important; padding: 1.1rem 1rem; border-bottom: 3px solid transparent; }
        .nav-link.active-link { color: var(--primary-color) !important; border-bottom-color: var(--primary-color); }

    .card {
        background: #ffffff;
        border-radius: 12px;
        width: 920px;
        max-width: 96%;
        padding: 28px;
        box-shadow: 0 6px 26px rgba(17,24,39,0.08);
        display: flex;
        gap: 28px;
        flex-direction: column;
    }

    .card h2 {
        margin: 0 0 8px 0;
        font-size: 22px;
        color: #1f2937;
        text-align: center;
    }

    .message {
        text-align: center;
        margin-bottom: 10px;
        font-weight: 600;
        color: #0b6b3a;
    }

    form {
        display: flex;
        gap: 18px;
    }

    .col {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    label { font-weight: 600; font-size: 13px; color: #374151; }
    input[type="text"], input[type="date"], input[type="time"], input[type="number"], select, textarea {
        padding: 10px 12px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        font-size: 14px;
        width: 100%;
        box-sizing: border-box;
    }

    textarea { min-height: 110px; resize: vertical; }

    .actions { display:flex; gap:12px; align-items:center; margin-top:6px; }
    button.primary {
        padding: 10px 14px;
        background: #0ea5a2;
        color: #fff;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
    }
    button.ghost {
        padding: 10px 14px;
        background: transparent;
        color: #374151;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        cursor: pointer;
    }

    .small-note { font-size: 12px; color:#6b7280; }

    @media(max-width: 900px){
        form { flex-direction: column;
         }
    }
    @media (width<900px) {
        .card {
            width:100%;
        }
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
    <h2>Add New Appointment</h2>

    <?php if($message !== ''): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="appointmentForm">
        <div class="col">
            <label for="patient_id">Patient</label>
            <select name="patient_id" id="patient_id" required>
                <option value="">-- Select Patient --</option>
                <?php foreach($patients as $p): ?>
                    <option value="<?= intval($p['patient_id']) ?>"><?= htmlspecialchars($p['name'] . " (" . $p['email'] . ")") ?></option>
                <?php endforeach; ?>
            </select>

            <label for="appointment_date">Appointment Date</label>
            <input type="date" name="appointment_date" id="appointment_date" required>

            <label for="appointment_time">Appointment Time</label>
            <input type="time" name="appointment_time" id="appointment_time" required>

            <label for="notes">Notes / Reason</label>
            <textarea name="notes" id="notes" placeholder="Short reason or notes (optional)"></textarea>
        </div>

        <div class="col">
            <label for="doctor_id">Doctor</label>
            <select name="doctor_id" id="doctor_id" required>
                <option value="">-- Select Doctor --</option>
                <?php foreach($doctors as $d): 
                    $fee = is_numeric($d['consultation_fee']) ? number_format((float)$d['consultation_fee'], 2) : '';
                ?>
                    <option value="<?= intval($d['doctor_id']) ?>" data-fee="<?= htmlspecialchars($fee) ?>"><?= htmlspecialchars($d['name']) ?><?= $fee !== '' ? " — ₹{$fee}" : "" ?></option>
                <?php endforeach; ?>
            </select>



            <label for="status">Status</label>
            <select name="status" id="status" required>
                <option value="Scheduled">Scheduled</option>
                <option value="Completed">Completed</option>
                <option value="Cancelled">Cancelled</option>
            </select>

            <div class="small-note">Created at will be set automatically after saving.</div>

            <div class="actions">
                <button type="submit" name="submit" class="primary">Create Appointment</button>
                <button type="reset" class="ghost" onclick="resetFee()">Reset</button>
            </div>
        </div>
    </form>
</div>
</div>

<script>
    // Fill consultation fee when doctor changes
    const doctorSelect = document.getElementById('doctor_id');
    const feeInput = document.getElementById('consultation_fee');

    function updateFeeFromDoctor() {
        const opt = doctorSelect.selectedOptions[0];
        if(!opt) return feeInput.value = '';
        const fee = opt.getAttribute('data-fee');
        feeInput.value = fee !== null ? fee : '';
    }

    doctorSelect.addEventListener('change', updateFeeFromDoctor);

    // Reset fee on form reset
    function resetFee(){
        setTimeout(() => { feeInput.value = ''; }, 10);
    }

    // Optional: simple client-side check to avoid selecting past dates
    const dateInput = document.getElementById('appointment_date');
    const today = new Date().toISOString().split('T')[0];
    dateInput.setAttribute('min', today);
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>