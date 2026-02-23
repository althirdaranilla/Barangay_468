<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['active_page'] = 'blotter_requests';

require_once __DIR__ . "/components/auth.php";
require_once __DIR__ . "/../database/pdo_connect.php";

/* ===== APPROVE ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve'])) {
    $request_id = (int)($_POST['request_id'] ?? 0);

    if ($request_id > 0) {
        $st = $pdo->prepare("SELECT status FROM blotter_requests WHERE request_id=?");
        $st->execute([$request_id]);
        $req = $st->fetch(PDO::FETCH_ASSOC);

        if (!$req) {
            $_SESSION['message'] = "Request not found.";
        } elseif (strtolower($req['status']) !== 'pending') {
            $_SESSION['message'] = "Only PENDING requests can be approved.";
        } else {
            $pdo->prepare("UPDATE blotter_requests SET status='approved' WHERE request_id=?")
                ->execute([$request_id]);
            $_SESSION['message'] = "Request approved.";
        }
        header("Location: BlotterRequests.php"); exit();
    }
}

/* ===== REJECT ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject'])) {
    $request_id = (int)($_POST['request_id'] ?? 0);

    if ($request_id > 0) {
        $st = $pdo->prepare("SELECT status FROM blotter_requests WHERE request_id=?");
        $st->execute([$request_id]);
        $req = $st->fetch(PDO::FETCH_ASSOC);

        if (!$req) {
            $_SESSION['message'] = "Request not found.";
        } elseif (strtolower($req['status']) !== 'pending') {
            $_SESSION['message'] = "Only PENDING requests can be rejected.";
        } else {
            $pdo->prepare("UPDATE blotter_requests SET status='rejected' WHERE request_id=?")
                ->execute([$request_id]);
            $_SESSION['message'] = "Request rejected.";
        }
        header("Location: BlotterRequests.php"); exit();
    }
}

/* ===== FETCH ===== */
$requests = $pdo->query("
    SELECT
        br.request_id,
        br.incident_type_other,
        br.incident_date,
        br.incident_time,
        br.location,
        br.status,
        br.created_at,
        it.type_name,
        COALESCE(rc.fullname, p.full_name, 'Unknown') AS requester_name,
        COALESCE(rc.contact_number, p.mobile, '')     AS requester_contact
    FROM blotter_requests br
    LEFT JOIN incident_types it ON br.incident_type_id = it.type_id
    LEFT JOIN (
        SELECT request_id, MIN(id) AS first_party_id
        FROM blotter_request_parties
        WHERE role='COMPLAINANT'
        GROUP BY request_id
    ) fc ON fc.request_id = br.request_id
    LEFT JOIN blotter_request_parties p ON p.id = fc.first_party_id
    LEFT JOIN residents rc ON p.resident_id = rc.number
    ORDER BY br.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

function fmtDate($d){ return $d ? date('M d, Y', strtotime($d)) : ''; }
function fmtTime($t){ return $t ? date('h:i A', strtotime($t)) : ''; }
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Blotter Requests</title>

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
  box-shadow:0 10px 35px rgba(0,0,0,.08);
}
.header h2{font-size:20px;font-weight:900;}

.card{
  background:#fff;
  border-radius:18px;
  padding:22px;
  box-shadow:0 10px 30px rgba(0,0,0,.05);
}

.table-wrap{
  overflow-x:auto;
  border-radius:14px;
  border:1px solid #e5e7eb;
}

table{
  width:100%;
  border-collapse:collapse;
}

th,td{
  padding:14px 16px;
  border-bottom:1px solid #eef2f7;
  text-align:left;
}

th{
  background:#f8fafc;
  font-size:12px;
  font-weight:900;
  text-transform:uppercase;
  letter-spacing:.04em;
}

tr:hover{background:#f9fafb;}

.badge{
  padding:6px 12px;
  border-radius:999px;
  font-size:12px;
  font-weight:900;
  text-transform:uppercase;
}
.pending{background:#fef3c7;color:#92400e;}
.approved{background:#d1fae5;color:#065f46;}
.rejected{background:#fee2e2;color:#991b1b;}

.btn{
  padding:8px 12px;
  border:none;
  border-radius:10px;
  font-weight:800;
  cursor:pointer;
  text-decoration:none;
  display:inline-block;
}
.btn-view{background:#2563eb;color:#fff;}
.btn-approve{background:#16a34a;color:#fff;}
.btn-reject{background:#dc2626;color:#fff;}

.actions{display:flex;gap:6px;flex-wrap:wrap;}

.msg{
  margin-bottom:16px;
  padding:12px 14px;
  border-radius:12px;
  background:#d1fae5;
  color:#065f46;
  font-weight:900;
}

.small{font-size:12px;color:#64748b;font-weight:800;}

body.dark-mode{
  background:#0b1220 !important;
  animation:none;
}
body.dark-mode .header,
body.dark-mode .card{
  background:#111827 !important;
  color:#e5e7eb !important;
}
body.dark-mode th{background:#1f2937;color:#e5e7eb;}
body.dark-mode td{border-color:#1f2937;}
</style>
</head>

<body>

<?php require_once __DIR__ . "/components/sidebar.php"; ?>

<div class="main-content">

  <div class="header">
    <h2>Blotter Requests</h2>
  </div>

  <?php if (!empty($_SESSION['message'])): ?>
    <div class="msg"><?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Name</th>
            <th>Incident</th>
            <th>Date</th>
            <th>Location</th>
            <th>Status</th>
            <th style="width:280px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $r): 
            $s = strtolower($r['status']);
            $cls = $s === 'approved' ? 'approved' : ($s === 'rejected' ? 'rejected' : 'pending');
          ?>
          <tr>
            <td>
              <strong><?php echo htmlspecialchars($r['requester_name']); ?></strong>
              <?php if (!empty($r['requester_contact'])): ?>
                <div class="small"><?php echo htmlspecialchars($r['requester_contact']); ?></div>
              <?php endif; ?>
            </td>

            <td><?php echo htmlspecialchars($r['type_name'] ?? $r['incident_type_other']); ?></td>

            <td>
              <?php echo fmtDate($r['incident_date']); ?>
              <?php if (!empty($r['incident_time'])): ?>
                <div class="small"><?php echo fmtTime($r['incident_time']); ?></div>
              <?php endif; ?>
            </td>

            <td><?php echo htmlspecialchars($r['location']); ?></td>

            <td>
              <span class="badge <?php echo $cls; ?>">
                <?php echo htmlspecialchars($r['status']); ?>
              </span>
            </td>

            <td>
              <div class="actions">
                <a class="btn btn-view" href="ViewBlotterRequest.php?id=<?php echo (int)$r['request_id']; ?>">View</a>

                <?php if ($s === 'pending'): ?>
                  <form method="POST">
                    <input type="hidden" name="request_id" value="<?php echo (int)$r['request_id']; ?>">
                    <button class="btn btn-approve" name="approve"
                            onclick="return confirm('Approve this request?')">
                      Approve
                    </button>
                  </form>

                  <form method="POST">
                    <input type="hidden" name="request_id" value="<?php echo (int)$r['request_id']; ?>">
                    <button class="btn btn-reject" name="reject"
                            onclick="return confirm('Reject this request?')">
                      Reject
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </td>

          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

</body>
</html>