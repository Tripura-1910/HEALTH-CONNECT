<?php
include '../includes/db/config2.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_id = $_POST['doctor_id'];
    $patient_id = $_SESSION['user_id'];
    $rating = $_POST['rating'];
    $review_text = $_POST['review_text'];

    if (!$doctor_id || !$patient_id || !$rating) {
        echo "error: missing fields";
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO ratings_reviews (doctor_id, patient_id, rating, review_text, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("iiis", $doctor_id, $patient_id, $rating, $review_text);

    if ($stmt->execute()) {
        echo "success";
    } else {
        echo "error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>