<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['active_page'] = 'blotter_requests';

require_once __DIR__ . "/components/auth.php";
require_once __DIR__ . "/../database/pdo_connect.php";

$request_id = (int)($_GET['id'] ?? 0);
if ($request_id <= 0) die("Invalid request.");

/* ===== MAIN REQUEST ===== */
$st = $pdo->prepare("
  SELECT br.*, it.type_name
  FROM blotter_requests br
  LEFT JOIN incident_types it ON br.incident_type_id = it.type_id
  WHERE br.request_id = ?
");
$st->execute([$request_id]);
$req = $st->fetch(PDO::FETCH_ASSOC);
if (!$req) die("Request not found.");

/* ===== PARTIES ===== */
$pSt = $pdo->prepare("
  SELECT *
  FROM blotter_request_parties
  WHERE request_id = ?
  ORDER BY role ASC, id ASC
");
$pSt->execute([$request_id]);
$parties = $pSt->fetchAll(PDO::FETCH_ASSOC);

/* ===== RESIDENT MAP ===== */
$residentNums = [];
foreach ($parties as $p) {
  if (!empty($p['resident_id'])) $residentNums[] = (int)$p['resident_id'];
}
$residentNums = array_values(array_unique($residentNums));

$resMap = [];
if (!empty($residentNums)) {
  $place = implode(',', array_fill(0, count($residentNums), '?'));
  $rs = $pdo->prepare("
    SELECT number, fullname, contact_number, email
    FROM residents
    WHERE number IN ($place)
  ");
  $rs->execute($residentNums);

  foreach ($rs->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $resMap[(int)$r['number']] = [
      'fullname' => $r['fullname'] ?? '',
      'contact'  => $r['contact_number'] ?? '',
      'email'    => $r['email'] ?? ''
    ];
  }
}

function fmtDate($d){ return $d ? date('M d, Y', strtotime($d)) : ''; }
function fmtTime($t){ return $t ? date('h:i A', strtotime($t)) : ''; }

function badgeClass($status){
  return match(strtolower((string)$status)){
    'approved' => 'badge-approved',
    'rejected' => 'badge-rejected',
    default => 'badge-pending'
  };
}

function resolveParty(array $p, array $resMap): array {
  $num = !empty($p['resident_id']) ? (int)$p['resident_id'] : 0;

  $full  = trim((string)($p['full_name'] ?? ''));
  $mob   = trim((string)($p['mobile'] ?? ''));
  $email = '';

  if ($num > 0 && isset($resMap[$num])) {
    $full  = $resMap[$num]['fullname'] ?: $full;
    $mob   = $resMap[$num]['contact']  ?: $mob;
    $email = $resMap[$num]['email']    ?: '';
  }

  return [
    'full'   => $full,
    'mob'    => $mob,
    'email'  => $email,
    'within' => (int)($p['is_within_barangay'] ?? 0),
  ];
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Blotter Request</title>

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
.admin-sidebar.collapsed ~ .main-content{margin-left:85px;}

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
.badge-approved{background:#d1fae5;color:#065f46;}
.badge-rejected{background:#fee2e2;color:#991b1b;}

.section{
  margin-top:22px;
  padding-top:18px;
  border-top:1px solid #eef2f7;
}

.sec-title{
  font-size:14px;
  font-weight:900;
  margin-bottom:12px;
}

.party{
  background:#f8fafc;
  border-radius:14px;
  padding:14px;
  margin-bottom:12px;
  border:1px solid #eef2f7;
}

.small{
  font-size:12px;
  color:#64748b;
  font-weight:800;
  margin-top:4px;
}

/* DARK MODE */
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
body.dark-mode .party{
  background:#1f2937 !important;
  border-color:#334155 !important;
}
body.dark-mode .label{color:#94a3b8;}
body.dark-mode .small{color:#94a3b8;}

@media(max-width:900px){
  .grid{grid-template-columns:1fr;}
}
</style>
</head>

<body>

<?php require_once __DIR__ . "/components/sidebar.php"; ?>

<div class="main-content">

  <div class="header">
    <h2>Blotter Request Details</h2>
    <a class="btn btn-back" href="BlotterRequests.php">Back</a>
  </div>

  <div class="card">

    <div class="grid">
      <div>
        <div class="label">Status</div>
        <span class="badge <?php echo badgeClass($req['status']); ?>">
          <?php echo htmlspecialchars($req['status']); ?>
        </span>
      </div>

      <div>
        <div class="label">Incident Type</div>
        <div class="value"><?php echo htmlspecialchars($req['type_name'] ?? $req['incident_type_other'] ?? ''); ?></div>
      </div>

      <div>
        <div class="label">Serious Crime</div>
        <div class="value"><?php echo ((int)$req['serious_crime'] === 1) ? 'YES' : 'NO'; ?></div>
      </div>

      <div>
        <div class="label">Incident Date</div>
        <div class="value"><?php echo fmtDate($req['incident_date']); ?></div>
      </div>

      <div>
        <div class="label">Incident Time</div>
        <div class="value"><?php echo !empty($req['incident_time']) ? fmtTime($req['incident_time']) : '—'; ?></div>
      </div>

      <div class="full">
        <div class="label">Location</div>
        <div class="value"><?php echo htmlspecialchars($req['location']); ?></div>
      </div>

      <div class="full">
        <div class="label">Details</div>
        <div class="value" style="white-space:pre-wrap;">
          <?php echo htmlspecialchars($req['details']); ?>
        </div>
      </div>
    </div>

    <div class="section">
      <div class="sec-title">Complainants</div>
      <?php foreach ($parties as $p): if ($p['role'] !== 'COMPLAINANT') continue; ?>
        <?php $x = resolveParty($p, $resMap); ?>
        <div class="party">
          <div class="value"><?php echo htmlspecialchars($x['full'] ?: '—'); ?></div>
          <div class="small">Mobile: <?php echo htmlspecialchars($x['mob'] ?: '—'); ?></div>
          <div class="small">Email: <?php echo htmlspecialchars($x['email'] ?: '—'); ?></div>
          <div class="small">Within Barangay: <?php echo $x['within'] ? 'YES' : 'NO'; ?></div>
        </div>
      <?php endforeach; ?>

      <div class="sec-title" style="margin-top:16px;">Respondents</div>
      <?php foreach ($parties as $p): if ($p['role'] !== 'RESPONDENT') continue; ?>
        <?php $x = resolveParty($p, $resMap); ?>
        <div class="party">
          <div class="value"><?php echo htmlspecialchars($x['full'] ?: '—'); ?></div>
          <div class="small">Mobile: <?php echo htmlspecialchars($x['mob'] ?: '—'); ?></div>
          <div class="small">Email: <?php echo htmlspecialchars($x['email'] ?: '—'); ?></div>
          <div class="small">Within Barangay: <?php echo $x['within'] ? 'YES' : 'NO'; ?></div>
        </div>
      <?php endforeach; ?>
    </div>

  </div>
</div>

</body>
</html>