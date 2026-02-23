<?php
session_start();

require "../database/connection.php";
require "../database/log_activity.php";
require "./components/getIcon.php";
require "./components/auth.php";

$adminName = $_SESSION['user_name'] ?? "Admin";
$_SESSION['active_page'] = 'residents';

/* =========================
   OPTIONS
========================= */
$civil_statuses = ['Single', 'Married', 'Divorced', 'Widowed', 'Separated'];
$genders = ['Male', 'Female', 'Other'];
$voter_statuses = ['Registered', 'Not Registered', 'Pending'];
$pwd_options = ['Yes', 'No'];
$religions = ['Catholic', 'Christian', 'Muslim', 'Buddhist', 'Hindu', 'Other'];
$housing_types = ['Owned', 'Rented', 'Shared', 'Other'];
$employment_statuses = ['Employed', 'Self-Employed', 'Unemployed', 'Retired'];
$senior_options = ['Yes', 'No'];
$solo_parent_options = ['Yes', 'No'];
$ofw_options = ['Yes', 'No'];

$success_message = "";
$error_message = "";

/* =========================
   HELPERS
========================= */
function safe_str($key, $default = '') {
    return trim((string)($_POST[$key] ?? $default));
}

function json_escape($s){
    // safer than sprintf for JSON
    return str_replace(
        ['\\', '"', "\n", "\r", "\t"],
        ['\\\\','\"','\\n','\\r','\\t'],
        (string)$s
    );
}

function upload_one(string $field, string $upload_dir): string {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return '';

    $tmp  = $_FILES[$field]['tmp_name'];
    $name = basename($_FILES[$field]['name']);
    $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    $allowed = ['jpg','jpeg','png','webp','pdf'];
    if (!in_array($ext, $allowed, true)) return '';

    if (!is_dir($upload_dir)) @mkdir($upload_dir, 0755, true);

    $newName = uniqid($field . "_", true) . "." . $ext;
    $dest = rtrim($upload_dir,'/') . "/" . $newName;

    if (@move_uploaded_file($tmp, $dest)) {
        return $dest; // keep your existing style: ../images/uploads/filename.ext
    }
    return '';
}

/* =========================
   SAVE
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    try {
        // create placeholder row to get auto increment
        $stmt = $conn->prepare("INSERT INTO residents (number) VALUES (NULL)");
        if (!$stmt->execute()) {
            throw new Exception("Failed to create resident placeholder: " . $stmt->error);
        }
        $last_id = (int)$conn->insert_id;

        // RES-XXXXXX (HEX)
        $hex_id = sprintf('%06X', $last_id);
        $resident_id = "RES-" . $hex_id;

        // inputs
        $first_name = safe_str('first_name');
        $middle_name = safe_str('middle_name');
        $last_name = safe_str('last_name');
        $suffix = safe_str('suffix');

        $birthdate = safe_str('birthdate');
        $birthplace = safe_str('birthplace');
        $gender = safe_str('gender');
        $civil_status = safe_str('civil_status');
        $citizenship = safe_str('citizenship');
        $religion = safe_str('religion');

        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '';
        $contact = safe_str('contact');
        $address = safe_str('address');
        $prev_address = safe_str('prev_address');

        $household_no = safe_str('household_no');
        $household_head = safe_str('household_head');
        $household_head_name = safe_str('household_head_name');
        $relationship = safe_str('relationship');
        $household_members = safe_str('household_members');
        $housing_type = safe_str('housing_type');
        $income = safe_str('income');

        $voter_status = safe_str('voter_status');
        $precinct_no = safe_str('precinct_no');

        $occupation = safe_str('occupation');
        $employer = safe_str('employer');
        $employment_status = safe_str('employment_status');

        $senior = safe_str('senior');
        $pwd = safe_str('pwd');
        $disability_type = safe_str('disability_type');
        $solo_parent = safe_str('solo_parent');
        $four_ps_id = safe_str('four_ps_id');
        $indigenous_group = safe_str('indigenous_group');
        $ofw = safe_str('ofw');

        $brgy_id = safe_str('brgy_id');
        $gov_id_type = safe_str('gov_id_type');
        $gov_id_no = safe_str('gov_id_no');

        // Required validations
        if ($first_name === '' || $last_name === '' || $birthdate === '' || $gender === '' || $civil_status === '' || $contact === '' || $address === '') {
            throw new Exception("Please fill in all required fields.");
        }

        // uploads
        $upload_dir = '../images/uploads';
        $profile_pic = upload_one('profile_pic', $upload_dir);
        $valid_id    = upload_one('valid_id', $upload_dir);
        $signature   = upload_one('signature', $upload_dir);

        // fullname
        $midInitial = ($middle_name !== '') ? (mb_substr($middle_name, 0, 1) . ".") : "";
        $fullname = trim($first_name . " " . $midInitial . " " . $last_name . " " . $suffix);

        // created_at (Asia/Manila)
        $dt = new DateTime('now', new DateTimeZone('Asia/Manila'));
        $created_at = $dt->format('Y-m-d H:i:s');

        // safer JSON (manual, since you store in text)
        $resident_details = '{
            "First Name": "' . json_escape($first_name) . '",
            "Middle Name": "' . json_escape($middle_name) . '",
            "Last Name": "' . json_escape($last_name) . '",
            "Suffix": "' . json_escape($suffix) . '",
            "Birthdate": "' . json_escape($birthdate) . '",
            "Birthplace": "' . json_escape($birthplace) . '",
            "Gender": "' . json_escape($gender) . '",
            "Civil Status": "' . json_escape($civil_status) . '",
            "Citizenship": "' . json_escape($citizenship) . '",
            "Religion": "' . json_escape($religion) . '",
            "Email": "' . json_escape($email) . '",
            "Contact": "' . json_escape($contact) . '",
            "Address": "' . json_escape($address) . '",
            "Previous Address": "' . json_escape($prev_address) . '",
            "Household Number": "' . json_escape($household_no) . '",
            "Household Head": "' . json_escape($household_head) . '",
            "Household Head Name": "' . json_escape($household_head_name) . '",
            "Relationship": "' . json_escape($relationship) . '",
            "No. of Household Members": "' . json_escape($household_members) . '",
            "Type of Housing": "' . json_escape($housing_type) . '",
            "Monthly Household Income": "' . json_escape($income) . '",
            "Voter Status": "' . json_escape($voter_status) . '",
            "Precint No.": "' . json_escape($precinct_no) . '",
            "Occupation": "' . json_escape($occupation) . '",
            "Employer/Business": "' . json_escape($employer) . '",
            "Employment Status": "' . json_escape($employment_status) . '",
            "Senior Citizen": "' . json_escape($senior) . '",
            "PWD": "' . json_escape($pwd) . '",
            "Type of Disability": "' . json_escape($disability_type) . '",
            "Solo Parent": "' . json_escape($solo_parent) . '",
            "4Ps Beneficiary": "' . json_escape($four_ps_id) . '",
            "Indigenous Group": "' . json_escape($indigenous_group) . '",
            "OFW Household Member": "' . json_escape($ofw) . '",
            "Barangay ID No.": "' . json_escape($brgy_id) . '",
            "Government ID Type": "' . json_escape($gov_id_type) . '",
            "Government ID Number": "' . json_escape($gov_id_no) . '",
            "Profile Picture": "' . json_escape($profile_pic) . '",
            "Valid ID / Proof of Residency": "' . json_escape($valid_id) . '",
            "Signature": "' . json_escape($signature) . '"
        }';

        $up = $conn->prepare("UPDATE residents SET
            resident_id=?,
            fullname=?,
            civil_status=?,
            gender=?,
            contact_number=?,
            email=?,
            resident_details=?,
            created_at=?
            WHERE number=?
        ");
        $up->bind_param(
            "ssssssssi",
            $resident_id,
            $fullname,
            $civil_status,
            $gender,
            $contact,
            $email,
            $resident_details,
            $created_at,
            $last_id
        );

        if (!$up->execute()) {
            throw new Exception("Error adding resident: " . $up->error);
        }

        log_activity($_SESSION["user_position"] ?? "Admin", "Added", "a Resident ($resident_id)", $conn);
        $success_message = "Resident added successfully! Resident ID: {$resident_id}";

    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Resident</title>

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
  gap:10px;
  flex-wrap:wrap;
  box-shadow:0 10px 35px rgba(0,0,0,.08);
}
.header h2{
  font-size:20px;
  font-weight:900;
  color:#0f172a;
  margin:0;
}
.header .right{
  display:flex; align-items:center; gap:10px;
}
.avatar{
  width:44px;height:44px;border-radius:50%;
  background:linear-gradient(135deg,#6366f1,#4f46e5);
  display:flex;align-items:center;justify-content:center;
  color:#fff;font-weight:900;
}

/* Card */
.card{
  background:#fff;
  border-radius:18px;
  padding:22px;
  box-shadow:0 10px 30px rgba(0,0,0,.05);
}

/* Message */
.msg{
  padding:12px 14px;
  border-radius:12px;
  font-weight:900;
  margin-bottom:14px;
}
.msg.success{ background:#d1fae5; color:#065f46; }
.msg.error{ background:#fee2e2; color:#991b1b; }

/* Form */
.grid{
  display:grid;
  grid-template-columns:repeat(3, 1fr);
  gap:14px;
}
@media(max-width:1100px){ .grid{ grid-template-columns:repeat(2, 1fr); } }
@media(max-width:768px){ .grid{ grid-template-columns:1fr; } }

.section-title{
  grid-column:1/-1;
  margin-top:10px;
  padding-top:10px;
  border-top:1px solid #eef2f7;
  font-weight:900;
  color:#0f172a;
}

label{
  display:block;
  font-weight:900;
  font-size:12px;
  text-transform:uppercase;
  letter-spacing:.04em;
  color:#334155;
  margin-bottom:6px;
}
input, select, textarea{
  width:100%;
  padding:12px 14px;
  border:2px solid #e5e7eb;
  border-radius:12px;
  outline:none;
  font-family:inherit;
  font-size:14px;
  background:#fff;
  transition:.15s ease;
}
input:focus, select:focus, textarea:focus{
  border-color:#6366f1;
  box-shadow:0 0 0 4px rgba(99,102,241,.15);
}
.full{ grid-column:1/-1; }

.actions{
  grid-column:1/-1;
  display:flex;
  justify-content:flex-end;
  gap:10px;
  margin-top:10px;
  flex-wrap:wrap;
}
.btn{
  border:none;
  border-radius:12px;
  padding:12px 16px;
  cursor:pointer;
  font-weight:900;
  text-decoration:none;
  display:inline-flex;
  align-items:center;
  gap:8px;
}
.btn-back{ background:#6b7280; color:#fff; }
.btn-save{ background:linear-gradient(135deg,#3498db,#2980b9); color:#fff; }
.btn:hover{ transform:translateY(-1px); }

/* Dark mode support (uses your sidebar toggle body.dark-mode) */
body.dark-mode{
  background:#0b1220 !important;
  animation:none;
  color:#e5e7eb;
}
body.dark-mode .header,
body.dark-mode .card{
  background:#111827 !important;
  color:#e5e7eb !important;
}
body.dark-mode label{ color:#cbd5e1; }
body.dark-mode input,
body.dark-mode select,
body.dark-mode textarea{
  background:#0f172a;
  border-color:#1f2937;
  color:#e5e7eb;
}
</style>
</head>

<body>

<?php require "./components/sidebar.php"; ?>

<div class="main-content">

  <div class="header">
    <h2>Add Resident</h2>
    <div class="right">
      <div class="avatar"><?php echo strtoupper(substr($adminName,0,1)); ?></div>
    </div>
  </div>

  <div class="card">

    <?php if (!empty($success_message)): ?>
      <div class="msg success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
      <div class="msg error"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="grid">
      <div class="section-title">Personal Information</div>

      <div>
        <label>First Name *</label>
        <input type="text" name="first_name" required>
      </div>
      <div>
        <label>Middle Name</label>
        <input type="text" name="middle_name">
      </div>
      <div>
        <label>Last Name *</label>
        <input type="text" name="last_name" required>
      </div>

      <div>
        <label>Suffix</label>
        <input type="text" name="suffix" placeholder="Jr., Sr., III">
      </div>
      <div>
        <label>Birthdate *</label>
        <input type="date" name="birthdate" required>
      </div>
      <div>
        <label>Place of Birth</label>
        <input type="text" name="birthplace">
      </div>

      <div>
        <label>Gender *</label>
        <select name="gender" required>
          <option value="" disabled selected>Select</option>
          <?php foreach ($genders as $g): ?>
            <option value="<?php echo htmlspecialchars($g); ?>"><?php echo htmlspecialchars($g); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Civil Status *</label>
        <select name="civil_status" required>
          <option value="" disabled selected>Select</option>
          <?php foreach ($civil_statuses as $c): ?>
            <option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Citizenship</label>
        <input type="text" name="citizenship">
      </div>

      <div>
        <label>Religion</label>
        <select name="religion">
          <option value="" disabled selected>Select</option>
          <?php foreach ($religions as $r): ?>
            <option value="<?php echo htmlspecialchars($r); ?>"><?php echo htmlspecialchars($r); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="section-title">Contact Information</div>

      <div>
        <label>Email</label>
        <input type="email" name="email">
      </div>

      <div>
        <label>Contact Number *</label>
        <input type="tel" name="contact" required placeholder="09xxxxxxxxx">
      </div>

      <div class="full">
        <label>Complete Address *</label>
        <input type="text" name="address" required>
      </div>

      <div class="full">
        <label>Previous Address</label>
        <input type="text" name="prev_address">
      </div>

      <div class="section-title">Household Information</div>

      <div>
        <label>Household Number / ID</label>
        <input type="text" name="household_no">
      </div>

      <div>
        <label>Household Head?</label>
        <select name="household_head">
          <option value="Yes">Yes</option>
          <option value="No" selected>No</option>
        </select>
      </div>

      <div>
        <label>Household Head Name</label>
        <input type="text" name="household_head_name">
      </div>

      <div>
        <label>Relationship</label>
        <input type="text" name="relationship">
      </div>

      <div>
        <label>No. of Household Members</label>
        <input type="number" name="household_members" min="0">
      </div>

      <div>
        <label>Type of Housing</label>
        <select name="housing_type">
          <option value="" disabled selected>Select</option>
          <?php foreach ($housing_types as $h): ?>
            <option value="<?php echo htmlspecialchars($h); ?>"><?php echo htmlspecialchars($h); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Monthly Household Income</label>
        <input type="number" name="income" min="0">
      </div>

      <div class="section-title">Community Information</div>

      <div>
        <label>Voter Status</label>
        <select name="voter_status">
          <option value="" disabled selected>Select</option>
          <?php foreach ($voter_statuses as $v): ?>
            <option value="<?php echo htmlspecialchars($v); ?>"><?php echo htmlspecialchars($v); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Precinct No.</label>
        <input type="text" name="precinct_no">
      </div>

      <div>
        <label>Occupation</label>
        <input type="text" name="occupation">
      </div>

      <div>
        <label>Employer / Business</label>
        <input type="text" name="employer">
      </div>

      <div>
        <label>Employment Status</label>
        <select name="employment_status">
          <option value="" disabled selected>Select</option>
          <?php foreach ($employment_statuses as $e): ?>
            <option value="<?php echo htmlspecialchars($e); ?>"><?php echo htmlspecialchars($e); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="section-title">Special Categories</div>

      <div>
        <label>Senior Citizen</label>
        <select name="senior">
          <option value="" disabled selected>Select</option>
          <?php foreach ($senior_options as $s): ?>
            <option value="<?php echo htmlspecialchars($s); ?>"><?php echo htmlspecialchars($s); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>PWD</label>
        <select name="pwd">
          <option value="" disabled selected>Select</option>
          <?php foreach ($pwd_options as $p): ?>
            <option value="<?php echo htmlspecialchars($p); ?>"><?php echo htmlspecialchars($p); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Type of Disability</label>
        <input type="text" name="disability_type">
      </div>

      <div>
        <label>Solo Parent</label>
        <select name="solo_parent">
          <option value="" disabled selected>Select</option>
          <?php foreach ($solo_parent_options as $sp): ?>
            <option value="<?php echo htmlspecialchars($sp); ?>"><?php echo htmlspecialchars($sp); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>4Ps Beneficiary</label>
        <input type="text" name="four_ps_id" placeholder="Enter Household ID if applicable">
      </div>

      <div>
        <label>Indigenous Group</label>
        <input type="text" name="indigenous_group">
      </div>

      <div>
        <label>OFW Household Member</label>
        <select name="ofw">
          <option value="" disabled selected>Select</option>
          <?php foreach ($ofw_options as $o): ?>
            <option value="<?php echo htmlspecialchars($o); ?>"><?php echo htmlspecialchars($o); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="section-title">Identification</div>

      <div>
        <label>Barangay ID No.</label>
        <input type="text" name="brgy_id">
      </div>

      <div>
        <label>Government ID Type</label>
        <input type="text" name="gov_id_type">
      </div>

      <div>
        <label>Government ID Number</label>
        <input type="text" name="gov_id_no">
      </div>

      <div class="section-title">Attachments</div>

      <div>
        <label>Profile Picture</label>
        <input type="file" name="profile_pic" accept="image/*,.webp">
      </div>

      <div>
        <label>Valid ID / Proof of Residency</label>
        <input type="file" name="valid_id" accept="image/*,.pdf,.webp">
      </div>

      <div class="full">
        <label>Signature</label>
        <input type="file" name="signature" accept="image/*,.webp">
      </div>

      <div class="actions">
        <a class="btn btn-back" href="Residents.php">Back</a>
        <button class="btn btn-save" type="submit" name="save">+ Add Resident</button>
      </div>
    </form>
  </div>
</div>

</body>
</html>