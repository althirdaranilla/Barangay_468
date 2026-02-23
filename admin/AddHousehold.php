<?php
session_start();

require "../database/connection.php";
require "../database/log_activity.php";
require "./components/auth.php";

$adminName = $_SESSION['user_name'] ?? 'Admin';
$_SESSION['active_page'] = 'households';

/* =========================
   CANCEL
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    header("Location: Households.php");
    exit();
}

/* =========================
   AUTO GENERATE HH NUMBER
========================= */
function generate_household_no(mysqli $conn): string {
    $year = date('Y');
    $prefix = $year . "00-";

    $stmt = $conn->prepare("
        SELECT household_no
        FROM households
        WHERE household_no LIKE CONCAT(?, '%')
        ORDER BY household_no DESC
        LIMIT 1
    ");
    $stmt->bind_param("s", $prefix);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $next = 1;
    if ($res && !empty($res['household_no'])) {
        $suffix = (int)substr($res['household_no'], -4);
        $next = $suffix + 1;
    }

    return $prefix . str_pad((string)$next, 4, "0", STR_PAD_LEFT);
}

$generated_household_no = generate_household_no($conn);

/* =========================
   SAVE LOGIC (UNCHANGED)
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {

    $family_head = trim($_POST["head"] ?? '');
    $address     = trim($_POST["address"] ?? '');

    $first_names   = $_POST['first_name'] ?? [];
    $last_names    = $_POST['last_name'] ?? [];
    $genders       = $_POST['gender'] ?? [];
    $birthdates    = $_POST['birthdate'] ?? [];
    $relationships = $_POST['relationship'] ?? [];

    if ($family_head === '' || $address === '') {
        $_SESSION['message'] = "Please fill in Head of the Family and Address.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    if (!is_array($first_names) || count($first_names) === 0) {
        $_SESSION['message'] = "Please add at least one family member.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    $members = [];
    $max = max(count($first_names), count($last_names), count($genders), count($birthdates), count($relationships));

    for ($i = 0; $i < $max; $i++) {
        $fn = trim((string)($first_names[$i] ?? ''));
        $ln = trim((string)($last_names[$i] ?? ''));
        $gd = trim((string)($genders[$i] ?? ''));
        $bd = trim((string)($birthdates[$i] ?? ''));
        $rl = trim((string)($relationships[$i] ?? ''));

        if ($fn === '' && $ln === '') continue;

        if (!in_array($gd, ['Male','Female','Other'], true)) $gd = 'Other';

        $members[] = [
            "first_name"   => $fn,
            "last_name"    => $ln,
            "gender"       => $gd,
            "birthdate"    => $bd,
            "relationship" => $rl
        ];
    }

    if (count($members) === 0) {
        $_SESSION['message'] = "Please add at least one valid family member.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    $members_json  = json_encode($members, JSON_UNESCAPED_UNICODE);
    $members_count = count($members);

    $hh_no = generate_household_no($conn);

    $conn->begin_transaction();
    try {

        $stmt = $conn->prepare("INSERT INTO households (household_no) VALUES ('')");
        if (!$stmt->execute()) throw new Exception($stmt->error);
        $last_id = (int)$conn->insert_id;
        $stmt->close();

        $custom_id = "HH-" . sprintf('%06X', $last_id);

        $stmt2 = $conn->prepare("
            UPDATE households
            SET id=?, household_no=?, family_head=?, address=?, members=?, members_no=?
            WHERE number=?
        ");
        $stmt2->bind_param(
            "sssssii",
            $custom_id,
            $hh_no,
            $family_head,
            $address,
            $members_json,
            $members_count,
            $last_id
        );

        if (!$stmt2->execute()) throw new Exception($stmt2->error);
        $stmt2->close();

        $conn->commit();

        log_activity($_SESSION["user_position"] ?? 'Admin', "Added", "a Household ($hh_no)", $conn);
        $_SESSION['message'] = "Household Added Successfully. HH No: $hh_no";
        header("Location: Households.php");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['message'] = "Failed to add household: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Household</title>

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
  margin-left:280px;
  padding:30px;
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
  box-shadow:0 10px 35px rgba(0,0,0,.08);
}
.header h2{font-weight:900;}
.header span{font-weight:800;color:#64748b;}

/* Card */
.card{
  background:#fff;
  border-radius:20px;
  padding:25px;
  box-shadow:0 10px 30px rgba(0,0,0,.05);
}

/* Inputs */
label{
  font-weight:900;
  font-size:12px;
  text-transform:uppercase;
  margin-bottom:6px;
  display:block;
}
input, select{
  width:100%;
  padding:12px 14px;
  border:2px solid #e5e7eb;
  border-radius:12px;
  margin-bottom:15px;
}
input:focus, select:focus{
  border-color:#6366f1;
  box-shadow:0 0 0 4px rgba(99,102,241,.15);
  outline:none;
}

/* Members */
.member-box{
  background:#f8fafc;
  border-radius:14px;
  padding:18px;
  margin-top:10px;
}
.member-row{
  display:grid;
  grid-template-columns:1fr 1fr 1fr 1fr 1fr auto;
  gap:10px;
  margin-bottom:10px;
}
.member-item{
  display:flex;
  justify-content:space-between;
  align-items:center;
  background:#fff;
  padding:12px;
  border-radius:10px;
  margin-bottom:8px;
  box-shadow:0 3px 10px rgba(0,0,0,.05);
}
button{
  border:none;
  border-radius:12px;
  padding:10px 14px;
  cursor:pointer;
  font-weight:900;
}
.btn-add{background:#10b981;color:#fff;}
.btn-remove{background:none;color:#dc2626;}
.btn-save{background:linear-gradient(135deg,#6366f1,#4f46e5);color:#fff;}
.btn-cancel{background:#6b7280;color:#fff;}

.actions{
  display:flex;
  justify-content:flex-end;
  gap:10px;
  margin-top:15px;
}
</style>
</head>

<body>
<?php require "./components/sidebar.php"; ?>

<div class="admin-main-content">

  <div class="header">
    <h2>Add Household</h2>
    <span>Welcome, <?php echo htmlspecialchars($adminName); ?></span>
  </div>

  <div class="card">

    <?php if (!empty($_SESSION['message'])): ?>
      <div style="margin-bottom:15px;font-weight:900;">
        <?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?>
      </div>
    <?php endif; ?>

    <form method="POST">

      <label>Household Number (Auto)</label>
      <input type="text" value="<?php echo htmlspecialchars($generated_household_no); ?>" readonly>

      <label>Head of the Family</label>
      <input type="text" name="head" required>

      <label>Address</label>
      <input type="text" name="address" required>

      <label>Family Members</label>
      <div class="member-box">

        <div class="member-row">
          <input type="text" id="fn" placeholder="First Name">
          <input type="text" id="ln" placeholder="Last Name">
          <select id="gd">
            <option>Male</option>
            <option>Female</option>
            <option>Other</option>
          </select>
          <input type="date" id="bd">
          <input type="text" id="rl" placeholder="Relationship">
          <button type="button" class="btn-add" id="addBtn">Add</button>
        </div>

        <div id="memberList"></div>

      </div>

      <div class="actions">
        <button type="button" class="btn-cancel" onclick="window.location='Households.php'">Cancel</button>
        <button type="submit" name="add" class="btn-save">Save Household</button>
      </div>

    </form>

  </div>
</div>

<script>
const fnInput = document.getElementById('fn');
const lnInput = document.getElementById('ln');
const gdInput = document.getElementById('gd');
const bdInput = document.getElementById('bd');
const rlInput = document.getElementById('rl');

const addBtn = document.getElementById('addBtn');
const list = document.getElementById('memberList');

addBtn.onclick = function() {

    const fn = fnInput.value.trim();
    const ln = lnInput.value.trim();
    const gd = gdInput.value;
    const bd = bdInput.value;
    const rl = rlInput.value.trim();

    if(fn === '' && ln === ''){
        alert("Please enter at least First or Last Name.");
        return;
    }

    // Create visible member card
    const div = document.createElement('div');
    div.className = 'member-item';
    div.innerHTML = `
        <div>
            <strong>${fn} ${ln}</strong> 
            <small>(${gd}) - ${rl}</small>
        </div>
        <button type="button" class="btn-remove">Remove</button>
    `;

    // Hidden inputs (IMPORTANT)
    div.innerHTML += `
        <input type="hidden" name="first_name[]" value="${fn}">
        <input type="hidden" name="last_name[]" value="${ln}">
        <input type="hidden" name="gender[]" value="${gd}">
        <input type="hidden" name="birthdate[]" value="${bd}">
        <input type="hidden" name="relationship[]" value="${rl}">
    `;

    div.querySelector('.btn-remove').onclick = function(){
        div.remove();
    };

    list.appendChild(div);

    // Clear inputs
    fnInput.value = '';
    lnInput.value = '';
    rlInput.value = '';
};
</script>

</body>
</html>