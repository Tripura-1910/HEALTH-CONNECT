<?php
session_start();
include("../includes/db/config2.php");

// Handle Add
if(isset($_POST['action']) && $_POST['action'] === 'add'){
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if($name === ''){
        $error = "Specialty name cannot be empty.";
    } else {
        $stmt = $conn->prepare("SELECT specialty_id FROM specialties WHERE LOWER(name) = LOWER(?) LIMIT 1");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $res = $stmt->get_result();
        if($res->num_rows > 0){
            $error = "A specialty with that name already exists.";
        } else {
            $ins = $conn->prepare("INSERT INTO specialties (name, description) VALUES (?, ?)");
            $ins->bind_param("ss", $name, $description);
            if($ins->execute()){
                $message = "Specialty added successfully.";
            } else {
                $error = "Error adding specialty: " . $conn->error;
            }
        }
    }
    header("Location: specialties_manage.php?msg=" . urlencode($message) . "&err=" . urlencode($error));
    exit;
}

// Handle Edit
if(isset($_POST['action']) && $_POST['action'] === 'edit' && isset($_POST['specialty_id'])){
    $specialty_id = intval($_POST['specialty_id']);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if($name === ''){
        $error = "Specialty name cannot be empty.";
    } else {
        $stmt = $conn->prepare("SELECT specialty_id FROM specialties WHERE LOWER(name) = LOWER(?) AND specialty_id <> ? LIMIT 1");
        $stmt->bind_param("si", $name, $specialty_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if($res->num_rows > 0){
            $error = "Another specialty with that name already exists.";
        } else {
            $upd = $conn->prepare("UPDATE specialties SET name = ?, description = ? WHERE specialty_id = ?");
            $upd->bind_param("ssi", $name, $description, $specialty_id);
            if($upd->execute()){
                $message = "Specialty updated successfully.";
            } else {
                $error = "Error updating specialty: " . $conn->error;
            }
        }
    }
    header("Location: specialties_manage.php?msg=" . urlencode($message) . "&err=" . urlencode($error));
    exit;
}

// Handle Delete
if(isset($_GET['delete_id'])){
    $delete_id = intval($_GET['delete_id']);
    $chk = $conn->prepare("SELECT COUNT(*) as cnt FROM doctors WHERE specialty_id = ?");
    $chk->bind_param("i", $delete_id);
    $chk->execute();
    $res = $chk->get_result()->fetch_assoc();
    if($res && intval($res['cnt']) > 0){
        $error = "Cannot delete specialty: doctors are assigned to it.";
    } else {
        $del = $conn->prepare("DELETE FROM specialties WHERE specialty_id = ?");
        $del->bind_param("i", $delete_id);
        if($del->execute()){
            $message = "Specialty deleted successfully.";
        } else {
            $error = "Error deleting specialty: " . $conn->error;
        }
    }
    header("Location: specialties_manage.php?msg=" . urlencode($message) . "&err=" . urlencode($error));
    exit;
}

// Fetch specialties
$specialties = [];
$q = $conn->query("SELECT specialty_id, name, description FROM specialties ORDER BY name ASC");
while($r = $q->fetch_assoc()) $specialties[] = $r;

$message = $_GET['msg'] ?? '';
$error = $_GET['err'] ?? '';

$editing = false;
$edit_specialty = null;
if(isset($_GET['edit_id'])){
    $edit_id = intval($_GET['edit_id']);
    $sStmt = $conn->prepare("SELECT * FROM specialties WHERE specialty_id = ?");
    $sStmt->bind_param("i", $edit_id);
    $sStmt->execute();
    $res = $sStmt->get_result();
    if($res->num_rows > 0){
        $editing = true;
        $edit_specialty = $res->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Specialties - Health Connect</title>
<style>
body { font-family: Arial, sans-serif; background: #f5f7fb; margin:0; padding:24px; display:flex; justify-content:center; }
.card { background:#fff; border-radius:12px; padding:22px; width:960px; max-width:95%; box-shadow:0 6px 26px rgba(0,0,0,0.08); }
h2 { text-align:center; margin-bottom:16px; color:#111827; }
.message { color:#0b6b3a; font-weight:600; text-align:center; margin-bottom:8px; }
.error { color:#b91c1c; font-weight:600; text-align:center; margin-bottom:8px; }
form { display:flex; flex-direction:column; gap:10px; margin-bottom:20px; }
label { font-size:14px; font-weight:600; }
input, textarea { padding:10px; border-radius:8px; border:1px solid #d1d5db; font-size:14px; }
button { padding:10px; border:none; border-radius:8px; cursor:pointer; }
.btn-primary { background:#0ea5a2; color:#fff; }
.btn-ghost { background:#f3f4f6; }
table { width:100%; border-collapse:collapse; margin-top:10px; }
th, td { padding:10px; border-bottom:1px solid #eee; font-size:14px; }
th { text-align:left; background:#f9fafb; }
.actions a { margin-right:10px; text-decoration:none; font-weight:600; }
.action-edit { color:#0ea5a2; }
.action-delete { color:#ef4444; }
.small { font-size:13px; color:#6b7280; }
</style>
</head>
<body>
<div class="card">
    <h2>Manage Specialties</h2>
    <?php if($message): ?><div class="message"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <!-- Add / Edit Form -->
    <form method="POST" action="specialties_manage.php">
        <label><?= $editing ? "Edit Specialty" : "Add New Specialty" ?></label>
        <input type="text" name="name" placeholder="Specialty Name" value="<?= $editing ? htmlspecialchars($edit_specialty['name']) : '' ?>" required>
        <textarea name="description" rows="3" placeholder="Description"><?= $editing ? htmlspecialchars($edit_specialty['description']) : '' ?></textarea>
        <?php if($editing): ?>
            <input type="hidden" name="specialty_id" value="<?= intval($edit_specialty['specialty_id']) ?>">
            <input type="hidden" name="action" value="edit">
            <div style="display:flex; gap:10px;">
                <button type="submit" class="btn-primary">Save Changes</button>
                <a href="specialties_manage.php" class="btn-ghost" style="display:inline-block; padding:10px; border-radius:8px; text-decoration:none;">Cancel</a>
            </div>
        <?php else: ?>
            <input type="hidden" name="action" value="add">
            <button type="submit" class="btn-primary">Add Specialty</button>
        <?php endif; ?>
    </form>

    <!-- List Table -->
    <table>
        <thead>
            <tr>
                <th style="width:25%;">Name</th>
                <th style="width:55%;">Description</th>
                <th style="width:20%;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(empty($specialties)): ?>
                <tr><td colspan="3" class="small">No specialties found.</td></tr>
            <?php else: ?>
                <?php foreach($specialties as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['name']) ?></td>
                        <td><?= htmlspecialchars(strlen($s['description']) > 60 ? substr($s['description'],0,60)."..." : $s['description']) ?></td>
                        <td class="actions">
                            <a class="action-edit" href="specialties_manage.php?edit_id=<?= intval($s['specialty_id']) ?>">Edit</a>
                            <a class="action-delete" href="specialties_manage.php?delete_id=<?= intval($s['specialty_id']) ?>" onclick="return confirm('Delete this specialty?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>