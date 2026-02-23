<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require "../database/connection.php";
require "../database/log_activity.php";
require "./components/getIcon.php";
require "./components/auth.php";

$adminName = $_SESSION['user_name'] ?? 'Admin';

$_SESSION['active_page'] = 'officials';

// =======================
// DATABASE CONNECTION
// =======================
$officials = [];

$host = '127.0.0.1';
$port = 3306;

$online_dbname = 'YOUR_HOSTINGER_DB';
$online_user   = 'YOUR_HOSTINGER_USER';
$online_pass   = 'YOUR_HOSTINGER_PASS';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$online_dbname;charset=utf8mb4",
        $online_user,
        $online_pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (Exception $e) {
    $local_dbname = 'barangay468_db';
    $local_user   = 'root';
    $local_pass   = '';

    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$local_dbname;charset=utf8mb4",
        $local_user,
        $local_pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}

// =======================
// HANDLE ACTIONS
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['approve'])) {
        $stmt = $pdo->prepare("UPDATE admin_users SET status = 'active' WHERE id = ?");
        $stmt->execute([$_POST['id']]);
    }

    if (isset($_POST['reject']) || isset($_POST['delete'])) {
        $stmt = $pdo->prepare("DELETE FROM admin_users WHERE id = ?");
        $stmt->execute([$_POST['id']]);
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// =======================
// FETCH
// =======================
$stmt = $pdo->query("SELECT id, first_name, last_name, email, position, status FROM admin_users ORDER BY last_name");
$officials = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Officials</title>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',sans-serif;background:#f1f5f9;color:#111827;}

.main-content{
  margin-left:280px;
  padding:24px;
  transition:.3s;
}
.admin-sidebar.collapsed ~ .main-content{ margin-left:85px; }
@media(max-width:992px){ .main-content{ margin-left:0;padding:16px; } }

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

/* Mobile Responsive Table */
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
  <h2>Manage Barangay Officials</h2>
  <div class="avatar"><?= strtoupper(substr($adminName,0,1)); ?></div>
</div>

<div class="section">

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
  <h3 style="font-size:16px;">Officials List</h3>
  <button class="btn-add" onclick="location.href='AddOfficials.php'">+ Add Official</button>
</div>

<table>
<thead>
<tr>
<th>Full Name</th>
<th>Email</th>
<th>Position</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($officials as $official): ?>
<tr>
<td data-label="Full Name"><?= htmlspecialchars($official['first_name'].' '.$official['last_name']) ?></td>
<td data-label="Email"><?= htmlspecialchars($official['email']) ?></td>
<td data-label="Position"><?= htmlspecialchars($official['position']) ?></td>
<td data-label="Status">
<span class="status-badge <?= strtolower($official['status']) === 'active' ? 'status-active' : 'status-inactive'; ?>">
<?= htmlspecialchars($official['status']); ?>
</span>
</td>
<td data-label="Actions">
<form method="POST">
<input type="hidden" name="id" value="<?= $official['id']; ?>">

<?php if (strtolower($official['status']) === "inactive"): ?>
<button class="btn-action" name="approve"><?= getIcon('approve'); ?></button>
<button class="btn-action" name="reject" onclick="return confirm('Reject and delete this official?');"><?= getIcon('reject'); ?></button>
<?php else: ?>
<button class="btn-action" name="delete" onclick="return confirm('Delete this official?');"><?= getIcon('delete'); ?></button>
<?php endif; ?>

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