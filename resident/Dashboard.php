<?php
session_start();
$_SESSION['active_page'] = 'dashboard';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once "../database/pdo_connect.php";
$user_name = $_SESSION['user_name'] ?? 'User';

/* ===== Pending Counts ===== */
function getPendingCount(PDO $pdo, string $table): int {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE status=?");
    $stmt->execute(['Pending']);
    return (int)$stmt->fetchColumn();
}

$stats = [
    'pending_cert'      => getPendingCount($pdo,'certificate_requests'),
    'pending_clearance' => getPendingCount($pdo,'clearance_requests'),
    'pending_blotter'   => getPendingCount($pdo,'blotter_requests'),
];

/* ===== Fix Monthly Requests (Reliable Date Column) =====
   This avoids wrong data by:
   - Only selecting DATE/DATETIME/TIMESTAMP columns
   - Prioritizing common column names
*/
function getDateColumns(PDO $pdo, string $table): array {
    $stmt = $pdo->query("SHOW COLUMNS FROM {$table}");
    $cols = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $type = strtolower($row['Type']);
        if (str_contains($type, 'date') || str_contains($type,'timestamp') || str_contains($type,'datetime')) {
            $cols[] = $row['Field'];
        }
    }
    return $cols;
}

function pickBestDateColumn(array $dateCols): ?string {
    if (empty($dateCols)) return null;

    $priority = [
        'created_at','date','request_date','requested_date','date_requested',
        'incident_date','submitted_at','created_on','createddate','timestamp'
    ];

    $lowerMap = [];
    foreach ($dateCols as $c) $lowerMap[strtolower($c)] = $c;

    foreach ($priority as $p) {
        if (isset($lowerMap[$p])) return $lowerMap[$p];
    }
    // fallback: first real date column
    return $dateCols[0];
}

function getMonthlyCounts(PDO $pdo, string $table, ?string $dateCol, int $monthsBack=6): array {
    $labels = [];
    $values = [];

    for ($i=$monthsBack-1; $i>=0; $i--) {
        $ym = date('Y-m', strtotime("-{$i} month"));
        $labels[] = date('M Y', strtotime($ym.'-01'));

        if (!$dateCol) { $values[] = 0; continue; }

        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM {$table}
            WHERE DATE_FORMAT(`{$dateCol}`,'%Y-%m') = ?
        ");
        $stmt->execute([$ym]);
        $values[] = (int)$stmt->fetchColumn();
    }

    return [$labels, $values];
}

$certDate  = pickBestDateColumn(getDateColumns($pdo,'certificate_requests'));
$clearDate = pickBestDateColumn(getDateColumns($pdo,'clearance_requests'));
$blotDate  = pickBestDateColumn(getDateColumns($pdo,'blotter_requests'));

[$months, $monthly_cert]      = getMonthlyCounts($pdo,'certificate_requests', $certDate, 6);
[$_,      $monthly_clearance] = getMonthlyCounts($pdo,'clearance_requests',  $clearDate,6);
[$_,      $monthly_blotter]   = getMonthlyCounts($pdo,'blotter_requests',    $blotDate, 6);

/* ===== Announcements ===== */
$announcements = $pdo->query("
    SELECT title, date, description, poster
    FROM announcements
    WHERE status='Published'
    ORDER BY date DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Resident Dashboard</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',sans-serif;background:#f1f5f9;color:#111827;}

.main-content{
  margin-left:280px;
  padding:24px;
  transition:.3s;
}
.res-sidebar.collapsed ~ .main-content{ margin-left:85px; }
@media(max-width:992px){ .main-content{ margin-left:0; } }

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

/* Stats */
.stats-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
  gap:14px;
  margin: 14px 0 18px;
}
.stat-card{
  background:#fff;
  border-radius:16px;
  padding:18px;
  box-shadow:0 6px 20px rgba(0,0,0,.05);
  transition:.25s;
}
.stat-card:hover{transform:translateY(-3px);}
.stat-number{font-size:28px;font-weight:900;}
.stat-title{color:#64748b;margin-top:6px;font-weight:700;}

/* Sections */
.section{
  background:#fff;
  border-radius:16px;
  padding:18px;
  box-shadow:0 6px 20px rgba(0,0,0,.05);
  margin-bottom:18px;
}
.section h3{margin-bottom:12px;font-size:16px;}

.donut-wrap{width:240px;height:240px;margin:0 auto;}
.donut-wrap canvas{width:100%!important;height:100%!important;}

.chart-wrap{width:100%;height:320px;}
.chart-wrap canvas{width:100%!important;height:100%!important;}

/* Announcements */
.announcements-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(280px,1fr));
  gap:14px;
}
.announcement-card{
  border-radius:16px;
  overflow:hidden;
  background:linear-gradient(135deg,#ffffff,#f8fafc);
  box-shadow:0 6px 18px rgba(0,0,0,.05);
  transition:.25s;
}
.announcement-card:hover{transform:translateY(-4px);box-shadow:0 10px 26px rgba(0,0,0,.08);}
.announcement-img{
  width:100%;
  height:170px;
  object-fit:cover;
  display:block;
}
.announcement-body{padding:14px;}
.announcement-title{font-size:15px;font-weight:900;margin-bottom:6px;}
.announcement-date{font-size:12px;color:#64748b;margin-bottom:10px;font-weight:700;}
.announcement-desc{
  font-size:14px;color:#374151;line-height:1.4;
  display:-webkit-box;
  -webkit-line-clamp:4;
  -webkit-box-orient:vertical;
  overflow:hidden;
}

/* Dark mode (matches sidebar) */
body.dark-mode{background:#0b1220;color:#e5e7eb;}
body.dark-mode .header,
body.dark-mode .section,
body.dark-mode .stat-card,
body.dark-mode .announcement-card{
  background:#111827;
  color:#e5e7eb;
}
body.dark-mode .stat-title,
body.dark-mode .announcement-date{color:#94a3b8;}
body.dark-mode .announcement-desc{color:#cbd5e1;}
</style>
</head>

<body>

<?php include __DIR__ . '/../admin/components/resident_sidebar.php'; ?>

<main class="main-content">

  <div class="header">
    <h2>Welcome, <?= htmlspecialchars($user_name); ?></h2>
    <div class="avatar"><?= strtoupper(substr($user_name,0,1)); ?></div>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-number"><?= $stats['pending_cert']; ?></div>
      <div class="stat-title">Pending Certificates</div>
    </div>
    <div class="stat-card">
      <div class="stat-number"><?= $stats['pending_clearance']; ?></div>
      <div class="stat-title">Pending Clearance</div>
    </div>
    <div class="stat-card">
      <div class="stat-number"><?= $stats['pending_blotter']; ?></div>
      <div class="stat-title">Pending Blotter</div>
    </div>
  </div>

  <div class="section">
    <h3>Request Distribution (Pending)</h3>
    <div class="donut-wrap">
      <canvas id="donutChart"></canvas>
    </div>
  </div>

  <div class="section">
    <h3>Monthly Requests (Last 6 Months)</h3>
    <div class="chart-wrap">
      <canvas id="monthlyChart"></canvas>
    </div>
    <div style="margin-top:10px;color:#64748b;font-size:12px;font-weight:700;">
      Using date columns:
      Certificates = <?= htmlspecialchars($certDate ?? 'N/A'); ?>,
      Clearance = <?= htmlspecialchars($clearDate ?? 'N/A'); ?>,
      Blotter = <?= htmlspecialchars($blotDate ?? 'N/A'); ?>
    </div>
  </div>

  <div class="section">
    <h3>Latest Announcements</h3>

    <?php if (count($announcements) === 0): ?>
      <p style="color:#64748b;font-weight:700;">No announcements available.</p>
    <?php else: ?>
      <div class="announcements-grid">
        <?php foreach($announcements as $a): ?>
          <div class="announcement-card">
            <?php if(!empty($a['poster'])): ?>
              <img src="<?= htmlspecialchars($a['poster']); ?>" class="announcement-img" alt="Poster">
            <?php endif; ?>

            <div class="announcement-body">
              <div class="announcement-title"><?= htmlspecialchars($a['title']); ?></div>
              <div class="announcement-date"><?= htmlspecialchars($a['date']); ?></div>
              <div class="announcement-desc"><?= htmlspecialchars($a['description']); ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

</main>

<script>
/* Donut */
new Chart(document.getElementById('donutChart'), {
  type: 'doughnut',
  data: {
    labels: ['Certificate','Clearance','Blotter'],
    datasets: [{
      data: [<?= $stats['pending_cert']; ?>, <?= $stats['pending_clearance']; ?>, <?= $stats['pending_blotter']; ?>],
      backgroundColor: ['#4f46e5','#22c55e','#ef4444']
    }]
  },
  options: { responsive:true, maintainAspectRatio:false }
});

/* Monthly */
new Chart(document.getElementById('monthlyChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($months); ?>,
    datasets: [
      { label:'Certificates', data: <?= json_encode($monthly_cert); ?>, borderColor:'#4f46e5', tension:.35 },
      { label:'Clearance',   data: <?= json_encode($monthly_clearance); ?>, borderColor:'#22c55e', tension:.35 },
      { label:'Blotter',     data: <?= json_encode($monthly_blotter); ?>, borderColor:'#ef4444', tension:.35 },
    ]
  },
  options: { responsive:true, maintainAspectRatio:false }
});
</script>

</body>
</html>