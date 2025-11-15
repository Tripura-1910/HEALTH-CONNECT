<?php
// update_status.php
session_start();
header('Content-Type: application/json');
include '../includes/db/config.php';

// Require JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['error' => 'Invalid request']); exit;
}

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']); exit;
}
$doctor_id = (int) $_SESSION['user_id'];
$appointment_id = isset($input['appointment_id']) ? (int)$input['appointment_id'] : 0;
$status = isset($input['status']) ? trim($input['status']) : '';
$csrf = isset($input['csrf']) ? $input['csrf'] : '';

// basic validation
if (!$appointment_id || $status === '') {
    echo json_encode(['error' => 'Missing parameters']); exit;
}

// CSRF check (simple)
if (empty($_SESSION['csrf_token']) || $csrf !== $_SESSION['csrf_token']) {
    echo json_encode(['error' => 'Invalid CSRF token']); exit;
}

// Allowed statuses (mirror the front-end)
$allowed = ['Pending','Approved','Viewing','Visited','Completed','Cancelled'];
if (!in_array($status, $allowed, true)) {
    echo json_encode(['error' => 'Invalid status']); exit;
}

// Verify the appointment belongs to this doctor
$stmt = $pdo->prepare("SELECT status FROM appointments WHERE appointment_id = :aid AND doctor_id = :doc");
$stmt->execute([':aid' => $appointment_id, ':doc' => $doctor_id]);
$current = $stmt->fetchColumn();
if ($current === false) {
    echo json_encode(['error' => 'Appointment not found']); exit;
}

// If same status, return success quickly
if ($current === $status) {
    echo json_encode(['success' => true, 'current_status' => $current]); exit;
}

// Update
$stmt = $pdo->prepare("UPDATE appointments SET status = :status, updated_at = NOW() WHERE appointment_id = :aid AND doctor_id = :doc");
$ok = $stmt->execute([':status' => $status, ':aid' => $appointment_id, ':doc' => $doctor_id]);

if ($ok) {
    // OPTIONAL: add audit log (appointment_status_log) or send notification to patient here
    echo json_encode(['success' => true, 'new_status' => $status]);
} else {
    echo json_encode(['error' => 'Failed to update', 'current_status' => $current]);
}
exit;