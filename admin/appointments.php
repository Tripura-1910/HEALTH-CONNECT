<?php
session_start();
include ("../includes/db/config2.php"); // should set $conn as mysqli connection

// ------------------------------------------------------------------
// Fallback DB connection if config2.php didn't provide $conn
// ------------------------------------------------------------------
if (!isset($conn) || !($conn instanceof mysqli)) {
    $db_host = 'localhost';
    $db_user = 'root';
    $db_pass = '';        // change to your DB password
    $db_name = 'health';  // change to your DB name

    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    if ($conn->connect_errno) {
        die("Database connection failed: (" . $conn->connect_errno . ") " . $conn->connect_error);
    }
}

// Helpers
function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function ref_values($arr){
    // for bind_param call_user_func_array
    $refs = [];
    foreach($arr as $k => $v) $refs[$k] = &$arr[$k];
    return $refs;
}

// Inputs: search, doctor, patient, status, from_date, to_date, page
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$doctor_filter = isset($_GET['doctor']) ? (int)$_GET['doctor'] : 0;
$patient_filter = isset($_GET['patient']) ? (int)$_GET['patient'] : 0;
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$from_date = isset($_GET['from_date']) ? trim($_GET['from_date']) : '';
$to_date = isset($_GET['to_date']) ? trim($_GET['to_date']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;

// Build WHERE clauses safely
$where = ["1"];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = "(p.first_name LIKE CONCAT('%', ?, '%') OR p.last_name LIKE CONCAT('%', ?, '%') OR d.first_name LIKE CONCAT('%', ?, '%') OR d.last_name LIKE CONCAT('%', ?, '%') OR a.purpose_of_visit LIKE CONCAT('%', ?, '%'))";
    $types .= 'sssss';
    $params[] = $search;
    $params[] = $search;
    $params[] = $search; 
    $params[] = $search;
    $params[] = $search;
}

if ($doctor_filter > 0) {
    $where[] = "a.doctor_id = ?";
    $types .= 'i';
    $params[] = $doctor_filter;
}

if ($patient_filter > 0) {
    $where[] = "a.patient_id = ?";
    $types .= 'i';
    $params[] = $patient_filter;
}

if ($status_filter !== '') {
    $where[] = "a.status = ?";
    $types .= 's';
    $params[] = $status_filter;
}

if ($from_date !== '') {
    // expect YYYY-MM-DD
    $where[] = "a.appointment_date >= ?";
    $types .= 's';
    $params[] = $from_date;
}
if ($to_date !== '') {
    $where[] = "a.appointment_date <= ?";
    $types .= 's';
    $params[] = $to_date;
}

$where_sql = implode(' AND ', $where);

// Fetch doctors and patients lists for filters
$doctors = [];
if ($res = $conn->query("SELECT doctor_id, COALESCE(CONCAT(title,' ',first_name,' ',last_name), CONCAT(first_name,' ',last_name)) AS doctor_name FROM doctors ORDER BY first_name, last_name")) {
    while ($r = $res->fetch_assoc()) $doctors[] = $r;
    $res->free();
}

$patients = [];
if ($res = $conn->query("SELECT patient_id, COALESCE(CONCAT(first_name,' ',last_name), email) AS name FROM patients ORDER BY first_name, last_name")) {
    while ($r = $res->fetch_assoc()) $patients[] = $r;
    $res->free();
}

// Count total (for pagination)
$total_sql = "SELECT COUNT(*) FROM appointments a LEFT JOIN doctors d ON d.doctor_id = a.doctor_id LEFT JOIN patients p ON p.patient_id = a.patient_id WHERE $where_sql";
$stmt = $conn->prepare($total_sql);
if ($stmt === false) {
    die("Prepare failed: " . $conn->error);
}
if ($types !== '') {
    $bind_arr = array_merge([$types], $params);
    call_user_func_array([$stmt, 'bind_param'], ref_values($bind_arr));
}
$stmt->execute();
$stmt->bind_result($total_count);
$stmt->fetch();
$stmt->close();
$total_pages = max(1, ceil($total_count / $per_page));

// Fetch appointments with joins
$sql = "
    SELECT 
        a.appointment_id,
        a.appointment_date,
        a.appointment_time,
        a.status,
        a.purpose_of_visit,
        a.patient_id,
        COALESCE(CONCAT(p.first_name, ' ', p.last_name), p.email) AS patient_name,
        p.phone_number AS patient_phone,
        a.doctor_id,
        COALESCE(CONCAT(d.title, ' ', d.first_name, ' ', d.last_name), d.first_name, d.last_name) AS doctor_name
    FROM appointments a
    LEFT JOIN patients p ON p.patient_id = a.patient_id
    LEFT JOIN doctors d ON d.doctor_id = a.doctor_id
    WHERE $where_sql
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Prepare failed: " . $conn->error);
}

// bind params + pagination
$bind_types = $types . 'ii';
$bind_values = $params;
$bind_values[] = $per_page;
$bind_values[] = $offset;
$bind_arr = array_merge([$bind_types], $bind_values);
call_user_func_array([$stmt, 'bind_param'], ref_values($bind_arr));

$stmt->execute();
$result = $stmt->get_result();
$appointments = [];
while ($row = $result->fetch_assoc()) $appointments[] = $row;
$stmt->close();

// Helper for status badge
function status_badge_class($status){
    $s = strtolower(trim($status));
    if (in_array($s, ['approved','confirmed','accepted'])) return 'badge-approved';
    if (in_array($s, ['pending','waiting'])) return 'badge-pending';
    if (in_array($s, ['completed','done'])) return 'badge-completed';
    if (in_array($s, ['cancelled','canceled','rejected'])) return 'badge-cancelled';
    return 'badge-pending';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Connect - Appointments</title>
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
        .badge-approved { background-color: #28a745; color: white; }
        .badge-pending { background-color: #ffc107; color: #212529; }
        .badge-completed { background-color: var(--primary-color); color: white; }
        .badge-cancelled { background-color: #dc3545; color: white; }
        .filter-row { gap: .5rem; align-items:center; }
        .small-muted { font-size:0.85rem; color:#6c757d; }
        .page-link.active { background-color: var(--primary-color); border-color: var(--primary-color); color: #fff; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg admin-header sticky-top">
    <div class="container-fluid mx-4">
        <a class="navbar-brand fw-bold text-dark" href="dashboard.php">Health Connect <span class="text-secondary">- Admin Panel</span></a>
         <div class="collapse navbar-collapse justify-content-center" id="navbarNav">
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="doctors.php"><i class="fas fa-user-md"></i> Doctors</a></li>
                <li class="nav-item"><a class="nav-link" href="patients.php"><i class="fas fa-users"></i> Patients</a></li>
                <li class="nav-item"><a class="nav-link active-link" href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                 <li class="nav-item"><a class="nav-link" href="review_manage.php"><i class="fas fa-calendar-check"></i> Reviews</a></li>
            </ul>
        </div>

        <div class="d-flex align-items-center">
            <form class="d-flex me-2" method="get" style="gap:.4rem;">
                <input type="hidden" name="page" value="1">
                <input name="search" class="form-control" value="<?php echo e($search); ?>" placeholder="Search patient, doctor or purpose...">
                <button class="btn btn-outline-primary btn-sm"><i class="fas fa-search"></i></button>
            </form>
            <a class="btn btn-outline-success btn-sm me-2" href="appointment_add.php"><i class="fas fa-plus"></i> New Appointment</a>
            <a class="btn btn-outline-secondary btn-sm me-2" href="appointments_calendar.php"><i class="fas fa-calendar-alt"></i> Calendar</a>
          <a class="btn btn-outline-danger btn-sm" href="../logout.php" onclick="return confirm('Are you sure you wanna logout?');">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid content-area">
    <h3 class="mb-3">Appointments</h3>

    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card p-3 mb-3">
                <form method="get" class="row g-2 align-items-center">
                    <input type="hidden" name="page" value="1">
                    <div class="col-auto" style="min-width:220px;">
                        <select name="doctor" class="form-select">
                            <option value="0">All Doctors</option>
                            <?php foreach ($doctors as $d): ?>
                                <option value="<?php echo (int)$d['doctor_id']; ?>" <?php if($doctor_filter==(int)$d['doctor_id']) echo 'selected'; ?>>
                                    <?php echo e($d['doctor_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-auto" style="min-width:220px;">
                        <select name="patient" class="form-select">
                            <option value="0">All Patients</option>
                            <?php foreach ($patients as $p): ?>
                                <option value="<?php echo (int)$p['patient_id']; ?>" <?php if($patient_filter==(int)$p['patient_id']) echo 'selected'; ?>>
                                    <?php echo e($p['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-auto" style="min-width:150px;">
                        <select name="status" class="form-select">
                            <option value="">Any status</option>
                            <option value="Pending" <?php if($status_filter==='Pending') echo 'selected'; ?>>Pending</option>
                            <option value="Approved" <?php if($status_filter==='Approved') echo 'selected'; ?>>Approved</option>
                            <option value="Completed" <?php if($status_filter==='Completed') echo 'selected'; ?>>Completed</option>
                            <option value="Cancelled" <?php if($status_filter==='Cancelled') echo 'selected'; ?>>Cancelled</option>
                        </select>
                    </div>

                    <div class="col-auto">
                        <input type="date" name="from_date" class="form-control" value="<?php echo e($from_date); ?>" placeholder="From date">
                    </div>
                    <div class="col-auto">
                        <input type="date" name="to_date" class="form-control" value="<?php echo e($to_date); ?>" placeholder="To date">
                    </div>

                    <div class="col-auto">
                        <button class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Apply</button>
                        <a href="appointments.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>

                    <div class="col text-end small-muted">
                        Showing <?php echo count($appointments); ?> of <?php echo (int)$total_count; ?> appointments
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Appointments Table -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header bg-white fw-bold">Appointment List</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Purpose</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($appointments)): ?>
                                    <tr><td colspan="7" class="text-center text-muted">No appointments found for the selected filters.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($appointments as $a): ?>
                                        <?php $badge = status_badge_class($a['status']); ?>
                                        <tr>
                                            <td><?php echo e(date('M d, Y', strtotime($a['appointment_date']))); ?></td>
                                            <td><small class="text-muted"><?php echo e($a['appointment_time']); ?></small></td>
                                            <td>
                                                <div><?php echo e($a['patient_name']); ?></div>
                                                <small class="text-muted"><?php echo e($a['patient_phone']); ?></small>
                                            </td>
                                            <td><?php echo e($a['doctor_name']); ?></td>
                                            <td><?php echo e($a['purpose_of_visit']); ?></td>
                                            <td><span class="badge <?php echo $badge; ?>"><?php echo e($a['status']); ?></span></td>
                                            <td>
                                                <a href="appointment_view.php?id=<?php echo (int)$a['appointment_id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a>
                                                <a href="appointment_edit.php?id=<?php echo (int)$a['appointment_id']; ?>" class="btn btn-sm btn-outline-warning"><i class="fas fa-edit"></i></a>
                                                <a href="manage_appointment.php?id=<?php echo (int)$a['appointment_id']; ?>" class="btn btn-sm btn-outline-success"><i class="fas fa-cog"></i></a>
                                           
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer bg-white">
                    <!-- Pagination -->
                    <nav aria-label="Appointments pagination">
                        <ul class="pagination mb-0">
                            <?php
                                $base_q = $_GET;
                                for ($p = 1; $p <= $total_pages; $p++):
                                    $base_q['page'] = $p;
                                    $link = '?' . http_build_query($base_q);
                            ?>
                                <li class="page-item <?php if($p==$page) echo 'active'; ?>">
                                    <a class="page-link <?php if($p==$page) echo 'active'; ?>" href="<?php echo $link; ?>"><?php echo $p; ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                </div>

            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>