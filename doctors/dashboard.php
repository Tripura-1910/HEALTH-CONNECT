<?php
// doctor_dashboard.php
session_start();
include '../includes/db/config.php';
include 'doc_nav.php';
// escape helper
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location:../login.php'); exit;
}
$doctor_id = (int) $_SESSION['user_id'];

// Totals
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = :doc");
$stmt->execute([':doc'=>$doctor_id]); $totalAppointments = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = :doc");
$stmt->execute([':doc'=>$doctor_id]); $totalPatients = (int)$stmt->fetchColumn();

// Upcoming appointments (next 10)
$stmt = $pdo->prepare("
  SELECT a.*, p.first_name, p.last_name, p.phone_number, p.email
  FROM appointments a
  JOIN patients p ON a.patient_id = p.patient_id
  WHERE a.doctor_id = :doc
  ORDER BY a.appointment_date ASC, a.appointment_time ASC
  LIMIT 10
");
$stmt->execute([':doc'=>$doctor_id]); $upcoming = $stmt->fetchAll();

// Patients list (distinct)
$stmt = $pdo->prepare("
  SELECT DISTINCT p.patient_id, p.first_name, p.last_name, p.phone_number, p.email
  FROM patients p
  JOIN appointments a ON a.patient_id = p.patient_id
  WHERE a.doctor_id = :doc
  ORDER BY p.first_name, p.last_name
  LIMIT 200
");
$stmt->execute([':doc'=>$doctor_id]); $patients = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Doctor Dashboard</title>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
:root{--bg:#f4f7fb;--card:#fff;--accent:#0d6efd;--muted:#6b7280;--radius:12px}
*{box-sizing:border-box}body{margin:0;font-family:Inter,Segoe UI,Arial;background:var(--bg);color:#111}
.container{max-width:1150px;margin:28px auto;padding:20px}
.topbar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}
.logo{display:flex;align-items:center;gap:12px}.brand{font-weight:700;font-size:18px}.small{font-size:13px;color:var(--muted)}
.profile{display:flex;align-items:center;gap:10px}.profile img{width:42px;height:42px;border-radius:50%;object-fit:cover;border:2px solid #fff}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:18px}
.card{background:var(--card);border-radius:var(--radius);padding:18px;box-shadow:0 6px 20px rgba(16,24,40,0.06)}
.stat{font-size:28px;font-weight:700;color:var(--accent)}.stat-label{color:var(--muted);font-size:13px;margin-top:6px}
.two-col{display:grid;grid-template-columns:2fr 1fr;gap:16px}
.list{max-height:520px;overflow:auto}
table{width:100%;border-collapse:collapse}
th,td{padding:10px;text-align:left;border-bottom:1px solid #eef2f7;font-size:14px}
th{background:transparent;color:var(--muted);font-weight:600}.pill{display:inline-block;padding:6px 10px;border-radius:999px;font-size:12px}
.status-upcoming{background:rgba(13,110,253,0.1);color:var(--accent)}
.status-done{background:rgba(16,185,129,0.1);color:#10b981}
.status-cancel{background:rgba(239,68,68,0.07);color:#ef4444}
.search{display:flex;gap:8px;align-items:center}.search input{padding:8px 12px;border-radius:8px;border:1px solid #e6eef8;width:260px}
.patient-row{cursor:pointer}
.patient-row:hover{background:#fbfdff}
@media (max-width:900px){.grid{grid-template-columns:repeat(2,1fr)}.two-col{grid-template-columns:1fr}}
@media (max-width:600px){.grid{grid-template-columns:1fr}.search input{width:140px}}
/* Modal */
.modal-backdrop{position:fixed;inset:0;background:rgba(2,6,23,0.45);display:none;align-items:center;justify-content:center;z-index:2000}
.modal{width:900px;max-width:96%;background:#fff;border-radius:12px;padding:18px;box-shadow:0 12px 40px rgba(2,6,23,0.2);max-height:90vh;overflow:auto}
.modal .modal-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
.modal .close-btn{cursor:pointer;padding:6px 10px;border-radius:8px;background:#f3f4f6}
.small-muted{font-size:13px;color:var(--muted)}
.kv{display:flex;gap:12px;flex-wrap:wrap}
.kv div{min-width:140px}
</style>
</head>
<body>
  <div class="container">
    <div class="topbar">
      <div class="logo"><div class="brand">🏥 Health Connect — Doctor Dashboard</div><div class="small">Doctor panel</div></div>

      <div style="display:flex;align-items:center;gap:12px">
        <div class="search">
          <input type="text" id="quickSearch" placeholder="Search patient or appointment..." oninput="filterLists()"/>
        </div>
        <div class="profile">
          <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="doctor">
          <div>
            <div style="font-weight:600"><?php echo e($_SESSION['doctor_name'] ?? 'Doctor'); ?></div>
            <div class="small">ID: <?php echo e($doctor_id); ?></div>
          </div>
          <a href="../logout.php" style="margin-left:12px;text-decoration:none;color:var(--muted);font-size:14px">Logout</a>
        </div>
      </div>
    </div>

    <div class="grid">
      <div class="card"><div class="small">Total Appointments</div><div class="stat"><?php echo e($totalAppointments); ?></div><div class="stat-label">All-time appointments</div></div>
      <div class="card"><div class="small">Total Patients</div><div class="stat"><?php echo e($totalPatients); ?></div><div class="stat-label">Unique patients</div></div>
      <div class="card"><div class="small">Quick Actions</div>
        <div style="margin-top:10px;display:flex;gap:10px;flex-wrap:wrap">
          <a href="appointments.php" style="text-decoration:none"><div class="pill status-upcoming">View Appointments</div></a>
          <a href="patients.php" style="text-decoration:none"><div class="pill" style="background:#f3f4f6;color:#374151">All Patients</div></a>
          <a href="availability.php" style="text-decoration:none"><div class="pill" style="background:#fff4e6;color:#92400e">Manage Availability</div></a>
        </div>
      </div>
    </div>

    <div class="two-col">
      <div class="card list">
        <h3 style="margin:0 0 12px 0">Upcoming Appointments</h3>
        <?php if(count($upcoming)===0): ?>
          <div class="small">No upcoming appointments.</div>
        <?php else: ?>
          <table id="appointmentsTable"><thead><tr><th>When</th><th>Patient</th><th>Purpose</th><th>Status</th></tr></thead><tbody>
            <?php foreach($upcoming as $a): ?>
              <tr>
                <td><?php echo e(date('M d, Y', strtotime($a['appointment_date']))); ?><div class="small-muted"><?php echo e(date('h:i A', strtotime($a['appointment_time']))); ?></div></td>
                <td><?php echo e($a['first_name'] . ' ' . $a['last_name']); ?><div class="small-muted"><?php echo e($a['phone_number'] ?? '-'); ?> • <?php echo e($a['email'] ?? '-'); ?></div></td>
                <td><?php echo e($a['purpose_of_visit'] ?: '-'); ?></td>
                <td><?php $st=strtolower($a['status'] ?? 'upcoming'); $cls=($st==='done')?'status-done':(($st==='cancelled' || $st==='cancel')?'status-cancel':'status-upcoming'); ?>
                  <span class="pill <?php echo e($cls); ?>"><?php echo e(ucfirst($a['status'] ?? 'Upcoming')); ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody></table>
        <?php endif; ?>

        <!-- Monthly chart -->
        <div style="margin-top:18px">
          <h4 style="margin:6px 0 10px 0">Appointments (last 12 months)</h4>
          <canvas id="monthlyChart" height="120"></canvas>
        </div>
      </div>

      <div class="card list">
        <h3 style="margin:0 0 12px 0">Patients</h3>
        <?php if(count($patients)===0): ?>
          <div class="small">No patients found.</div>
        <?php else: ?>
          <table id="patientsTable"><thead><tr><th>Name</th><th>Phone</th><th>Email</th></tr></thead><tbody>
            <?php foreach($patients as $p): ?>
              <tr class="patient-row" data-patient-id="<?php echo e($p['patient_id']); ?>">
                <td><?php echo e($p['first_name'].' '.$p['last_name']); ?></td>
                <td><?php echo e($p['phone_number'] ?: '-'); ?></td>
                <td><?php echo e($p['email'] ?: '-'); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody></table>
        <?php endif; ?>
        <div class="small" style="margin-top:12px">Click a patient row to view details & recent visits.</div>
      </div>
    </div>
  </div>

  <!-- Modal -->
  <div id="modalBackdrop" class="modal-backdrop" role="dialog" aria-hidden="true">
    <div class="modal" role="document">
      <div class="modal-header">
        <div>
          <h3 id="modalTitle" style="margin:0">Patient Details</h3>
          <div id="modalSubtitle" class="small-muted"></div>
        </div>
        <div>
          <button class="close-btn" onclick="closeModal()">Close</button>
        </div>
      </div>

      <div id="modalContent">
        <div style="display:flex;gap:16px;align-items:center;margin-bottom:12px">
          <img id="modalAvatar" src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" style="width:72px;height:72px;border-radius:12px;object-fit:cover">
          <div>
            <div id="modalName" style="font-weight:700;font-size:18px"></div>
            <div id="modalContact" class="small-muted"></div>
            <div id="modalMeta" class="small-muted" style="margin-top:6px"></div>
          </div>
        </div>

        <div style="margin-bottom:12px">
          <strong>Recent Visits</strong>
          <div id="recentVisitsContainer" style="margin-top:8px"></div>
        </div>

        <div style="margin-top:12px">
          <strong>Patient Timeline</strong>
          <div id="patientTimeline" class="small-muted" style="margin-top:8px">Loading chart...</div>
          <canvas id="patientChart" style="max-height:240px;margin-top:8px"></canvas>
        </div>
      </div>
    </div>
  </div>

<script>
const doctorId = <?php echo json_encode($doctor_id); ?>;

function filterLists(){
  const q = document.getElementById('quickSearch').value.toLowerCase();
  document.querySelectorAll('#appointmentsTable tbody tr, #patientsTable tbody tr').forEach(r=>{
    r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}

/* Modal */
function openModal(){ document.getElementById('modalBackdrop').style.display='flex'; document.getElementById('modalBackdrop').setAttribute('aria-hidden','false'); }
function closeModal(){ document.getElementById('modalBackdrop').style.display='none'; document.getElementById('modalBackdrop').setAttribute('aria-hidden','true'); }

/* Patient row click -> fetch details */
document.querySelectorAll('.patient-row').forEach(r=>{
  r.addEventListener('click', function(){
    const patientId = this.getAttribute('data-patient-id');
    fetchPatientDetails(patientId);
  });
});

let patientChart = null;

function fetchPatientDetails(patientId){
  openModal();
  // reset
  document.getElementById('modalTitle').textContent = 'Loading…';
  document.getElementById('modalSubtitle').textContent = '';
  document.getElementById('modalName').textContent = '';
  document.getElementById('modalContact').textContent = '';
  document.getElementById('recentVisitsContainer').innerHTML = 'Loading recent visits...';
  document.getElementById('patientTimeline').textContent = 'Loading chart...';
  if(patientChart) { patientChart.destroy(); patientChart = null; }

  fetch('get_patient.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({patient_id:patientId})
  })
  .then(r=>r.json())
  .then(data=>{
    if(data.error){ document.getElementById('modalContent').innerHTML = '<div style="color:red">'+data.error+'</div>'; return; }
    // Title & meta
    document.getElementById('modalTitle').textContent = data.patient.first_name + ' ' + data.patient.last_name;
    document.getElementById('modalSubtitle').textContent = 'Patient ID: ' + data.patient.patient_id;
    document.getElementById('modalName').textContent = data.patient.first_name + ' ' + data.patient.last_name;
    document.getElementById('modalContact').textContent = (data.patient.phone || '-') + ' • ' + (data.patient.email || '-');
    document.getElementById('modalMeta').textContent = 'Registered visits: ' + (data.total_visits || 0);

    // Recent visits
    if(data.recent_visits && data.recent_visits.length){
      const html = data.recent_visits.map(v=>{
        return `<div style="padding:8px;border-radius:8px;margin-bottom:8px;background:#fbfdff">
          <div style="font-weight:600">${v.appointment_date} ${v.appointment_time}</div>
          <div class="small-muted">${v.purpose_of_visit || '-'} • Status: ${v.status}</div>
        </div>`;
      }).join('');
      document.getElementById('recentVisitsContainer').innerHTML = html;
    } else {
      document.getElementById('recentVisitsContainer').innerHTML = '<div class="small-muted">No visits found.</div>';
    }

    // Patient timeline chart (visits per month)
    const labels = data.timeline.labels;
    const values = data.timeline.values;
    document.getElementById('patientTimeline').textContent = '';
    const ctx = document.getElementById('patientChart').getContext('2d');
    patientChart = new Chart(ctx, {
      type: 'line',
      data: { labels: labels, datasets: [{ label: 'Visits', data: values, fill: false, tension: 0.3 }] },
      options: { responsive:true, plugins:{legend:{display:false}} }
    });
  })
  .catch(err=>{
    document.getElementById('modalContent').innerHTML = '<div style="color:red">Error fetching patient details.</div>';
    console.error(err);
  });
}

/* Monthly appointments chart (dashboard) */
let monthlyChart = null;
function loadMonthlyChart(){
  fetch('get_monthly_stats.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({}) })
    .then(r=>r.json()).then(data=>{
      if(data.error){ console.error(data.error); return; }
      const ctx = document.getElementById('monthlyChart').getContext('2d');
      monthlyChart = new Chart(ctx, {
        type: 'bar',
        data: { labels: data.labels, datasets: [{ label: 'Appointments', data: data.values, barPercentage:0.6 }] },
        options: { responsive:true, plugins:{legend:{display:false}} }
      });
    }).catch(err=>console.error(err));
}
loadMonthlyChart();
</script>
</body>
</html>