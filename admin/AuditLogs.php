<?php
session_start();
require "../database/connection.php";
require "../database/log_activity.php";
require "./components/getIcon.php";
require "./components/auth.php";

$adminName = $_SESSION["user_name"] ?? "Admin";

if ($_SESSION['active_page'] != 'audit') {
    log_activity($_SESSION["user_position"], "Viewed", "Audit Logs", $conn);
    $_SESSION['active_page'] = 'audit';
}

$sql = "SELECT * FROM logs ORDER BY timestamp DESC";
$result = mysqli_query($conn, $sql);

$auditLogs = [];
while ($row = mysqli_fetch_assoc($result)) {
    $auditLogs[] = $row;
}

$actionColors = [
    'Added' => '#10b981',
    'Deleted' => '#ef4444',
    'Updated' => '#3b82f6',
    'Processed' => '#f59e0b',
    'Generated' => '#8b5cf6',
    'Viewed' => '#64748b'
];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['export'])) {
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=audit_logs_" . date("Y-m-d") . ".csv");
    $output = fopen("php://output", "w");
    fputcsv($output, array_keys($auditLogs[0]));
    foreach ($auditLogs as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Audit Logs</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}

body{
  font-family:'Segoe UI',sans-serif;
  background:linear-gradient(-45deg,#eef2ff,#f8fafc,#e0f2fe,#f1f5f9);
  background-size:400% 400%;
  animation:gradient 15s ease infinite;
  min-height:100vh;
}
@keyframes gradient{
  0%{background-position:0% 50%;}
  50%{background-position:100% 50%;}
  100%{background-position:0% 50%;}
}

.main{
  margin-left:280px;
  padding:30px;
}
@media(max-width:768px){
  .main{margin-left:0;padding:18px;}
}

.header{
  background:rgba(255,255,255,.75);
  backdrop-filter:blur(12px);
  padding:20px 25px;
  border-radius:18px;
  margin-bottom:25px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  box-shadow:0 10px 35px rgba(0,0,0,.08);
}
.header h2{
  font-weight:900;
  font-size:20px;
}

.card{
  background:#fff;
  border-radius:20px;
  padding:25px;
  box-shadow:0 12px 30px rgba(0,0,0,.06);
}

.topbar{
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin-bottom:18px;
  flex-wrap:wrap;
  gap:12px;
}

.search input{
  padding:10px 18px;
  border-radius:999px;
  border:2px solid #e5e7eb;
  width:250px;
}
.search input:focus{
  border-color:#6366f1;
  box-shadow:0 0 0 4px rgba(99,102,241,.15);
  outline:none;
}

.btn-export{
  background:linear-gradient(135deg,#10b981,#059669);
  color:#fff;
  border:none;
  padding:10px 16px;
  border-radius:12px;
  font-weight:900;
  cursor:pointer;
  transition:.2s;
}
.btn-export:hover{
  transform:translateY(-2px);
  box-shadow:0 10px 20px rgba(16,185,129,.25);
}

table{
  width:100%;
  border-collapse:collapse;
}
th,td{
  padding:16px;
  border-bottom:1px solid #eef2f7;
  text-align:left;
}
th{
  background:#f8fafc;
  font-weight:900;
}
tr:hover{
  background:#f9fafb;
}

.badge{
  padding:6px 12px;
  border-radius:999px;
  color:#fff;
  font-weight:900;
  font-size:12px;
}
.device{
  background:#e2e8f0;
  padding:6px 10px;
  border-radius:999px;
  font-size:12px;
  font-weight:800;
  color:#334155;
}
</style>
</head>

<body>

<?php require "./components/sidebar.php"; ?>

<div class="main">

  <div class="header">
    <h2>Audit Logs</h2>
    <div style="font-weight:800;color:#64748b;">Welcome, <?php echo htmlspecialchars($adminName); ?></div>
  </div>

  <div class="card">

    <div class="topbar">
      <div class="search">
        <input id="searchInput" placeholder="Search logs...">
      </div>

      <form method="POST">
        <button class="btn-export" name="export">Export CSV</button>
      </form>
    </div>

    <table id="logTable">
      <thead>
        <tr>
          <th>ID</th>
          <th>User Role</th>
          <th>Action</th>
          <th>Timestamp</th>
          <th>Device</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach($auditLogs as $log): ?>
        <tr>
          <td><?php echo $log['id']; ?></td>
          <td><?php echo $log['user_role']; ?></td>
          <td>
            <span class="badge" style="background:<?php echo $actionColors[$log['type']] ?? '#64748b'; ?>">
              <?php echo $log['action']; ?>
            </span>
          </td>
          <td><?php echo $log['timestamp']; ?></td>
          <td><span class="device"><?php echo $log['device']; ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

  </div>
</div>

<script>
const search=document.getElementById('searchInput');
const rows=document.querySelectorAll('#logTable tbody tr');

search.addEventListener('input',function(){
  const q=this.value.toLowerCase();
  rows.forEach(r=>{
    r.style.display=r.textContent.toLowerCase().includes(q)?'':'none';
  });
});
</script>

</body>
</html>