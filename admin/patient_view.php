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
function human_joined($created_at){
    if (empty($created_at)) return 'Unknown';
    $created = new DateTime($created_at);
    $now = new DateTime();
    $diff = $now->diff($created);
    if ($diff->y > 0) return $diff->y . ' years ago';
    if ($diff->m > 0) return $diff->m . ' months ago';
    if ($diff->d > 0) return $diff->d . ' days ago';
    if ($diff->h > 0) return $diff->h . ' hours ago';
    if ($diff->i > 0) return $diff->i . ' minutes ago';
    return 'Just now';
}

// require id
$patient_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($patient_id <= 0) {
    header("Location: patients.php");
    exit;
}

// fetch patient
$sql = "SELECT * FROM patients WHERE patient_id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $patient_id);
$stmt->execute();
$res = $stmt->get_result();
$patient = $res->fetch_assoc();
$stmt->close();

if (!$patient) {
    $_SESSION['flash_error'] = "Patient not found.";
    header("Location: patients.php");
    exit;
}

// recent appointments (last 10)
$appointments = [];
$sql2 = "
    SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.status, a.purpose_of_visit,
           COALESCE(d.title, '') AS dtitle, d.first_name AS dfirst, d.last_name AS dlast
    FROM appointments a
    LEFT JOIN doctors d ON d.doctor_id = a.doctor_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 10
";
if ($stmt = $conn->prepare($sql2)) {
    $stmt->bind_param('i', $patient_id);
    $stmt->execute();
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) $appointments[] = $row;
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Patient Details - Health Connect</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary-color:#007bff;--secondary-color:#6c757d;--light-bg:#f8f9fa;--white-bg:#fff;}
        body{background:var(--light-bg);font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;}
        .admin-header{background:var(--white-bg);border-bottom:1px solid #dee2e6;height:60px;}
        .card{border:none;border-radius:.5rem;box-shadow:0 0.125rem 0.25rem rgba(0,0,0,0.075);}
        .pat-avatar{width:120px;height:120px;border-radius:.5rem;object-fit:cover;border:1px solid #e9ecef;}
        .small-muted{font-size:0.9rem;color:#6c757d;}
    </style>
</head>
<body>
<nav class="navbar admin-header sticky-top">
    <div class="container-fluid mx-4 d-flex justify-content-between align-items-center">
        <div><a class="navbar-brand fw-bold text-dark" href="dashboard.php">Health Connect <span class="text-secondary">- Admin</span></a></div>
        <div class="d-flex align-items-center">
            <a class="btn btn-outline-secondary btn-sm me-2" href="patients.php"><i class="fas fa-arrow-left"></i> Back</a>
            <a class="btn btn-primary btn-sm me-2" href="patient_edit.php?id=<?php echo (int)$patient['patient_id']; ?>"><i class="fas fa-edit"></i> Edit</a>
           <a class="btn btn-outline-danger btn-sm" href="../logout.php" onclick="return confirm('Are you sure you wanna logout?');">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-8">
            <div class="card p-3 mb-4 d-flex gap-3">
                <div style="display:flex; gap:1rem;">
                    <img src="<?php echo e(!empty($patient['avatar_url']) ? $patient['avatar_url'] : 'https://via.placeholder.com/300x300?text=Patient'); ?>"
                         alt="avatar" class="pat-avatar" onerror="this.onerror=null;this.src='https://via.placeholder.com/300x300?text=Patient'">
                    <div style="flex:1;">
                        <h3 class="mb-1"><?php echo e(trim($patient['first_name'].' '.$patient['last_name']) ?: $patient['email']); ?></h3>
                        <div class="small-muted mb-2"><?php echo e($patient['email']); ?> • <?php echo e($patient['phone_number']); ?></div>

                        <?php if (!empty($patient['address'])): ?>
                            <div class="mb-2"><strong>Address:</strong><div class="small text-muted mt-1"><?php echo nl2br(e($patient['address'])); ?></div></div>
                        <?php endif; ?>

                        <div class="mb-2"><strong>Joined:</strong> <span class="small text-muted"><?php echo e(human_joined($patient['created_at'] ?? null)); ?></span></div>

                        <?php if (!empty($patient['notes'])): ?>
                            <div><strong>Notes</strong><div class="mt-2"><?php echo nl2br(e($patient['notes'])); ?></div></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-white fw-bold">Recent Appointments</div>
                <div class="card-body">
                    <?php if (empty($appointments)): ?>
                        <div class="text-muted">No appointments found for this patient.</div>
                    <?php else: ?>
                        <table class="table table-sm table-striped mb-0">
                            <thead>
                                <tr><th>Date</th><th>Time</th><th>Doctor</th><th>Purpose</th><th>Status</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $a): ?>
                                    <tr>
                                        <td><?php echo e(date('M d, Y', strtotime($a['appointment_date']))); ?></td>
                                        <td><small class="text-muted"><?php echo e($a['appointment_time']); ?></small></td>
                                        <td><?php echo e(trim(($a['dtitle'] ? $a['dtitle'].' ' : '') . $a['dfirst'].' '.$a['dlast'])); ?></td>
                                        <td><?php echo e($a['purpose_of_visit']); ?></td>
                                        <td><?php echo e($a['status']); ?></td>
                                        <td><a href="appointment_view.php?id=<?php echo (int)$a['appointment_id']; ?>" class="btn btn-sm btn-outline-primary">View</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- placeholder for medical history / files -->
            <div class="card mb-4">
                <div class="card-header bg-white fw-bold">Medical Files / History</div>
                <div class="card-body">
                    <div style="height:140px; background:#f1f1f1; border:1px dashed #ccc; display:flex; align-items:center; justify-content:center; color:#6c757d;">
                        [Optional: patient files, prescriptions, insurance details — implement as needed]
                    </div>
                </div>
            </div>

        </div>

        <div class="col-md-4">
            <div class="card mb-3">
                <div class="card-header bg-white fw-bold">Quick Actions</div>
                <div class="list-group list-group-flush">
                    <a href="patient_edit.php?id=<?php echo (int)$patient['patient_id']; ?>" class="list-group-item list-group-item-action"><i class="fas fa-edit me-2"></i> Edit Patient</a>
                    <a href="appointments.php?patient=<?php echo (int)$patient['patient_id']; ?>" class="list-group-item list-group-item-action"><i class="fas fa-calendar-check me-2"></i> Patient Appointments</a>
                    <a href="message_patient.php?id=<?php echo (int)$patient['patient_id']; ?>" class="list-group-item list-group-item-action"><i class="fas fa-envelope me-2"></i> Send Message / Email</a>
                    <a href="patients.php" class="list-group-item list-group-item-action"><i class="fas fa-arrow-left me-2"></i> Back to Patients</a>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-white fw-bold">Meta</div>
                <div class="card-body">
                    <div><strong>Patient ID:</strong> <?php echo (int)$patient['patient_id']; ?></div>
                    <div class="mt-2"><strong>Phone:</strong> <?php echo e($patient['phone_number']); ?></div>
                    <div class="mt-2"><strong>Email:</strong> <?php echo e($patient['email']); ?></div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>