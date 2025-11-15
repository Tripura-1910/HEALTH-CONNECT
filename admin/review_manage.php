<?php
session_start();
include("../includes/db/config2.php");

// Optional: restrict access to admin


// Handle delete review
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $conn->query("DELETE FROM ratings_reviews WHERE review_id = $delete_id");
    header("Location: review_manage.php?msg=Review deleted successfully");
    exit;
}

// Fetch reviews with doctor & patient details
$sql = "SELECT r.review_id, r.rating, r.review_text, r.created_at,
               d.first_name AS doctor_first, d.last_name AS doctor_last,
               p.first_name AS patient_first, p.last_name AS patient_last
        FROM ratings_reviews r
        JOIN doctors d ON r.doctor_id = d.doctor_id
        JOIN patients p ON r.patient_id = p.patient_id
        ORDER BY r.created_at DESC";
$result = $conn->query($sql);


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
    <title>Manage Reviews</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>

              :root {
            --primary-color: #037bfcff;
            --secondary-color: #6c757d;
            --light-bg: #f8f9fa;
            --white-bg: #ffffff;
            --header-height: 60px;
        }
        body { background-color: var(--light-bg); font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .admin-header { background-color: var(--white-bg); border-bottom: 1px solid #dee2e6; height: var(--header-height); }
        .nav-link { font-weight: 500; color: var(--secondary-color) !important; padding: 1.1rem 1rem; border-bottom: 3px solid transparent; }
        .nav-link.active-link { color: var(--primary-color) !important; border-bottom-color: var(--primary-color); }
      
        
        h2 {
            color: #333;
            text-align: center;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            border-radius:10px;
            background: #fff;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        th, td {
            padding: 12px 15px;
            border-bottom: 1px solid #ddd;
            text-align: center;
              border-radius:10px;
        }
        th {
            background: #3461c2ff;
            color: #fff;
        }
        tr:hover {
            background: #f1f1f1;
        }
        .delete-btn {
            color: #fff;
            background: #e74c3c;
            padding: 6px 12px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
        }
        .delete-btn:hover {
            background: #c0392b;
        }
        .stars {
            color: #ff9800;
        }
        .msg {
            background: #dff0d8;
            color: #3c763d;
            padding: 10px;
            margin: 15px 0;
            text-align: center;
            border-radius: 5px;
        }

        .division-head {
            margin:20px;
            padding:20px;
        }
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
                <li class="nav-item"><a class="nav-link" href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
                 <li class="nav-item"><a class="nav-link active-link" href="review_manage.php"><i class="fas fa-calendar-check"></i> Reviews</a></li>
            </ul>
        </div>
        <div class="d-flex align-items-center">
  
            <a class="btn btn-outline-success btn-sm me-2" href="doctor_add.php"><i class="fas fa-plus"></i> Add Doctor</a>
                 <a class="btn btn-outline-danger btn-sm" href="../logout.php" onclick="return confirm('Are you sure you wanna logout?');">Logout</a>
        </div>
    </div>
</nav>

<div class="division-head">
    <h2>Manage Reviews</h2>

<?php if(isset($_GET['msg'])): ?>
    <div class="msg"><?php echo htmlspecialchars($_GET['msg']); ?></div>
<?php endif; ?>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Doctor</th>
            <th>Patient</th>
            <th>Rating</th>
            <th>Review</th>
            <th>Date</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['review_id']; ?></td>
                    <td><?php echo $row['doctor_first']." ".$row['doctor_last']; ?></td>
                    <td><?php echo $row['patient_first']." ".$row['patient_last']; ?></td>
                    <td>
                        <span class="stars">
                            <?php for($i=1;$i<=5;$i++): ?>
                                <?php echo ($i <= $row['rating']) ? "★" : "☆"; ?>
                            <?php endfor; ?>
                        </span>
                    </td>
                    <td><?php echo nl2br(htmlspecialchars($row['review_text'])); ?></td>
                    <td><?php echo $row['created_at']; ?></td>
                    <td>
                        <a class="delete-btn" href="review_manage.php?delete_id=<?php echo $row['review_id']; ?>" onclick="return confirm('Are you sure you want to delete this review?');">
                            <i class="fa fa-trash"></i> Delete
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="7">No reviews found</td></tr>
        <?php endif; ?>
    </tbody>
</table>

    </div>
</body>
</html>