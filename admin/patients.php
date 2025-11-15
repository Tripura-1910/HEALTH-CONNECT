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

// Helper: escape output
function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// Input: search, joined_days filter, page
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$joined_days = isset($_GET['joined_days']) ? (int)$_GET['joined_days'] : 0; // 0 = all
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Build WHERE clauses
$where = ["1"];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = "(first_name LIKE CONCAT('%', ?, '%') OR last_name LIKE CONCAT('%', ?, '%') OR email LIKE CONCAT('%', ?, '%') OR phone_number LIKE CONCAT('%', ?, '%'))";
    $types .= 'ssss';
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

if ($joined_days > 0) {
    $where[] = "created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)";
    $types .= 'i';
    $params[] = $joined_days;
}

$where_sql = implode(' AND ', $where);

// Total patients for pagination
$total_sql = "SELECT COUNT(*) FROM patients WHERE $where_sql";
$stmt = $conn->prepare($total_sql);
if ($stmt) {
    if ($types !== '') {
        $bind_names = [];
        $bind_names[] = $types;
        for ($i=0;$i<count($params);$i++) $bind_names[] = &$params[$i];
        call_user_func_array([$stmt, 'bind_param'], $bind_names);
        unset($bind_names);
    }
    $stmt->execute();
    $stmt->bind_result($total_count);
    $stmt->fetch();
    $stmt->close();
} else {
    $total_count = 0;
}
$total_pages = max(1, ceil($total_count / $per_page));

// Fetch patient rows (with last appointment date)
$sql = "
    SELECT 
        p.patient_id,
        p.first_name,
        p.last_name,
        p.email,
        p.phone_number,
        p.address,
        p.created_at,
        (SELECT GROUP_CONCAT(CONCAT(a.appointment_date, ' ', a.appointment_time, ':', a.status) ORDER BY a.appointment_date DESC SEPARATOR '|||') 
            FROM appointments a WHERE a.patient_id = p.patient_id LIMIT 3) AS recent_appts
    FROM patients p
    WHERE $where_sql
    ORDER BY p.created_at DESC
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

// Bind params + pagination
$bind_types = $types . 'ii';
$bind_params = [];
foreach ($params as $p) $bind_params[] = $p;
$bind_params[] = $per_page;
$bind_params[] = $offset;

// prepare refs
$bind_names = [];
$bind_names[] = $bind_types;
for ($i=0;$i<count($bind_params);$i++) $bind_names[] = &$bind_params[$i];
call_user_func_array([$stmt, 'bind_param'], $bind_names);

$stmt->execute();
$res = $stmt->get_result();
$patients = [];
while ($row = $res->fetch_assoc()) $patients[] = $row;
$stmt->close();

// Helper to format "joined" text
function human_joined($created_at) {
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

// Small helper to parse recent_appts string
function parse_recent_appts($s) {
    if (empty($s)) return [];
    $items = explode('|||', $s);
    $out = [];
    foreach ($items as $it) {
        // expected format: date time:status (we concatenated that way)
        $out[] = $it;
    }
    return $out;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Connect - Patients</title>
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
        .patient-row { padding:.75rem; display:flex; gap:1rem; align-items:center; }
        .pat-avatar { width:56px; height:56px; border-radius:50%; background:#e9ecef; display:flex; align-items:center; justify-content:center; font-weight:600; color:#495057; }
        .pat-name { font-size:1.02rem; font-weight:600; }
        .pat-meta { font-size:0.9rem; color:var(--secondary-color); }
        .small-muted { font-size:0.85rem; color:#6c757d; }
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
                <li class="nav-item"><a class="nav-link" href="doctors.php"><i class="fas fa-user-md"></i> Doctors</a></li>
                <li class="nav-item"><a class="nav-link active-link" href="patients.php"><i class="fas fa-users"></i> Patients</a></li>
                <li class="nav-item"><a class="nav-link" href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                 <li class="nav-item"><a class="nav-link" href="review_manage.php"><i class="fas fa-calendar-check"></i> Reviews</a></li>
            </ul>
        </div>
        <div class="d-flex align-items-center">
            <form class="d-flex me-2" method="get" style="gap:.4rem;">
                <input type="hidden" name="page" value="1">
                <input name="search" class="form-control" value="<?php echo e($search); ?>" placeholder="Search patient name, email or phone...">
                <button class="btn btn-outline-primary btn-sm"><i class="fas fa-search"></i></button>
            </form>
            <a class="btn btn-outline-success btn-sm me-2" href="patient_add.php"><i class="fas fa-plus"></i> Add Patient</a>
                 <a class="btn btn-outline-danger btn-sm" href="../logout.php" onclick="return confirm('Are you sure you wanna logout?');">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid content-area">
    <h3 class="mb-3">Patients</h3>

    <div class="row mb-3">
        <div class="col-md-9">
            <div class="card p-3 mb-3">
                <div class="d-flex justify-content-between filter-row">
                    <div class="d-flex align-items-center" style="gap:.75rem;">
                        <form method="get" class="d-flex" style="gap:.5rem;">
                            <input type="hidden" name="page" value="1">
                            <input name="search" class="form-control" value="<?php echo e($search); ?>" placeholder="Search patients...">
                            <select name="joined_days" class="form-select" style="width:220px;">
                                <option value="0" <?php if($joined_days==0) echo 'selected'; ?>>All joined</option>
                                <option value="7" <?php if($joined_days==7) echo 'selected'; ?>>Joined last 7 days</option>
                                <option value="30" <?php if($joined_days==30) echo 'selected'; ?>>Joined last 30 days</option>
                                <option value="90" <?php if($joined_days==90) echo 'selected'; ?>>Joined last 90 days</option>
                            </select>
                            <button class="btn btn-primary btn-sm" type="submit"><i class="fas fa-filter"></i> Filter</button>
                        </form>
                    </div>

                    <div class="text-muted">
                        Showing <?php echo count($patients); ?> of <?php echo (int)$total_count; ?> patients
                    </div>
                </div>
            </div>

            <!-- Patients List -->
            <div class="row g-3">
                <?php if (empty($patients)): ?>
                    <div class="col-12"><div class="card p-3 text-center text-muted">No patients found.</div></div>
                <?php else: ?>
                    <?php foreach ($patients as $p): ?>
                        <?php
                            $name = trim($p['first_name'] . ' ' . $p['last_name']);
                            $avatar_text = strtoupper(substr($p['first_name'],0,1) . substr($p['last_name'],0,1));
                            $joined = human_joined($p['created_at']);
                            $recent = parse_recent_appts($p['recent_appts']);
                        ?>
                        <div class="col-12">
                            <div class="card patient-row">
                                <div style="display:flex; align-items:center; gap:1rem; width:100%;">
                                    <div class="pat-avatar"><?php echo e($avatar_text ?: 'P'); ?></div>
                                    <div style="flex:1;">
                                        <div class="pat-name"><?php echo e($name ?: $p['email']); ?></div>
                                        <div class="pat-meta">
                                            <span><?php echo e($p['email']); ?></span> •
                                            <span><?php echo e($p['phone_number']); ?></span> •
                                            <span class="small-muted">Joined: <?php echo e($joined); ?></span>
                                        </div>

                                        <?php if (!empty($recent)): ?>
                                            <div class="mt-1 small text-muted">
                                                Recent appointments:
                                                <?php foreach ($recent as $i => $ra): 
                                                    // try to split into date time:status
                                                    $parts = explode(':', $ra);
                                                    $status = count($parts) >= 2 ? array_pop($parts) : '';
                                                    $dt = implode(':', $parts);
                                                    if ($i) echo ' | ';
                                                ?>
                                                    <span><?php echo e($dt); ?> <strong><?php echo e($status); ?></strong></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="mt-1 small text-muted">No recent appointments</div>
                                        <?php endif; ?>
                                    </div>

                                    <div style="min-width:170px; display:flex; gap:.5rem; justify-content:flex-end;">
                                        <a href="patient_view.php?id=<?php echo (int)$p['patient_id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> View</a>
                                        <a href="patient_edit.php?id=<?php echo (int)$p['patient_id']; ?>" class="btn btn-sm btn-outline-warning"><i class="fas fa-edit"></i> Edit</a>
                                        <a href="patient_delete.php?id=<?php echo (int)$p['patient_id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this patient?');"><i class="fas fa-trash"></i></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <nav class="mt-4" aria-label="Patients pagination">
                <ul class="pagination">
                    <?php
                        $base_q = $_GET;
                        for ($pnum = 1; $pnum <= $total_pages; $pnum++):
                            $base_q['page'] = $pnum;
                            $link = '?' . http_build_query($base_q);
                    ?>
                        <li class="page-item <?php if($pnum==$page) echo 'active'; ?>">
                            <a class="page-link <?php if($pnum==$page) echo 'active'; ?>" href="<?php echo $link; ?>"><?php echo $pnum; ?></a>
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
                    <a href="patient_add.php" class="list-group-item list-group-item-action"><i class="fas fa-plus-circle fa-fw me-2"></i> Add New Patient</a>
                    <a href="appointments.php" class="list-group-item list-group-item-action"><i class="fas fa-calendar-plus fa-fw me-2"></i> View Appointments</a>
                    <a href="export_patient.php" class="list-group-item list-group-item-action"><i class="fas fa-download fa-fw me-2"></i> Export Patients CSV</a>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-white fw-bold">Recently Joined</div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php
                            // quick list of last 6 joined
                            $rs = $conn->query("SELECT first_name,last_name,email,created_at FROM patients ORDER BY created_at DESC LIMIT 6");
                            if ($rs && $rs->num_rows):
                                while ($r = $rs->fetch_assoc()):
                        ?>
                            <li class="list-group-item d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-bold text-primary"><?php echo e(trim($r['first_name'].' '.$r['last_name'])); ?></div>
                                    <small class="text-muted"><?php echo e($r['email']); ?></small>
                                </div>
                                <small class="text-success"><?php echo e(human_joined($r['created_at'])); ?></small>
                            </li>
                        <?php
                                endwhile;
                                $rs->free();
                            else:
                        ?>
                            <li class="list-group-item text-center text-muted">No recent joins</li>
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