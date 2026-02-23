<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['active_page'] = 'blotter';

require "./components/auth.php";
require_once "../database/pdo_connect.php";

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: ManageBlotter.php"); exit(); }

function fmtDate($d){ return $d ? date("M d, Y", strtotime($d)) : ''; }
function fmtTime($t){ return $t ? date("h:i A", strtotime($t)) : ''; }

function statusBadgeClass($s){
  return match(strtolower((string)$s)){
    'pending' => 'badge-pending',
    'ongoing' => 'badge-ongoing',
    'settled' => 'badge-settled',
    'dismissed' => 'badge-dismissed',
    default => 'badge-ongoing'
  };
}

function classBadgeClass($c){
  return match(strtoupper((string)$c)){
    'FULL_MEDIATION' => 'class-full',
    'RECORD_ONLY' => 'class-record',
    'PNP_REFERRAL' => 'class-pnp',
    default => 'class-record'
  };
}

/* UPDATE STATUS */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
  $new = strtolower(trim($_POST['new_status'] ?? ''));
  $allowed = ['pending','ongoing','settled','dismissed'];

  if (!in_array($new, $allowed, true)) {
    $_SESSION['message'] = "Invalid status.";
    header("Location: ViewBlotter.php?id=".$id);
    exit();
  }

  $pdo->prepare("UPDATE blotter SET status=? WHERE blotter_id=?")->execute([$new, $id]);
  $_SESSION['message'] = "Status updated to " . strtoupper($new) . ".";
  header("Location: ViewBlotter.php?id=".$id);
  exit();
}

/* FETCH BLOTTER */
$st = $pdo->prepare("
  SELECT b.*, COALESCE(it.type_name, b.incident_type_other, 'N/A') AS incident_type_name
  FROM blotter b
  LEFT JOIN incident_types it ON b.incident_type_id = it.type_id
  WHERE b.blotter_id = ?
  LIMIT 1
");
$st->execute([$id]);
$blotter = $st->fetch(PDO::FETCH_ASSOC);

if (!$blotter) { header("Location: ManageBlotter.php"); exit(); }

/* PARTIES */
$pSt = $pdo->prepare("
  SELECT party_id, role, resident_id, full_name, mobile, address, is_within_barangay
  FROM blotter_parties
  WHERE blotter_id = ?
  ORDER BY role ASC, party_id ASC
");
$pSt->execute([$id]);
$parties = $pSt->fetchAll(PDO::FETCH_ASSOC);

$complainants = array_values(array_filter($parties, fn($p) => $p['role']==='COMPLAINANT'));
$respondents  = array_values(array_filter($parties, fn($p) => $p['role']==='RESPONDENT'));
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Blotter</title>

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

.main-content{
  margin-left:280px;
  padding:30px;
  transition:.3s;
}
.admin-sidebar.collapsed ~ .main-content{ margin-left:85px; }

.header{
  background:rgba(255,255,255,.75);
  backdrop-filter:blur(12px);
  padding:18px 22px;
  border-radius:18px;
  margin-bottom:22px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  box-shadow:0 10px 35px rgba(0,0,0,.08);
}
.header h2{font-size:20px;font-weight:900;}

.btn{
  padding:10px 14px;
  border:none;
  border-radius:12px;
  cursor:pointer;
  font-weight:900;
  text-decoration:none;
  display:inline-block;
}
.btn-back{background:#6b7280;color:#fff;}
.btn-update{background:#2563eb;color:#fff;}

.card{
  background:#fff;
  border-radius:18px;
  padding:22px;
  box-shadow:0 10px 30px rgba(0,0,0,.05);
}

.grid{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:16px;
}
.full{grid-column:1/-1;}

.label{
  font-size:12px;
  color:#64748b;
  font-weight:900;
  text-transform:uppercase;
  margin-bottom:6px;
}
.value{
  font-size:14px;
  font-weight:800;
}

.badge{
  padding:6px 12px;
  border-radius:999px;
  font-size:12px;
  font-weight:900;
  text-transform:uppercase;
}
.badge-pending{background:#fef3c7;color:#92400e;}
.badge-ongoing{background:#dbeafe;color:#1e3a8a;}
.badge-settled{background:#d1fae5;color:#065f46;}
.badge-dismissed{background:#fee2e2;color:#991b1b;}

.class-full{background:#e0f2fe;color:#075985;}
.class-record{background:#fef3c7;color:#92400e;}
.class-pnp{background:#fee2e2;color:#991b1b;}

.section{margin-top:20px;}

.party{
  background:#f8fafc;
  border-radius:14px;
  padding:12px;
  margin-bottom:10px;
}

.small{font-size:12px;color:#64748b;font-weight:800;}

body.dark-mode{
  background:#0b1220 !important;
  animation:none;
  color:#e5e7eb;
}
body.dark-mode .header,
body.dark-mode .card{
  background:#111827 !important;
  color:#e5e7eb !important;
}
</style>
</head>

<body>

<?php require "./components/sidebar.php"; ?>

<div class="main-content">

  <div class="header">
    <h2>Blotter Record Details</h2>
    <a class="btn btn-back" href="ManageBlotter.php">Back</a>
  </div>

  <?php if (!empty($_SESSION['message'])): ?>
    <div class="card" style="margin-bottom:14px;background:#d1fae5;">
      <div class="value" style="color:#065f46;"><?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?></div>
    </div>
  <?php endif; ?>

  <div class="card">

    <div style="margin-bottom:16px;">
      <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;">
        <select name="new_status" required style="padding:10px 12px;border-radius:12px;border:2px solid #e5e7eb;font-weight:800;">
          <option value="" disabled selected>Update status</option>
          <option value="pending">Pending</option>
          <option value="ongoing">Ongoing</option>
          <option value="settled">Settled</option>
          <option value="dismissed">Dismissed</option>
        </select>
        <button type="submit" name="update_status" class="btn btn-update">Update</button>
      </form>
    </div>

    <div class="grid">
      <div>
        <div class="label">Case No</div>
        <div class="value"><?php echo htmlspecialchars($blotter['blotter_no']); ?></div>
      </div>

      <div>
        <div class="label">Status / Classification</div>
        <div style="display:flex;gap:8px;">
          <span class="badge <?php echo statusBadgeClass($blotter['status']); ?>">
            <?php echo htmlspecialchars($blotter['status']); ?>
          </span>
          <span class="badge <?php echo classBadgeClass($blotter['classification']); ?>">
            <?php echo htmlspecialchars($blotter['classification']); ?>
          </span>
        </div>
      </div>

      <div>
        <div class="label">Incident Type</div>
        <div class="value"><?php echo htmlspecialchars($blotter['incident_type_name']); ?></div>
      </div>

      <div>
        <div class="label">Incident Date / Time</div>
        <div class="value">
          <?php echo fmtDate($blotter['incident_date']); ?>
          <?php if(!empty($blotter['incident_time'])): ?>
            <div class="small"><?php echo fmtTime($blotter['incident_time']); ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="full">
        <div class="label">Location</div>
        <div class="value"><?php echo htmlspecialchars($blotter['location']); ?></div>
      </div>

      <div class="full">
        <div class="label">Details</div>
        <div class="value"><?php echo htmlspecialchars($blotter['details']); ?></div>
      </div>
    </div>

    <div class="section">
      <div class="label">Complainants</div>
      <?php foreach($complainants as $p): ?>
        <div class="party">
          <div class="value"><?php echo htmlspecialchars($p['full_name']); ?></div>
          <div class="small">Mobile: <?php echo htmlspecialchars($p['mobile'] ?: '—'); ?></div>
          <div class="small">Within Barangay: <?php echo $p['is_within_barangay'] ? 'YES' : 'NO'; ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="section">
      <div class="label">Respondents</div>
      <?php foreach($respondents as $p): ?>
        <div class="party">
          <div class="value"><?php echo htmlspecialchars($p['full_name']); ?></div>
          <div class="small">Mobile: <?php echo htmlspecialchars($p['mobile'] ?: '—'); ?></div>
          <div class="small">Within Barangay: <?php echo $p['is_within_barangay'] ? 'YES' : 'NO'; ?></div>
        </div>
      <?php endforeach; ?>
    </div>

  </div>

</div>

</body>
</html>