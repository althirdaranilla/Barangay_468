<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require "../database/connection.php";
require "../database/log_activity.php";
require "./components/auth.php";

$_SESSION['active_page'] = 'officials';

$adminName = $_SESSION['user_name'] ?? 'Admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $position   = trim($_POST['position']);
    $password   = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $status     = "inactive";

    $stmt = $conn->prepare("INSERT INTO admin_users (first_name,last_name,email,position,password,status) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param("ssssss", $first_name, $last_name, $email, $position, $password, $status);

    if ($stmt->execute()) {
        log_activity($_SESSION["user_position"], "Added", "an Official", $conn);
        $_SESSION['message'] = "Official added successfully!";
        header("Location: ManageOfficials.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Official</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',sans-serif;background:#f1f5f9;color:#111827;}

.main-content{
  margin-left:280px;
  padding:24px;
  transition:.3s;
}
@media(max-width:992px){ .main-content{ margin-left:0;padding:16px; } }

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
input, select{
  width:100%;
  padding:12px;
  border-radius:10px;
  border:1px solid #e5e7eb;
  font-size:14px;
}
input:focus, select:focus{
  outline:none;
  border-color:#4f46e5;
}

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
  <h2>Add Barangay Official</h2>
  <div class="avatar"><?= strtoupper(substr($adminName,0,1)); ?></div>
</div>

<div class="section">

<form method="POST" class="form-grid">

<div>
<label>First Name</label>
<input type="text" name="first_name" required>
</div>

<div>
<label>Last Name</label>
<input type="text" name="last_name" required>
</div>

<div>
<label>Email</label>
<input type="email" name="email" required>
</div>

<div>
<label>Position</label>
<input type="text" name="position" required>
</div>

<div class="form-full">
<label>Password</label>
<input type="password" name="password" required>
</div>

<div class="btn-group form-full">
<button type="button" class="btn-cancel" onclick="window.location='ManageOfficials.php'">Cancel</button>
<button type="submit" class="btn-submit">Save Official</button>
</div>

</form>

</div>
</div>

</body>
</html>