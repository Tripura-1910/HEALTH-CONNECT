<?php
session_start();
include("../includes/db/config2.php");

// Optional: restrict access to admin/user
if(!isset($_SESSION['user_id'])){
    header('Location: ../login.php');
    exit;
}

// Set headers to download file
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=patients_export_' . date('Y-m-d') . '.csv');

// Create a file pointer connected to output stream
$output = fopen('php://output', 'w');

// Output column headings
fputcsv($output, array('Patient ID', 'First Name', 'Last Name', 'Email', 'Phone', 'Avatar URL', 'Created At'));

// Fetch patients from database
$query = "SELECT patient_id, first_name, last_name, email, phone_number, avatar_url, created_at FROM patients ORDER BY created_at DESC";
$result = $conn->query($query);

if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){
        fputcsv($output, $row);
    }
}

fclose($output);
exit;