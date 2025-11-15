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

// require id
$doctor_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($doctor_id <= 0) {
    header("Location: doctors.php");
    exit;
}

// handle POST (update)
$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // collect fields
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
    $last_name = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone_number = isset($_POST['phone_number']) ? trim($_POST['phone_number']) : '';
    $specialty_id = isset($_POST['specialty_id']) ? (int)$_POST['specialty_id'] : null;
    $consultation_fee = isset($_POST['consultation_fee']) ? trim($_POST['consultation_fee']) : null;
    $availability_status = isset($_POST['availability_status']) ? ($_POST['availability_status']=='1' ? '1' : '0') : '0';
    $bio = isset($_POST['bio']) ? trim($_POST['bio']) : '';

    // basic validation
    if ($first_name === '') $errors[] = "First name is required.";
    if ($email === '') $errors[] = "Email is required.";

    // handle image upload if provided
    $uploaded_image_path = null;
    if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $img = $_FILES['image'];
        if ($img['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Error uploading image.";
        } else {
            // basic validation: size <= 2MB, allowed extensions
            $max_size = 2 * 1024 * 1024;
            $allowed_exts = ['jpg','jpeg','png','webp','gif'];
            if ($img['size'] > $max_size) $errors[] = "Image must be <= 2MB.";
            $ext = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed_exts)) $errors[] = "Allowed image types: " . implode(', ', $allowed_exts);
            // create uploads folder if not exists
            $upload_dir =  '../includes/images/';
            if (!is_dir($upload_dir)) @mkdir($upload_dir, 0755, true);
            if (empty($errors)) {
                // generate unique name
                $new_name = 'doc_' . $doctor_id . '_' . time() . '.' . $ext;
                $dest = $upload_dir . $new_name;
                if (move_uploaded_file($img['tmp_name'], $dest)) {
                    // store relative path to DB (adjust if your public path differs)
                    $uploaded_image_path = '../includes/images/' . $new_name;
                } else {
                    $errors[] = "Failed to move uploaded file.";
                }
            }
        }
    }

    // if no errors, run update
    if (empty($errors)) {
        // when updating, if $uploaded_image_path is null, don't change image_url
        if ($uploaded_image_path) {
            $sql = "UPDATE doctors SET title=?, first_name=?, last_name=?, email=?, phone_number=?, specialty_id=?, consultation_fee=?, availability_status=?, bio=?, image_url=? WHERE doctor_id=?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) { $errors[] = "Prepare failed: " . $conn->error; }
            else {
                $stmt->bind_param('ssssiddsssi',
                    $title, $first_name, $last_name, $email, $phone_number,
                    $specialty_id, $consultation_fee, $availability_status, $bio, $uploaded_image_path, $doctor_id
                );
                if ($stmt->execute()) {
                    $success = true;
                    $stmt->close();
                } else {
                    $errors[] = "Update failed: " . $stmt->error;
                    $stmt->close();
                }
            }
        } else {
            $sql = "UPDATE doctors SET title=?, first_name=?, last_name=?, email=?, phone_number=?, specialty_id=?, consultation_fee=?, availability_status=?, bio=? WHERE doctor_id=?";
            $stmt = $conn->prepare($sql);
            if (!$stmt) { $errors[] = "Prepare failed: " . $conn->error; }
            else {
                $stmt->bind_param('ssssiddssi',
                    $title, $first_name, $last_name, $email, $phone_number,
                    $specialty_id, $consultation_fee, $availability_status, $bio, $doctor_id
                );
                if ($stmt->execute()) {
                    $success = true;
                    $stmt->close();
                } else {
                    $errors[] = "Update failed: " . $stmt->error;
                    $stmt->close();
                }
            }
        }
    }

    // after update reload doctor
    if ($success) {
        $_SESSION['flash_success'] = "Doctor updated successfully.";
        header("Location: doctor_view.php?id=" . $doctor_id);
        exit;
    }
}

// fetch doctor (fresh)
$sql = "SELECT * FROM doctors WHERE doctor_id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $doctor_id);
$stmt->execute();
$res = $stmt->get_result();
$doctor = $res->fetch_assoc();
$stmt->close();
if (!$doctor) {
    $_SESSION['flash_error'] = "Doctor not found.";
    header("Location: doctors.php");
    exit;
}

// fetch specialties list
$specialties = [];
if ($res = $conn->query("SELECT specialty_id, name FROM specialties ORDER BY name")) {
    while ($r = $res->fetch_assoc()) $specialties[] = $r;
    $res->free();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Edit Doctor - Health Connect</title>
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
            <a class="btn btn-outline-secondary btn-sm me-2" href="doctor_view.php?id=<?php echo (int)$doctor_id; ?>"><i class="fas fa-eye"></i> View</a>
            <a class="btn btn-outline-danger btn-sm" href="doctors.php">Back</a>
        </div>
    </div>
</nav>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-8">
            <div class="card p-3 mb-4">
                <h4 class="mb-3">Edit Doctor</h4>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" class="row g-3">
                    <div class="col-md-3 text-center">
                        <img src="<?php echo e($doctor['image_url'] ?: 'https://via.placeholder.com/300x300?text=Doctor'); ?>"
                             alt="photo" class="img-preview mb-2" id="imgPreview" onerror="this.onerror=null;this.src='https://via.placeholder.com/300x300?text=Doctor';">
                        <div class="small text-muted">Recommended: 400x400, JPG/PNG ≤2MB</div>
                        <input type="file" name="image" accept="image/*" class="form-control form-control-sm mt-2" onchange="previewImage(this);">
                    </div>

                    <div class="col-md-9">
                        <div class="row g-2">
                            <div class="col-md-3">
                                <input class="form-control" name="title" placeholder="Title (Dr.)" value="<?php echo e($doctor['title']); ?>">
                            </div>
                            <div class="col-md-4">
                                <input class="form-control" name="first_name" placeholder="First name" value="<?php echo e($doctor['first_name']); ?>" required>
                            </div>
                            <div class="col-md-5">
                                <input class="form-control" name="last_name" placeholder="Last name" value="<?php echo e($doctor['last_name']); ?>">
                            </div>

                            <div class="col-md-6">
                                <input class="form-control" name="email" placeholder="Email" value="<?php echo e($doctor['email']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <input class="form-control" name="phone_number" placeholder="Phone" value="<?php echo e($doctor['phone_number']); ?>">
                            </div>

                            <div class="col-md-4">
                                <select name="specialty_id" class="form-select">
                                    <option value="">-- Select Specialty --</option>
                                    <?php foreach ($specialties as $s): ?>
                                        <option value="<?php echo (int)$s['specialty_id']; ?>" <?php if($s['specialty_id']==$doctor['specialty_id']) echo 'selected'; ?>>
                                            <?php echo e($s['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <input class="form-control" name="consultation_fee" placeholder="Consultation Fee" value="<?php echo e($doctor['consultation_fee']); ?>">
                            </div>

                            <div class="col-md-4">
                                <select name="availability_status" class="form-select">
                                    <option value="1" <?php if($doctor['availability_status']=='1' || strtolower($doctor['availability_status'])=='available') echo 'selected'; ?>>Available</option>
                                    <option value="0" <?php if($doctor['availability_status']=='0' || strtolower($doctor['availability_status'])=='not available') echo 'selected'; ?>>Not available</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Bio / About</label>
                                <textarea name="bio" class="form-control" rows="4"><?php echo e($doctor['bio']); ?></textarea>
                            </div>

                            <div class="col-12 text-end">
                                <button class="btn btn-primary">Save Changes</button>
                                <a href="doctor_view.php?id=<?php echo (int)$doctor_id; ?>" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>

            </div>
        </div>

        <div class="col-md-4">
            <div class="card mb-3">
                <div class="card-header bg-white fw-bold">Quick Links</div>
                <div class="list-group list-group-flush">
                    
                    <a href="appointments.php?doctor=<?php echo (int)$doctor_id; ?>" class="list-group-item list-group-item-action"><i class="fas fa-calendar-check me-2"></i> View Appointments</a>
                    <a href="review_manage.php?doctor=<?php echo (int)$doctor_id; ?>" class="list-group-item list-group-item-action"><i class="fas fa-star me-2"></i> View Reviews</a>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-white fw-bold">Meta</div>
                <div class="card-body">
                    <div><strong>ID:</strong> <?php echo (int)$doctor['doctor_id']; ?></div>
                    <div class="mt-2"><strong>Created:</strong> <?php echo e(!empty($doctor['created_at']) ? date('M d, Y', strtotime($doctor['created_at'])) : '—'); ?></div>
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