<?php
// doctor.php
session_start();

if(!isset($_SESSION['user_id'])) {
    header('location:../login.php');
    exit;
}

// small helper for output-escaping
if (!function_exists('e')) {
    function e($text) {
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
    }
}

include '../includes/db/config2.php';

// safe memory limit (keep as you need)
ini_set('memory_limit', '512m');

// ---------------------------
// 0) Helper: map weekday strings to 0..6
// ---------------------------
function weekdayStringToIndex($s) {
    if ($s === null) return null;
    $s = strtolower(trim((string)$s));
    // Accept many common spellings and abbreviations
    $map = [
        'sun' => 0, 'sunday' => 0, '0' => 0,
        'mon' => 1, 'monday' => 1, '1' => 1,
        'tue' => 2, 'tues' => 2, 'tuesday' => 2, '2' => 2,
        'wed' => 3, 'wednesday' => 3, '3' => 3,
        'thu' => 4, 'thurs' => 4, 'thursday' => 4, '4' => 4,
        'fri' => 5, 'friday' => 5, '5' => 5,
        'sat' => 6, 'saturday' => 6, '6' => 6,
        // Also accept MySQL ENUM internal numeric string values '1'..'7' if they are used:
        '7' => 0, // if DB uses 1..7 (1=Sun or 1=Mon depending), we will handle that below
    ];
    if (isset($map[$s])) return $map[$s];

    // Try to extract leading number
    if (preg_match('/^\d+$/', $s)) {
        $n = (int)$s;
        // If DB uses 1..7 (1=Mon ... 7=Sun) we convert:
        if ($n >= 1 && $n <= 7) return $n % 7; // 7 -> 0
        if ($n >= 0 && $n <= 6) return $n;
    }

    // Some wrapped values: 'monday ' or 'mon.' etc - try startswith matching
    foreach (['sun','mon','tue','wed','thu','fri','sat'] as $i => $key) {
        if (strpos($s, $key) === 0) return $i;
    }

    return null;
}

// ---------------------------
// 1) Fetch doctor id + record
// ---------------------------
$doctor_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($doctor_id <= 0) {
    http_response_code(400);
    die('Invalid doctor id.');
}

$stmt = $conn->prepare("SELECT * FROM doctors WHERE doctor_id = ? LIMIT 1");
$stmt->bind_param('i', $doctor_id);
$stmt->execute();
$doctor = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$doctor) die('Doctor not found.');

// ---------------------------
// 2) Fetch specialties (simple)
// ---------------------------
$specialties = [];
if (!empty($doctor['specialty_id'])) {
    $q2 = $conn->prepare("SELECT name FROM specialties WHERE specialty_id = ? LIMIT 1");
    $q2->bind_param('i', $doctor['specialty_id']);
    $q2->execute();
    $r2 = $q2->get_result()->fetch_assoc();
    if ($r2) $specialties[] = $r2['name'];
    $q2->close();
}

// ---------------------------------
// 3) Load recurring availabilities
//    (we'll normalize day_of_week to 0..6)
// ---------------------------------
$avail_q = $conn->prepare("
    SELECT availability_id, day_of_week, start_time, end_time, slot_duration_min
    FROM doctor_availability
    WHERE doctor_id = ? AND is_active = 1
    ORDER BY day_of_week ASC
");
$avail_q->bind_param('i', $doctor_id);
$avail_q->execute();
$avail_res = $avail_q->get_result();

$availabilities = [];
while ($a = $avail_res->fetch_assoc()) {
    // NEW: robust normalization for ENUM strings or numeric values
    $raw_val = $a['day_of_week'];

    // Attempt numeric first (covers if DB contains '0'..'6' or '1'..'7')
    $dow = null;
    if (is_numeric($raw_val)) {
        $n = (int)$raw_val;
        if ($n >= 0 && $n <= 6) {
            $dow = $n;
        } elseif ($n >= 1 && $n <= 7) {
            // convert 1..7 -> 1..6,0 (7 => 0)
            $dow = $n % 7;
        }
    } else {
        // Map textual values like 'Mon', 'monday', 'TUE', etc.
        $dow = weekdayStringToIndex($raw_val);
    }

    // If mapping failed, skip this row to avoid assigning to the wrong day
    if ($dow === null) {
        // Optionally log: error_log("Unknown day_of_week value: " . var_export($raw_val, true));
        continue;
    }

    $a['dow_normalized'] = $dow;
    $availabilities[] = $a;
}
$avail_q->close();

// ---------------------------------
// 4) Helper: get booked times for date
// ---------------------------------
function get_booked_times($conn, $doctor_id, $date) {
    $stmt = $conn->prepare("SELECT appointment_time FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND status != 'cancelled'");
    $stmt->bind_param('is', $doctor_id, $date);
    $stmt->execute();
    $res = $stmt->get_result();
    $arr = [];
    while ($r = $res->fetch_assoc()) {
        // normalize to H:i:s if possible
        $t = $r['appointment_time'];
        if (strlen($t) === 5) $t .= ':00';
        $arr[] = $t;
    }
    $stmt->close();
    return $arr;
}

// ---------------------------------
// 5) Helper: generate slots for a given date
//    - robust day-of-week matching
//    - uses DateInterval and avoids modify string bugs
// ---------------------------------
function generate_slots_for_date(DateTimeImmutable $dateObj, array $availabilities) {
    $dow = (int)$dateObj->format('w'); // 0 (Sun) - 6 (Sat)
    $slots = [];

    foreach ($availabilities as $a) {
        // use normalized dow if available, else try to parse raw
        $a_dow = isset($a['dow_normalized']) ? (int)$a['dow_normalized'] : null;
        if ($a_dow === null) {
            // fallback if someone inserted unexpected row (shouldn't happen because we filtered earlier)
            continue;
        }
        if ($a_dow !== $dow) continue;

        $slot_min = max(1, (int)$a['slot_duration_min']); // protect from <=0
        // parse start/end to DateTimeImmutable on the same date
        $start = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dateObj->format('Y-m-d') . ' ' . $a['start_time']);
        $end   = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dateObj->format('Y-m-d') . ' ' . $a['end_time']);

        if (!$start || !$end) continue;
        if ($start >= $end) continue;

        $cursor = $start;
        $interval = new DateInterval('PT' . $slot_min . 'M');

        while ($cursor < $end) {
            $slots[] = [
                'time' => $cursor->format('H:i:s'),
                'label' => $cursor->format('H:i')
            ];
            $cursor = $cursor->add($interval);
        }
    }

    // sort by time asc
    usort($slots, function($a, $b) {
        return strcmp($a['time'], $b['time']);
    });

    // dedupe identical slots (just in case overlapping availabilities)
    $uniq = [];
    foreach ($slots as $s) {
        if (!isset($uniq[$s['time']])) $uniq[$s['time']] = $s;
    }
    return array_values($uniq);
}

// ---------------------------------
// 6) Build next 7 days + slots + booked
// ---------------------------------
$days = [];
$today = new DateTimeImmutable('today');
for ($i = 0; $i < 7; $i++) {
    $d = $today->add(new DateInterval('P' . $i . 'D'));
    $date_str = $d->format('Y-m-d');
    $slots = generate_slots_for_date($d, $availabilities);
    $booked = get_booked_times($conn, $doctor_id, $date_str);
    $days[] = ['date' => $date_str, 'label' => $d->format('D, d M'), 'slots' => $slots, 'booked' => $booked];
}

// ---------------------------------
// 7) Handle booking POST
// ---------------------------------
$errors = [];
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_doctor'])) {
    $patient_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $appointment_date = trim($_POST['appointment_date'] ?? '');
    $appointment_time = trim($_POST['appointment_time'] ?? '');
    $purpose = trim($_POST['purpose_of_visit'] ?? '');

    // basic validation
    if ($full_name === '') $errors[] = 'Full name required.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if ($appointment_date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $appointment_date)) $errors[] = 'Valid appointment date required.';
    if ($appointment_time === '' || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $appointment_time)) $errors[] = 'Valid appointment time required.';
    if ($purpose === '') $errors[] = 'Purpose of visit required.';

    if (empty($errors)) {
        if (strlen($appointment_time) === 5) $appointment_time .= ':00';

        // slot exists in our computed slots for that date?
        $slot_found = false;
        foreach ($days as $day) {
            if ($day['date'] === $appointment_date) {
                foreach ($day['slots'] as $s) {
                    if ($s['time'] === $appointment_time) { $slot_found = true; break 2; }
                }
            }
        }
        if (!$slot_found) $errors[] = "Selected slot is not available or outside doctor's listed availability.";

        // double-check DB
        if (empty($errors)) {
            $booked = get_booked_times($conn, $doctor_id, $appointment_date);
            if (in_array($appointment_time, $booked)) $errors[] = 'Slot was just booked by another user. Please select a different time.';
        }
    }

    if (empty($errors)) {
        if ($patient_id) {
            $ins = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, purpose_of_visit, status, booked_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
            $ins->bind_param('iisss', $patient_id, $doctor_id, $appointment_date, $appointment_time, $purpose);
        } else {
            $ins = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, purpose_of_visit, status, booked_at) VALUES (NULL, ?, ?, ?, ?, 'pending', NOW())");
            $ins->bind_param('isss', $doctor_id, $appointment_date, $appointment_time, $purpose);
        }

        if ($ins->execute()) {
            $success = 'Appointment request submitted successfully. Please wait for confirmation.';
            // clear POST to avoid resubmission info shown in form
            $_POST = [];
            // refresh booked times for today's view (optional)
            $days = array_map(function($d) use ($conn, $doctor_id) {
                $d['booked'] = get_booked_times($conn, $doctor_id, $d['date']);
                return $d;
            }, $days);
        } else {
            $errors[] = 'Database error: Unable to record appointment: ' . $ins->error;
        }
        $ins->close();
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<link rel="stylesheet" href="../includes/styles/style.css">
<title><?php echo e($doctor['name'] ?? ($doctor['first_name'].' '.$doctor['last_name'])); ?> — Details & Availability</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
/* ... keep your existing styles (omitted for brevity in this snippet) ... */
body{font-family:system-ui,Arial;margin:0;background:#f6f7f9;color:#222}
.container1{max-width:1000px;margin:0 auto}
.header{display:flex;justify-content:space-between;align-items:center}
.grid{display:grid;grid-template-columns:1fr 360px;gap:18px;margin-top:14px}
@media (max-width:900px){.grid{grid-template-columns:1fr}}
.card{background:#fff;padding:14px;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,.06)}
.small{font-size:13px;color:#666}
.day{background:#fbfbfb;border-radius:8px;padding:8px;border:1px solid #eee;margin-bottom:10px}
.slot{display:inline-block;padding:8px 10px;border-radius:8px;margin:6px 6px 0 0;background:#fff;border:1px solid #e6e6e6;cursor:pointer;transition:all 0.15s ease-in-out;}
.slot:hover{box-shadow:0 4px 10px rgba(0,0,0,.08)}
.slot.booked{background:#fff1f1;color:#a30000;border:1px solid #ffd0d0;cursor:not-allowed;box-shadow:none;}
.slot.disabled{opacity:0.6;cursor:not-allowed;box-shadow:none;}
input,textarea{width:100%;padding:9px;border:1px solid #d9dbe0;border-radius:6px;margin-bottom:10px;resize:vertical;}
label.form-row{display:block;margin-top:8px;font-size:14px;font-weight:500;}
.btns{display:inline-block;padding:10px 12px;border-radius:8px;background:#2f8f6b;color:#fff;border:none;cursor:pointer;margin-top:10px;transition:background 0.15s;}
.btns:hover{background:#236e52;}
.alert{padding:10px;border-radius:6px;margin-bottom:12px;font-size:14px;}
.alert.success{background:#ecfff4;color:#046b35;border:1px solid #c7efd6}
.alert.error{background:#ffecec;color:#b00020;border:1px solid #f5c6c6}
.alert.error ul{margin:0 0 0 18px;padding:0;list-style-type:disc;}
.alert.error ul li{margin-bottom:5px;}
.majory{
    padding:20px;
    margin:20px;
}
</style>
</head>
<body>
       <header class="main-header">
        <div class="container header-content">
            <a href="/" class="logo">
                <img src="../includes/images/download.webp" alt="Hospital Logo">
                <span class="brand-name">HEALTH CONNECT</span>
            </a>
            
            <nav class="primary-nav">
                <ul>
                    <li><a href="../index.php">Home</a></li>
                    <li><a href="specialties.php">Medical Specialties</a></li>
                    <li><a href="doctors.php">Find a Doctor</a></li>
                    <li><a href="user_booking.php">My Bookings</a></li>
                    <?php if(isset($_SESSION['user_id'])) : ?>
                <li><a href="user_prescriptions.php">Prescriptions</a></li>
                <?php endif; ?>
                    <li><a href="../location.php">Locations</a></li>
                    <li><a href="../about.php">About Us</a></li>
                </ul>
            </nav>

            <div class="auth-buttons">
                <?php if(isset($_SESSION['user_id'])) : ?>
               
                 <a href="../logout.php" class="btn btn-register" onclick="return confirm('Do you want to logout?');">Logout</a>
                    <?php else : ?>
                <a href="../login.php" class="btn btn-login">Login</a>
                <a href="../register.php" class="btn btn-register">Register</a>
                <?php endif; ?>
                </div>
        </div>
    </header>
<div class="majory">
    <div class="container1">
  <div class="header">
    <div>
      <h1><?php echo e(trim($doctor['first_name'].' '.$doctor['last_name'])); ?></h1>
      <div class="small">Doctor Profile</div>
    </div>
    <div><a href="doctors.php" class="small">← Back to doctors</a></div>
  </div>

  <div class="grid">
    <div>
      <div class="card">
        <h3>About Dr. <?php echo e(trim($doctor['first_name'].' '.$doctor['last_name'])); ?></h3>
        <p><?php echo nl2br(e($doctor['bio'] ?? '')); ?></p>
        <div class="small" style="margin-top:10px;"><strong>Consultation Fee:</strong> Rs.<?php echo e(number_format($doctor['consultation_fee'] ?? 0, 2)); ?>/-</div>
        <div class="small"><strong>Specialties:</strong> <?php echo e(!empty($specialties) ? implode(', ', $specialties) : '—'); ?></div>

        <div style="margin-top:20px">
          <h4>Availability (next 7 days)</h4>
          <div class="small">Click an available slot to autofill the booking form. Slots are shown in your local time.</div>

          <?php foreach ($days as $d): ?>
            <div class="day">
              <strong><?php echo e($d['label']); ?></strong><br>
              <?php if (empty($d['slots'])): ?>
                <div class="small">No slots on this day.</div>
              <?php else: ?>
                <?php foreach ($d['slots'] as $s):
                    $is_booked = in_array($s['time'], $d['booked']);
                    $disable = $is_booked;
                    // disable past slots on today
                    if ($d['date'] === (new DateTime())->format('Y-m-d')) {
                        $now = new DateTime();
                        $slotDT = DateTime::createFromFormat('Y-m-d H:i:s', $d['date'].' '.$s['time']);
                        if ($slotDT && $slotDT <= $now) $disable = true;
                    }
                ?>
                  <span class="slot <?php echo $is_booked ? 'booked' : ''; ?> <?php echo $disable && !$is_booked ? 'disabled' : ''; ?>"
                        data-date="<?php echo e($d['date']); ?>"
                        data-time="<?php echo e(substr($s['time'], 0, 5)); ?>">
                    <?php echo e($s['label']); ?>
                  </span>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>

        </div>
      </div>
    </div>

    <div>
      <div class="card">
        <h3 id="book">Book Appointment</h3>

        <?php if (!empty($errors)): ?>
          <div class="alert error"><ul style="margin:0 0 0 18px;padding:0"><?php foreach($errors as $er) echo '<li>'.e($er).'</li>'; ?></ul></div>
        <?php endif; ?>
        <?php if ($success): ?>
          <div class="alert success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <form method="post" action="doctor.php?id=<?php echo $doctor_id; ?>#book" id="bookingForm">
          <input type="hidden" name="book_doctor" value="1">
          <input type="hidden" name="appointment_date" id="appointment_date" value="<?php echo e($_POST['appointment_date'] ?? ''); ?>">
          <input type="hidden" name="appointment_time" id="appointment_time" value="<?php echo e($_POST['appointment_time'] ?? ''); ?>">

          <label class="form-row">Selected Slot</label>
          <input type="text" id="selected_slot_display" value="<?php
            if(isset($_POST['appointment_date']) && isset($_POST['appointment_time'])){
              echo e('Selected: ' . $_POST['appointment_date'] . ' at ' . substr($_POST['appointment_time'], 0, 5));
            } else {
              echo 'Click a slot on the left to select.';
            }
          ?>" readonly>

          <label class="form-row">Full name</label>
          <input name="full_name" type="text" required value="<?php echo e($_POST['full_name'] ?? ($_SESSION['patient_name'] ?? '')); ?>">

          <label class="form-row">Email</label>
          <input name="email" type="email" required value="<?php echo e($_POST['email'] ?? ($_SESSION['patient_email'] ?? '')); ?>">

          <label class="form-row">Phone</label>
          <input name="phone" type="text" value="<?php echo e($_POST['phone'] ?? ($_SESSION['patient_phone'] ?? '')); ?>">

          <label class="form-row">Purpose of visit</label>
          <textarea name="purpose_of_visit" required><?php echo e($_POST['purpose_of_visit'] ?? ''); ?></textarea>

          <div style="margin-top:8px">
            <button type="submit" class="btns">Request Appointment</button>
          </div>
        </form>

        <div class="small" style="margin-top:8px">
          *Your appointment is 'pending' until confirmed by the hospital staff.
        </div>
      </div>
    </div>

  </div>
</div>
                    </div>
  <footer class="main-footer">
        <div class="container footer-grid">
            <div class="footer-info">
                <h4>Healing Hands Hospital</h4>
                <p>123 Medical Plaza, City, 10001</p>
                <p>Phone: (555) 123-4567</p>
                <p>Email: info@hospital.com</p>
            </div>
            <div class="footer-links">
                <h4>Quick Links</h4>
                <ul>
                  <li><a href="/faqs">FAQs</a></li>
                    <li><a href="/careers">Careers</a></li>
                    <li><a href="/news">Hospital News</a></li>
                </ul>
            </div>
            <div class="footer-legal">
                <h4>Legal</h4>
                <ul>
                    <li><a href="/privacy">Privacy Policy</a></li>
                    <li><a href="/terms">Terms of Service</a></li>
                </ul>
            </div>
        </div>
        <div class="copyright-bar">
            <p>&copy; 2025 Healing Hands Hospital. All rights reserved.</p>
            <div class="social-media">
                <a href="#"><img src="/img/icon-fb.svg" alt="Facebook"></a>
                <a href="#"><img src="/img/icon-x.svg" alt="Twitter/X"></a>
            </div>
        </div>
    </footer>
<script>
document.addEventListener('DOMContentLoaded', function(){
  var slots = document.querySelectorAll('.slot');
  var appointmentDate = document.getElementById('appointment_date');
  var appointmentTime = document.getElementById('appointment_time');
  var displaySlot = document.getElementById('selected_slot_display');

  slots.forEach(function(s){
    s.addEventListener('click', function(){
      if (s.classList.contains('booked') || s.classList.contains('disabled')) return;

      var date = s.getAttribute('data-date');
      var time = s.getAttribute('data-time'); // HH:MM

      // Update hidden fields
      appointmentDate.value = date;
      appointmentTime.value = time + ':00';

      // Update display field
      var dayLabelNode = s.parentNode.querySelector('strong');
      var dayLabel = dayLabelNode ? dayLabelNode.textContent.trim() : date;
      displaySlot.value = 'Selected: ' + dayLabel + ' at ' + s.textContent.trim();

      // Highlight selected slot (visual only)
      slots.forEach(function(x){
          x.style.boxShadow = '';
          x.style.borderColor = '#e6e6e6';
          x.style.backgroundColor = '#fff';
      });
      s.style.boxShadow = '0 4px 10px rgba(47,143,107,0.18)';
      s.style.borderColor = '#2f8f6b';
      s.style.backgroundColor = '#e6f5ef';

      // Scroll to booking form
      location.hash = '#book';
    });
  });
});
</script>
</body>
</html>