<?php
session_start();
include("../includes/db/config2.php");

// Optional: restrict access to admin
if(!isset($_SESSION['user_id'])){
    header('Location: ../login.php');
    exit;
}

if(isset($_GET['id'])){
    $doctor_id = intval($_GET['id']);

    // Fetch doctor to get image URL
    $stmt = $conn->prepare("SELECT image_url FROM doctors WHERE doctor_id = ?");
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if($result->num_rows > 0){
        $doctor = $result->fetch_assoc();

        // Delete image if exists
        if(!empty($doctor['image_url']) && file_exists("../".$doctor['image_url'])){
            unlink("../".$doctor['image_url']);
        }

        // Delete doctor record
        $del_stmt = $conn->prepare("DELETE FROM doctors WHERE doctor_id = ?");
        $del_stmt->bind_param("i", $doctor_id);
        if($del_stmt->execute()){
            $message = "Doctor deleted successfully.";
        } else {
            $message = "Error deleting doctor: " . $conn->error;
        }
    } else {
        $message = "Doctor not found.";
    }
} else {
    $message = "No doctor specified.";
}

// Redirect back to doctor list with message
header("Location: doctors.php?msg=" . urlencode($message));
exit;