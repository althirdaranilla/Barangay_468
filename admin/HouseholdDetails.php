<?php
session_start();
require "../database/connection.php";
require "../database/log_activity.php";
require "./components/auth.php";

// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

$_SESSION['active_page'] = 'households';

$householdId = (int)($_GET['id'] ?? 0);
if ($householdId <= 0) die("Invalid household.");

// Get household data
$stmt = $conn->prepare("SELECT * FROM households WHERE number=? LIMIT 1");
$stmt->bind_param("i", $householdId);
$stmt->execute();
$res = $stmt->get_result();
$household = $res->fetch_assoc();
$stmt->close();

if (!$household) die("Household not found.");

// Decode members
$members = json_decode($household['members'] ?? '[]', true);
if (!is_array($members)) $members = [];

$hNo = htmlspecialchars($household['household_no']);

/* =========================
   DELETE MEMBER
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_index'])) {
    $index = (int)$_POST['delete_index'];

    if (isset($members[$index])) {
        unset($members[$index]);
        $members = array_values($members); // Reindex array

        $members_json = json_encode($members, JSON_UNESCAPED_UNICODE);
        $members_count = count($members);

        $stmt = $conn->prepare("UPDATE households SET members=?, members_no=? WHERE number=?");
        $stmt->bind_param("sii", $members_json, $members_count, $householdId);
        
        if ($stmt->execute()) {
            log_activity($_SESSION["user_position"] ?? 'Admin', "Deleted", "a Member from Household ($hNo)", $conn);
        }
        $stmt->close();
    }

    header("Location: HouseholdDetails.php?id=" . $householdId);
    exit();
}

/* =========================
   ADD MEMBER - FIXED
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_member'])) {
    
    // Get form data with proper validation
    $fn = trim($_POST['first_name'] ?? '');
    $ln = trim($_POST['last_name'] ?? '');
    $gd = trim($_POST['gender'] ?? 'Other');
    $bd = trim($_POST['birthdate'] ?? '');
    $rl = trim($_POST['relationship'] ?? '');

    // Require at least first name or last name
    if (!empty($fn) || !empty($ln)) {
        
        // Validate gender
        if (!in_array($gd, ['Male', 'Female', 'Other'])) {
            $gd = 'Other';
        }

        // Add new member
        $new_member = [
            "first_name" => $fn,
            "last_name" => $ln,
            "gender" => $gd,
            "birthdate" => $bd,
            "relationship" => $rl
        ];
        
        $members[] = $new_member;

        // Update database
        $members_json = json_encode($members, JSON_UNESCAPED_UNICODE);
        $members_count = count($members);

        $stmt = $conn->prepare("UPDATE households SET members=?, members_no=? WHERE number=?");
        $stmt->bind_param("sii", $members_json, $members_count, $householdId);
        
        if ($stmt->execute()) {
            log_activity($_SESSION["user_position"] ?? 'Admin', "Added", "a Member to Household ($hNo)", $conn);
        } else {
            // Log error if update fails
            error_log("Failed to update household: " . $stmt->error);
        }
        $stmt->close();
    }

    // Redirect back to the page
    header("Location: HouseholdDetails.php?id=" . $householdId);
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Household Details</title>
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
.main{margin-left:280px;padding:30px;}
@media(max-width:768px){.main{margin-left:0;padding:18px;}}

.header{
  background:rgba(255,255,255,.75);
  backdrop-filter:blur(12px);
  padding:20px 25px;
  border-radius:18px;
  margin-bottom:25px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  box-shadow:0 10px 35px rgba(0,0,0,.08);
}
.header h2{font-weight:900;font-size:20px;}
.btn-back{
  background:#6b7280;color:#fff;padding:10px 16px;
  border:none;border-radius:12px;font-weight:900;cursor:pointer;
  transition: all 0.3s ease;
}
.btn-back:hover{background:#4b5563;}

.card{
  background:#ffffff;border-radius:20px;
  padding:25px;box-shadow:0 12px 30px rgba(0,0,0,.06);
}

.topbar{
  display:flex;justify-content:space-between;
  align-items:center;margin-bottom:18px;
  flex-wrap:wrap;gap:12px;
}

.search input{
  padding:10px 18px;border-radius:999px;
  border:2px solid #e5e7eb;width:250px;
  font-size:14px;
  transition: border-color 0.3s ease;
}
.search input:focus{
  outline:none;
  border-color:#3b82f6;
}

.member-form{
  display:grid;
  grid-template-columns:1fr 1fr 1fr 1fr 1fr auto;
  gap:10px;
  margin-bottom:25px;
  background:#f8fafc;
  padding:20px;
  border-radius:16px;
  align-items:end;
}

.member-form input,
.member-form select{
  padding:10px 12px;
  border-radius:10px;
  border:2px solid #e5e7eb;
  font-size:14px;
  width:100%;
  transition: border-color 0.3s ease;
}
.member-form input:focus,
.member-form select:focus{
  outline:none;
  border-color:#3b82f6;
}
.member-form input::placeholder{
  color:#9ca3af;
}

.btn-add{
  background:#10b981;
  color:#fff;
  border:none;
  padding:10px 20px;
  border-radius:10px;
  font-weight:600;
  cursor:pointer;
  font-size:14px;
  transition: all 0.3s ease;
  height:42px;
  white-space:nowrap;
}
.btn-add:hover{
  background:#059669;
  transform:translateY(-1px);
  box-shadow:0 4px 12px rgba(16,185,129,0.2);
}

table{
  width:100%;
  border-collapse:collapse;
  margin-top:10px;
}
th,td{
  padding:14px;
  border-bottom:1px solid #eef2f7;
  text-align:left;
}
th{
  background:#f8fafc;
  font-weight:600;
  color:#1e293b;
}
tr:hover{
  background:#f9fafb;
}
tr:last-child td{
  border-bottom:none;
}

.btn-delete{
  background:#fee2e2;
  color:#b91c1c;
  border:none;
  padding:6px 12px;
  border-radius:8px;
  font-weight:500;
  cursor:pointer;
  font-size:13px;
  transition: all 0.3s ease;
}
.btn-delete:hover{
  background:#fecaca;
  transform:translateY(-1px);
}

.no-members{
  color:#64748b;
  font-weight:500;
  text-align:center;
  padding:30px !important;
  font-style:italic;
}

@media(max-width:1024px){
  .member-form{
    grid-template-columns:1fr 1fr;
  }
  .btn-add{
    grid-column:span 2;
  }
}
@media(max-width:640px){
  .member-form{
    grid-template-columns:1fr;
  }
  .btn-add{
    grid-column:span 1;
  }
}
</style>
</head>
<body>
<?php require "./components/sidebar.php"; ?>

<div class="main">
  <div class="header">
    <h2>🏠 Household Details — <?php echo $hNo; ?></h2>
    <button class="btn-back" onclick="window.location='Households.php'">← Back to Households</button>
  </div>

  <div class="card">
    <div class="topbar">
      <div class="search">
        <input type="text" id="searchInput" placeholder="🔍 Search member by name...">
      </div>
      <div class="member-count">
        <strong>Total Members:</strong> <?php echo count($members); ?>
      </div>
    </div>

    <!-- ADD MEMBER FORM - FIXED -->
    <form method="POST" class="member-form" id="addMemberForm">
      <input type="text" name="first_name" placeholder="First Name *" required>
      <input type="text" name="last_name" placeholder="Last Name">
      <select name="gender">
        <option value="Male">Male</option>
        <option value="Female">Female</option>
        <option value="Other">Other</option>
      </select>
      <input type="date" name="birthdate" placeholder="Birthdate">
      <input type="text" name="relationship" placeholder="Relationship (e.g., Father, Mother, etc.)">
      <button type="submit" name="add_member" class="btn-add">➕ Add Member</button>
    </form>

    <table id="memberTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Full Name</th>
          <th>Gender</th>
          <th>Birthdate</th>
          <th>Relationship</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!empty($members)): ?>
        <?php foreach ($members as $i => $m): ?>
        <tr>
          <td><?php echo $i + 1; ?></td>
          <td class="member-name">
            <?php 
              $fullName = trim(($m['first_name'] ?? '') . ' ' . ($m['last_name'] ?? ''));
              echo htmlspecialchars($fullName ?: '—');
            ?>
          </td>
          <td><?php echo htmlspecialchars($m['gender'] ?? '—'); ?></td>
          <td><?php echo htmlspecialchars($m['birthdate'] ?? '—'); ?></td>
          <td><?php echo htmlspecialchars($m['relationship'] ?? '—'); ?></td>
          <td>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this member?');">
              <input type="hidden" name="delete_index" value="<?php echo $i; ?>">
              <button type="submit" class="btn-delete">🗑️ Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="6" class="no-members">No members in this household yet. Add your first member using the form above!</td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
// Live search functionality
document.getElementById('searchInput').addEventListener('input', function() {
  const searchTerm = this.value.toLowerCase().trim();
  const rows = document.querySelectorAll('#memberTable tbody tr');
  
  rows.forEach(row => {
    if (row.querySelector('.no-members')) return; // Skip the "no members" row
    
    const nameCell = row.querySelector('.member-name');
    if (nameCell) {
      const name = nameCell.textContent.toLowerCase();
      row.style.display = name.includes(searchTerm) ? '' : 'none';
    }
  });
});

// Optional: Add form validation
document.getElementById('addMemberForm').addEventListener('submit', function(e) {
  const firstName = this.querySelector('input[name="first_name"]').value.trim();
  
  if (!firstName) {
    e.preventDefault();
    alert('Please enter at least a first name for the member.');
    return false;
  }
  
  return true;
});

// Debug: Log when form is submitted (remove in production)
document.getElementById('addMemberForm').addEventListener('submit', function() {
  console.log('Add member form submitted');
});
</script>

</body>
</html>