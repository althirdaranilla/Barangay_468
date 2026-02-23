<?php 
session_start();
$_SESSION['active_page'] = 'manage_requests';

if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit();
}

require_once('includes/db_connect.php');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

function getStatusClass($status){
  $status = strtolower(trim($status));
  return match ($status) {
    'approved' => 'status-approved',
    'pending' => 'status-pending',
    'rejected' => 'status-rejected',
    default => 'status-default'
  };
}

$stmt1 = $pdo->prepare("SELECT * FROM clearance_requests WHERE user_id = ?");
$stmt1->execute([$user_id]);
$clearance_requests = $stmt1->fetchAll(PDO::FETCH_ASSOC);

$stmt3 = $pdo->prepare("SELECT * FROM certificate_requests WHERE user_id = ?");
$stmt3->execute([$user_id]);
$certificate_requests = $stmt3->fetchAll(PDO::FETCH_ASSOC);

$stmt4 = $pdo->prepare("
  SELECT br.*, it.type_name
  FROM blotter_requests br
  LEFT JOIN incident_types it 
    ON br.incident_type_id = it.type_id
  WHERE br.requester_resident_id = ?
  ORDER BY br.created_at DESC
");
$stmt4->execute([$user_id]);
$blotter_requests = $stmt4->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Requests | Resident Panel</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',sans-serif;background:#f1f5f9;color:#111827;}

.main-content{
  margin-left:280px;
  padding:24px;
  transition:.3s;
}
.res-sidebar.collapsed ~ .main-content{ margin-left:85px; }
@media(max-width:992px){ 
  .main-content{ margin-left:0; padding:16px; }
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
  padding:18px;
  box-shadow:0 6px 20px rgba(0,0,0,.05);
}

/* Tabs */
.tab-container{
  display:flex;
  gap:10px;
  margin-bottom:18px;
  flex-wrap:wrap;
}
.tab-button{
  border:none;
  padding:10px 16px;
  border-radius:12px;
  background:#e2e8f0;
  color:#334155;
  font-weight:700;
  cursor:pointer;
  transition:.2s ease;
}
.tab-button.active{
  background:#4f46e5;
  color:#fff;
}
.tab-content{display:none;}
.tab-content.active{display:block;}

/* Table Desktop */
.request-table{
  width:100%;
  border-collapse:collapse;
}
.request-table th{
  text-align:left;
  padding:12px;
  font-size:13px;
  color:#64748b;
  border-bottom:1px solid #e5e7eb;
}
.request-table td{
  padding:12px;
  border-bottom:1px solid #f1f5f9;
  font-size:14px;
}

/* Mobile Card Layout */
@media(max-width:768px){
  .request-table thead{display:none;}
  .request-table, 
  .request-table tbody, 
  .request-table tr, 
  .request-table td{
    display:block;
    width:100%;
  }
  .request-table tr{
    background:#f8fafc;
    margin-bottom:12px;
    padding:14px;
    border-radius:14px;
  }
  .request-table td{
    border:none;
    padding:6px 0;
    display:flex;
    justify-content:space-between;
    font-size:13px;
  }
  .request-table td::before{
    content:attr(data-label);
    font-weight:700;
    color:#64748b;
  }
}

/* Status */
.status-approved{background:#22c55e;color:#fff;padding:4px 10px;border-radius:8px;font-weight:600;}
.status-pending{background:#facc15;color:#000;padding:4px 10px;border-radius:8px;font-weight:600;}
.status-rejected{background:#ef4444;color:#fff;padding:4px 10px;border-radius:8px;font-weight:600;}
.status-default{background:#cbd5e1;color:#334155;padding:4px 10px;border-radius:8px;font-weight:600;}

/* Buttons */
.action-btn{
  padding:6px 12px;
  border-radius:8px;
  font-size:13px;
  cursor:pointer;
  border:none;
  font-weight:600;
}
.view-btn{background:#4f46e5;color:#fff;}
.delete-btn{background:#ef4444;color:#fff;}

/* Modal */
.modal{
  display:none;
  position:fixed;
  inset:0;
  background:rgba(0,0,0,.5);
  justify-content:center;
  align-items:center;
  z-index:2000;
}
.modal-content{
  background:#fff;
  padding:20px;
  border-radius:16px;
  width:90%;
  max-width:500px;
  max-height:80vh;
  overflow:auto;
}
.modal-close{
  margin-top:15px;
  padding:8px 14px;
  border:none;
  border-radius:8px;
  background:#4f46e5;
  color:#fff;
  cursor:pointer;
}

/* Dark Mode */
body.dark-mode{background:#0b1220;color:#e5e7eb;}
body.dark-mode .header,
body.dark-mode .section{background:#111827;color:#e5e7eb;}
body.dark-mode .request-table tr{background:#0f172a;}
body.dark-mode .modal-content{background:#111827;color:#e5e7eb;}
</style>
</head>

<body>

<?php include __DIR__ . '/../admin/components/resident_sidebar.php'; ?>

<main class="main-content">

<div class="header">
  <h2>Your Requests</h2>
  <div class="avatar"><?= strtoupper(substr($user_name,0,1)); ?></div>
</div>

<div class="section">

<div class="tab-container">
  <button class="tab-button active" onclick="openTab(event,'clearance')">Clearance</button>
  <button class="tab-button" onclick="openTab(event,'certificate')">Certificate</button>
  <button class="tab-button" onclick="openTab(event,'blotter')">Blotter</button>
</div>

<!-- Clearance -->
<div id="clearance" class="tab-content active">
<?php if ($clearance_requests): ?>
<table class="request-table">
<thead>
<tr><th>Name</th><th>Purpose</th><th>Status</th><th>Date</th><th>Actions</th></tr>
</thead>
<tbody>
<?php foreach ($clearance_requests as $req): ?>
<tr>
<td data-label="Name"><?= htmlspecialchars($req['first_name'].' '.$req['middle_name'].' '.$req['last_name']) ?></td>
<td data-label="Purpose"><?= htmlspecialchars($req['purpose']) ?></td>
<td data-label="Status"><span class="<?= getStatusClass($req['status']); ?>"><?= htmlspecialchars($req['status']); ?></span></td>
<td data-label="Date"><?= htmlspecialchars($req['date_requested']); ?></td>
<td data-label="Actions">
<button class="action-btn view-btn" onclick='viewRequest(<?= json_encode($req) ?>)'>View</button>
<button class="action-btn delete-btn" onclick="deleteRequest('clearance_requests','<?= $req['id'] ?>')">Delete</button>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php else: ?><p>No clearance requests found.</p><?php endif; ?>
</div>

<!-- Certificate -->
<div id="certificate" class="tab-content">
<?php if ($certificate_requests): ?>
<table class="request-table">
<thead>
<tr><th>Name</th><th>Type</th><th>Purpose</th><th>Status</th><th>Date</th><th>Actions</th></tr>
</thead>
<tbody>
<?php foreach ($certificate_requests as $req): ?>
<tr>
<td data-label="Name"><?= htmlspecialchars($req['first_name'].' '.$req['middle_name'].' '.$req['last_name']) ?></td>
<td data-label="Type"><?= htmlspecialchars($req['certificate_type']) ?></td>
<td data-label="Purpose"><?= htmlspecialchars($req['purpose']) ?></td>
<td data-label="Status"><span class="<?= getStatusClass($req['status']); ?>"><?= htmlspecialchars($req['status']); ?></span></td>
<td data-label="Date"><?= htmlspecialchars($req['date_requested']); ?></td>
<td data-label="Actions">
<button class="action-btn view-btn" onclick='viewRequest(<?= json_encode($req) ?>)'>View</button>
<button class="action-btn delete-btn" onclick="deleteRequest('certificate_requests','<?= $req['id'] ?>')">Delete</button>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php else: ?><p>No certificate requests found.</p><?php endif; ?>
</div>

<!-- Blotter -->
<div id="blotter" class="tab-content">
<?php if ($blotter_requests): ?>
<table class="request-table">
<thead>
<tr><th>Request No</th><th>Incident</th><th>Status</th><th>Date</th><th>Actions</th></tr>
</thead>
<tbody>
<?php foreach ($blotter_requests as $req): ?>
<tr>
<td data-label="Request No"><?= htmlspecialchars($req['request_no']) ?></td>
<td data-label="Incident"><?= htmlspecialchars($req['type_name'] ?? $req['incident_type_other']) ?></td>
<td data-label="Status"><span class="<?= getStatusClass($req['status']); ?>"><?= htmlspecialchars($req['status']); ?></span></td>
<td data-label="Date"><?= htmlspecialchars($req['created_at']); ?></td>
<td data-label="Actions">
<button class="action-btn view-btn" onclick='viewRequest(<?= json_encode($req) ?>)'>View</button>
<button class="action-btn delete-btn" onclick="deleteRequest('blotter_requests','<?= $req['request_id'] ?>')">Delete</button>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php else: ?><p>No blotter requests found.</p><?php endif; ?>
</div>

</div>
</main>

<script>
function openTab(e,tab){
document.querySelectorAll('.tab-content').forEach(t=>t.classList.remove('active'));
document.querySelectorAll('.tab-button').forEach(b=>b.classList.remove('active'));
document.getElementById(tab).classList.add('active');
e.target.classList.add('active');
}
</script>

</body>
</html>