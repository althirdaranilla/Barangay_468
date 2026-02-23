<?php
session_start();
require "./components/getIcon.php";
require "../database/connection.php";
require "../database/log_activity.php";
require "./components/auth.php";

if (!isset($_SESSION['user_name'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['active_page'] != 'residents') {
    log_activity($_SESSION['user_position'], "Viewed", "Manage Residents", $conn);
    $_SESSION['active_page'] = 'residents';
}

if (!$conn) die("Connection failed: " . mysqli_connect_error());

$sql = "SELECT * FROM residents ORDER BY fullname ASC";
$result = mysqli_query($conn, $sql);

if ($_SERVER['REQUEST_METHOD'] == "POST") {

    if (isset($_POST['edit'])) {
        $_SESSION['current_data'] = $_POST['id'];
        header('Location: EditResidents.php');
        exit();
    }

    if (isset($_POST['delete'])) {
        $id = $_POST['id'];
        $stmt = $conn->prepare("DELETE FROM residents WHERE number=?");
        $stmt->bind_param("s", $id);
        $stmt->execute();
        log_activity($_SESSION["user_position"], "Deleted", "a Resident", $conn);
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Residents</title>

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
  display:flex;
  justify-content:space-between;
  align-items:center;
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

.resident-name{
  display:flex;
  align-items:center;
  gap:10px;
}

.resident-avatar{
  width:36px;
  height:36px;
  border-radius:50%;
  background:#6366f1;
  color:#fff;
  display:flex;
  align-items:center;
  justify-content:center;
  font-weight:900;
}

.btn{
  padding:8px 12px;
  border:none;
  border-radius:10px;
  font-weight:800;
  cursor:pointer;
  text-decoration:none;
  display:inline-block;
}
.btn-add{background:#6366f1;color:#fff;}

.action-buttons{display:flex;gap:6px;}
.action-btn{
  background:#e5e7eb;
  border:none;
  padding:8px;
  border-radius:8px;
  cursor:pointer;
}
.action-btn.view{background:#2563eb;color:#fff;}
.action-btn.edit{background:#16a34a;color:#fff;}
.action-btn.delete{background:#dc2626;color:#fff;}

.pagination{
  margin-top:16px;
  display:flex;
  gap:6px;
  flex-wrap:wrap;
}
.pagination a{
  padding:6px 10px;
  background:#e5e7eb;
  border-radius:8px;
  text-decoration:none;
  font-weight:800;
  color:#111;
}
.pagination a:hover{background:#d1d5db;}

/* DARK MODE */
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
body.dark-mode .resident-avatar{background:#4f46e5;}
</style>
</head>

<body>

<?php require "./components/sidebar.php"; ?>

<div class="main-content">

  <div class="header">
    <h2>Manage Residents</h2>
    <a class="btn btn-add" href="AddResidents.php">+ Add Resident</a>
  </div>

  <div class="card">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Fullname</th>
            <th>Resident ID</th>
            <th>Civil Status</th>
            <th>Gender</th>
            <th>Contact</th>
            <th>Email</th>
            <th style="width:150px;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = mysqli_fetch_assoc($result)): ?>
          <tr>
            <td class="resident-name">
              <div class="resident-avatar">
                <?php echo strtoupper(substr($row['fullname'],0,1)); ?>
              </div>
              <?php echo htmlspecialchars($row['fullname']); ?>
            </td>
            <td><?php echo htmlspecialchars($row['resident_id']); ?></td>
            <td><?php echo htmlspecialchars($row['civil_status']); ?></td>
            <td><?php echo htmlspecialchars($row['gender']); ?></td>
            <td><?php echo htmlspecialchars($row['contact_number']); ?></td>
            <td><?php echo htmlspecialchars($row['email']); ?></td>
            <td>
              <form method="POST">
                <input type="hidden" name="id" value="<?php echo $row['number']; ?>">
                <div class="action-buttons">
                  <button class="action-btn edit" name="edit"><?php echo getIcon('edit'); ?></button>
                  <button class="action-btn delete" name="delete"
                          onclick="return confirm('Delete this resident?')">
                          <?php echo getIcon('delete'); ?>
                  </button>
                </div>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

</body>
</html>

<?php mysqli_close($conn); ?>