<?php
session_start();
require "../database/connection.php";
require "../database/log_activity.php";
require "./components/getIcon.php";
require "./components/auth.php";

$adminName = $_SESSION["user_name"] ?? "Admin";
$user_role = $_SESSION["user_position"] ?? "Admin";

$_SESSION['active_page'] = 'announcements';

$sql_announcements = "SELECT * FROM announcements ORDER BY date DESC";
$result_announcements = $conn->query($sql_announcements);
$announcements = [];

if ($result_announcements) {
    while ($row = $result_announcements->fetch_assoc()) {
        $announcements[] = $row;
    }
}

$statusColors = [
    'Published' => '#16a34a',
    'Draft' => '#6b7280',
    'Hidden' => '#dc2626'
];
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Announcements</title>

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

.main{
  margin-left:280px;
  padding:30px;
}
@media(max-width:768px){
  .main{margin-left:0;padding:18px;}
}

/* Glass Header */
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
.header h2{
  font-weight:900;
  font-size:20px;
}
.avatar{
  width:40px;
  height:40px;
  border-radius:50%;
  background:linear-gradient(135deg,#6366f1,#4f46e5);
  display:flex;
  align-items:center;
  justify-content:center;
  color:#fff;
  font-weight:900;
}

/* Card */
.card{
  background:#fff;
  border-radius:20px;
  padding:25px;
  box-shadow:0 12px 30px rgba(0,0,0,.06);
  margin-bottom:25px;
}

/* Buttons */
.btn{
  border:none;
  border-radius:12px;
  padding:10px 18px;
  font-weight:900;
  cursor:pointer;
}
.btn-primary{
  background:linear-gradient(135deg,#6366f1,#4f46e5);
  color:#fff;
}
.btn-primary:hover{
  transform:translateY(-2px);
  box-shadow:0 10px 20px rgba(79,70,229,.25);
}
.btn-export{
  background:#16a34a;
  color:#fff;
}

/* Form */
.grid{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:15px;
}
@media(max-width:768px){
  .grid{grid-template-columns:1fr;}
}
label{
  font-size:12px;
  font-weight:900;
  text-transform:uppercase;
  margin-bottom:6px;
  display:block;
}
input,textarea{
  width:100%;
  padding:10px 14px;
  border:2px solid #e5e7eb;
  border-radius:12px;
}
input:focus,textarea:focus{
  border-color:#6366f1;
  box-shadow:0 0 0 4px rgba(99,102,241,.15);
  outline:none;
}

/* Table */
table{
  width:100%;
  border-collapse:collapse;
}
th,td{
  padding:15px;
  border-bottom:1px solid #eef2f7;
}
th{
  background:#f8fafc;
  font-weight:900;
}
tr:hover{
  background:#f9fafb;
}
.badge{
  padding:6px 12px;
  border-radius:999px;
  color:#fff;
  font-weight:900;
  font-size:12px;
}
.action-btn{
  border:none;
  background:none;
  cursor:pointer;
  margin-right:6px;
}
</style>
</head>

<body>

<?php require "./components/sidebar.php"; ?>

<div class="main">

  <div class="header">
    <h2>Announcements</h2>
    <div class="avatar">
      <?php echo strtoupper(substr($adminName,0,1)); ?>
    </div>
  </div>

  <!-- ADD ANNOUNCEMENT -->
  <div class="card">
    <h3 style="margin-bottom:15px;font-weight:900;">Add Announcement</h3>
    <form method="POST" enctype="multipart/form-data">

      <div class="grid">
        <div>
          <label>Author</label>
          <input type="text" name="author" value="<?php echo $user_role; ?>">
        </div>

        <div>
          <label>Title</label>
          <input type="text" name="title">
        </div>

        <div>
          <label>Date</label>
          <input type="date" name="date">
        </div>
      </div>

      <div style="margin-top:15px;">
        <label>Description</label>
        <textarea name="description" rows="4"></textarea>
      </div>

      <div style="margin-top:15px;">
        <label>Poster</label>
        <input type="file" name="poster">
      </div>

      <div style="margin-top:20px;display:flex;gap:10px;">
        <button class="btn btn-primary" type="submit" name="publish">Publish</button>
        <button class="btn" style="background:#6b7280;color:#fff;" type="submit" name="save">Save Draft</button>
      </div>
    </form>
  </div>

  <!-- ANNOUNCEMENT TABLE -->
  <div class="card">

    <div style="display:flex;justify-content:space-between;margin-bottom:15px;">
      <h3 style="font-weight:900;">Announcement List</h3>
      <form method="POST">
        <button class="btn btn-export" name="export">Export CSV</button>
      </form>
    </div>

    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Author</th>
          <th>Title</th>
          <th>Date</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>

      <?php foreach($announcements as $a): 
        $color = $statusColors[$a['status']] ?? '#6b7280';
      ?>
        <tr>
          <td><?php echo $a['id']; ?></td>
          <td><?php echo $a['author']; ?></td>
          <td><?php echo $a['title']; ?></td>
          <td><?php echo $a['date']; ?></td>
          <td>
            <span class="badge" style="background:<?php echo $color; ?>">
              <?php echo $a['status']; ?>
            </span>
          </td>
          <td>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
              <input type="hidden" name="status" value="<?php echo $a['status']; ?>">
              <button class="action-btn" name="hide">
                <?php echo getIcon($a['status']=="Hidden"?'eye_open':'eye_closed'); ?>
              </button>
              <button class="action-btn" name="delete">
                <?php echo getIcon('delete'); ?>
              </button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>

      </tbody>
    </table>

  </div>

</div>
</body>
</html>