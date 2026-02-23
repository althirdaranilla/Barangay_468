<?php
session_start();
require "../database/connection.php";
require "../database/log_activity.php";
require "./components/auth.php";

$adminName = $_SESSION['user_name'] ?? 'Admin';

if (($_SESSION['active_page'] ?? '') !== 'households') {
    if (isset($conn)) {
        log_activity($_SESSION['user_position'] ?? 'Admin', "Viewed", "Household Record", $conn);
    }
    $_SESSION['active_page'] = 'households';
}

$sql = "SELECT * FROM households ORDER BY household_no ASC";
$result = $conn->query($sql);
if ($result === false) die("Error retrieving households: " . $conn->error);

$households = [];
while ($row = $result->fetch_assoc()) {
    $households[] = $row;
}

function membersToSearchText($json): string {
    $arr = json_decode((string)$json, true);
    if (!is_array($arr)) return '';

    $names = [];

    $walker = function($item) use (&$walker, &$names) {
        if (!is_array($item)) return;

        $full = trim((string)($item['full_name'] ?? ''));
        if ($full === '') {
            $fn = trim((string)($item['first_name'] ?? ($item['firstname'] ?? '')));
            $ln = trim((string)($item['last_name'] ?? ($item['lastname'] ?? '')));
            $full = trim("$fn $ln");
        }

        if ($full !== '') $names[] = $full;

        foreach ($item as $v) {
            if (is_array($v)) $walker($v);
        }
    };

    foreach ($arr as $item) $walker($item);

    $names = array_values(array_unique(array_filter($names)));
    return implode(' | ', $names);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Household Record</title>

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

.admin-main-content{
  flex:1;
  margin-left:280px;
  padding:30px;
  transition:.3s;
}

@media(max-width:768px){
  .admin-main-content{margin-left:0;padding:18px;}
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
  flex-wrap:wrap;
  box-shadow:0 10px 35px rgba(0,0,0,.08);
}
.header h2{
  font-size:20px;
  font-weight:900;
}
.header .welcome{
  font-weight:800;
  color:#64748b;
}

/* Card */
.card{
  background:#fff;
  border-radius:20px;
  padding:25px;
  box-shadow:0 10px 30px rgba(0,0,0,.05);
}

/* Topbar */
.topbar{
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:15px;
  flex-wrap:wrap;
  margin-bottom:18px;
}
.title{
  font-size:18px;
  font-weight:900;
}

.search{
  display:flex;
  align-items:center;
  gap:10px;
  flex-wrap:wrap;
}
.search input{
  width:320px;
  max-width:100%;
  padding:12px 16px;
  border:2px solid #e5e7eb;
  border-radius:999px;
  outline:none;
  font-weight:600;
  transition:.2s ease;
}
.search input:focus{
  border-color:#6366f1;
  box-shadow:0 0 0 4px rgba(99,102,241,.15);
}

.btn-add{
  background:linear-gradient(135deg,#6366f1,#4f46e5);
  color:#fff;
  border:none;
  padding:12px 16px;
  border-radius:12px;
  font-weight:900;
  cursor:pointer;
  text-decoration:none;
  transition:.2s ease;
}
.btn-add:hover{
  transform:translateY(-1px);
  box-shadow:0 10px 20px rgba(79,70,229,.25);
}

/* Table */
.table-wrap{
  border-radius:16px;
  overflow:hidden;
  border:1px solid #eef2f7;
}
table{
  width:100%;
  border-collapse:collapse;
}
th,td{
  padding:16px;
  border-bottom:1px solid #eef2f7;
}
th{
  background:#f8fafc;
  font-size:13px;
  font-weight:900;
}
tr:hover{
  background:#f8fafc;
}

.link{
  color:#4f46e5;
  font-weight:900;
  text-decoration:none;
}
.link:hover{ text-decoration:underline; }

.badge{
  display:inline-block;
  padding:6px 12px;
  border-radius:999px;
  background:#eef2ff;
  color:#3730a3;
  font-weight:900;
  font-size:12px;
}

.muted{
  font-size:12px;
  font-weight:700;
  color:#64748b;
  margin-top:4px;
}

/* Dark mode */
body.dark-mode{
  background:#0b1220 !important;
  animation:none;
}
body.dark-mode .header,
body.dark-mode .card{
  background:#111827 !important;
  color:#e5e7eb;
}
body.dark-mode th{
  background:#0f172a;
}
body.dark-mode tr:hover{
  background:#1e293b;
}
</style>
</head>

<body>

<?php require "./components/sidebar.php"; ?>

<div class="admin-main-content">

  <div class="header">
    <h2>Household Record</h2>
    <div class="welcome">Welcome, <?php echo htmlspecialchars($adminName); ?></div>
  </div>

  <div class="card">

    <div class="topbar">
      <div class="title">Household Information</div>
      <div class="search">
        <input id="searchInput" type="text" placeholder="Search by household no, head, or member...">
        <a class="btn-add" href="AddHousehold.php">+ Add Household</a>
      </div>
    </div>

    <div class="table-wrap">
      <table id="householdTable">
        <thead>
          <tr>
            <th>#</th>
            <th>Household Number</th>
            <th>Head Name</th>
            <th>Members</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($households as $i => $h): ?>
          <?php
            $hid = (int)($h['number'] ?? 0);
            $hno = (string)($h['household_no'] ?? '');
            $head = (string)($h['family_head'] ?? '');
            $membersNo = (int)($h['members_no'] ?? 0);
            $membersSearch = membersToSearchText($h['members'] ?? '[]');
            $dataSearch = trim($hno . ' ' . $head . ' ' . $membersSearch);
          ?>
          <tr data-search="<?php echo htmlspecialchars($dataSearch, ENT_QUOTES); ?>">
            <td><?php echo $i + 1; ?></td>

            <td>
              <a class="link" href="HouseholdDetails.php?id=<?php echo $hid; ?>">
                <?php echo htmlspecialchars($hno); ?>
              </a>
            </td>

            <td>
              <?php echo htmlspecialchars($head ?: '—'); ?>
              <?php if ($membersSearch !== ''): ?>
                <div class="muted">Members: <?php echo htmlspecialchars($membersSearch); ?></div>
              <?php endif; ?>
            </td>

            <td>
              <a class="link" href="HouseholdDetails.php?id=<?php echo $hid; ?>">
                <span class="badge"><?php echo $membersNo; ?></span>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>

        <?php if (empty($households)): ?>
          <tr><td colspan="4" style="color:#64748b;font-weight:900;">No households found.</td></tr>
        <?php endif; ?>

        </tbody>
      </table>
    </div>

  </div>
</div>

<script>
const searchInput = document.getElementById('searchInput');
const rows = document.querySelectorAll('#householdTable tbody tr');

searchInput.addEventListener('input', function(){
  const q = this.value.toLowerCase().trim();
  rows.forEach(r => {
    const hay = (r.dataset.search || '').toLowerCase();
    r.style.display = hay.includes(q) ? '' : 'none';
  });
});
</script>

</body>
</html>