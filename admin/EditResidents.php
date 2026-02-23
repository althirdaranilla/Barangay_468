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
   GUARD: current_data
========================= */
$number = (int)($_SESSION['current_data'] ?? 0);
if ($number <= 0) {
  header("Location: Residents.php");
  exit();
}

/* =========================
   HELPERS
========================= */
function json_escape($s){
  return str_replace(
    ['\\','"',"\n","\r","\t"],
    ['\\\\','\"','\\n','\\r','\\t'],
    (string)$s
  );
}

function upload_one_edit(string $field, string $upload_dir, string $fallback): string {
  if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return $fallback;

  $tmp  = $_FILES[$field]['tmp_name'];
  $name = basename($_FILES[$field]['name']);
  $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));

  $allowed = ['jpg','jpeg','png','webp','pdf'];
  if (!in_array($ext, $allowed, true)) return $fallback;

  if (!is_dir($upload_dir)) @mkdir($upload_dir, 0755, true);

  $newName = uniqid($field . "_", true) . "." . $ext;
  $dest = rtrim($upload_dir,'/') . "/" . $newName;

  if (@move_uploaded_file($tmp, $dest)) return $dest;
  return $fallback;
}

function post($k, $default=''){
  return trim((string)($_POST[$k] ?? $default));
}

/* =========================
   LOAD RESIDENT
========================= */
$resident = [];
$resident_details = [];
try {
  $stmt = $conn->prepare("SELECT * FROM residents WHERE number=? LIMIT 1");
  $stmt->bind_param("i", $number);
  $stmt->execute();
  $resident = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  if (!$resident) {
    header("Location: Residents.php");
    exit();
  }

  $resident_details = json_decode($resident['resident_details'] ?? "{}", true);
  if (!is_array($resident_details)) $resident_details = [];
} catch (Throwable $e) {
  $error_message = "Failed to load resident data.";
}

/* =========================
   UPDATE
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
  try {
    // inputs
    $first_name = post('first_name');
    $middle_name = post('middle_name');
    $last_name = post('last_name');
    $suffix = post('suffix');

    $birthdate = post('birthdate');
    $birthplace = post('birthplace');
    $gender = post('gender');
    $civil_status = post('civil_status');
    $citizenship = post('citizenship');
    $religion = post('religion');

    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '';
    $contact = post('contact');
    $address = post('address');
    $prev_address = post('prev_address');

    $household_no = post('household_no');
    $household_head = post('household_head');
    $household_head_name = post('household_head_name');
    $relationship = post('relationship');
    $household_members = post('household_members');
    $housing_type = post('housing_type');
    $income = post('income');

    $voter_status = post('voter_status');
    $precinct_no = post('precinct_no');

    $occupation = post('occupation');
    $employer = post('employer');
    $employment_status = post('employment_status');

    $senior = post('senior');
    $pwd = post('pwd');
    $disability_type = post('disability_type');
    $solo_parent = post('solo_parent');
    $four_ps_id = post('four_ps_id');
    $indigenous_group = post('indigenous_group');
    $ofw = post('ofw');

    $brgy_id = post('brgy_id');
    $gov_id_type = post('gov_id_type');
    $gov_id_no = post('gov_id_no');

    // required validations (match AddResident)
    if ($first_name === '' || $last_name === '' || $birthdate === '' || $gender === '' || $civil_status === '' || $contact === '' || $address === '') {
      throw new Exception("Please fill in all required fields.");
    }

    // uploads (keep old if not uploaded)
    $upload_dir = '../images/uploads';
    $old_profile = (string)($resident_details['Profile Picture'] ?? '');
    $old_valid   = (string)($resident_details['Valid ID / Proof of Residency'] ?? '');
    $old_sig     = (string)($resident_details['Signature'] ?? '');

    $profile_pic = upload_one_edit('profile_pic', $upload_dir, $old_profile);
    $valid_id    = upload_one_edit('valid_id', $upload_dir, $old_valid);
    $signature   = upload_one_edit('signature', $upload_dir, $old_sig);

    // fullname
    $midInitial = ($middle_name !== '') ? (mb_substr($middle_name, 0, 1) . ".") : "";
    $fullname = trim($first_name . " " . $midInitial . " " . $last_name . " " . $suffix);

    // created_at (you used this column as updated time; keep your behavior)
    $dt = new DateTime('now', new DateTimeZone('Asia/Manila'));
    $created_at = $dt->format('Y-m-d H:i:s');

    // JSON details (safe escape)
    $resident_details_json = '{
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
      "sssssssi",
      $fullname,
      $civil_status,
      $gender,
      $contact,
      $email,
      $resident_details_json,
      $created_at,
      $number
    );

    if (!$up->execute()) {
      throw new Exception("Error editing resident: " . $up->error);
    }
    $up->close();

    log_activity($_SESSION["user_position"] ?? "Admin", "Updated", "a Resident", $conn);
    header("Location: Residents.php");
    exit();

  } catch (Throwable $e) {
    $error_message = $e->getMessage();
  }
}

/* Refresh details after POST errors */
$resident_details = json_decode($resident['resident_details'] ?? "{}", true);
if (!is_array($resident_details)) $resident_details = [];

/* For form values: prefer POST (if error), else stored json */
function val($key, $resident_details) {
  if ($_SERVER['REQUEST_METHOD'] === 'POST') return htmlspecialchars((string)($_POST[$key] ?? ''), ENT_QUOTES);
  $map = [
    'first_name' => 'First Name',
    'middle_name' => 'Middle Name',
    'last_name' => 'Last Name',
    'suffix' => 'Suffix',
    'birthdate' => 'Birthdate',
    'birthplace' => 'Birthplace',
    'gender' => 'Gender',
    'civil_status' => 'Civil Status',
    'citizenship' => 'Citizenship',
    'religion' => 'Religion',
    'email' => 'Email',
    'contact' => 'Contact',
    'address' => 'Address',
    'prev_address' => 'Previous Address',
    'household_no' => 'Household Number',
    'household_head' => 'Household Head',
    'household_head_name' => 'Household Head Name',
    'relationship' => 'Relationship',
    'household_members' => 'No. of Household Members',
    'housing_type' => 'Type of Housing',
    'income' => 'Monthly Household Income',
    'voter_status' => 'Voter Status',
    'precinct_no' => 'Precint No.',
    'occupation' => 'Occupation',
    'employer' => 'Employer/Business',
    'employment_status' => 'Employment Status',
    'senior' => 'Senior Citizen',
    'pwd' => 'PWD',
    'disability_type' => 'Type of Disability',
    'solo_parent' => 'Solo Parent',
    'four_ps_id' => '4Ps Beneficiary',
    'indigenous_group' => 'Indigenous Group',
    'ofw' => 'OFW Household Member',
    'brgy_id' => 'Barangay ID No.',
    'gov_id_type' => 'Government ID Type',
    'gov_id_no' => 'Government ID Number',
  ];
  $jsonKey = $map[$key] ?? '';
  return htmlspecialchars((string)($resident_details[$jsonKey] ?? ''), ENT_QUOTES);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Resident</title>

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

/* Dark mode support (if your sidebar toggles body.dark-mode) */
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
    <h2>Edit Resident</h2>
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

    <form id="editResidentForm" class="grid" method="POST" enctype="multipart/form-data">

      <div class="section-title">Personal Information</div>

      <div>
        <label>First Name *</label>
        <input type="text" name="first_name" required value="<?php echo val('first_name', $resident_details); ?>">
      </div>

      <div>
        <label>Middle Name</label>
        <input type="text" name="middle_name" value="<?php echo val('middle_name', $resident_details); ?>">
      </div>

      <div>
        <label>Last Name *</label>
        <input type="text" name="last_name" required value="<?php echo val('last_name', $resident_details); ?>">
      </div>

      <div>
        <label>Suffix</label>
        <input type="text" name="suffix" placeholder="Jr., Sr., III" value="<?php echo val('suffix', $resident_details); ?>">
      </div>

      <div>
        <label>Birthdate *</label>
        <input type="date" name="birthdate" required value="<?php echo val('birthdate', $resident_details); ?>">
      </div>

      <div>
        <label>Place of Birth</label>
        <input type="text" name="birthplace" value="<?php echo val('birthplace', $resident_details); ?>">
      </div>

      <div>
        <label>Gender *</label>
        <select name="gender" required>
          <option value="" disabled>Select</option>
          <?php $cur = ($_SERVER['REQUEST_METHOD']==='POST') ? post('gender') : ($resident_details['Gender'] ?? ''); ?>
          <?php foreach ($genders as $g): ?>
            <option value="<?php echo htmlspecialchars($g); ?>" <?php echo ($cur===$g) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($g); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Civil Status *</label>
        <select name="civil_status" required>
          <option value="" disabled>Select</option>
          <?php $cur = ($_SERVER['REQUEST_METHOD']==='POST') ? post('civil_status') : ($resident_details['Civil Status'] ?? ''); ?>
          <?php foreach ($civil_statuses as $c): ?>
            <option value="<?php echo htmlspecialchars($c); ?>" <?php echo ($cur===$c) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($c); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Citizenship</label>
        <input type="text" name="citizenship" value="<?php echo val('citizenship', $resident_details); ?>">
      </div>

      <div>
        <label>Religion</label>
        <select name="religion">
          <option value="" disabled>Select</option>
          <?php $cur = ($_SERVER['REQUEST_METHOD']==='POST') ? post('religion') : ($resident_details['Religion'] ?? ''); ?>
          <?php foreach ($religions as $r): ?>
            <option value="<?php echo htmlspecialchars($r); ?>" <?php echo ($cur===$r) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($r); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="section-title">Contact Information</div>

      <div>
        <label>Email</label>
        <input type="email" name="email" value="<?php echo val('email', $resident_details); ?>">
      </div>

      <div>
        <label>Contact Number *</label>
        <input type="tel" name="contact" required value="<?php echo val('contact', $resident_details); ?>">
      </div>

      <div class="full">
        <label>Complete Address *</label>
        <input type="text" name="address" required value="<?php echo val('address', $resident_details); ?>">
      </div>

      <div class="full">
        <label>Previous Address</label>
        <input type="text" name="prev_address" value="<?php echo val('prev_address', $resident_details); ?>">
      </div>

      <div class="section-title">Household Information</div>

      <div>
        <label>Household Number / ID</label>
        <input type="text" name="household_no" value="<?php echo val('household_no', $resident_details); ?>">
      </div>

      <div>
        <label>Household Head?</label>
        <?php $cur = ($_SERVER['REQUEST_METHOD']==='POST') ? post('household_head') : ($resident_details['Household Head'] ?? 'No'); ?>
        <select name="household_head">
          <option value="Yes" <?php echo ($cur==='Yes') ? 'selected' : ''; ?>>Yes</option>
          <option value="No"  <?php echo ($cur==='No') ? 'selected' : ''; ?>>No</option>
        </select>
      </div>

      <div>
        <label>Household Head Name</label>
        <input type="text" name="household_head_name" value="<?php echo val('household_head_name', $resident_details); ?>">
      </div>

      <div>
        <label>Relationship</label>
        <input type="text" name="relationship" value="<?php echo val('relationship', $resident_details); ?>">
      </div>

      <div>
        <label>No. of Household Members</label>
        <input type="number" name="household_members" min="0" value="<?php echo val('household_members', $resident_details); ?>">
      </div>

      <div>
        <label>Type of Housing</label>
        <select name="housing_type">
          <option value="" disabled>Select</option>
          <?php $cur = ($_SERVER['REQUEST_METHOD']==='POST') ? post('housing_type') : ($resident_details['Type of Housing'] ?? ''); ?>
          <?php foreach ($housing_types as $h): ?>
            <option value="<?php echo htmlspecialchars($h); ?>" <?php echo ($cur===$h) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($h); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Monthly Household Income</label>
        <input type="number" name="income" min="0" value="<?php echo val('income', $resident_details); ?>">
      </div>

      <div class="section-title">Community Information</div>

      <div>
        <label>Voter Status</label>
        <select name="voter_status">
          <option value="" disabled>Select</option>
          <?php $cur = ($_SERVER['REQUEST_METHOD']==='POST') ? post('voter_status') : ($resident_details['Voter Status'] ?? ''); ?>
          <?php foreach ($voter_statuses as $v): ?>
            <option value="<?php echo htmlspecialchars($v); ?>" <?php echo ($cur===$v) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($v); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Precinct No.</label>
        <input type="text" name="precinct_no" value="<?php echo val('precinct_no', $resident_details); ?>">
      </div>

      <div>
        <label>Occupation</label>
        <input type="text" name="occupation" value="<?php echo val('occupation', $resident_details); ?>">
      </div>

      <div>
        <label>Employer / Business</label>
        <input type="text" name="employer" value="<?php echo val('employer', $resident_details); ?>">
      </div>

      <div>
        <label>Employment Status</label>
        <select name="employment_status">
          <option value="" disabled>Select</option>
          <?php $cur = ($_SERVER['REQUEST_METHOD']==='POST') ? post('employment_status') : ($resident_details['Employment Status'] ?? ''); ?>
          <?php foreach ($employment_statuses as $e): ?>
            <option value="<?php echo htmlspecialchars($e); ?>" <?php echo ($cur===$e) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($e); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="section-title">Special Categories</div>

      <div>
        <label>Senior Citizen</label>
        <select name="senior">
          <option value="" disabled>Select</option>
          <?php $cur = ($_SERVER['REQUEST_METHOD']==='POST') ? post('senior') : ($resident_details['Senior Citizen'] ?? ''); ?>
          <?php foreach ($senior_options as $s): ?>
            <option value="<?php echo htmlspecialchars($s); ?>" <?php echo ($cur===$s) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($s); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>PWD</label>
        <select name="pwd">
          <option value="" disabled>Select</option>
          <?php $cur = ($_SERVER['REQUEST_METHOD']==='POST') ? post('pwd') : ($resident_details['PWD'] ?? ''); ?>
          <?php foreach ($pwd_options as $p): ?>
            <option value="<?php echo htmlspecialchars($p); ?>" <?php echo ($cur===$p) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($p); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>Type of Disability</label>
        <input type="text" name="disability_type" value="<?php echo val('disability_type', $resident_details); ?>">
      </div>

      <div>
        <label>Solo Parent</label>
        <select name="solo_parent">
          <option value="" disabled>Select</option>
          <?php $cur = ($_SERVER['REQUEST_METHOD']==='POST') ? post('solo_parent') : ($resident_details['Solo Parent'] ?? ''); ?>
          <?php foreach ($solo_parent_options as $sp): ?>
            <option value="<?php echo htmlspecialchars($sp); ?>" <?php echo ($cur===$sp) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($sp); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label>4Ps Beneficiary</label>
        <input type="text" name="four_ps_id" value="<?php echo val('four_ps_id', $resident_details); ?>">
      </div>

      <div>
        <label>Indigenous Group</label>
        <input type="text" name="indigenous_group" value="<?php echo val('indigenous_group', $resident_details); ?>">
      </div>

      <div>
        <label>OFW Household Member</label>
        <select name="ofw">
          <option value="" disabled>Select</option>
          <?php $cur = ($_SERVER['REQUEST_METHOD']==='POST') ? post('ofw') : ($resident_details['OFW Household Member'] ?? ''); ?>
          <?php foreach ($ofw_options as $o): ?>
            <option value="<?php echo htmlspecialchars($o); ?>" <?php echo ($cur===$o) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($o); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="section-title">Identification</div>

      <div>
        <label>Barangay ID No.</label>
        <input type="text" name="brgy_id" value="<?php echo val('brgy_id', $resident_details); ?>">
      </div>

      <div>
        <label>Government ID Type</label>
        <input type="text" name="gov_id_type" value="<?php echo val('gov_id_type', $resident_details); ?>">
      </div>

      <div>
        <label>Government ID Number</label>
        <input type="text" name="gov_id_no" value="<?php echo val('gov_id_no', $resident_details); ?>">
      </div>

      <div class="section-title">Attachments</div>

      <div>
        <label>Profile Picture</label>
        <input type="file" name="profile_pic" accept="image/*,.webp" class="admin-form-input">
      </div>

      <div>
        <label>Valid ID / Proof of Residency</label>
        <input type="file" name="valid_id" accept="image/*,.pdf,.webp" class="admin-form-input">
      </div>

      <div class="full">
        <label>Signature</label>
        <input type="file" name="signature" accept="image/*,.webp" class="admin-form-input">
      </div>

      <div class="actions">
        <a class="btn btn-back" href="Residents.php">Back</a>
        <button type="submit" name="save" class="btn btn-save">Save Resident</button>
      </div>
    </form>

  </div>
</div>

<script>
  // keep submenu behavior consistent with your sidebar
  document.querySelectorAll('.admin-nav-link.expandable').forEach(link => {
    link.addEventListener('click', function (e) {
      e.preventDefault();
      const submenu = this.nextElementSibling;
      if (submenu && submenu.classList.contains('admin-submenu')) {
        submenu.classList.toggle('expanded');
        this.classList.toggle('expanded');
      }
    });
  });
</script>

</body>
</html>