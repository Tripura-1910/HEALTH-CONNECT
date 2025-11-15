<?php
// get_monthly_stats.php
session_start();
header('Content-Type: application/json');
include '../includes/db/config.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    echo json_encode(['error'=>'Unauthorized']); exit;
}
$doctor_id = (int) $_SESSION['user_id'];

// Build last 12 months labels and default counts
$labels = []; $map = [];
for ($i=11;$i>=0;$i--){
    $m = new DateTime("first day of -{$i} month");
    $ym = $m->format('Y-m');
    $labels[] = $m->format('M Y');
    $map[$ym] = 0;
}

// Query counts grouped by year-month
$stmt = $pdo->prepare("
  SELECT DATE_FORMAT(appointment_date, '%Y-%m') AS ym, COUNT(*) AS cnt
  FROM appointments
  WHERE doctor_id = :doc
    AND appointment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
  GROUP BY ym
");
$stmt->execute([':doc'=>$doctor_id]);
$rows = $stmt->fetchAll();
foreach($rows as $r){
  if (isset($map[$r['ym']])) $map[$r['ym']] = (int)$r['cnt'];
}
$values = array_values($map);

echo json_encode(['labels'=>$labels, 'values'=>$values]);
exit;