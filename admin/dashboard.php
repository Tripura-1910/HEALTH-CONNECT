<?php
session_start();
include ("../includes/db/config2.php"); // should set $conn as mysqli connection

if(!isset($_SESSION['user_id'])){
    header('location:../login.php');
    exit;
}
// ------------------------------------------------------------------
// Fallback DB connection if config2.php didn't provide $conn
// ------------------------------------------------------------------
if (!isset($conn) || !($conn instanceof mysqli)) {
    // EDIT these values if needed
    $db_host = 'localhost';
    $db_user = 'root';
    $db_pass = '';        // change to your DB password
    $db_name = 'health';  // change to your DB name

    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    if ($conn->connect_errno) {
        die("Database connection failed: (" . $conn->connect_errno . ") " . $conn->connect_error);
    }
}

// Helper: safe query single integer scalar
function fetch_int_scalar($conn, $sql, $params = null) {
    $stmt = $conn->prepare($sql);
    if ($params) {
        // $params should be ['types', &var1, &var2 ...] style
        call_user_func_array([$stmt, 'bind_param'], ref_values($params));
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_row();
    $stmt->close();
    return $row ? (int)$row[0] : 0;
}

// Helper: safe query single float scalar
function fetch_float_scalar($conn, $sql, $params = null) {
    $stmt = $conn->prepare($sql);
    if ($params) {
        call_user_func_array([$stmt, 'bind_param'], ref_values($params));
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_row();
    $stmt->close();
    return $row ? (float)$row[0] : 0.0;
}

// Helper to convert params array to references for bind_param
function ref_values($arr){
    if (strnatcmp(phpversion(),'5.3') >= 0) {
        $refs = [];
        foreach($arr as $key => $value) $refs[$key] = &$arr[$key];
        return $refs;
    }
    return $arr;
}

// ---------------------------
// Fetch metrics
// ---------------------------
// Total doctors
$total_doctors = fetch_int_scalar($conn, "SELECT COUNT(doctor_id) FROM doctors WHERE 1");

// Total patients
$total_patients = fetch_int_scalar($conn, "SELECT COUNT(patient_id) FROM patients WHERE 1");

// Total appointments
$total_appointments = fetch_int_scalar($conn, "SELECT COUNT(appointment_id) FROM appointments WHERE 1");

// Avg rating (rounded to 1 decimal)
$avg_rating = fetch_float_scalar($conn, "SELECT AVG(rating) FROM ratings_reviews WHERE rating IS NOT NULL");
$avg_rating = $avg_rating > 0 ? round($avg_rating, 1) : 0.0;

// Specialties count
$specialties_count = fetch_int_scalar($conn, "SELECT COUNT(specialty_id) FROM specialties WHERE 1");

// ---------------------------
// Upcoming appointments (next 30 days) - join doctors & patients
// ---------------------------
// Adjust the date range if you prefer
$upcoming_appointments = [];
$sql_up = "
    SELECT 
        a.appointment_id,
        a.appointment_date,
        a.appointment_time,
        a.status,
        COALESCE(CONCAT(p.first_name, ' ', p.last_name), p.email, 'Patient') as patient_name,
        COALESCE(CONCAT(d.title, ' ', d.first_name, ' ', d.last_name), d.first_name, 'Doctor') as doctor_name
    FROM appointments a
    LEFT JOIN patients p ON p.patient_id = a.patient_id
    LEFT JOIN doctors d ON d.doctor_id = a.doctor_id
    WHERE DATE(a.appointment_date) >= CURDATE()
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
    LIMIT 20
";
if ($res = $conn->query($sql_up)) {
    while ($row = $res->fetch_assoc()) {
        $upcoming_appointments[] = $row;
    }
    $res->free();
}

// ---------------------------
// New patients (last 7 days) - most recent 8
// ---------------------------
$new_patients = [];
$sql_np = "
    SELECT patient_id, first_name, last_name, email, phone_number, created_at
    FROM patients
    ORDER BY created_at DESC
    LIMIT 8
";
if ($res = $conn->query($sql_np)) {
    while ($row = $res->fetch_assoc()) {
        // derive 'joined' text
        $joined = 'Unknown';
        if (!empty($row['created_at'])) {
            $created = new DateTime($row['created_at']);
            $now = new DateTime();
            $diff = $now->diff($created);
            if ($diff->d === 0 && $diff->m === 0 && $diff->y === 0) {
                if ($diff->h > 0) $joined = $diff->h . ' hours ago';
                else if ($diff->i > 0) $joined = $diff->i . ' minutes ago';
                else $joined = 'Just now';
            } else {
                $joined = $diff->d . ' days ago';
            }
        }
        $row['joined'] = $joined;
        $new_patients[] = $row;
    }
    $res->free();
}

// Close connection at end of script (optional)
// $conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Connect - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --light-bg: #f8f9fa;
            --white-bg: #ffffff;
            --header-height: 60px;
        }
        body { background-color: var(--light-bg); font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .admin-header { background-color: var(--white-bg); border-bottom: 1px solid #dee2e6; height: var(--header-height); }
        .nav-link { font-weight: 500; color: var(--secondary-color) !important; padding: 1.1rem 1rem; border-bottom: 3px solid transparent; }
        .nav-link.active-link { color: var(--primary-color) !important; border-bottom-color: var(--primary-color); }
        .content-area { padding-top: 20px; }
        .card { border: none; border-radius: 0.5rem; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); }
        .metric-card .card-body { padding: 1rem; display: flex; justify-content: space-between; align-items: center; }
        .metric-card .metric-title { font-size: 0.9rem; color: var(--secondary-color); margin-bottom: 0.1rem; }
        .metric-card .metric-value { font-size: 1.8rem; font-weight: 600; color: #343a40; }
        .sidebar-panel { height: 100%; }
        .list-group-item { cursor: pointer; border-left: 3px solid transparent; }
        .list-group-item:hover { background-color: #f1f1f1; border-left-color: var(--primary-color); }
        .badge-approved { background-color: #28a745; color: white; }
        .badge-pending { background-color: #ffc107; color: #212529; }
        .badge-completed { background-color: var(--primary-color); color: white; }
        .badge-cancelled { background-color: #dc3545; color: white; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg admin-header sticky-top">
    <div class="container-fluid mx-4">
        <a class="navbar-brand fw-bold text-dark" href="#">Health Connect <span class="text-secondary">- Admin Panel</span></a>
        <div class="collapse navbar-collapse justify-content-center" id="navbarNav">
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link active-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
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

<div class="container-fluid content-area">
    <h3 class="mb-4">Admin Dashboard Overview</h3>

    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card metric-card text-success">
                <div class="card-body">
                    <div>
                        <div class="metric-title">Total Doctors</div>
                        <div class="metric-value"><?php echo number_format($total_doctors); ?></div>
                        <small class="text-muted">Active Providers</small>
                    </div>
                    <i class="fas fa-user-md fa-3x opacity-25"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card metric-card text-primary">
                <div class="card-body">
                    <div>
                        <div class="metric-title">Total Patients</div>
                        <div class="metric-value"><?php echo number_format($total_patients); ?></div>
                        <small class="text-muted">Registered Users</small>
                    </div>
                    <i class="fas fa-users fa-3x opacity-25"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card metric-card text-info">
                <div class="card-body">
                    <div>
                        <div class="metric-title">Total Appointments</div>
                        <div class="metric-value"><?php echo number_format($total_appointments); ?></div>
                        <small class="text-muted">All-time records</small>
                    </div>
                    <i class="fas fa-calendar-check fa-3x opacity-25"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card metric-card text-warning">
                <div class="card-body">
                    <div>
                        <div class="metric-title">Avg. Doctor Rating</div>
                        <div class="metric-value"><?php echo number_format($avg_rating, 1); ?> / 5.0</div>
                        <small class="text-muted">Based on Ratings/Reviews</small>
                    </div>
                    <i class="fas fa-star fa-3x opacity-25"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-white fw-bold">Upcoming Appointments</div>
                <div class="card-body">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Date/Time</th>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($upcoming_appointments)): ?>
                            <?php foreach ($upcoming_appointments as $appt): ?>
                                <?php
                                    // map status to badge class
                                    $status = strtolower(trim($appt['status'] ?? 'pending'));
                                    $badge = 'badge-pending';
                                    if ($status === 'approved' || $status === 'confirmed' || $status === 'approved') $badge = 'badge-approved';
                                    if ($status === 'completed') $badge = 'badge-completed';
                                    if ($status === 'cancelled' || $status === 'canceled') $badge = 'badge-cancelled';
                                ?>
                                <tr>
                                    <td>
                                        <?php
                                            $d = date_create($appt['appointment_date']);
                                            echo ($d ? date_format($d, 'M d, Y') : htmlspecialchars($appt['appointment_date']));
                                            echo '<br><small class="text-muted">' . htmlspecialchars($appt['appointment_time']) . '</small>';
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($appt['patient_name']); ?></td>
                                    <td><?php echo htmlspecialchars($appt['doctor_name']); ?></td>
                                    <td><span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($appt['status']); ?></span></td>
                                    <td><a href="appointment_edit.php?id=<?php echo (int)$appt['appointment_id']; ?>" class="btn btn-sm btn-outline-primary">Manage</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center text-muted">No upcoming appointments found.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-white fw-bold">Appointments (Last 12 Months)</div>
                <div class="card-body">
                    <div style="height:250px; background-color:#f1f1f1; border:1px dashed #ccc; display:flex; align-items:center; justify-content:center; color:#6c757d;">
                        [Placeholder: Monthly Appointments Bar Chart - Implement with Chart.js and an AJAX endpoint that returns monthly counts]
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card sidebar-panel mb-4">
                <div class="card-header bg-white fw-bold">Quick Actions</div>
                <div class="list-group list-group-flush">
                    <a href="doctor_add.php" class="list-group-item list-group-item-action"><i class="fas fa-plus-circle fa-fw me-2"></i> Add New Doctor</a>
                    <a href="specialties_manage.php" class="list-group-item list-group-item-action"><i class="fas fa-tags fa-fw me-2"></i> Manage Specialties (<?php echo (int)$specialties_count; ?>)</a>
                    <a href="review_manage.php" class="list-group-item list-group-item-action"><i class="fas fa-comments fa-fw me-2"></i> View Ratings & Reviews</a>

                </div>
            </div>

            <div class="card sidebar-panel">
                <div class="card-header bg-white fw-bold">New Patients</div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php if (!empty($new_patients)): ?>
                            <?php foreach ($new_patients as $patient): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-start">
                                    <div class="ms-2 me-auto">
                                        <div class="fw-bold text-primary">
                                            <?php echo htmlspecialchars(trim($patient['first_name'] . ' ' . $patient['last_name'])); ?>
                                        </div>
                                        <small class="text-muted"><?php echo htmlspecialchars($patient['email']); ?></small>
                                    </div>
                                    <small class="text-success"><?php echo htmlspecialchars($patient['joined']); ?></small>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="list-group-item text-center text-muted">No new patients today.</li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="card-footer text-center bg-white">
                    <a href="patients.php" class="card-link">View All Patients <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>