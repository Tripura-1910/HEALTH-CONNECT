<?php


session_start();
include 'doc_nav.php';

if(!isset($_SESSION['user_id'])){
    header('location:../login.php');
    exit;
}

// =================================================================
// 1. DATABASE CONFIGURATION
//    *** UPDATE THESE VALUES WITH YOUR ACTUAL DATABASE CREDENTIALS ***
// =================================================================
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'health');

// Assume the doctor is logged in. In a real app, this comes from the session.
// FOR THIS EXAMPLE, WE HARDCODE THE DOCTOR ID.
$doctor_id = $_SESSION['user_id']; 

// Initialize variables for messages
$message = '';
$message_type = ''; // 'success' or 'error'

// Connect to the database
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// =================================================================
// 2. FORM SUBMISSION HANDLING (BACKEND LOGIC)
// =================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Sanitize and collect form data
    $doctor_id           = (int) $_POST['doctor_id']; // This is the ID from the hidden field
    $day_of_week         = $conn->real_escape_string($_POST['day_of_week']);
    $start_time          = $conn->real_escape_string($_POST['start_time']);
    $end_time            = $conn->real_escape_string($_POST['end_time']);
    $slot_duration_min   = (int) $_POST['slot_duration_min'];
    $is_active           = $conn->real_escape_string($_POST['is_active']);
    
    // Basic validation check (You should add more robust checks here)
    if (empty($day_of_week) || empty($start_time) || empty($end_time) || $slot_duration_min <= 0) {
        $message = "Please fill in all required fields correctly.";
        $message_type = 'error';
    } else {
        // Prepare the INSERT statement
        // Note: Using a prepared statement is safer against SQL injection
        $sql = "INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time, slot_duration_min, is_active) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);

        // Bind parameters: 'isssss' means one integer (i) and five strings (s)
        $stmt->bind_param("isssis", 
            $doctor_id, 
            $day_of_week, 
            $start_time, 
            $end_time, 
            $slot_duration_min, 
            $is_active
        );

        // Execute the statement
        try {
            if ($stmt->execute()) {
                $message = "Success! Availability for *{$day_of_week}* has been saved.";
                $message_type = 'success';
            } else {
                // Check specifically for the Unique Key violation (Error Code 1062)
                if ($conn->errno == 1062) {
                    $message = "Error: You already have an availability schedule set for *{$day_of_week}*. Please update the existing one instead.";
                    $message_type = 'error';
                } else {
                    $message = "Database Error: Could not save availability. " . $stmt->error;
                    $message_type = 'error';
                }
            }
        } catch (mysqli_sql_exception $e) {
             // Catch and handle exceptions (e.g., if PHP mysqli is set up to throw exceptions)
            $message = "An unexpected error occurred: " . $e->getMessage();
            $message_type = 'error';
        }

        $stmt->close();
    }
}

// Close the connection before generating HTML
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Doctor Availability</title>
    <style>
        /* Reset & Base */
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; background: #f0f2f5; }
        * { box-sizing: border-box; }

        /* Container */
        .container { 
            max-width: 650px; 
            margin: 50px auto; 
            background: #fff; 
            padding: 30px 35px; 
            border-radius: 10px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        h1 { 
            text-align: center; 
            color: #2c3e50; 
            margin-bottom: 25px; 
            font-size: 1.8em; 
        }

        p { 
            text-align: center; 
            color: #555; 
            margin-bottom: 25px; 
            font-size: 0.95em; 
        }

        /* Messages */
        .message { padding: 15px 20px; margin-bottom: 25px; border-radius: 6px; font-weight: 600; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        /* Form */
        form { display: flex; flex-direction: column; gap: 18px; }

        .form-group { display: flex; flex-direction: column; }
        label { font-weight: 600; color: #34495e; margin-bottom: 6px; }
        input[type="time"], input[type="number"], select {
            padding: 12px 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1em;
            transition: border-color 0.2s ease-in-out;
        }
        input[type="time"]:focus, input[type="number"]:focus, select:focus { border-color: #007bff; outline: none; }

        .guidance { 
            margin-top: 6px; 
            font-size: 0.85em; 
            color: #6c757d; 
            border-left: 3px solid #007bff; 
            padding-left: 10px; 
        }

        /* Radio Buttons */
        .radio-group { display: flex; gap: 25px; align-items: center; margin-top: 6px; }
        .radio-group label { font-weight: normal; color: #34495e; }

        /* Button */
        button { 
            padding: 14px 0; 
            background: #28a745; 
            color: #fff; 
            border: none; 
            border-radius: 6px; 
            font-size: 1.05em; 
            cursor: pointer; 
            transition: background 0.2s ease-in-out;
        }
        button:hover { background: #218838; }

        /* Responsive */
        @media (max-width: 700px){
            .container { padding: 25px 20px; }
        }
    </style>
</head>
<body>

<div class="container">
    <h1>Set Your Availability Schedule</h1>
    <p>Logged in as Doctor ID: <strong><?php echo $doctor_id; ?></strong></p>

    <?php if ($message): ?>
        <div class="message <?php echo $message_type; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
        <input type="hidden" name="doctor_id" value="<?php echo $doctor_id; ?>">

        <div class="form-group">
            <label for="day_of_week">Day of Week *</label>
            <select name="day_of_week" id="day_of_week" required>
                <option value="" disabled selected>Select a day</option>
                <option value="Mon">Monday</option>
                <option value="Tue">Tuesday</option>
                <option value="Wed">Wednesday</option>
                <option value="Thu">Thursday</option>
                <option value="Fri">Friday</option>
                <option value="Sat">Saturday</option>
                <option value="Sun">Sunday</option>
            </select>
            <div class="guidance">Select one day. Only one schedule per day is allowed.</div>
        </div>

        <div class="form-group">
            <label for="start_time">Start Time *</label>
            <input type="time" name="start_time" id="start_time" required>
            <div class="guidance">Enter time in HH:MM format (24-hour). Example: 09:00 or 16:30.</div>
        </div>

        <div class="form-group">
            <label for="end_time">End Time *</label>
            <input type="time" name="end_time" id="end_time" required>
            <div class="guidance">Enter time in HH:MM format (24-hour). Must be later than Start Time.</div>
        </div>

        <div class="form-group">
            <label for="slot_duration_min">Slot Duration (minutes) *</label>
            <input type="number" name="slot_duration_min" id="slot_duration_min" min="5" step="5" required>
            <div class="guidance">Enter whole number ≥5. Example: 15, 20, 30.</div>
        </div>

        <div class="form-group">
            <label>Is this schedule Active?</label>
            <div class="radio-group">
                <input type="radio" id="is_active_yes" name="is_active" value="1" checked>
                <label for="is_active_yes">Yes (Active)</label>

                <input type="radio" id="is_active_no" name="is_active" value="0">
                <label for="is_active_no">No (Inactive)</label>
            </div>
            <div class="guidance">Select 1 for Active (default) or 0 for Inactive.</div>
        </div>

        <button type="submit">Save Availability Schedule</button>
    </form>
</div>

</body>
</html>