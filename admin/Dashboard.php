<?php
session_start();
require "./components/getIcon.php";
require "../database/connection.php";
require "../database/log_activity.php";
require "./components/auth.php";

$adminName = $_SESSION["user_name"] ?? "Admin";
$user_role = $_SESSION["user_position"] ?? "Admin";

if (($_SESSION['active_page'] ?? '') !== 'dashboard') {
    log_activity($user_role, "Viewed", "Admin Dashboard", $conn);
    $_SESSION['active_page'] = 'dashboard';
}

/* =============================
   BASIC COUNTS
============================= */
function getCount(mysqli $conn, string $table, string $where = ""): int {
    $sql = "SELECT COUNT(*) as total FROM {$table} {$where}";
    $res = mysqli_query($conn, $sql);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    return (int)($row['total'] ?? 0);
}

$residents  = getCount($conn, "residents");
$households = getCount($conn, "households");

$pending_clearance   = getCount($conn, "clearance_requests",   "WHERE status='Pending'");
$pending_certificate = getCount($conn, "certificate_requests", "WHERE status='Pending'");
$pending_permit      = getCount($conn, "permit_requests",      "WHERE status='Pending'");
$pending_blotter     = getCount($conn, "blotter_requests",     "WHERE status='Pending'");

/* =============================
   MONTHLY (AUTO DATE COLUMN DETECT)
============================= */
function detectDateExpression(mysqli $conn, string $table): ?string {
    $res = mysqli_query($conn, "SHOW COLUMNS FROM {$table}");
    if (!$res) return null;

    $cols = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $cols[] = ['field' => $row['Field'], 'type' => strtolower($row['Type'])];
    }
    if (!$cols) return null;

    $priority = [
        'incident_date',
        'request_date',
        'date_filed',
        'date_created',
        'created_on',
        'created_at',
        'submitted_at',
        'date'
    ];

    // Prefer DATE/DATETIME/TIMESTAMP
    $real = [];
    foreach ($cols as $c) {
        if (str_contains($c['type'], 'date') || str_contains($c['type'], 'datetime') || str_contains($c['type'], 'timestamp')) {
            $real[] = $c['field'];
        }
    }
    if (!empty($real)) {
        foreach ($priority as $p) {
            foreach ($real as $col) {
                if (strtolower($col) === $p) return "`{$col}`";
            }
        }
        return "`{$real[0]}`";
    }

    // Try VARCHAR-like date column names
    $cands = [];
    foreach ($cols as $c) {
        $name = strtolower($c['field']);
        if (str_contains($name, 'date') || str_contains($name, 'created') || str_contains($name, 'time')) {
            $cands[] = $c['field'];
        }
    }
    if (empty($cands)) return null;

    $picked = $cands[0];
    foreach ($priority as $p) {
        foreach ($cands as $col) {
            if (strtolower($col) === $p) { $picked = $col; break 2; }
        }
    }

    return "COALESCE(
        STR_TO_DATE(`{$picked}`,'%Y-%m-%d'),
        STR_TO_DATE(`{$picked}`,'%Y-%m-%d %H:%i:%s'),
        STR_TO_DATE(`{$picked}`,'%d/%m/%Y'),
        STR_TO_DATE(`{$picked}`,'%m/%d/%Y')
    )";
}

function getMonthlyData(mysqli $conn, string $table): array {
    $expr = detectDateExpression($conn, $table);
    $out  = [];

    for ($i = 5; $i >= 0; $i--) {
        $ym = date('Y-m', strtotime("-$i month"));
        if ($expr) {
            $sql = "
                SELECT COUNT(*) as total
                FROM {$table}
                WHERE {$expr} IS NOT NULL
                  AND DATE_FORMAT({$expr}, '%Y-%m') = '{$ym}'
            ";
            $res = mysqli_query($conn, $sql);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            $out[] = (int)($row['total'] ?? 0);
        } else {
            $out[] = 0;
        }
    }
    return $out;
}

$months = [];
for ($i = 5; $i >= 0; $i--) $months[] = date('M Y', strtotime("-$i month"));

$monthly_clearance   = getMonthlyData($conn, "clearance_requests");
$monthly_certificate = getMonthlyData($conn, "certificate_requests");
$monthly_permit      = getMonthlyData($conn, "permit_requests");
$monthly_blotter     = getMonthlyData($conn, "blotter_requests");

function formatNumber($n){ return number_format((int)$n); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>

<link rel="stylesheet" href="../css/admin.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

@media(max-width:768px){
  .main-content{ margin-left:0; padding:18px; }
}

/* Header */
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
.header h2{
  font-size:20px;
  font-weight:900;
  color:#0f172a;
}

.avatar{
  width:44px;height:44px;
  border-radius:50%;
  background:linear-gradient(135deg,#6366f1,#4f46e5);
  display:flex;align-items:center;justify-content:center;
  color:#fff;font-weight:800;
}

/* Sections */
.section{
  background:#fff;
  border-radius:18px;
  padding:18px;
  margin-bottom:20px;
  box-shadow:0 10px 30px rgba(0,0,0,.05);
}
.section h3{
  font-size:16px;
  font-weight:900;
  margin-bottom:12px;
  color:#0f172a;
}

.stats-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
  gap:14px;
}

.card{
  background:#f8fafc;
  border:1px solid #e5e7eb;
  border-radius:16px;
  padding:14px;
  transition:.2s ease;
}
.card:hover{ transform: translateY(-4px); }

.card .label{ color:#64748b; font-weight:800; font-size:13px; }
.card .value{ color:#0f172a; font-weight:900; font-size:26px; }

/* Charts */
.chart-wrap{ height:320px; }
.chart-wrap.small{
  height:260px;
  max-width:340px;
  margin:0 auto;
}
.chart-wrap canvas{
  width:100% !important;
  height:100% !important;
}

/* ✅ DARK MODE OVERRIDES (fix black text) */
body.dark-mode{
  background:#0b1220 !important;
  animation:none;
  color:#e5e7eb;
}
body.dark-mode .main-content{ color:#e5e7eb; }

body.dark-mode .header{
  background:#111827 !important;
  color:#e5e7eb !important;
}
body.dark-mode .header h2{ color:#e5e7eb !important; }

body.dark-mode .section{
  background:#111827 !important;
  color:#e5e7eb !important;
}
body.dark-mode .section h3{ color:#e5e7eb !important; }

body.dark-mode .card{
  background:#0f172a !important;
  border-color:#1f2937 !important;
  color:#e5e7eb !important;
}
body.dark-mode .card .label{ color:#94a3b8 !important; }
body.dark-mode .card .value{ color:#e5e7eb !important; }

/* Also fix any leftover text tags */
body.dark-mode p,
body.dark-mode small,
body.dark-mode span,
body.dark-mode strong,
body.dark-mode div{ color:inherit; }
</style>
</head>

<body>

<?php require "./components/sidebar.php"; ?>

<div class="main-content">

  <div class="header">
    <h2>Welcome, <?= htmlspecialchars($adminName); ?></h2>
    <div class="avatar"><?= strtoupper(substr($adminName,0,1)); ?></div>
  </div>

  <div class="section">
    <h3>Total Data</h3>
    <div class="stats-grid">
      <div class="card">
        <div class="label">Residents</div>
        <div class="value"><?= formatNumber($residents); ?></div>
      </div>
      <div class="card">
        <div class="label">Households</div>
        <div class="value"><?= formatNumber($households); ?></div>
      </div>
    </div>
  </div>

  <div class="section">
    <h3>Today's Pending</h3>
    <div class="stats-grid">
      <div class="card"><div class="label">Pending Clearance</div><div class="value"><?= formatNumber($pending_clearance); ?></div></div>
      <div class="card"><div class="label">Pending Certificate</div><div class="value"><?= formatNumber($pending_certificate); ?></div></div>
      <div class="card"><div class="label">Pending Permit</div><div class="value"><?= formatNumber($pending_permit); ?></div></div>
      <div class="card"><div class="label">Pending Blotter</div><div class="value"><?= formatNumber($pending_blotter); ?></div></div>
    </div>
  </div>

  <div class="section">
    <h3>Pending Distribution</h3>
    <div class="chart-wrap small">
      <canvas id="donutChart"></canvas>
    </div>
  </div>

  <div class="section">
    <h3>Monthly Requests (Last 6 Months)</h3>
    <div class="chart-wrap">
      <canvas id="monthlyChart"></canvas>
    </div>
  </div>

</div>

<script>
const isDark = () => document.body.classList.contains('dark-mode');

function chartTextColor(){
  return isDark() ? '#e5e7eb' : '#0f172a';
}
function gridColor(){
  return isDark() ? 'rgba(229,231,235,0.15)' : 'rgba(15,23,42,0.12)';
}

let donutChart, monthlyChart;

function renderCharts(){
  // Destroy if re-rendering
  if (donutChart) donutChart.destroy();
  if (monthlyChart) monthlyChart.destroy();

  donutChart = new Chart(document.getElementById('donutChart'),{
    type:'doughnut',
    data:{
      labels:['Clearance','Certificate','Permit','Blotter'],
      datasets:[{
        data:[
          <?= (int)$pending_clearance ?>,
          <?= (int)$pending_certificate ?>,
          <?= (int)$pending_permit ?>,
          <?= (int)$pending_blotter ?>
        ],
        backgroundColor:['#3b82f6','#22c55e','#f59e0b','#ef4444']
      }]
    },
    options:{
      responsive:true,
      maintainAspectRatio:false,
      plugins:{
        legend:{ position:'bottom', labels:{ color: chartTextColor() } }
      }
    }
  });

  monthlyChart = new Chart(document.getElementById('monthlyChart'),{
    type:'line',
    data:{
      labels: <?= json_encode($months) ?>,
      datasets:[
        {label:'Clearance',   data: <?= json_encode($monthly_clearance) ?>,   borderColor:'#3b82f6', tension:.3, fill:false},
        {label:'Certificate', data: <?= json_encode($monthly_certificate) ?>, borderColor:'#22c55e', tension:.3, fill:false},
        {label:'Permit',      data: <?= json_encode($monthly_permit) ?>,      borderColor:'#f59e0b', tension:.3, fill:false},
        {label:'Blotter',     data: <?= json_encode($monthly_blotter) ?>,     borderColor:'#ef4444', tension:.3, fill:false}
      ]
    },
    options:{
      responsive:true,
      maintainAspectRatio:false,
      plugins:{ legend:{ position:'top', labels:{ color: chartTextColor() } } },
      scales:{
        x:{ ticks:{ color: chartTextColor() }, grid:{ color: gridColor() } },
        y:{ ticks:{ color: chartTextColor() }, grid:{ color: gridColor() }, beginAtZero:true }
      }
    }
  });
}

// Initial render
renderCharts();

// If your sidebar toggles dark-mode, charts must update.
// Watch class changes on body:
const obs = new MutationObserver(() => renderCharts());
obs.observe(document.body, { attributes:true, attributeFilter:['class'] });
</script>

</body>
</html>