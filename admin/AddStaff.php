<?php
session_start();

require "../database/connection.php";
require "../database/log_activity.php";
require "./components/getIcon.php";
require "./components/auth.php";

$_SESSION['active_page'] = 'staff';

$adminName = $_SESSION['user_name'] ?? 'Admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ADD STAFF
    if (isset($_POST['add'])) {

        $first_name  = trim($_POST['first_name'] ?? '');
        $middle_name = trim($_POST['middle_name'] ?? '');
        $last_name   = trim($_POST['last_name'] ?? '');
        $role        = trim($_POST['role'] ?? '');
        $status      = "active";

        $middle_initial = '';
        if ($middle_name !== '') {
            $middle_initial = strtoupper(substr($middle_name, 0, 1)) . '.';
        }

        $full_name = trim($first_name . ' ' . $middle_initial . ' ' . $last_name);

        if ($first_name === '' || $last_name === '' || $role === '') {
            $_SESSION['error'] = "Please fill in required fields.";
        } else {

            // 1) Insert TEMP id first
            $temp_id = "TEMP";
            $stmt = $conn->prepare("INSERT INTO staff (id, full_name, role, status) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $temp_id, $full_name, $role, $status);

            if ($stmt->execute()) {

                $number = $conn->insert_id;

                // 2) Create STF-XXXXXX
                $hex_id = sprintf('%06X', $number);
                $id = "STF-" . $hex_id;

                // 3) Update real id
                $stmt2 = $conn->prepare("UPDATE staff SET id=? WHERE number=?");
                $stmt2->bind_param("si", $id, $number);
                $stmt2->execute();

                $stmt2->close();
                $stmt->close();

                log_activity($_SESSION["user_position"] ?? 'Admin', "Added", "a Staff", $conn);

                $_SESSION['message'] = "Staff added successfully!";
                header('Location: ManageStaff.php');
                exit;

            } else {
                $_SESSION['error'] = "Failed to add staff. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Staff</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',sans-serif;background:#f1f5f9;color:#111827;}

.main-content{
  margin-left:280px;
  padding:24px;
  transition:.3s;
}
@media(max-width:992px){
  .main-content{margin-left:0;padding:16px;}
}

/* Header */
.header{
  background:#fff;
  padding:18px 20px;
  border-radius:16px;
  margin-bottom:18px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  box-shadow:0 6px 20px rgba(0,0,0,.06);
}
.header h2{font-size:20px;}
.avatar{
  width:42px;height:42px;border-radius:50%;
  background:#4f46e5;
  display:flex;align-items:center;justify-content:center;
  color:#fff;font-weight:900;
}

/* Section */
.section{
  background:#fff;
  border-radius:16px;
  padding:24px;
  box-shadow:0 6px 20px rgba(0,0,0,.05);
}

.form-grid{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:18px;
}
.form-full{grid-column:1/-1;}

label{
  font-weight:600;
  font-size:14px;
  margin-bottom:6px;
  display:block;
}
input{
  width:100%;
  padding:12px;
  border-radius:10px;
  border:1px solid #e5e7eb;
  font-size:14px;
}
input:focus{
  outline:none;
  border-color:#4f46e5;
}

/* Buttons */
.btn-group{
  margin-top:20px;
  display:flex;
  justify-content:flex-end;
  gap:10px;
}
.btn-cancel{
  background:#6b7280;
  color:#fff;
  border:none;
  padding:10px 18px;
  border-radius:10px;
  cursor:pointer;
}
.btn-submit{
  background:#4f46e5;
  color:#fff;
  border:none;
  padding:10px 18px;
  border-radius:10px;
  font-weight:600;
  cursor:pointer;
}
.btn-submit:hover{
  box-shadow:0 6px 18px rgba(79,70,229,.35);
}

/* Alerts */
.alert{
  padding:12px;
  border-radius:10px;
  margin-bottom:15px;
  font-weight:600;
}
.alert-success{background:#dcfce7;color:#166534;}
.alert-error{background:#fee2e2;color:#991b1b;}

@media(max-width:768px){
  .form-grid{grid-template-columns:1fr;}
}

/* Dark Mode */
body.dark-mode{background:#0b1220;color:#e5e7eb;}
body.dark-mode .header,
body.dark-mode .section{background:#111827;color:#e5e7eb;}
</style>
</head>

<body>

<?php require "./components/sidebar.php"; ?>

<div class="main-content">

<div class="header">
  <h2>Add Barangay Staff</h2>
  <div class="avatar"><?= strtoupper(substr($adminName,0,1)); ?></div>
</div>

<div class="section">

<?php if(isset($_SESSION['message'])): ?>
<div class="alert alert-success">
<?= $_SESSION['message']; unset($_SESSION['message']); ?>
</div>
<?php endif; ?>

<?php if(isset($_SESSION['error'])): ?>
<div class="alert alert-error">
<?= $_SESSION['error']; unset($_SESSION['error']); ?>
</div>
<?php endif; ?>

<form method="POST" class="form-grid" id="staffForm">

  <div>
    <label>First Name</label>
    <input type="text" name="first_name" required>
  </div>

  <div>
    <label>Middle Name (optional)</label>
    <input type="text" name="middle_name">
  </div>

  <div>
    <label>Last Name</label>
    <input type="text" name="last_name" required>
  </div>

  <div>
    <label>Role</label>
    <input type="text" name="role" required>
  </div>

  <div class="btn-group form-full">
    <!-- ✅ FIX: Cancel is NOT submit -->
    <button type="button" class="btn-cancel" id="cancelBtn">Cancel</button>

    <button type="submit" name="add" class="btn-submit">Save Staff</button>
  </div>

</form>

</div>
</div>

<script>
document.getElementById('cancelBtn').addEventListener('click', function () {
  window.location.href = 'ManageStaff.php'; // ✅ always works
});
</script>

</body>
</html>