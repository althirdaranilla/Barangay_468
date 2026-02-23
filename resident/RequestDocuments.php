<?php
session_start();
$_SESSION['active_page'] = 'request_documents';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_name = $_SESSION['user_name'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Request Documents | Resident Panel</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{
  font-family:'Segoe UI',sans-serif;
  background:#f1f5f9;
  color:#111827;
}

/* ===== Layout ===== */
.main-content{
  margin-left:280px;
  padding:24px;
  transition:.3s;
}
.res-sidebar.collapsed ~ .main-content{ margin-left:85px; }
@media(max-width:992px){ .main-content{ margin-left:0; } }

/* ===== Header (MATCH DASHBOARD) ===== */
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

/* ===== Section Card (MATCH DASHBOARD) ===== */
.section{
  background:#fff;
  border-radius:16px;
  padding:18px;
  box-shadow:0 6px 20px rgba(0,0,0,.05);
  margin-bottom:18px;
}
.section h3{
  margin-bottom:14px;
  font-size:16px;
}

/* ===== Tabs (Redesigned to match system) ===== */
.tab-container{
  display:flex;
  gap:10px;
  margin-bottom:18px;
  flex-wrap:wrap;
}
.tab-button{
  border:none;
  padding:10px 16px;
  border-radius:12px;
  background:#e2e8f0;
  color:#334155;
  font-weight:700;
  cursor:pointer;
  transition:.2s ease;
}
.tab-button:hover{
  background:#cbd5e1;
}
.tab-button.active{
  background:#4f46e5;
  color:#fff;
  box-shadow:0 4px 14px rgba(79,70,229,.35);
}

/* ===== Form Layout ===== */
.tab-content{ display:none; }
.tab-content.active{ display:block; }

.form-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
  gap:14px;
}

.form-group{
  display:flex;
  flex-direction:column;
  gap:6px;
}
.form-group label{
  font-weight:700;
  font-size:13px;
  color:#334155;
}
.form-group input,
.form-group select{
  padding:12px;
  border-radius:12px;
  border:1px solid #e2e8f0;
  background:#f8fafc;
  font-size:14px;
  transition:.15s ease;
}
.form-group input:focus,
.form-group select:focus{
  border-color:#4f46e5;
  box-shadow:0 0 0 3px rgba(79,70,229,.15);
  background:#fff;
  outline:none;
}

.form-group.full{ grid-column:1/-1; }

.name-fields{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(120px,1fr));
  gap:10px;
}

/* ===== Submit Button ===== */
.form-submit{
  grid-column:1/-1;
  margin-top:10px;
}
.submit-btn{
  border:none;
  border-radius:12px;
  padding:12px 18px;
  background:#4f46e5;
  color:#fff;
  font-weight:900;
  cursor:pointer;
  transition:.2s ease;
}
.submit-btn:hover{
  transform:translateY(-2px);
  box-shadow:0 6px 18px rgba(79,70,229,.35);
}

/* ===== DARK MODE (MATCH DASHBOARD) ===== */
body.dark-mode{
  background:#0b1220;
  color:#e5e7eb;
}
body.dark-mode .header,
body.dark-mode .section{
  background:#111827;
  color:#e5e7eb;
}
body.dark-mode .form-group label{ color:#cbd5e1; }
body.dark-mode .form-group input,
body.dark-mode .form-group select{
  background:#0f172a;
  border-color:#1f2937;
  color:#e5e7eb;
}
body.dark-mode .tab-button{
  background:#1f2937;
  color:#cbd5e1;
}
body.dark-mode .tab-button.active{
  background:#4f46e5;
  color:#fff;
}
</style>
</head>

<body>

<?php include __DIR__ . '/../admin/components/resident_sidebar.php'; ?>

<main class="main-content">

  <div class="header">
    <h2>Request Documents</h2>
    <div class="avatar"><?= strtoupper(substr($user_name,0,1)); ?></div>
  </div>

  <div class="section">
    <h3>Choose Document Type</h3>

    <div class="tab-container">
      <button class="tab-button active" data-tab="clearance">Clearance</button>
      <button class="tab-button" data-tab="certificate">Certificate</button>
    </div>

    <!-- Clearance -->
    <div id="clearance" class="tab-content active">
      <form action="submit-clearance.php" method="POST">
        <div class="form-grid">
          <div class="form-group full">
            <label>Full Name</label>
            <div class="name-fields">
              <input type="text" name="first_name" placeholder="First Name" required>
              <input type="text" name="middle_name" placeholder="Middle Name">
              <input type="text" name="last_name" placeholder="Last Name" required>
            </div>
          </div>

          <div class="form-group">
            <label>Birthdate</label>
            <input type="date" name="birthdate" required>
          </div>

          <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required>
          </div>

          <div class="form-group">
            <label>Cellphone</label>
            <input type="text" name="cellphone" required>
          </div>

          <div class="form-group">
            <label>Address</label>
            <input type="text" name="address" required>
          </div>

          <div class="form-group">
            <label>Household No.</label>
            <input type="text" name="household_number" required>
          </div>

          <div class="form-group full">
            <label>Purpose</label>
            <input type="text" name="purpose" required>
          </div>

          <div class="form-submit">
            <button type="submit" class="submit-btn">Submit Clearance</button>
          </div>
        </div>
      </form>
    </div>

    <!-- Certificate -->
    <div id="certificate" class="tab-content">
      <form action="submit-certificate.php" method="POST">
        <div class="form-grid">
          <div class="form-group full">
            <label>Full Name</label>
            <div class="name-fields">
              <input type="text" name="first_name" required>
              <input type="text" name="middle_name">
              <input type="text" name="last_name" required>
            </div>
          </div>

          <div class="form-group">
            <label>Birthdate</label>
            <input type="date" name="birthdate" required>
          </div>

          <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required>
          </div>

          <div class="form-group">
            <label>Cellphone</label>
            <input type="text" name="cellphone" required>
          </div>

          <div class="form-group">
            <label>Address</label>
            <input type="text" name="address" required>
          </div>

          <div class="form-group">
            <label>Household No.</label>
            <input type="text" name="household_number" required>
          </div>

          <div class="form-group">
            <label>Certificate Type</label>
            <select name="certificate_type" required>
              <option disabled selected>Select Type</option>
              <option>Certificate of Good Moral Character</option>
              <option>Residency Certificate</option>
              <option>Indigency Certificate</option>
              <option>Employment Certificate</option>
            </select>
          </div>

          <div class="form-group full">
            <label>Purpose</label>
            <input type="text" name="purpose" required>
          </div>

          <div class="form-submit">
            <button type="submit" class="submit-btn">Submit Certificate</button>
          </div>
        </div>
      </form>
    </div>

  </div>
</main>

<script>
document.querySelectorAll('.tab-button').forEach(btn=>{
  btn.addEventListener('click', function(){
    const tab = this.dataset.tab;

    document.querySelectorAll('.tab-button').forEach(b=>b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(t=>t.classList.remove('active'));

    this.classList.add('active');
    document.getElementById(tab).classList.add('active');
  });
});
</script>

</body>
</html>