<?php
session_start();

require "../database/connection.php";
require "../database/log_activity.php";
require "./components/getIcon.php";
require "./components/auth.php";

$adminName = $_SESSION["user_name"];
$user_role = $_SESSION["user_position"];

if($_SESSION['active_page'] != 'blotterReport'){
    log_activity($_SESSION["user_position"], "Viewed", "Blotter Report", $conn);
    $_SESSION['active_page'] = 'blotterReport';
}

// FETCH BLOTTER DATA
$sql_logs = "SELECT * FROM blotter ORDER BY created_at DESC";
$result_logs = $conn->query($sql_logs);

if ($result_logs === false) {
    die("Error retrieving blotter reports: " . $conn->error);
}

$blotterLogs = [];
while ($row = $result_logs->fetch_assoc()) {
    $blotterLogs[] = $row;
}

// CSV FUNCTIONS
function generateCsv($values){
    ob_start();
    $csv = fopen("php://output", 'w');

    fputcsv($csv, [
        "Blotter No","Incident Type","Incident Date",
        "Location","Complainant","Respondent","Status"
    ]);

    foreach ($values as $row) {
        fputcsv($csv, [
            $row['blotter_no'],
            $row['incident_type'],
            $row['incident_date'],
            $row['location'],
            $row['complainant_name'],
            $row['respondent_name'],
            $row['status']
        ]);
    }

    fclose($csv);
    return ob_get_clean();
}

function setHeader($filename){
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment;filename={$filename}");
}

// EXPORT CSV
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    if(isset($_POST['export'])){
        $filename = "blotter_report_" . date("Y-m-d") . ".csv";
        setHeader($filename);
        echo generateCsv($blotterLogs);
        die();
    }
}

$statusColors = [
    'pending' => '#ffc107',
    'ongoing' => '#0d6efd',
    'settled' => '#28a745',
    'dismissed' => '#dc3545'
];

$sql = "SELECT * FROM blotter ORDER BY created_at DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Blotter Report</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;background:#f8f9fa;min-height:100vh;display:flex;}
.admin-main-content{flex:1;margin-left:280px;padding:20px;width:calc(100% - 280px);overflow-x:hidden;min-height:100vh;}
.admin-header{background:#fff;padding:20px 30px;border-radius:15px;margin-bottom:30px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 5px 20px rgba(0,0,0,0.1);}
.admin-welcome-text{font-size:24px;font-weight:600;color:#333;}
.admin-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,#4a90e2,#357abd);display:flex;align-items:center;justify-content:center;color:white;font-weight:600;}
.admin-dashboard-section{background:#fff;padding:30px;border-radius:15px;box-shadow:0 5px 20px rgba(0,0,0,0.1);}
.admin-section-title{font-size:18px;font-weight:600;margin-bottom:20px;}
.admin-table-controls{margin-bottom:20px;}
.admin-export-btn{background:#28a745;color:white;border:none;padding:8px 15px;border-radius:5px;font-weight:600;cursor:pointer;}
.admin-table-container{width:100%;overflow-x:auto;}
.admin-table{width:100%;border-collapse:collapse;min-width:900px;}
.admin-table th,.admin-table td{padding:15px;border-bottom:1px solid #eee;}
.admin-table th{background:#f8f9fa;}
.admin-action-badge{padding:5px 10px;border-radius:20px;font-size:.85rem;font-weight:600;color:white;}
.pagination{margin-top:20px;text-align:center;}
.pagination a{padding:5px 10px;margin:0 5px;text-decoration:none;color:#333;border:1px solid #ddd;}
.pagination a[style*="font-weight: bold"]{background:#4CAF50;color:white;}
@media(max-width:768px){
    .admin-main-content{margin-left:0;width:100%;padding:15px;}
    .admin-header{flex-direction:column;align-items:flex-start;gap:10px;}
    .admin-dashboard-section{padding:20px;}
    .admin-table{min-width:600px;}
    .admin-table th,.admin-table td{padding:10px;font-size:13px;}
}
</style>
</head>

<body>

<?php require "./components/sidebar.php" ?>

<div class="admin-main-content">

<div class="admin-header">
<h1 class="admin-welcome-text">Welcome, <?php echo $adminName; ?></h1>
<div class="admin-avatar">A</div>
</div>

<div class="admin-dashboard-section">

<h2 class="admin-section-title">Blotter Report</h2>

<div class="admin-table-controls">
<form method="POST">
<button class="admin-export-btn" type="submit" name="export">Export CSV</button>
</form>
</div>

<div class="admin-table-container">
<table class="admin-table">

<thead>
<tr>
<th>Blotter No</th>
<th>Incident Type</th>
<th>Incident Date</th>
<th>Location</th>
<th>Complainant</th>
<th>Respondent</th>
<th>Status</th>
</tr>
</thead>

<tbody>

<?php 
$entries_per_page = isset($_GET['entries']) ? (int)$_GET['entries'] : 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $entries_per_page;
$total_rows = mysqli_num_rows($result);

mysqli_data_seek($result, $start);

for ($i = 0; $i < $entries_per_page && $log = mysqli_fetch_assoc($result); $i++): 
?>

<tr>
<td><?php echo $log['blotter_no']; ?></td>
<td><?php echo $log['incident_type']; ?></td>
<td><?php echo $log['incident_date']; ?></td>
<td><?php echo $log['location']; ?></td>
<td><?php echo $log['complainant_name']; ?></td>
<td><?php echo $log['respondent_name']; ?></td>
<td>
<?php $statusColor = $statusColors[$log['status']] ?? '#6c757d'; ?>
<span class="admin-action-badge" style="background-color: <?php echo $statusColor; ?>">
<?php echo $log['status']; ?>
</span>
</td>
</tr>

<?php endfor; ?>

</tbody>
</table>
</div>

<?php if ($total_rows > $entries_per_page): ?>
<div class="pagination">
<?php
$total_pages = ceil($total_rows / $entries_per_page);
for ($i = 1; $i <= $total_pages; $i++):
?>
<a href="?page=<?php echo $i; ?>&entries=<?php echo $entries_per_page; ?>" <?php echo $i == $page ? 'style="font-weight: bold;"' : ''; ?>>
<?php echo $i; ?>
</a>
<?php endfor; ?>
</div>
<?php endif; ?>

</div>
</div>

</body>
<script>
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".admin-nav-link.expandable").forEach(link => {
    link.addEventListener("click", function (e) {
      e.preventDefault();

      const submenu = this.nextElementSibling;
      if (submenu && submenu.classList.contains("admin-submenu")) {
        submenu.classList.toggle("expanded");
        this.classList.toggle("expanded");
      }
    });
  });
});

</script>
</html>
