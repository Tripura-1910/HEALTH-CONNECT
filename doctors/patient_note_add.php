<?php
// patient_note_add.php
session_start();
header('Content-Type: application/json');
include '../includes/db/config.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) { echo json_encode(['error'=>'Invalid request']); exit; }

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) { echo json_encode(['error'=>'Unauthorized']); exit; }
$doctor_id = (int) $_SESSION['user_id'];
$patient_id = isset($input['patient_id']) ? (int)$input['patient_id'] : 0;
$note = isset($input['note']) ? trim($input['note']) : '';
$csrf = isset($input['csrf']) ? $input['csrf'] : '';

if (!$patient_id || $note === '') { echo json_encode(['error'=>'Missing parameters']); exit; }
if (empty($_SESSION['csrf_token']) || $csrf !== $_SESSION['csrf_token']) { echo json_encode(['error'=>'Invalid CSRF token']); exit; }

// Verify patient linked to this doctor
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = :doc AND patient_id = :pat");
$stmt->execute([':doc'=>$doctor_id, ':pat'=>$patient_id]);
if ((int)$stmt->fetchColumn() === 0) { echo json_encode(['error'=>'Patient not found for this doctor']); exit; }

// Insert note
$stmt = $pdo->prepare("INSERT INTO patient_notes (patient_id, doctor_id, note_text) VALUES (:pat, :doc, :note)");
$res = $stmt->execute([':pat'=>$patient_id, ':doc'=>$doctor_id, ':note'=>$note]);
if ($res) {
    $note_id = (int)$pdo->lastInsertId();
    echo json_encode(['success'=>true, 'note_id'=>$note_id, 'created_at'=>date('M d, Y H:i')]);
} else {
    echo json_encode(['error'=>'Failed to save note']);
}
exit;