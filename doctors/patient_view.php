<?php
// view_patient.php
session_start();
include '../includes/db/config.php';
include 'doc_nav.php';
// helper
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// auth check
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: ../login.php'); exit;
}
$doctor_id = (int) $_SESSION['user_id'];

// CSRF token for AJAX actions
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf_token'];

// get patient id from GET
$patient_id = isset($_GET['patient_id']) ? (int) $_GET['patient_id'] : 0;
if ($patient_id <= 0) {
    die('Invalid patient id.');
}

// Verify patient is linked to this doctor via appointments
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = :doc AND patient_id = :pat");
$stmt->execute([':doc'=>$doctor_id, ':pat'=>$patient_id]);
if ((int)$stmt->fetchColumn() === 0) {
    http_response_code(403);
    die('Unauthorized or patient not found for this doctor.');
}

// Fetch patient basic details
$stmt = $pdo->prepare("SELECT * FROM patients WHERE patient_id = :pid LIMIT 1");
$stmt->execute([':pid'=>$patient_id]);
$patient = $stmt->fetch();
if (!$patient) {
    http_response_code(404);
    die('Patient not found.');
}

// Recent appointments (last 20)
$stmt = $pdo->prepare("
  SELECT appointment_id, appointment_date, appointment_time, purpose_of_visit, status
  FROM appointments
  WHERE doctor_id = :doc AND patient_id = :pat
  ORDER BY appointment_date DESC, appointment_time DESC
  LIMIT 200
");
$stmt->execute([':doc'=>$doctor_id, ':pat'=>$patient_id]);
$appointments = $stmt->fetchAll();

// Fetch patient notes (private) - newest first
// If you don't have a notes table, create one with schema suggested below.
$stmt = $pdo->prepare("
  SELECT note_id, doctor_id, note_text, created_at
  FROM patient_notes
  WHERE patient_id = :pat AND doctor_id = :doc
  ORDER BY created_at DESC
  LIMIT 200
");
$stmt->execute([':pat'=>$patient_id, ':doc'=>$doctor_id]);
$notes = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Patient — <?php echo e($patient['first_name'].' '.$patient['last_name']); ?></title>
<style>
:root{--bg:#f4f7fb;--card:#fff;--accent:#0d6efd;--muted:#6b7280}
*{box-sizing:border-box}body{margin:0;font-family:Inter,Segoe UI,Arial;background:var(--bg);color:#111}
.container{max-width:1000px;margin:28px auto;padding:18px}
.header{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px}
.card{background:var(--card);border-radius:10px;padding:14px;box-shadow:0 8px 24px rgba(2,6,23,0.06)}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.info-row{display:flex;gap:12px;align-items:center}
.avatar{width:72px;height:72px;border-radius:12px;background:#eef6ff;display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--accent)}
.kv{display:flex;flex-direction:column;gap:6px}
.small{font-size:13px;color:var(--muted)}
.btn{padding:8px 12px;border-radius:8px;border:none;background:var(--accent);color:white;cursor:pointer}
.table{width:100%;border-collapse:collapse;margin-top:8px}
.table th,.table td{padding:8px;border-bottom:1px solid #eef2f7;text-align:left}
.table th{color:var(--muted);font-weight:600}
.note-form textarea{width:100%;min-height:100px;padding:10px;border-radius:8px;border:1px solid #e6eef8}
.note{padding:10px;border-radius:8px;background:#fbfdff;margin-bottom:8px}
.note-meta{font-size:13px;color:var(--muted);margin-bottom:6px}
.actions{display:flex;gap:8px;align-items:center}
@media (max-width:800px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body>
  <div class="container">
    <div class="header">
      <div>
        <h2 style="margin:0">Patient Details</h2>
        <div class="small">Patient ID: <?php echo e($patient_id); ?></div>
      </div>
      <div class="actions">
        <a href="appointments.php" class="btn" style="text-decoration:none">← Back to Appointments</a>
        <button class="btn" onclick="document.getElementById('noteTxt').focus()">Add Note</button>
      </div>
    </div>

    <div class="card">
      <div class="grid">
        <div>
          <div class="info-row">
            <div class="avatar"><?php echo strtoupper(substr($patient['first_name'],0,1) . substr($patient['last_name'],0,1)); ?></div>
            <div class="kv">
              <div style="font-weight:700;font-size:18px"><?php echo e($patient['first_name'].' '.$patient['last_name']); ?></div>
              <div class="small"><?php echo e($patient['phone_number'] ?: '-'); ?> • <?php echo e($patient['email'] ?: '-'); ?></div>
              <div class="small" style="margin-top:6px">Registered on: <?php echo e(isset($patient['created_at']) ? date('M d, Y', strtotime($patient['created_at'])) : '-'); ?></div>
            </div>
          </div>

          <hr style="margin:12px 0;border:none;border-top:1px solid #f1f5f9">

          <div>
            <strong>Recent Appointments</strong>
            <?php if(empty($appointments)): ?>
              <div class="small" style="margin-top:8px">No appointments found.</div>
            <?php else: ?>
              <table class="table">
                <thead><tr><th>When</th><th>Purpose</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach($appointments as $a): ?>
                  <tr>
                    <td style="min-width:160px">
                      <?php echo e(date('M d, Y', strtotime($a['appointment_date']))); ?><div class="small"><?php echo e(date('h:i A', strtotime($a['appointment_time']))); ?></div>
                    </td>
                    <td><?php echo e($a['purpose_of_visit'] ?: '-'); ?></td>
                    <td><?php echo e($a['status']); ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>
        </div>

        <div>
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <div><strong>Private Notes</strong><div class="small">Notes visible only to you</div></div>
          </div>

          <div class="note-form">
            <form id="addNoteForm" onsubmit="return addNote(event)">
              <input type="hidden" name="csrf" value="<?php echo e($csrf); ?>">
              <textarea id="noteTxt" name="note" placeholder="Write a confidential note about this patient..."></textarea>
              <div style="display:flex;gap:8px;margin-top:8px">
                <button class="btn" type="submit">Save Note</button>
                <button class="btn" type="button" onclick="document.getElementById('noteTxt').value='';">Clear</button>
              </div>
            </form>
          </div>

          <div id="notesList" style="margin-top:12px;max-height:420px;overflow:auto">
            <?php if(empty($notes)): ?>
              <div class="small">No notes yet.</div>
            <?php else: foreach($notes as $n): ?>
              <div class="note" id="note-<?php echo e($n['note_id']); ?>">
                <div class="note-meta"><?php echo e(date('M d, Y H:i', strtotime($n['created_at']))); ?></div>
                <div><?php echo nl2br(e($n['note_text'])); ?></div>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

<script>
const patientId = <?php echo json_encode($patient_id); ?>;
const csrf = <?php echo json_encode($csrf); ?>;

function addNote(e){
  e.preventDefault();
  const txt = document.getElementById('noteTxt').value.trim();
  if (!txt) { alert('Please write a note'); return false; }

  const btn = document.querySelector('#addNoteForm button[type="submit"]');
  btn.disabled = true; btn.textContent = 'Saving...';

 // in view_patient.php — updated addNote fetch
fetch('patient_note_add.php', {
  method: 'POST',
  credentials: 'same-origin',    // <-- send session cookie
  headers: {'Content-Type':'application/json'},
  body: JSON.stringify({ patient_id: patientId, note: txt, csrf: csrf })
})
.then(async r=>{
  const text = await r.text();
  try {
    return JSON.parse(text);
  } catch(e){
    // server returned non-JSON (HTML error, etc.)
    throw new Error('Server returned invalid response: ' + text.slice(0,500));
  }
})
.then(res=>{
  // ... existing success handling ...
})
.catch(err=>{
  console.error('Request failed', err);
  alert('Request failed: ' + err.message);
  btn.disabled = false; btn.textContent = 'Save Note';
});
}

function escapeHtml(unsafe) {
  return unsafe.replace(/[&<"']/g, function(m) {
    return ({'&':'&amp;','<':'&lt;','"':'&quot;',"'":'&#039;'}[m]);
  });
}
</script>
</body>
</html>