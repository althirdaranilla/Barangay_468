<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['active_page'] = 'blotter';

// If you have resident auth, require it here:
// require "./components/auth_resident.php";

require_once "../database/pdo_connect.php";

$found = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $blotter_no = trim($_POST['blotter_no'] ?? '');

    if ($blotter_no === '') {
        $error = "Please enter a blotter number.";
    } else {
        $stmt = $pdo->prepare("
            SELECT blotter_no, incident_type, incident_date, status, hearing_date, hearing_time
            FROM blotter
            WHERE blotter_no = ?
            LIMIT 1
        ");
        $stmt->execute([$blotter_no]);
        $found = $stmt->fetch();

        if (!$found) $error = "No blotter record found for that number.";
    }
}

function fmtDate($d) { return $d ? date("F d, Y", strtotime($d)) : "Not set"; }
function fmtTime($t) { return $t ? date("h:i A", strtotime($t)) : "Not set"; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Blotter Tracker</title>
  <style>
    body{margin: 0;font-family: "Segoe UI", Tahoma, Arial, sans-serif; background: #f8f9fa;}
    .card{max-width:820px;margin:0 auto;background:#fff;padding:25px;border-radius:15px;box-shadow:0 5px 20px rgba(0,0,0,0.08);}
    .title{font-size:22px;font-weight:800;color:#2c3e50;margin-bottom:10px;}
    .grid{display:grid;grid-template-columns:1fr auto;gap:10px;margin-top:15px;}
    input{padding:12px 14px;border:2px solid #e0e0e0;border-radius:10px;font-size:14px;}
    button{padding:12px 16px;border:none;border-radius:10px;font-weight:800;cursor:pointer;background:linear-gradient(135deg,#3498db,#2980b9);color:#fff;}
    .alert{margin-top:15px;padding:12px 14px;border-radius:10px;}
    .err{background:#f8d7da;border:1px solid #f5c6cb;color:#721c24;}
    .ok{background:#d4edda;border:1px solid #c3e6cb;color:#155724;}
    .box{margin-top:18px;background:#f8f9fa;border:1px solid #e9ecef;padding:16px;border-radius:12px;}
    .row{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
    .label{font-size:12px;font-weight:800;color:#6b7280;text-transform:uppercase;margin-bottom:6px;}
    .value{font-size:15px;font-weight:600;color:#111827;}
  </style>
</head>
<body>
  <div class="card">
    <div class="title">Blotter Tracker</div>
    <div>Enter your **Blotter No** to check status and hearing schedule.</div>

    <form method="POST" class="grid">
      <input name="blotter_no" placeholder="Example: BLT-2026-000001" value="<?php echo htmlspecialchars($_POST['blotter_no'] ?? ''); ?>">
      <button type="submit">Check</button>
    </form>

    <?php if ($error): ?>
      <div class="alert err"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($found): ?>
      <div class="alert ok">Record found.</div>

      <div class="box">
        <div class="row">
          <div>
            <div class="label">Blotter No</div>
            <div class="value"><?php echo htmlspecialchars($found['blotter_no']); ?></div>
          </div>
          <div>
            <div class="label">Status</div>
            <div class="value"><?php echo htmlspecialchars($found['status']); ?></div>
          </div>

          <div>
            <div class="label">Incident Type</div>
            <div class="value"><?php echo htmlspecialchars($found['incident_type']); ?></div>
          </div>
          <div>
            <div class="label">Incident Date</div>
            <div class="value"><?php echo htmlspecialchars(fmtDate($found['incident_date'])); ?></div>
          </div>

          <div>
            <div class="label">Hearing Date</div>
            <div class="value"><?php echo htmlspecialchars(fmtDate($found['hearing_date'] ?? null)); ?></div>
          </div>
          <div>
            <div class="label">Hearing Time</div>
            <div class="value"><?php echo htmlspecialchars(fmtTime($found['hearing_time'] ?? null)); ?></div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
