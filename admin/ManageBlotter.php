<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['active_page'] = 'blotter';

require "./components/auth.php";
require_once "../database/pdo_connect.php";

$adminName = $_SESSION['user_name'] ?? 'Admin';

/* DELETE */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id = (int)$_POST['blotter_id'];
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM blotter WHERE blotter_id = ?");
        $stmt->execute([$id]);
    }
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

/* FETCH */
$sql = "
SELECT
  b.blotter_id,
  b.blotter_no,
  b.incident_date,
  b.location,
  b.status,
  COALESCE(it.type_name, b.incident_type_other, 'N/A') AS incident_type_name
FROM blotter b
LEFT JOIN incident_types it ON it.type_id = b.incident_type_id
ORDER BY b.blotter_id DESC
";
$records = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

/* COUNTS */
$total = count($records);
$pending=$ongoing=$settled=$dismissed=0;
foreach($records as $r){
    switch(strtolower($r['status'])){
        case 'pending':$pending++;break;
        case 'ongoing':$ongoing++;break;
        case 'settled':$settled++;break;
        case 'dismissed':$dismissed++;break;
    }
}
function fmtDate($d){ return $d?date("M d, Y",strtotime($d)):""; }
function badgeClass($s){
    return match(strtolower($s)){
        'pending'=>'badge-pending',
        'ongoing'=>'badge-ongoing',
        'settled'=>'badge-settled',
        'dismissed'=>'badge-dismissed',
        default=>'badge-ongoing'
    };
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Blotter</title>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.dataTables.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{
 font-family:'Segoe UI',sans-serif;
 background:linear-gradient(-45deg,#eef2ff,#f8fafc,#e0f2fe,#f1f5f9);
 background-size:400% 400%;
 animation:gradient 15s ease infinite;
 min-height:100vh;
 color:#0f172a;
}
@keyframes gradient{
 0%{background-position:0% 50%;}
 50%{background-position:100% 50%;}
 100%{background-position:0% 50%;}
}
.main-content{margin-left:280px;padding:30px;transition:.3s;}
.admin-sidebar.collapsed~.main-content{margin-left:85px;}

.header{
 background:rgba(255,255,255,.75);
 backdrop-filter:blur(12px);
 padding:18px 22px;
 border-radius:18px;
 margin-bottom:22px;
 display:flex;justify-content:space-between;align-items:center;
 box-shadow:0 10px 35px rgba(0,0,0,.08);
}
.header h2{font-size:20px;font-weight:900;}

.btn-add{
 background:linear-gradient(135deg,#6366f1,#4f46e5);
 color:#fff;border:none;padding:10px 16px;
 border-radius:12px;font-weight:900;
 display:flex;gap:8px;align-items:center;cursor:pointer;
}

.stats-grid{
 display:grid;
 grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
 gap:14px;margin-bottom:20px;
}
.stat-card{
 background:#fff;border-radius:18px;
 padding:16px;text-align:center;
 box-shadow:0 10px 30px rgba(0,0,0,.05);
}
.stat-card h4{font-size:13px;color:#64748b;font-weight:800;}
.stat-card .value{font-size:26px;font-weight:900;margin-top:6px;}

.dashboard-section{
 background:#fff;border-radius:18px;
 padding:20px;box-shadow:0 10px 30px rgba(0,0,0,.05);
}

.filter-bar{margin-bottom:15px;display:flex;gap:10px;flex-wrap:wrap;}
.filter-btn{
 padding:6px 14px;border-radius:999px;
 border:2px solid #e5e7eb;background:#fff;
 font-weight:800;cursor:pointer;transition:.2s;
}
.filter-btn.active{background:#6366f1;color:#fff;border-color:#6366f1;}

.badge-pill{
 padding:6px 12px;border-radius:999px;
 font-size:12px;font-weight:900;text-transform:uppercase;
}
.badge-pending{background:#fef3c7;color:#92400e;}
.badge-ongoing{background:#dbeafe;color:#1e3a8a;}
.badge-settled{background:#d1fae5;color:#065f46;}
.badge-dismissed{background:#fee2e2;color:#991b1b;}

.btn-action{
 width:36px;height:36px;border-radius:50%;
 border:none;background:transparent;
 display:flex;align-items:center;justify-content:center;
 cursor:pointer;transition:.2s;
}
.btn-action:hover{background:rgba(79,70,229,.12);}

.dataTables_wrapper .dataTables_filter input{
 border:2px solid #e5e7eb;border-radius:999px;padding:6px 12px;
}

table.dataTable thead th{
 position:sticky;top:0;background:#f8fafc;
}

.modal{
 display:none;position:fixed;inset:0;
 background:rgba(0,0,0,.4);
 align-items:center;justify-content:center;
}
.modal-box{
 background:#fff;padding:25px;border-radius:16px;
 width:320px;text-align:center;
}
.modal-buttons{margin-top:15px;display:flex;gap:10px;justify-content:center;}
.modal-buttons button{
 padding:8px 14px;border:none;border-radius:8px;font-weight:800;cursor:pointer;
}
.confirm{background:#ef4444;color:#fff;}
.cancel{background:#9ca3af;color:#fff;}

body.dark-mode{
 background:#0b1220 !important;
 animation:none;color:#e5e7eb;
}
body.dark-mode .header,
body.dark-mode .stat-card,
body.dark-mode .dashboard-section{background:#111827 !important;}
</style>
</head>

<body>
<?php require "./components/sidebar.php"; ?>

<div class="main-content">

<div class="header">
<h2>Manage Blotter Records</h2>
<button class="btn-add" onclick="location.href='AddBlotter.php'">
<i class="fas fa-plus"></i> Add Blotter
</button>
</div>

<div class="stats-grid">
<div class="stat-card"><h4>Total</h4><div class="value"><?= $total ?></div></div>
<div class="stat-card"><h4>Pending</h4><div class="value"><?= $pending ?></div></div>
<div class="stat-card"><h4>Ongoing</h4><div class="value"><?= $ongoing ?></div></div>
<div class="stat-card"><h4>Settled</h4><div class="value"><?= $settled ?></div></div>
<div class="stat-card"><h4>Dismissed</h4><div class="value"><?= $dismissed ?></div></div>
</div>

<div class="dashboard-section">

<div class="filter-bar">
<button class="filter-btn active" data-status="">All</button>
<button class="filter-btn" data-status="Pending">Pending</button>
<button class="filter-btn" data-status="Ongoing">Ongoing</button>
<button class="filter-btn" data-status="Settled">Settled</button>
<button class="filter-btn" data-status="Dismissed">Dismissed</button>
</div>

<table id="dataTable" class="display">
<thead>
<tr>
<th>Case No</th>
<th>Incident</th>
<th>Date</th>
<th>Location</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach($records as $r): ?>
<tr>
<td><b><?= htmlspecialchars($r['blotter_no']) ?></b></td>
<td><?= htmlspecialchars($r['incident_type_name']) ?></td>
<td><?= fmtDate($r['incident_date']) ?></td>
<td><?= htmlspecialchars($r['location']) ?></td>
<td><span class="badge-pill <?= badgeClass($r['status']) ?>">
<?= htmlspecialchars($r['status']) ?></span></td>
<td>
<button class="btn-action" onclick="location.href='ViewBlotter.php?id=<?= $r['blotter_id'] ?>'">
<i class="fas fa-eye"></i>
</button>
<button class="btn-action deleteBtn" data-id="<?= $r['blotter_id'] ?>">
<i class="fas fa-trash" style="color:#ef4444;"></i>
</button>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</div>
</div>

<div class="modal" id="deleteModal">
<div class="modal-box">
<h3>Delete this record?</h3>
<div class="modal-buttons">
<button class="confirm" id="confirmDelete">Delete</button>
<button class="cancel" onclick="closeModal()">Cancel</button>
</div>
</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

<script>
let table=$('#dataTable').DataTable({
 pageLength:10,
 dom:'Bfrtip',
 buttons:['excel','pdf','print']
});

$('.filter-btn').click(function(){
 $('.filter-btn').removeClass('active');
 $(this).addClass('active');
 let status=$(this).data('status');
 table.column(4).search(status).draw();
});

let deleteId=null;
$('.deleteBtn').click(function(){
 deleteId=$(this).data('id');
 $('#deleteModal').css('display','flex');
});
function closeModal(){ $('#deleteModal').hide(); }

$('#confirmDelete').click(function(){
 if(deleteId){
   $('<form method="POST"><input name="blotter_id" value="'+deleteId+'"><input name="delete" value="1"></form>')
   .appendTo('body').submit();
 }
});
</script>

</body>
</html>