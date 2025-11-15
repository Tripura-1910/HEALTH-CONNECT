<?php
session_start();
include("../includes/db/config2.php");

// fallback mysqli connection if config2.php didn't set $conn
if (!isset($conn) || !($conn instanceof mysqli)) {
    $db_host = 'localhost';
    $db_user = 'root';
    $db_pass = '';
    $db_name = 'health';
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    if ($conn->connect_errno) die("DB connect failed: " . $conn->connect_error);
}

function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function ref_values($arr){ $refs=[]; foreach($arr as $k=>$v) $refs[$k]=&$arr[$k]; return $refs; }

// require id
$patient_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($patient_id <= 0) {
    header("Location: patients.php");
    exit;
}

// fetch patient
$sql = "SELECT patient_id, first_name, last_name, email, phone_number, address, avatar_url, created_at 
        FROM patients WHERE patient_id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $patient_id);
$stmt->execute();
$res = $stmt->get_result();
$patient = $res->fetch_assoc();
$stmt->close();
if (!$patient) {
    $_SESSION['flash_error'] = "Patient not found.";
    header("Location: patients.php");
    exit;
}

// fetch patient notes
$patient_notes = [];
$sql_notes = "SELECT n.note_text, n.created_at, d.first_name AS doctor_first, d.last_name AS doctor_last
              FROM patient_notes n
              LEFT JOIN doctors d ON n.doctor_id = d.doctor_id
              WHERE n.patient_id = ?
              ORDER BY n.created_at DESC";
$stmt = $conn->prepare($sql_notes);
$stmt->bind_param('i', $patient_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $patient_notes[] = $row;
}
$stmt->close();

$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
    $last_name = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
  

    if ($first_name === '') $errors[] = "First name is required.";
    if ($email === '') $errors[] = "Email is required.";

    // handle avatar upload
    $uploaded_avatar = null;
    if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
        $img = $_FILES['avatar'];
        if ($img['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Avatar upload error.";
        } else {
            $max_size = 2 * 1024 * 1024;
            $allowed_exts = ['jpg','jpeg','png','webp','gif'];
            if ($img['size'] > $max_size) $errors[] = "Avatar must be <= 2MB.";
            $ext = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed_exts)) $errors[] = "Allowed avatar types: " . implode(', ', $allowed_exts);
            $upload_dir =  '../includes/images/';
            if (!is_dir($upload_dir)) @mkdir($upload_dir, 0755, true);
            if (empty($errors)) {
                $new_name = 'pat_' . $patient_id . '_' . time() . '.' . $ext;
                $dest = $upload_dir . $new_name;
                if (move_uploaded_file($img['tmp_name'], $dest)) {
                    $uploaded_avatar = '../includes/images/' . $new_name;
                } else {
                    $errors[] = "Failed to move uploaded avatar.";
                }
            }
        }
    }

    if (empty($errors)) {
        if ($uploaded_avatar) {
            $sqlu = "UPDATE patients SET first_name=?, last_name=?, email=?, phone_number=?, address=?,  avatar_url=? WHERE patient_id=?";
            $stmt = $conn->prepare($sqlu);
            if (!$stmt) $errors[] = "Prepare failed: " . $conn->error;
            else {
                $stmt->bind_param('ssssssi', $first_name, $last_name, $email, $phone, $address,  $uploaded_avatar, $patient_id);
                if ($stmt->execute()) $success = true;
                else $errors[] = "Update failed: " . $stmt->error;
                $stmt->close();
            }
        } else {
            $sqlu = "UPDATE patients SET first_name=?, last_name=?, email=?, phone_number=?, address=? WHERE patient_id=?";
            $stmt = $conn->prepare($sqlu);
            if (!$stmt) $errors[] = "Prepare failed: " . $conn->error;
            else {
                $stmt->bind_param('sssssi', $first_name, $last_name, $email, $phone, $address,  $patient_id);
                if ($stmt->execute()) $success = true;
                else $errors[] = "Update failed: " . $stmt->error;
                $stmt->close();
            }
        }
    }

    if ($success) {
        $_SESSION['flash_success'] = "Patient updated successfully.";
        header("Location: patient_view.php?id=" . $patient_id);
        exit;
    } else {
        // refresh $patient with submitted data for form re-populate
        $patient['first_name'] = $first_name;
        $patient['last_name'] = $last_name;
        $patient['email'] = $email;
        $patient['phone_number'] = $phone;
        $patient['address'] = $address;
        $patient['notes'] = $notes;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Edit Patient - Health Connect</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--primary-color:#007bff;--light-bg:#f8f9fa;}
        body{background:var(--light-bg);font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;}
        .card{border:none;border-radius:.5rem;box-shadow:0 0.125rem 0.25rem rgba(0,0,0,0.075);}
        .img-preview{width:120px;height:120px;object-fit:cover;border-radius:.5rem;border:1px solid #e9ecef;}
    </style>
</head>
<body>
<nav class="navbar admin-header sticky-top">
    <div class="container-fluid mx-4 d-flex justify-content-between align-items-center">
        <div><a class="navbar-brand fw-bold text-dark" href="dashboard.php">Health Connect - Admin</a></div>
        <div class="d-flex">
            <a class="btn btn-outline-secondary btn-sm me-2" href="patient_view.php?id=<?php echo (int)$patient_id; ?>"><i class="fas fa-eye"></i> View</a>
            <a class="btn btn-outline-danger btn-sm" href="patients.php">Back</a>
        </div>
    </div>
</nav>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-8">
            <div class="card p-3 mb-4">
                <h4 class="mb-3">Edit Patient</h4>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" class="row g-3">
                    <div class="col-md-3 text-center">
                        <img src="<?php echo e(!empty($patient['avatar_url']) ? $patient['avatar_url'] : 'https://via.placeholder.com/300x300?text=Patient'); ?>"
                             alt="avatar" class="img-preview mb-2" id="imgPreview" onerror="this.onerror=null;this.src='https://via.placeholder.com/300x300?text=Patient'">
                        <div class="small text-muted">Recommended: 400x400, JPG/PNG ≤2MB</div>
                        <input type="file" name="avatar" accept="image/*" class="form-control form-control-sm mt-2" onchange="previewImage(this);">
                    </div>

                    <div class="col-md-9">
                        <div class="row g-2">
                            <div class="col-md-6"><input class="form-control" name="first_name" placeholder="First name" value="<?php echo e($patient['first_name']); ?>" required></div>
                            <div class="col-md-6"><input class="form-control" name="last_name" placeholder="Last name" value="<?php echo e($patient['last_name']); ?>"></div>

                            <div class="col-md-6"><input class="form-control" name="email" placeholder="Email" value="<?php echo e($patient['email']); ?>" required></div>
                            <div class="col-md-6"><input class="form-control" name="phone" placeholder="Phone" value="<?php echo e($patient['phone_number']); ?>"></div>

                            <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="3"><?php echo e($patient['address']); ?></textarea></div>

                          <div class="col-12">
    <label class="form-label">Patient Notes</label>
    <div class="p-2 border rounded" style="max-height:200px; overflow-y:auto; background:#f8f9fa;">
        <?php if(empty($patient_notes)): ?>
            <div class="text-muted">No notes yet.</div>
        <?php else: ?>
            <?php foreach($patient_notes as $note): ?>
                <div class="mb-2">
                    <small class="text-secondary">
                        <?php echo e(!empty($note['doctor_first']) ? $note['doctor_first'].' '.$note['doctor_last'] : 'Doctor'); ?>, 
                        <?php echo e(date('M d, Y H:i', strtotime($note['created_at']))); ?>
                    </small>
                    <div><?php echo nl2br(e($note['note_text'])); ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

                            <div class="col-12 text-end">
                                <button class="btn btn-primary">Save Changes</button>
                                <a href="patient_view.php?id=<?php echo (int)$patient_id; ?>" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>

            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-white fw-bold">Meta</div>
                <div class="card-body">
                    <div><strong>ID:</strong> <?php echo (int)$patient['patient_id']; ?></div>
                    <div class="mt-2"><strong>Created:</strong> <?php echo e(!empty($patient['created_at']) ? date('M d, Y', strtotime($patient['created_at'])) : '—'); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function previewImage(input){
    const file = input.files && input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(e){
        document.getElementById('imgPreview').src = e.target.result;
    };
    reader.readAsDataURL(file);
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>