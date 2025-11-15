<?php
session_start();
include 'doc_nav.php'; // your navigation (keeps existing nav/session handling)

if(!isset($_SESSION['user_id'])){
    header('location:../login.php');
    exit;
}

$doctor_id = $_SESSION['user_id'];

// Database configuration
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'health');

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch patients linked to this doctor - corrected query to get status of the latest appointment
$sql = "
    SELECT p.patient_id, p.first_name, p.last_name, p.email, p.phone_number,
           m.max_date AS last_appointment, a.status AS status
    FROM patients p
    INNER JOIN (
        SELECT patient_id, MAX(appointment_date) AS max_date
        FROM appointments
        WHERE doctor_id = ?
        GROUP BY patient_id
    ) m ON p.patient_id = m.patient_id
    INNER JOIN appointments a 
        ON a.patient_id = m.patient_id 
       AND a.appointment_date = m.max_date
       AND a.doctor_id = ?
    ORDER BY m.max_date DESC
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

// Bind doctor_id twice (for the subquery and the join)
$stmt->bind_param("ii", $doctor_id, $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Patients — Dashboard</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        :root{
            --bg: #f6f8fb;
            --card: #ffffff;
            --muted: #6b7280;
            --accent: #0d6efd;
            --accent-600: #0056b3;
            --surface-shadow: 0 6px 24px rgba(20,24,40,0.06);
            --pill-radius: 999px;
            --max-width: 1100px;
            --gap: 18px;
            --radius: 12px;
        }

        * { box-sizing: border-box; }
        body{
            margin:0;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
            background: linear-gradient(180deg, var(--bg), #eef2f7 200px);
            color: #111827;
            -webkit-font-smoothing:antialiased;
            -moz-osx-font-smoothing:grayscale;
            padding: 0px;
        }

        .bodymajor {
            margin:20px;
            padding:28px;
        }

        .wrap{
            max-width: var(--max-width);
            margin: 0 auto;
        }

        .header {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap: var(--gap);
            margin-bottom: 20px;
        }

        .page-title {
            display:flex;
            gap:14px;
            align-items:center;
        }
        .brand {
            width:56px;
            height:56px;
            border-radius:10px;
            background: linear-gradient(135deg,var(--accent),var(--accent-600));
            display:grid;
            place-items:center;
            color:#fff;
            font-weight:700;
            font-size:20px;
            box-shadow: var(--surface-shadow);
        }
        h1 {
            margin:0;
            font-size:20px;
            letter-spacing:-0.2px;
        }
        .sub { color:var(--muted); font-size:13px; margin-top:3px; }

        /* Controls */
        .controls {
            display:flex;
            gap:10px;
            align-items:center;
        }
        .search {
            background:var(--card);
            border:1px solid #e6e9ef;
            padding:8px 12px;
            border-radius:10px;
            display:flex;
            align-items:center;
            gap:8px;
            box-shadow: 0 2px 6px rgba(18,22,33,0.03);
        }
        .search input{
            border:0;
            outline:0;
            width:220px;
            font-size:14px;
        }
        .filter-btn{
            background:transparent;
            border:1px solid #e6e9ef;
            padding:8px 12px;
            border-radius:10px;
            cursor:pointer;
            font-size:14px;
        }

        /* Card */
        .card {
            background: var(--card);
            border-radius: var(--radius);
            padding:18px;
            box-shadow: var(--surface-shadow);
            margin-top:8px;
        }

        /* Table */
        .table-wrap {
            overflow: auto;
            margin-top: 10px;
        }
        table {
            border-collapse:collapse;
            width:100%;
            min-width:800px;
            font-size:14px;
        }
        thead th {
            text-align:left;
            padding:12px 14px;
            font-weight:600;
            color:#374151;
            font-size:13px;
            background: linear-gradient(90deg,#ffffff, #fbfdff);
            position: sticky;
            top:0;
            z-index:2;
            border-bottom:1px solid #eef2f6;
        }
        tbody tr {
            transition: background .12s ease;
        }
        tbody tr:hover { background: #fbfdff; }
        td {
            padding:14px;
            border-bottom:1px solid #f1f5f9;
            vertical-align: middle;
        }

        /* Avatar cell */
        .patient {
            display:flex;
            align-items:center;
            gap:12px;
        }
        .avatar{
            width:44px;
            height:44px;
            border-radius:10px;
            background: #f3f4f6;
            display:grid;
            place-items:center;
            font-weight:700;
            color:#0f172a;
            font-size:14px;
        }
        .patient-name { font-weight:600; color:#0f172a; }
        .patient-sub { font-size:13px; color:var(--muted); margin-top:4px; }

        /* Status pills */
        .status-pill {
            display:inline-block;
            padding:6px 10px;
            border-radius: var(--pill-radius);
            font-weight:600;
            font-size:13px;
            color:#fff;
            text-transform:capitalize;
            letter-spacing:0.2px;
        }
        .status-Pending { background: #f59e0b; }      /* amber */
        .status-Completed { background: #10b981; }    /* green */
        .status-Visited { background: #06b6d4; }      /* teal */
        .status-Approved { background: #3b82f6; }     /* blue */
        .status-Cancelled { background: #ef4444; }    /* red */
        .status-Rescheduled { background: #8b5cf6; }  /* purple */
        .status-NA { background: #9ca3af; }

        /* Right aligned cells */
        .right { text-align:right; color:var(--muted); font-size:14px; }

        /* Empty state */
        .empty {
            text-align:center;
            padding:36px 18px;
            color:var(--muted);
        }

        /* Responsive tweaks */
        @media (max-width: 880px) {
            .search input { width:130px; }
            table { min-width: 700px; }
        }
        @media (max-width: 640px) {
            :root { --max-width: 1000px; }
            .header { flex-direction:column; align-items:stretch; gap:12px; }
            .controls { justify-content:space-between; }
            table { font-size:13px; min-width:640px; }
            td { padding:10px; }
        }

        /* small helper */
        .muted { color:var(--muted); font-size:13px; }
    </style>
</head>
<body>
<div class="bodymajor">
    <div class="wrap">
    <div class="header">
        <div class="page-title">
            <div class="brand" aria-hidden="true">DR</div>
            <div>
                <h1>My Patients</h1>
                <div class="sub">Patients & latest appointment summary</div>
            </div>
        </div>

        <div class="controls" role="group" aria-label="table controls">
            <div class="search" title="Search patients by name, email or phone">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#9AA4B2" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 20l-4.35-4.35M10.5 18A7.5 7.5 0 1 1 10.5 3a7.5 7.5 0 0 1 0 15z" stroke="#9AA4B2" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg>
                <input id="searchBox" type="search" placeholder="Search name, email or phone" aria-label="Search patients">
            </div>
            <button class="filter-btn" id="showAll">Show all</button>
        </div>
    </div>

    <div class="card" aria-live="polite">
        <?php if ($result->num_rows > 0): ?>
            <div class="table-wrap" role="region" aria-label="Patients table">
                <table id="patientsTable">
                    <thead>
                        <tr>
                            <th style="width:48px;">#</th>
                            <th>Patient</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th style="width:170px;">Last Appointment</th>
                            <th style="width:140px; text-align:left;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                    $count = 1;
                    while($row = $result->fetch_assoc()): 
                        $full_name = trim($row['first_name'] . ' ' . $row['last_name']);
                        $status_raw = isset($row['status']) && $row['status'] !== '' ? $row['status'] : 'N/A';
                        // sanitize for CSS class: only letters, numbers, hyphen, underscore
                        $status_class = 'status-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $status_raw);
                        $last_app = isset($row['last_appointment']) ? $row['last_appointment'] : null;

                        // prepare avatar initials
                        $parts = preg_split('/\s+/', $full_name);
                        $initials = strtoupper(substr($parts[0],0,1) . (isset($parts[1]) ? substr($parts[1],0,1) : ''));
                    ?>
                        <tr data-name="<?php echo htmlspecialchars(strtolower($full_name)); ?>" 
                            data-email="<?php echo htmlspecialchars(strtolower($row['email'])); ?>"
                            data-phone="<?php echo htmlspecialchars(preg_replace('/\D/','',$row['phone_number'])); ?>">
                            <td class="muted"><?php echo $count++; ?></td>
                            <td>
                                <div class="patient">
                                    <div class="avatar" aria-hidden="true"><?php echo htmlspecialchars($initials); ?></div>
                                    <div>
                                        <div class="patient-name"><?php echo htmlspecialchars($full_name); ?></div>
                                        <div class="patient-sub">ID: <?php echo htmlspecialchars($row['patient_id']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><div class="muted"><?php echo htmlspecialchars($row['email']); ?></div></td>
                            <td><div class="muted"><?php echo htmlspecialchars($row['phone_number']); ?></div></td>
                            <td class="muted"><?php echo $last_app ? htmlspecialchars($last_app) : '<span class="muted">—</span>'; ?></td>
                            <td>
                                <span class="status-pill <?php echo htmlspecialchars($status_class); ?>">
                                    <?php echo htmlspecialchars($status_raw); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty">
                <strong>No patients found</strong>
                <div style="margin-top:8px;">You currently have no linked patients or no appointments recorded.</div>
            </div>
        <?php endif; ?>
    </div>
</div>
    </div>

<script>
(function(){
    const box = document.getElementById('searchBox');
    const table = document.getElementById('patientsTable');
    if (!box || !table) return; // nothing to do

    const tbody = table.tBodies && table.tBodies[0] ? table.tBodies[0] : table;
    const rows = Array.from(tbody.rows || []);

    // normalize a string for matching
    const norm = (s) => (s || '').toString().toLowerCase().trim();

    // clean phone digits
    const digits = (s) => (s || '').toString().replace(/\D/g, '');

    // perform filtering
    function filter(q){
        q = norm(q);
        const qDigits = digits(q);
        rows.forEach(r => {
            // gather searchable values
            const name = r.getAttribute('data-name') || norm(r.querySelector('.patient-name')?.textContent);
            const email = r.getAttribute('data-email') || norm(r.cells[2]?.textContent);
            const phone = r.getAttribute('data-phone') || digits(r.cells[3]?.textContent);
            const id = norm(r.querySelector('.patient-sub')?.textContent || r.cells[0]?.textContent || '');
            // build a single searchable string
            const hay = [name, email, phone, id].join(' ');
            const matches = q === '' ? true :
                (qDigits && phone.includes(qDigits)) // phone numeric search
                || (q && hay.indexOf(q) !== -1);     // text search (name/email/id)
            r.style.display = matches ? '' : 'none';
        });
    }

    // live input handler (debounce lightly)
    let timer = null;
    box.addEventListener('input', function(e){
        clearTimeout(timer);
        timer = setTimeout(() => filter(e.target.value), 120);
    });

    // support Escape key to clear
    box.addEventListener('keydown', function(e){
        if (e.key === 'Escape') {
            box.value = '';
            filter('');
        }
    });

    // show all button (if present)
    const showAllBtn = document.getElementById('showAll');
    if (showAllBtn) {
        showAllBtn.addEventListener('click', function(){
            box.value = '';
            filter('');
            box.focus();
        });
    }

    // optional: initially ensure everything visible
    filter('');
})();
</script>
</body>
</html>

<?php
$stmt->close();
$conn->close();
?>