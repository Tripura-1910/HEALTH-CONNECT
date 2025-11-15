<?php
// appointments.php
session_start();
include '../includes/db/config.php';
include 'doc_nav.php';
// ensure logged in doctor
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: ../login.php'); exit;
}
$doctor_id = (int) $_SESSION['user_id'];

// Escape helper
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Optional: CSRF token (simple)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_token'];

// Fetch appointments (most recent first). Adjust query as needed (pagination).
$stmt = $pdo->prepare("
  SELECT a.appointment_id, a.patient_id, a.appointment_date, a.appointment_time, a.purpose_of_visit, a.status,
         p.first_name, p.last_name, p.phone_number, p.email
  FROM appointments a
  JOIN patients p ON p.patient_id = a.patient_id
  WHERE a.doctor_id = :doc
  ORDER BY a.appointment_date DESC, a.appointment_time DESC
  LIMIT 500
");
$stmt->execute([':doc' => $doctor_id]);
$appointments = $stmt->fetchAll();

// statuses allowed (order to show in dropdown)
$statuses = ['Pending','Approved','Viewing','Visited','Completed','Cancelled'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Appointments</title>
<style>
:root{--bg:#f6f8fb;--card:#fff;--accent:#0d6efd;--muted:#6b7280}
body{margin:0;font-family:Inter,Segoe UI,Arial;background:var(--bg);color:#111}
.container{max-width:1100px;margin:28px auto;padding:18px}
.header{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
.card{background:var(--card);border-radius:10px;padding:14px;box-shadow:0 6px 18px rgba(2,6,23,0.06)}
.table{width:100%;border-collapse:collapse}
.table th,.table td{padding:10px;border-bottom:1px solid #eef2f7;text-align:left;font-size:14px}
.table th{color:var(--muted);font-weight:600}
.status-pill{padding:6px 10px;border-radius:999px;font-size:13px;display:inline-block}
.status-Pending{background:rgba(99,102,241,0.10);color:#6366f1}
.status-Approved{background:rgba(250,204,21,0.12);color:#b45309}
.status-Viewing{background:rgba(14,165,233,0.1);color:#0ea5e9}
.status-Visited{background:rgba(59,130,246,0.08);color:#3b82f6}
.status-Completed{background:rgba(16,185,129,0.08);color:#10b981}
.status-Cancelled{background:rgba(239,68,68,0.08);color:#ef4444}

.select-status{padding:6px 8px;border-radius:8px;border:1px solid #e6eef8}
.btn{padding:8px 12px;border-radius:8px;border:none;background:var(--accent);color:white;cursor:pointer}
.small{font-size:13px;color:var(--muted)}
.row-highlight{background:#fbfdff}
.notice{padding:8px;margin-bottom:12px;border-radius:8px;background:#f0f9ff;color:#0369a1;border:1px solid #c7efff}
.search{margin-right:12px}
.flex{display:flex;gap:10px;align-items:center}
@media (max-width:800px){
  .table th:nth-child(4), .table td:nth-child(4){display:none}
}
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <div>
      <h2 style="margin:0">My Appointments</h2>
      <div class="small">View and update appointment status</div>
    </div>

    <div class="flex">
      <input id="q" class="search" type="text" placeholder="Search by patient or phone" oninput="filterRows()" style="padding:8px;border-radius:8px;border:1px solid #e6eef8">
      <button class="btn" onclick="location.reload()">Refresh</button>
    </div>
  </div>

  <div class="card">
    <div class="notice">
      Click the status dropdown to update an appointment's state. Changes save immediately.
    </div>

    <table class="table" id="appointmentsTable">
      <thead>
        <tr>
          <th>#</th>
          <th>When</th>
          <th>Patient</th>
          <th>Purpose</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if(count($appointments)===0): ?>
          <tr><td colspan="6" class="small">No appointments found.</td></tr>
        <?php else: foreach($appointments as $i => $a): 
            $sid = e($a['appointment_id']);
            $status = e($a['status'] ?: 'Pending');
            $rowClass = ($status === 'Completed' || $status === 'Visited') ? 'row-highlight' : '';
        ?>
        <tr id="row-<?php echo $sid; ?>" class="<?php echo $rowClass; ?>">
          <td style="width:45px"><?php echo $i+1; ?></td>
          <td style="min-width:150px">
            <div style="font-weight:600"><?php echo e(date('M d, Y', strtotime($a['appointment_date']))); ?></div>
            <div class="small"><?php echo e(date('h:i A', strtotime($a['appointment_time']))); ?></div>
          </td>
          <td>
            <div style="font-weight:600"><?php echo e($a['first_name'].' '.$a['last_name']); ?></div>
            <div class="small"><?php echo e($a['phone_number'] ?: '-'); ?> • <?php echo e($a['email'] ?: '-'); ?></div>
          </td>
          <td><?php echo e($a['purpose_of_visit'] ?: '-'); ?></td>
          <td>
            <span id="pill-<?php echo $sid; ?>" class="status-pill status-<?php echo str_replace(' ', '-', $status); ?>">
              <?php echo $status; ?>
            </span>
          </td>
          <td style="min-width:220px">
            <select class="select-status" data-aid="<?php echo $sid; ?>">
              <?php foreach($statuses as $st): ?>
                <option value="<?php echo e($st); ?>" <?php if($st === $status) echo 'selected'; ?>><?php echo e($st); ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn" style="margin-left:8px" onclick="openPatient(<?php echo e($a['patient_id']); ?>)">View</button>
            <span id="msg-<?php echo $sid; ?>" class="small" style="margin-left:8px"></span>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
// client-side logic for status updates
const csrf = "<?php echo $csrf; ?>";

function filterRows(){
  const q = document.getElementById('q').value.toLowerCase();
  document.querySelectorAll('#appointmentsTable tbody tr').forEach(r=>{
    r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}

function openPatient(patientId){
  // simple navigation; replace with modal if you have patient details modal
  window.location.href = 'patient_view.php?patient_id=' + encodeURIComponent(patientId);
}

// attach change listeners
document.querySelectorAll('.select-status').forEach(sel=>{
  sel.addEventListener('change', function(){
    const appointmentId = this.getAttribute('data-aid');
    const newStatus = this.value;
    updateStatus(appointmentId, newStatus, this);
  });
});
// client-side: robust updateStatus
function updateStatus(appointmentId, newStatus, selectEl){
  const msgEl = document.getElementById('msg-' + appointmentId);
  msgEl.textContent = 'Saving...';

  fetch('update_status.php', {
    method: 'POST',
    credentials: 'same-origin',   // <-- send session cookie
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ appointment_id: appointmentId, status: newStatus, csrf: csrf })
  })
  .then(async res => {
    const text = await res.text();
    // Try parse JSON; otherwise throw clear error so .catch handles it
    let data;
    try {
      data = JSON.parse(text);
    } catch (err) {
      // server returned HTML or plain text (common when redirecting to login or a PHP error)
      throw new Error('Server returned invalid response: ' + text.slice(0,800));
    }
    if (!res.ok) {
      // HTTP status indicates failure (401,403,500 etc.)
      throw new Error(data.error || ('HTTP ' + res.status));
    }
    return data;
  })
  .then(resp => {
    if (resp.success) {
      msgEl.textContent = 'Saved';
      setTimeout(()=> msgEl.textContent = '', 1600);

      // update pill & row highlight
      const pill = document.getElementById('pill-' + appointmentId);
      if (pill) {
        pill.textContent = newStatus;
        pill.className = 'status-pill status-' + newStatus.replace(/\s+/g, '-');
      }
      const row = document.getElementById('row-' + appointmentId);
      if (row) {
        if (newStatus === 'Completed' || newStatus === 'Visited') row.classList.add('row-highlight');
        else row.classList.remove('row-highlight');
      }
    } else {
      // backend returned JSON but success:false
      msgEl.textContent = resp.error || 'Error';
      if (resp.current_status) selectEl.value = resp.current_status;
      setTimeout(()=> msgEl.textContent = '', 2600);
    }
  })
  .catch(err => {
    console.error('updateStatus error:', err);
    // show better message to user
    msgEl.textContent = 'Request failed: ' + (err.message || 'Network error');
    setTimeout(()=> msgEl.textContent = '', 4000);
    // Optionally revert the select value back to previous value if you stored it
  });
}
</script>
</body>
</html>