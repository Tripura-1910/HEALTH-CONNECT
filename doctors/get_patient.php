<?php
// get_patient.php
session_start();
header('Content-Type: application/json');
include '../includes/db/config.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    echo json_encode(['error'=>'Unauthorized']); exit;
}
$doctor_id = (int) $_SESSION['user_id'];

// read JSON POST
$input = json_decode(file_get_contents('php://input'), true);
$patient_id = isset($input['patient_id']) ? (int)$input['patient_id'] : 0;
if (!$patient_id) { echo json_encode(['error'=>'Invalid patient id']); exit; }

// Verify the patient has at least one appointment with this doctor (security)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = :doc AND patient_id = :pat");
$stmt->execute([':doc'=>$doctor_id, ':pat'=>$patient_id]);
if ((int)$stmt->fetchColumn() === 0) {
    echo json_encode(['error'=>'Patient not found for this doctor']); exit;
}

// Fetch patient basic
$stmt = $pdo->prepare("SELECT patient_id, first_name, last_name, phone_number, email FROM patients WHERE patient_id = :pid");
$stmt->execute([':pid'=>$patient_id]);
$patient = $stmt->fetch();
if (!$patient) { echo json_encode(['error'=>'Patient not found']); exit; }

// recent visits
$stmt = $pdo->prepare("
  SELECT appointment_id, appointment_date, appointment_time, purpose_of_visit, status
  FROM appointments
  WHERE doctor_id = :doc AND patient_id = :pat
  ORDER BY appointment_date DESC, appointment_time DESC
  LIMIT 10
");
$stmt->execute([':doc'=>$doctor_id, ':pat'=>$patient_id]);
$recent_visits = $stmt->fetchAll();

// total visits
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = :doc AND patient_id = :pat");
$stmt->execute([':doc'=>$doctor_id, ':pat'=>$patient_id]); $total_visits = (int)$stmt->fetchColumn();

// timeline: visits per month (last 12 months)
$labels = []; $values = [];
for ($i=11;$i>=0;$i--){
    $m = new DateTime("first day of -{$i} month");
    $ym = $m->format('Y-m');
    $labels[] = $m->format('M Y');
    $values[$ym] = 0;
}
$stmt = $pdo->prepare("
  SELECT DATE_FORMAT(appointment_date, '%Y-%m') AS ym, COUNT(*) AS cnt
  FROM appointments
  WHERE doctor_id = :doc AND patient_id = :pat
    AND appointment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
  GROUP BY ym
");
$stmt->execute([':doc'=>$doctor_id, ':pat'=>$patient_id]);
$rows = $stmt->fetchAll();
foreach($rows as $r){
  if (isset($values[$r['ym']])) $values[$r['ym']] = (int)$r['cnt'];
}
$vals_ordered = array_values($values);

// Respond
echo json_encode([
  'patient' => $patient,
  'recent_visits' => $recent_visits,
  'total_visits' => $total_visits,
  'timeline' => ['labels' => $labels, 'values' => $vals_ordered]
]);
exit;