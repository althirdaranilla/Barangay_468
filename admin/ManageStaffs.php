<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require "../database/connection.php";
require "../database/log_activity.php";
require "./components/getIcon.php";
require "./components/auth.php";

$_SESSION['active_page'] = 'staff';

$adminName = $_SESSION['user_name'] ?? 'Admin';

$staffs = [];

// =======================
// DATABASE CONNECTION
// =======================
$host = '127.0.0.1';
$port = 3306;

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=barangay468_db;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (Exception $e) {
    die("Database connection failed.");
}

// =======================
// HANDLE ACTIONS
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['delete'])) {
        $stmt = $pdo->prepare("DELETE FROM staff WHERE number = ?");
        $stmt->execute([$_POST['number']]);
    }

    if (isset($_POST['approve']) || isset($_POST['reject'])) {
        $status = isset($_POST['approve']) ? 'active' : 'inactive';
        $stmt = $pdo->prepare("UPDATE staff SET status = ? WHERE number = ?");
        $stmt->execute([$status, $_POST['number']]);
    }

    if (isset($_POST['edit'])) {
        $_SESSION['current_data'] = $_POST['number'];
        header("Location: EditStaff.php");
        exit();
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// =======================
// FETCH
// =======================
$stmt = $pdo->query("SELECT number, id, full_name, role, status FROM staff ORDER BY number");
$staffs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Staff</title>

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
  padding:20px;
  box-shadow:0 6px 20px rgba(0,0,0,.05);
}

/* Add Button */
.btn-add{
  background:#4f46e5;
  color:#fff;
  border:none;
  padding:10px 18px;
  border-radius:10px;
  font-weight:600;
  cursor:pointer;
}
.btn-add:hover{
  box-shadow:0 6px 18px rgba(79,70,229,.35);
}

/* Table */
table{
  width:100%;
  border-collapse:collapse;
}
th, td{
  padding:12px;
  text-align:left;
  border-bottom:1px solid #e5e7eb;
  font-size:14px;
}
th{
  color:#64748b;
  font-size:13px;
}

/* Status */
.status-badge{
  padding:4px 10px;
  border-radius:8px;
  font-weight:600;
  font-size:12px;
}
.status-active{background:#22c55e;color:#fff;}
.status-inactive{background:#ef4444;color:#fff;}

/* Action Buttons */
.btn-action{
  border:none;
  background:none;
  cursor:pointer;
  margin-right:6px;
}

/* Mobile Responsive */
@media(max-width:768px){
  table thead{display:none;}
  table, tbody, tr, td{display:block;width:100%;}
  tr{
    background:#f8fafc;
    margin-bottom:12px;
    padding:14px;
    border-radius:14px;
  }
  td{
    display:flex;
    justify-content:space-between;
    border:none;
    padding:6px 0;
  }
  td::before{
    content:attr(data-label);
    font-weight:600;
    color:#64748b;
  }
}

/* Dark Mode */
body.dark-mode{background:#0b1220;color:#e5e7eb;}
body.dark-mode .header,
body.dark-mode .section{background:#111827;color:#e5e7eb;}
body.dark-mode tr{background:#0f172a;}
</style>
</head>

<body>

<?php require "./components/sidebar.php"; ?>

<div class="main-content">

<div class="header">
  <h2>Manage Barangay Staff</h2>
  <div class="avatar"><?= strtoupper(substr($adminName,0,1)); ?></div>
</div>

<div class="section">

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
  <h3 style="font-size:16px;">Staff List</h3>
  <button class="btn-add" onclick="location.href='AddStaff.php'">+ Add Staff</button>
</div>

<table>
<thead>
<tr>
<th>#</th>
<th>ID</th>
<th>Full Name</th>
<th>Role</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($staffs as $staff): ?>
<tr>
<td data-label="#"> <?= htmlspecialchars($staff['number']) ?> </td>
<td data-label="ID"> <?= htmlspecialchars($staff['id']) ?> </td>
<td data-label="Full Name"> <?= htmlspecialchars($staff['full_name']) ?> </td>
<td data-label="Role"> <?= htmlspecialchars($staff['role']) ?> </td>
<td data-label="Status">
<span class="status-badge <?= strtolower($staff['status'])==='active'?'status-active':'status-inactive'; ?>">
<?= htmlspecialchars($staff['status']) ?>
</span>
</td>
<td data-label="Actions">
<form method="POST">
<input type="hidden" name="number" value="<?= $staff['number'] ?>">

<?php if(strtolower($staff['status'])==='inactive'): ?>
<button class="btn-action" name="approve"><?= getIcon('approve'); ?></button>
<?php else: ?>
<button class="btn-action" name="reject"><?= getIcon('reject'); ?></button>
<?php endif; ?>

<button class="btn-action" name="edit"><?= getIcon('edit'); ?></button>
<button class="btn-action" name="delete" onclick="return confirm('Delete this staff?');"><?= getIcon('delete'); ?></button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</div>
</div>

</body>
</html>