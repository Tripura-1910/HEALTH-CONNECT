<?php
// my_bookings.php
session_start();

// ----------- CONFIG: adjust to your DB -------------
$dbHost = 'localhost';
$dbName = 'health';
$dbUser = 'root';
$dbPass = '';
$dsn = "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4";
// --------------------------------------------------

// --- require logged-in patient ---
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
$patient_id = (int)$_SESSION['user_id'];

// --- PDO connection ---
try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    echo "Database connection error.";
    exit;
}

// --- Handle cancellation POST (CSRF minimal token included) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['flash_error'] = "Invalid request.";
        header('Location: '.$_SERVER['PHP_SELF']);
        exit;
    }

    $appt_id = (int)($_POST['appointment_id'] ?? 0);
    if ($appt_id <= 0) {
        $_SESSION['flash_error'] = "Invalid appointment.";
        header('Location: '.$_SERVER['PHP_SELF']);
        exit;
    }

    $sql = "SELECT appointment_date, appointment_time, status 
            FROM appointments 
            WHERE appointment_id = :id AND patient_id = :pid LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id'=>$appt_id, ':pid'=>$patient_id]);
    $appt = $stmt->fetch();

    if (!$appt) {
        $_SESSION['flash_error'] = "Appointment not found.";
    } elseif (strtolower($appt['status']) !== 'pending') {
        $_SESSION['flash_error'] = "Only upcoming booked appointments can be cancelled.";
    } else {
        $appointment_dt = DateTime::createFromFormat('Y-m-d H:i:s', $appt['appointment_date'].' '.$appt['appointment_time']);
        $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
        if ($appointment_dt <= $now) {
            $_SESSION['flash_error'] = "Past appointments cannot be cancelled.";
        } else {
            $upd = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE appointment_id = :id AND patient_id = :pid");
            $upd->execute([':id'=>$appt_id, ':pid'=>$patient_id]);
            $_SESSION['flash_success'] = "Appointment cancelled successfully.";
        }
    }
    header('Location: '.$_SERVER['PHP_SELF']);
    exit;
}

// --- generate CSRF token ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf_token = $_SESSION['csrf_token'];

// --- Flash messages ---
$flash_success = $_SESSION['flash_success'] ?? null;
$flash_error = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// --- Filtering / search / pagination variables (simple) ---
$search = trim($_GET['q'] ?? '');
$status_filter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

// --- Build query with optional search/status ---
// NOTE: doctors table is expected to have specialty_id referencing specialties.specialty_id
$where = "WHERE a.patient_id = :pid";
$params = [':pid' => $patient_id];

if ($status_filter) {
    $where .= " AND LOWER(a.status) = :status";
    $params[':status'] = strtolower($status_filter);
}
if ($search !== '') {
    // search across doctor name, purpose, and date
    $where .= " AND ( d.first_name LIKE :s OR a.appointment_date LIKE :s)";
    $params[':s'] = "%$search%";
}

// Count total (keep join to doctors for search on doctor name)
$countSql = "SELECT COUNT(*) 
             FROM appointments a 
             LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
             $where";
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$pages = max(1, ceil($total / $perPage));

// Fetch page of appointments with doctor info and specialty name from specialties table
$sql = "SELECT 
            a.*,
            COALESCE(d.first_name, '—') AS doctor_name,
            COALESCE(s.name, 'General') AS doctor_specialty
        FROM appointments a
        LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
        LEFT JOIN specialties s ON d.specialty_id = s.specialty_id
        $where
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
        LIMIT :lim OFFSET :off";
$params[':lim'] = $perPage;
$params[':off'] = $offset;

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    if ($k === ':lim' || $k === ':off') {
        $stmt->bindValue($k, (int)$v, PDO::PARAM_INT);
    } else {
        $stmt->bindValue($k, $v);
    }
}
$stmt->execute();
$appointments = $stmt->fetchAll();

function status_badge($s) {
    $s = strtolower($s);
    if ($s === 'booked') return '<span class="badge badge-booked">Approved</span>';
    if ($s === 'confirmed') return '<span class="badge badge-confirmed">Confirmed</span>';
    if ($s === 'completed') return '<span class="badge badge-completed">Completed</span>';
    if ($s === 'cancelled') return '<span class="badge badge-cancelled">Cancelled</span>';
    return '<span class="badge">'.htmlspecialchars($s).'</span>';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>My Appointments</title>
<link rel="stylesheet" href="../includes/styles/style.css">
<style>
:root{
  --bg:#f6f8fb;
  --card:#ffffff;
  --muted:#6b7280;
  --accent:#0f766e;
  --danger:#dc2626;
  --success:#16a34a;
  --glass: rgba(15,119,110,0.06);
  font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:#111827;line-height:1.45}
.container1{max-width:1100px;margin:28px auto;padding:20px}
.header{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px}
.h-title{font-size:20px;font-weight:700;display:flex;gap:12px;align-items:center}
.h-sub{color:var(--muted);font-size:13px}
.control-row{display:flex;gap:12px;flex-wrap:wrap;align-items:center}

.input, .select {
  padding:10px 12px;border-radius:10px;border:1px solid #e6e9ef;background:transparent;font-size:14px;
}
.btns {
  display:inline-block;padding:10px 14px;border-radius:10px;border:0;background:var(--accent);color:white;font-weight:600;cursor:pointer;
}
.btns-ghost{background:transparent;border:1px solid #e6e9ef;color:var(--accent)}
.flash{padding:10px 14px;border-radius:8px;margin-bottom:12px}
.flash.success{background: #ecfdf5;color: #064e3b}
.flash.error{background:#fff1f2;color:#7f1d1d}

.card{background:var(--card);border-radius:12px;padding:18px;box-shadow:0 6px 18px rgba(12,20,40,0.06)}
.table{width:100%;border-collapse:collapse;margin-top:12px}
.table th{font-size:13px;text-align:left;color:var(--muted);padding:12px 10px;border-bottom:1px solid #f1f3f7}
.table td{padding:12px 10px;border-bottom:1px solid #f8fafc;vertical-align:middle}
.doctor {font-weight:600}
.small{font-size:13px;color:var(--muted)}

.badge{display:inline-block;padding:6px 10px;border-radius:999px;font-weight:600;font-size:12px}
.badge-booked{background:var(--glass);color:var(--accent);border:1px solid rgba(15,119,110,0.12)}
.badge-confirmed{background:#eef2ff;color:#3730a3;border:1px solid rgba(99,102,241,0.12)}
.badge-completed{background:#ecfdf5;color:var(--success);border:1px solid rgba(16,185,129,0.12)}
.badge-cancelled{background:#fff1f2;color:var(--danger);border:1px solid rgba(220,38,38,0.08)}

.actions {display:flex;gap:8px;align-items:center}
.action-btn{padding:8px 10px;border-radius:8px;border:1px solid #e6e9ef;background:white;cursor:pointer;font-size:13px}
.action-view{color:var(--accent)}
.action-cancel{color:var(--danger);border-color:rgba(220,38,38,0.08)}

.pagination{display:flex;gap:8px;align-items:center;justify-content:flex-end;margin-top:14px}
.page-num{padding:8px 10px;border-radius:7px;border:1px solid #e6e9ef;background:white;cursor:pointer}
.page-num.active{background:var(--accent);color:white;border-color:transparent}

@media (max-width:820px){
  .table thead{display:none}
  .table tr{display:block;margin-bottom:12px;background:#fff;padding:12px;border-radius:10px}
  .table td{display:flex;padding:6px 0;border-bottom:0}
  .table td:before{content:attr(data-label);flex:0 0 120px;color:var(--muted);font-size:13px}
  .pagination{justify-content:center}
}
</style>
</head>
<body>
         <header class="main-header">
        <div class="container header-content">
            <a href="/" class="logo">
                <img src="../includes/images/download.webp" alt="Hospital Logo">
                <span class="brand-name">HEALTH CONNECT</span>
            </a>
            
            <nav class="primary-nav">
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="specialties.php">Medical Specialties</a></li>
                    <li><a href="doctors.php">Find a Doctor</a></li>
                    <li><a href="user_booking.php">My Bookings</a></li>
                    <?php if(isset($_SESSION['user_id'])) : ?>
                <li><a href="user_prescriptions.php">Prescriptions</a></li>
                <?php endif; ?>
                    <li><a href="../location.php">Locations</a></li>
                    <li><a href="../about.php">About Us</a></li>
                </ul>
            </nav>

            <div class="auth-buttons">
                <?php if(isset($_SESSION['user_id'])) : ?>
               
                 <a href="../logout.php" class="btn btn-register" onclick="return confirm('Do you want to logout?');">Logout</a>
                    <?php else : ?>
                <a href="../login.php" class="btn btn-login">Login</a>
                <a href="../register.php" class="btn btn-register">Register</a>
                <?php endif; ?>
                </div>
        </div>
    </header>
<div class="container1">
  <div class="header">
    <div>
      <div class="h-title">My Appointments</div>
      <div class="h-sub">View and manage your bookings — upcoming appointments, history, and cancellations.</div>
    </div>
    <div class="control-row">
      <form method="get" style="display:flex;gap:8px;align-items:center">
        <input class="input" name="q" placeholder="Search doctor, purpose or date (YYYY-MM-DD)" value="<?=htmlspecialchars($search)?>" />
        <select class="select" name="status">
          <option value="">All statuses</option>
          <option value="approved" <?= $status_filter==='booked' ? 'selected' : '' ?>>Approved</option>
          <option value="confirmed" <?= $status_filter==='confirmed' ? 'selected' : '' ?>>Confirmed</option>
          <option value="completed" <?= $status_filter==='completed' ? 'selected' : '' ?>>Completed</option>
          <option value="cancelled" <?= $status_filter==='cancelled' ? 'selected' : '' ?>>Cancelled</option>
        </select>
        <button class="btns-ghost" type="submit">Filter</button>
      </form>
    </div>
  </div>

  <?php if ($flash_success): ?>
    <div class="flash success"><?=htmlspecialchars($flash_success)?></div>
  <?php endif; ?>
  <?php if ($flash_error): ?>
    <div class="flash error"><?=htmlspecialchars($flash_error)?></div>
  <?php endif; ?>

  <div class="card">
    <?php if (empty($appointments)): ?>
      <div class="small">You have no appointments matching your filters.</div>
    <?php else: ?>
      <table class="table" role="table" aria-label="My appointments">
        <thead>
          <tr>
            <th>Appointment</th>
            <th>Doctor</th>
            <th>Purpose</th>
            <th>Date & Time</th>
            <th>Status</th>
            <th style="text-align:right">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($appointments as $a):
            $appt_dt = DateTime::createFromFormat('Y-m-d H:i:s', $a['appointment_date'].' '.$a['appointment_time']);
            $is_future = $appt_dt > new DateTime('now', new DateTimeZone('Asia/Kolkata'));
        ?>
          <tr>
            <td data-label="Appointment">
              <div class="small">#<?=htmlspecialchars($a['appointment_id'])?></div>
            </td>
            <td data-label="Doctor">
              <div class="doctor"><?=htmlspecialchars($a['doctor_name'])?></div>
              <div class="small"><?=htmlspecialchars($a['doctor_specialty'])?></div>
            </td>
            <td data-label="Purpose"><div class="small"><?=htmlspecialchars($a['purpose_of_visit'])?></div></td>
            <td data-label="Date & Time">
              <div class="small"><?=htmlspecialchars($a['appointment_date'])?> · <?=htmlspecialchars(substr($a['appointment_time'],0,5))?></div>
            </td>
            <td data-label="Status"><?=status_badge($a['status'])?></td>
            <td data-label="Actions" style="text-align:right">
              <div class="actions">
<button class="action-btn action-view" type="button"
        data-json='<?= htmlspecialchars(json_encode($a), ENT_QUOTES, 'UTF-8') ?>'
        onclick="viewDetailsFromButton(this)">
  View
</button>

                <?php if (strtolower($a['status']) === 'pending' && $is_future): ?>
                  <form method="post" style="display:inline" onsubmit="return confirmCancel()">
                    <input type="hidden" name="csrf_token" value="<?=$csrf_token?>">
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="appointment_id" value="<?=htmlspecialchars($a['appointment_id'])?>">
                    <button class="action-btn action-cancel" type="submit">Cancel</button>
                  </form>
                <?php else: ?>
                  <button class="action-btn" disabled style="opacity:0.6">No action</button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>

      <div style="display:flex;align-items:center;justify-content:space-between;margin-top:12px">
        <div class="small">Showing <?=min($total, $offset+1)?> – <?=min($total, $offset + count($appointments))?> of <?=$total?> appointments</div>
        <div class="pagination" role="navigation" aria-label="Pagination">
          <?php if ($page > 1): ?>
            <a class="page-num" href="?<?=http_build_query(array_merge($_GET, ['page'=>$page-1]))?>">&laquo; Prev</a>
          <?php endif; ?>
          <?php for ($p = 1; $p <= $pages; $p++): 
              if ($pages > 7 && abs($p - $page) > 3 && $p !== 1 && $p !== $pages) {
                  if ($p === 2 || $p === $pages-1) echo '<span class="page-num">...</span>';
                  continue;
              }
          ?>
            <a class="page-num <?= $p===$page ? 'active' : '' ?>" href="?<?=http_build_query(array_merge($_GET, ['page'=>$p]))?>"><?=$p?></a>
          <?php endfor; ?>
          <?php if ($page < $pages): ?>
            <a class="page-num" href="?<?=http_build_query(array_merge($_GET, ['page'=>$page+1]))?>">Next &raquo;</a>
          <?php endif; ?>
        </div>
      </div>

    <?php endif; ?>
  </div>
</div>

<div id="detailModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.45);align-items:center;justify-content:center;padding:20px;">
  <div style="background:white;border-radius:12px;max-width:720px;width:100%;padding:18px;box-shadow:0 12px 30px rgba(2,6,23,0.3)">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
      <div style="font-weight:700">Appointment details</div>
      <button onclick="closeModal()" style="background:transparent;border:0;font-size:18px;cursor:pointer">✕</button>
    </div>
    <div id="detailContent" style="font-size:14px;color:#111827"></div>
    <div style="text-align:right;margin-top:12px">
      <button class="btns-ghost" onclick="closeModal()">Close</button>
    </div>
  </div>
</div>

<script>
function viewDetailsFromButton(btn) {
  var json = btn.getAttribute('data-json');
  try {
    var obj = JSON.parse(json);  // safely parse JSON from data attribute
    showAppointmentModal(obj);
  } catch (err) {
    console.error('Failed to parse appointment JSON', err, json);
    alert('Unable to open appointment details (data error).');
  }
}

function showAppointmentModal(obj) {
  var apptId = obj.appointment_id ?? '';
  var status = obj.status ?? '';
  var doctorName = obj.doctor_name ?? '—';
  var doctorSpecialty = obj.doctor_specialty ?? '—';
  var purpose = obj.purpose_of_visit ?? '—';
  var date = obj.appointment_date ?? '—';
  var time = (obj.appointment_time || '').slice(0,5) || '—';
  var bookedAt = obj.booked_at ?? '—';

  var content = '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">';
  content += '<div><strong>Appointment ID</strong><div class="small">'+escapeHtml(apptId)+'</div></div>';
  content += '<div><strong>Status</strong><div class="small">'+escapeHtml(status)+'</div></div>';
  content += '<div><strong>Doctor</strong><div class="small">'+escapeHtml(doctorName)+'</div></div>';
  content += '<div><strong>Specialty</strong><div class="small">'+escapeHtml(doctorSpecialty)+'</div></div>';
  content += '<div style="grid-column:1/-1"><strong>Purpose</strong><div class="small">'+escapeHtml(purpose)+'</div></div>';
  content += '<div><strong>Date</strong><div class="small">'+escapeHtml(date)+'</div></div>';
  content += '<div><strong>Time</strong><div class="small">'+escapeHtml(time)+'</div></div>';
  content += '<div style="grid-column:1/-1"><strong>Booked at</strong><div class="small">'+escapeHtml(bookedAt)+'</div></div>';
  content += '</div>';

  document.getElementById('detailContent').innerHTML = content;
  document.getElementById('detailModal').style.display = 'flex';
}

function closeModal(){ document.getElementById('detailModal').style.display = 'none'; }

function escapeHtml(text) {
  if (text === null || text === undefined) return '';
  return String(text).replace(/[&<>"']/g, function(m){ 
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]; 
  });
}
</script>
</body>
</html>