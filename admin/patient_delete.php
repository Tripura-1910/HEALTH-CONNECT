<?php
session_start();
include("../includes/db/config2.php");

// Optional: restrict access to admin
if(!isset($_SESSION['user_id'])){
    header('Location: ../login.php');
    exit;
}

if(isset($_GET['id'])){
    $patient_id = intval($_GET['id']);

    // Fetch doctor to get image URL
    $stmt = $conn->prepare("SELECT avatar_url FROM patients WHERE patient_id = ?");
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if($result->num_rows > 0){
        $patient = $result->fetch_assoc();

        // Delete image if exists
        if(!empty($patient['avatar_url']) && file_exists("../".$patient['avatar_url'])){
            unlink("../".$patient['avatar_url']);
        }

        // Delete doctor record
        $del_stmt = $conn->prepare("DELETE FROM patients WHERE patient_id = ?");
        $del_stmt->bind_param("i", $patient_id);
        if($del_stmt->execute()){
            $message = "Patient deleted successfully.";
        } else {
            $message = "Error deleting doctor: " . $conn->error;
        }
    } else {
        $message = "Patient not found.";
    }
} else {
    $message = "No patient specified.";
}

// Redirect back to doctor list with message
header("Location: patients.php?msg=" . urlencode($message));
exit;