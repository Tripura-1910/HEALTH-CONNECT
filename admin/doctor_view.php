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

// require id
$doctor_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($doctor_id <= 0) {
    header("Location: doctors.php");
    exit;
}

// fetch doctor row with specialty name
$sql = "SELECT d.*, s.name AS specialty_name
        FROM doctors d
        LEFT JOIN specialties s ON s.specialty_id = d.specialty_id
        WHERE d.doctor_id = ? LIMIT 1";
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param('i', $doctor_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $doctor = $res->fetch_assoc();
    $stmt->close();
} else {
    die("Query error: " . $conn->error);
}

if (!$doctor) {
    $_SESSION['flash_error'] = "Doctor not found.";
    header("Location: doctors.php");
    exit;
}

// fetch availability rows
$availability = [];
$sql2 = "SELECT availability_id, day_of_week, start_time, end_time, slot_duration_min, is_active
         FROM doctor_availability
         WHERE doctor_id = ?
         ORDER BY FIELD(day_of_week,'Mon','Tue','Wed','Thu','Fri','Sat','Sun')";
if ($stmt = $conn->prepare($sql2)) {
    $stmt->bind_param('i', $doctor_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) $availability[] = $r;
    $stmt->close();
}

// fetch last 10 ratings/reviews (if table exists)
$reviews = [];
if ($res = $conn->query("SHOW TABLES LIKE 'ratings_reviews'")) {
    if ($res->num_rows) {
        $sqlr = "SELECT rr.review_id, rr.rating, rr.review_text, rr.created_at, COALESCE(p.first_name, p.email) AS author
                 FROM ratings_reviews rr
                 LEFT JOIN patients p ON p.patient_id = rr.patient_id
                 WHERE rr.doctor_id = ?
                 ORDER BY rr.created_at DESC
                 LIMIT 10";
        if ($stmt = $conn->prepare($sqlr)) {
            $stmt->bind_param('i', $doctor_id);
            $stmt->execute();
            $rres = $stmt->get_result();
            while ($row = $rres->fetch_assoc()) $reviews[] = $row;
            $stmt->close();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Doctor Details - Health Connect</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary-color:#007bff;--secondary-color:#6c757d;--light-bg:#f8f9fa;--white-bg:#fff;}
        body{background:var(--light-bg);font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;}
        .admin-header{background:var(--white-bg);border-bottom:1px solid #dee2e6;height:60px;}
        .card{border:none;border-radius:.5rem;box-shadow:0 0.125rem 0.25rem rgba(0,0,0,0.075);}
        .doc-photo{width:140px;height:140px;object-fit:cover;border-radius:.5rem;border:1px solid #e9ecef;}
        .badge-online{background:#28a745;color:#fff}
        .badge-offline{background:#6c757d;color:#fff}
    </style>
</head>
<body>
<nav class="navbar admin-header sticky-top">
    <div class="container-fluid mx-4 d-flex justify-content-between align-items-center">
        <div>
            <a class="navbar-brand fw-bold text-dark" href="dashboard.php">Health Connect <span class="text-secondary">- Admin</span></a>
        </div>
        <div class="d-flex align-items-center">
            <a class="btn btn-outline-secondary btn-sm me-2" href="doctors.php"><i class="fas fa-arrow-left"></i> Back</a>
            <a class="btn btn-primary btn-sm me-2" href="doctor_edit.php?id=<?php echo (int)$doctor['doctor_id']; ?>"><i class="fas fa-edit"></i> Edit</a>
           <a class="btn btn-outline-danger btn-sm" href="../logout.php" onclick="return confirm('Are you sure you wanna logout?');">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-8">
            <div class="card p-3 mb-4">
                <div class="d-flex gap-3">
                    <img src="<?php echo e($doctor['image_url'] ?: 'https://via.placeholder.com/300x300?text=Doctor'); ?>"
                         onerror="this.onerror=null;this.src='https://via.placeholder.com/300x300?text=Doctor';"
                         alt="Doctor photo" class="doc-photo">
                    <div style="flex:1;">
                        <h3 class="mb-1"><?php echo e(trim($doctor['title'].' '.$doctor['first_name'].' '.$doctor['last_name'])); ?></h3>
                        <div class="text-muted mb-2"><?php echo e($doctor['specialty_name'] ?: 'General'); ?></div>
                        <div class="mb-2">
                            <?php if (isset($doctor['availability_status']) && ($doctor['availability_status']=='1' || strtolower($doctor['availability_status'])=='available')): ?>
                                <span class="badge badge-online py-1 px-2">Available</span>
                            <?php else: ?>
                                <span class="badge badge-offline py-1 px-2">Not Available</span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($doctor['consultation_fee'])): ?>
                            <div class="mb-2"><strong>Consultation Fee:</strong> ₹<?php echo number_format($doctor['consultation_fee'],2); ?></div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <strong>Contact:</strong>
                            <div class="small text-muted"><?php echo e($doctor['email']); ?> • <?php echo e($doctor['phone_number']); ?></div>
                        </div>

                        <?php if (!empty($doctor['bio'])): ?>
                            <div><strong>About</strong>
                                <div class="mt-2"><?php echo nl2br(e($doctor['bio'])); ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Availability -->
            <div class="card mb-4">
                <div class="card-header bg-white fw-bold">Availability</div>
                <div class="card-body">
                    <?php if (empty($availability)): ?>
                        <div class="text-muted">No availability configured. <a href="availability_config.php?doctor_id=<?php echo (int)$doctor['doctor_id']; ?>">Configure availability</a></div>
                    <?php else: ?>
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Day</th><th>Start</th><th>End</th><th>Slot (min)</th><th>Active</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($availability as $a): ?>
                                    <tr>
                                        <td><?php echo e($a['day_of_week']); ?></td>
                                        <td><?php echo e(substr($a['start_time'],0,5)); ?></td>
                                        <td><?php echo e(substr($a['end_time'],0,5)); ?></td>
                                        <td><?php echo e($a['slot_duration_min']); ?></td>
                                        <td><?php echo ($a['is_active']=='1' || $a['is_active']==1) ? 'Yes' : 'No'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Reviews -->
            <div class="card mb-4">
                <div class="card-header bg-white fw-bold">Ratings & Reviews</div>
                <div class="card-body">
                    <?php if (empty($reviews)): ?>
                        <div class="text-muted">No reviews yet.</div>
                    <?php else: ?>
                        <?php foreach ($reviews as $rv): ?>
                            <div class="mb-3">
                                <div><strong><?php echo e($rv['author']); ?></strong> <small class="text-muted">• <?php echo e(date('M d, Y', strtotime($rv['created_at']))); ?></small></div>
                                <div>
                                    <span class="me-2"><strong><?php echo e((float)$rv['rating']); ?></strong>/5</span>
                                </div>
                                <?php if (!empty($rv['comment'])): ?>
                                    <div class="mt-1"><?php echo nl2br(e($rv['comment'])); ?></div>
                                <?php endif; ?>
                            </div>
                            <hr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <div class="col-md-4">
            <!-- Quick Info -->
            <div class="card mb-3">
                <div class="card-header bg-white fw-bold">Quick Actions</div>
                <div class="list-group list-group-flush">
                    <a href="doctor_edit.php?id=<?php echo (int)$doctor['doctor_id']; ?>" class="list-group-item list-group-item-action"><i class="fas fa-edit me-2"></i> Edit Doctor</a>
                    <a href="appointments.php?doctor=<?php echo (int)$doctor['doctor_id']; ?>" class="list-group-item list-group-item-action"><i class="fas fa-calendar-check me-2"></i> Doctor Appointments</a>
                    <a href="reviews_view.php?doctor=<?php echo (int)$doctor['doctor_id']; ?>" class="list-group-item list-group-item-action"><i class="fas fa-star me-2"></i> All Reviews</a>
                    <a href="doctors.php" class="list-group-item list-group-item-action"><i class="fas fa-arrow-left me-2"></i> Back to Doctors</a>
                </div>
            </div>

            <!-- Meta -->
            <div class="card">
                <div class="card-header bg-white fw-bold">Meta</div>
                <div class="card-body">
                    <div><strong>Doctor ID:</strong> <?php echo (int)$doctor['doctor_id']; ?></div>
                    <div class="mt-2"><strong>Specialty:</strong> <?php echo e($doctor['specialty_name'] ?: '—'); ?></div>
                    <div class="mt-2"><strong>Status:</strong> <?php echo ($doctor['availability_status']=='1' || strtolower($doctor['availability_status'])=='available') ? '<span class="badge badge-online">Active</span>' : '<span class="badge badge-offline">Inactive</span>'; ?></div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>