<?php
session_start();
include ("../includes/db/config2.php"); // should set $conn as mysqli connection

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

// Helper to sanitize output
function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// --- Input: search, specialty filter, page ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$spec_filter = isset($_GET['specialty']) ? (int)$_GET['specialty'] : 0;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// --- Build WHERE conditions safely ---
$where_clauses = ["1"];
$params = [];
$types = '';

if ($search !== '') {
    $where_clauses[] = "(d.first_name LIKE CONCAT('%', ?, '%') OR d.last_name LIKE CONCAT('%', ?, '%') OR d.email LIKE CONCAT('%', ?, '%') OR d.phone_number LIKE CONCAT('%', ?, '%'))";
    $types .= 'ssss';
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

if ($spec_filter > 0) {
    $where_clauses[] = "d.specialty_id = ?";
    $types .= 'i';
    $params[] = $spec_filter;
}

$where_sql = implode(' AND ', $where_clauses);

// --- Total doctors count for pagination ---
$total_sql = "SELECT COUNT(*) FROM doctors d WHERE $where_sql";
$stmt = $conn->prepare($total_sql);
if ($types !== '') {
    $bind_names[] = $types;
    for ($i=0;$i<count($params);$i++) $bind_names[] = &$params[$i];
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
    unset($bind_names);
}
$stmt->execute();
$stmt->bind_result($total_count);
$stmt->fetch();
$stmt->close();
$total_pages = max(1, ceil($total_count / $per_page));

// --- Fetch specialties for filter dropdown ---
$specialties = [];
if ($res = $conn->query("SELECT specialty_id, name FROM specialties ORDER BY name ASC")) {
    while ($r = $res->fetch_assoc()) $specialties[] = $r;
    $res->free();
}

// --- Fetch doctor rows with specialty name and availability status ---
// We'll select basic doctor fields, join specialties, and compute a simple availability label
$sql = "
    SELECT 
        d.doctor_id,
        d.first_name,
        d.last_name,
        d.title,
        d.email,
        d.phone_number,
        d.consultation_fee,
        d.image_url,
        d.availability_status,  -- assuming field exists
        s.name AS specialty_name
    FROM doctors d
    LEFT JOIN specialties s ON s.specialty_id = d.specialty_id
    WHERE $where_sql
    ORDER BY d.first_name ASC, d.last_name ASC
    LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);

// bind dynamic params + pagination params
$bind_params = [];
$bind_types = $types . 'ii';
foreach ($params as $p) $bind_params[] = $p;
$bind_params[] = $per_page;
$bind_params[] = $offset;

// prepare for bind_param with references
$bind_names = [];
$bind_names[] = $bind_types;
for ($i=0;$i<count($bind_params);$i++) $bind_names[] = &$bind_params[$i];
call_user_func_array([$stmt, 'bind_param'], $bind_names);

$stmt->execute();
$res = $stmt->get_result();

$doctors = [];
while ($row = $res->fetch_assoc()) {
    $doctors[] = $row;
}
$stmt->close();

// --- Helper: fetch availability summary for a doctor (optional) ---
function get_availability_summary($conn, $doctor_id) {
    $sql = "SELECT day_of_week, start_time, end_time, slot_duration_min, is_active FROM doctor_availability WHERE doctor_id = ? ORDER BY FIELD(day_of_week,'Mon','Tue','Wed','Thu','Fri','Sat','Sun')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $doctor_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    if (empty($rows)) return 'Not configured';
    // return simple text e.g., "Mon-Fri: 09:00-17:00"
    $groups = [];
    foreach ($rows as $r) {
        if ($r['is_active'] == '0' || $r['is_active'] === 0) continue;
        $groups[] = $r['day_of_week'] . ' ' . substr($r['start_time'],0,5) . '-' . substr($r['end_time'],0,5);
    }
    return $groups ? implode(', ', array_slice($groups,0,4)) . (count($groups) > 4 ? '...' : '') : 'No active slots';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Connect - Doctors</title>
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
        .doctor-card { padding: .75rem; display:flex; gap:1rem; align-items:center; }
        .doc-img { width:72px; height:72px; border-radius: .5rem; object-fit:cover; border:1px solid #e9ecef; }
        .doc-name { font-size:1.05rem; font-weight:600; }
        .doc-meta { font-size:0.9rem; color:var(--secondary-color); }
        .badge-online { background-color:#28a745; color:white; }
        .badge-offline { background-color:#6c757d; color:white; }
        .filter-row { gap: .5rem; align-items:center; }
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
                <li class="nav-item"><a class="nav-link active-link" href="doctors.php"><i class="fas fa-user-md"></i> Doctors</a></li>
                <li class="nav-item"><a class="nav-link" href="patients.php"><i class="fas fa-users"></i> Patients</a></li>
                <li class="nav-item"><a class="nav-link" href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                 <li class="nav-item"><a class="nav-link" href="review_manage.php"><i class="fas fa-calendar-check"></i> Reviews</a></li>
            </ul>
        </div>

        <div class="d-flex align-items-center">
            <form class="d-flex me-2" method="get" style="gap:.4rem;">
                <input type="hidden" name="page" value="1">
                <input name="search" class="form-control" value="<?php echo e($search); ?>" placeholder="Search doctor name, email or phone">
                <button class="btn btn-outline-primary btn-sm"><i class="fas fa-search"></i></button>
            </form>
            <a class="btn btn-outline-success btn-sm me-2" href="doctor_add.php"><i class="fas fa-plus"></i> Add Doctor</a>
               <a class="btn btn-outline-danger btn-sm" href="../logout.php" onclick="return confirm('Are you sure you wanna logout?');">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid content-area">
    <h3 class="mb-3">Doctors</h3>

    <div class="row mb-3">
        <div class="col-md-9">
            <div class="card p-3 mb-3">
                <div class="d-flex justify-content-between filter-row">
                    <div class="d-flex align-items-center" style="gap:.75rem;">
                        <form method="get" class="d-flex" style="gap:.5rem;">
                            <input type="hidden" name="page" value="1">
                            <input name="search" class="form-control" value="<?php echo e($search); ?>" placeholder="Search doctors...">
                            <select name="specialty" class="form-select" style="width:220px;">
                                <option value="0">All Specialties</option>
                                <?php foreach($specialties as $s): ?>
                                    <option value="<?php echo (int)$s['specialty_id']; ?>" <?php if($spec_filter==(int)$s['specialty_id']) echo 'selected'; ?>>
                                        <?php echo e($s['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-primary btn-sm" type="submit"><i class="fas fa-filter"></i> Filter</button>
                        </form>
                    </div>

                    <div class="text-muted">
                        Showing <?php echo count($doctors); ?> of <?php echo (int)$total_count; ?> doctors
                    </div>
                </div>
            </div>

            <!-- Doctors Grid/List -->
            <div class="row g-3">
                <?php if (empty($doctors)): ?>
                    <div class="col-12">
                        <div class="card p-3 text-center text-muted">No doctors found.</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($doctors as $doc): ?>
                        <?php
                            $img = !empty($doc['image_url']) ? $doc['image_url'] : 'https://via.placeholder.com/150?text=Doctor';
                            $full_name = trim($doc['title'] . ' ' . $doc['first_name'] . ' ' . $doc['last_name']);
                            $avail_text = get_availability_summary($conn, (int)$doc['doctor_id']);
                            $avail_badge = (isset($doc['availability_status']) && ($doc['availability_status'] == '1' || strtolower($doc['availability_status'])=='available')) ? 'badge-online' : 'badge-offline';
                        ?>
                        <div class="col-12">
                            <div class="card doctor-card">
                                <div style="display:flex; align-items:center; gap:1rem; width:100%;">
                                    <img src="<?php echo e($img); ?>" class="doc-img" alt="Doctor image" onerror="this.onerror=null;this.src='https://via.placeholder.com/150?text=Doctor';">
                                    <div style="flex:1;">
                                        <div class="doc-name"><?php echo e($full_name ?: ($doc['first_name'].' '.$doc['last_name'])); ?></div>
                                        <div class="doc-meta">
                                            <span><?php echo e($doc['specialty_name'] ?: 'General'); ?></span> •
                                            <span><?php echo e($doc['email']); ?></span> •
                                            <span><?php echo e($doc['phone_number']); ?></span>
                                            <?php if ($doc['consultation_fee'] !== null && $doc['consultation_fee'] !== ''): ?>
                                                • <span>Fee: ₹<?php echo e(number_format($doc['consultation_fee'], 2)); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mt-1 small text-muted">
                                            Availability: <span class="<?php echo $avail_badge; ?> py-1 px-2 rounded"><?php echo e($avail_text); ?></span>
                                        </div>
                                    </div>

                                    <div style="min-width:170px; display:flex; gap:.5rem; justify-content:flex-end;">
                                        <a href="doctor_view.php?id=<?php echo (int)$doc['doctor_id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> View</a>
                                        <a href="doctor_edit.php?id=<?php echo (int)$doc['doctor_id']; ?>" class="btn btn-sm btn-outline-warning"><i class="fas fa-edit"></i> Edit</a>
                                        <a href="doctor_delete.php?id=<?php echo (int)$doc['doctor_id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this doctor?');"><i class="fas fa-trash"></i></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <nav class="mt-4" aria-label="Doctors pagination">
                <ul class="pagination">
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

        <!-- Right Sidebar -->
        <div class="col-md-3">
            <div class="card mb-3">
                <div class="card-header bg-white fw-bold">Quick Actions</div>
                <div class="list-group list-group-flush">
                    <a href="doctor_add.php" class="list-group-item list-group-item-action"><i class="fas fa-plus-circle fa-fw me-2"></i> Add New Doctor</a>
                    <a href="specialties_manage.php" class="list-group-item list-group-item-action"><i class="fas fa-tags fa-fw me-2"></i> Manage Specialties</a>

                    <a href="review_manage.php" class="list-group-item list-group-item-action"><i class="fas fa-comments fa-fw me-2"></i> View Ratings & Reviews</a>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-white fw-bold">Top Specialties</div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($specialties as $s): ?>
                            <li class="mb-2">
                                <a href="?specialty=<?php echo (int)$s['specialty_id']; ?>" class="text-decoration-none"><?php echo e($s['name']); ?></a>
                            </li>
                        <?php endforeach; ?>
                        <?php if (empty($specialties)): ?>
                            <li class="text-muted">No specialties configured.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>