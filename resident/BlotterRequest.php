<?php
session_start();
$_SESSION['active_page'] = 'request_blotter';
$current_page = 'request_blotter';

// ✅ Check login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id   = (int)($_SESSION['user_id']);     // requester_resident_id
$user_name = $_SESSION['user_name'] ?? 'User';

require_once "../database/pdo_connect.php"; // must create $pdo

function clean_arr($v): array {
    return array_map(fn($x) => trim((string)$x), is_array($v) ? $v : []);
}

/**
 * ✅ IMPORTANT:
 * residents table uses `number` as the correct ID.
 * We store residents.number into blotter_request_parties.resident_id
 */
function getResidentMap(PDO $pdo, array $numbers): array {
    if (empty($numbers)) return [];
    $numbers = array_values(array_unique(array_map('intval', $numbers)));
    $place = implode(',', array_fill(0, count($numbers), '?'));

    $st = $pdo->prepare("
        SELECT number, fullname, contact_number, email
        FROM residents
        WHERE number IN ($place)
    ");
    $st->execute($numbers);

    $map = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $map[(int)$r['number']] = $r;
    }
    return $map;
}

// ===== dropdown data =====
$types = $pdo->query("SELECT type_id, type_name FROM incident_types WHERE is_active=1 ORDER BY type_name")
    ->fetchAll(PDO::FETCH_ASSOC);

// ✅ residents list: number + fullname + contact + email
$residents = $pdo->query("
    SELECT number, fullname, contact_number, email
    FROM residents
    ORDER BY fullname
")->fetchAll(PDO::FETCH_ASSOC);

$error = "";

// CANCEL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    header("Location: Dashboard.php");
    exit();
}

// SUBMIT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {

    $incident_type_id    = $_POST['incident_type_id'] ?? '';
    $incident_type_other = trim($_POST['incident_type_other'] ?? '');

    $incident_date = $_POST['incident_date'] ?? '';
    $incident_time = $_POST['incident_time'] ?? null;
    $location      = trim($_POST['location'] ?? '');
    $details       = trim($_POST['details'] ?? '');

    $serious = isset($_POST['serious_crime']) ? 1 : 0;

    // Parties
    $c_resno  = clean_arr($_POST['complainant_resident_id'] ?? []); // ✅ resident number
    $c_name   = clean_arr($_POST['complainant_name'] ?? []);
    $c_mob    = clean_arr($_POST['complainant_mobile'] ?? []);
    $c_email  = clean_arr($_POST['complainant_email'] ?? []);       // ✅ email field
    $c_within = $_POST['complainant_within'] ?? [];

    $r_resno  = clean_arr($_POST['respondent_resident_id'] ?? []);  // ✅ resident number
    $r_name   = clean_arr($_POST['respondent_name'] ?? []);
    $r_mob    = clean_arr($_POST['respondent_mobile'] ?? []);
    $r_email  = clean_arr($_POST['respondent_email'] ?? []);        // ✅ email field
    $r_within = $_POST['respondent_within'] ?? [];

    // Build parties
    $complainants = [];
    $respondents  = [];

    $maxC = max(count($c_resno), count($c_name), count($c_mob), count($c_email), 1);
    for ($i = 0; $i < $maxC; $i++) {
        $no  = $c_resno[$i] ?? '';
        $nm  = $c_name[$i] ?? '';
        $mb  = $c_mob[$i] ?? '';
        $em  = $c_email[$i] ?? '';
        $withinManual = isset($c_within[$i]) ? 1 : 0;

        if ($no === '' && $nm === '') continue;

        $complainants[] = [
            'resident_no'   => ($no !== '' ? (int)$no : null),
            'name'          => $nm,
            'mobile'        => $mb,
            'email'         => $em,
            'within_manual' => $withinManual
        ];
    }

    $maxR = max(count($r_resno), count($r_name), count($r_mob), count($r_email), 1);
    for ($i = 0; $i < $maxR; $i++) {
        $no  = $r_resno[$i] ?? '';
        $nm  = $r_name[$i] ?? '';
        $mb  = $r_mob[$i] ?? '';
        $em  = $r_email[$i] ?? '';
        $withinManual = isset($r_within[$i]) ? 1 : 0;

        if ($no === '' && $nm === '') continue;

        $respondents[] = [
            'resident_no'   => ($no !== '' ? (int)$no : null),
            'name'          => $nm,
            'mobile'        => $mb,
            'email'         => $em,
            'within_manual' => $withinManual
        ];
    }

    // incident type handling
    $typeId = null;
    if ($incident_type_id !== '' && $incident_type_id !== 'OTHER') {
        $typeId = (int)$incident_type_id;
        $incident_type_other = null;
    } elseif ($incident_type_id === 'OTHER') {
        $typeId = null;
        if ($incident_type_other === '') $incident_type_other = 'Others';
    } else {
        $error = "Please select an incident type.";
    }

    if ($incident_date === '' || $location === '' || $details === '') {
        $error = "Please complete required fields.";
    }

    if (empty($complainants) || empty($respondents)) {
        $error = "Please add at least 1 complainant and 1 respondent.";
    }

    if ($error === '') {

        // 1) Create request
        $stmt = $pdo->prepare("
            INSERT INTO blotter_requests
            (request_no, requester_resident_id, incident_type_id, incident_type_other,
             incident_date, incident_time, location, details, serious_crime)
            VALUES
            (NULL, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $user_id,
            $typeId,
            $incident_type_other,
            $incident_date,
            ($incident_time ?: null),
            $location,
            $details,
            $serious
        ]);

        $requestId = (int)$pdo->lastInsertId();

        // generate request no
        $reqNo = "BRQ-" . date("Y") . "-" . str_pad((string)$requestId, 6, "0", STR_PAD_LEFT);
        $pdo->prepare("UPDATE blotter_requests SET request_no=? WHERE request_id=?")
            ->execute([$reqNo, $requestId]);

        // 2) Save parties
        $nums = [];
        foreach ($complainants as $p) if (!empty($p['resident_no'])) $nums[] = (int)$p['resident_no'];
        foreach ($respondents  as $p) if (!empty($p['resident_no'])) $nums[] = (int)$p['resident_no'];
        $resMap = getResidentMap($pdo, $nums);

        // ✅ NOTE: still inserting into `address` column but storing EMAIL there
        $ins = $pdo->prepare("
            INSERT INTO blotter_request_parties
            (request_id, role, resident_id, full_name, mobile, address, is_within_barangay)
            VALUES (?,?,?,?,?,?,?)
        ");

        $saveParty = function(array $p, string $role) use ($ins, $requestId, $resMap) {
            $residentNo = $p['resident_no']; // residents.number
            $fullName   = $p['name'];
            $mobile     = $p['mobile'];
            $email      = $p['email'];
            $within     = 0;

            if (!empty($residentNo)) {
                if (!isset($resMap[$residentNo])) die("Invalid resident selected.");
                $r = $resMap[$residentNo];

                if (!empty($r['fullname'])) $fullName = $r['fullname'];
                if ($mobile === '' && !empty($r['contact_number'])) $mobile = $r['contact_number'];
                if ($email  === '' && !empty($r['email'])) $email = $r['email'];

                $within = 1;
            } else {
                $within = ($p['within_manual'] == 1) ? 1 : 0;
            }

            $ins->execute([
                $requestId,
                $role,
                $residentNo ?: null,
                $fullName ?: null,
                $mobile ?: null,
                $email ?: null, // stored in `address`
                $within
            ]);
        };

        foreach ($complainants as $p) $saveParty($p, 'COMPLAINANT');
        foreach ($respondents  as $p) $saveParty($p, 'RESPONDENT');

        $_SESSION['message'] = "Blotter request submitted. Request No: $reqNo";
        header("Location: ManageRequests.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Request Blotter | Resident Panel</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',sans-serif;background:#f1f5f9;color:#111827;}

/* ===== Layout (same as Dashboard) ===== */
.main-content{
  margin-left:280px;
  padding:24px;
  transition:.3s;
}
.res-sidebar.collapsed ~ .main-content{ margin-left:85px; }
@media(max-width:992px){ .main-content{ margin-left:0; } }

/* ===== Header (same as Dashboard) ===== */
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

/* ===== Section card (same as Dashboard) ===== */
.section{
  background:#fff;
  border-radius:16px;
  padding:18px;
  box-shadow:0 6px 20px rgba(0,0,0,.05);
  margin-bottom:18px;
}
.section h3{margin-bottom:12px;font-size:16px;}

/* Alerts */
.err{
  background:#fee2e2;
  color:#991b1b;
  padding:12px 14px;
  border-radius:12px;
  margin-bottom:15px;
  font-weight:700;
}
.success{
  background:#d1fae5;
  color:#065f46;
  padding:12px 14px;
  border-radius:12px;
  margin-bottom:15px;
  font-weight:700;
}

/* Form */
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
.form-group select,
.form-group textarea{
  width:100%;
  padding:12px;
  border-radius:12px;
  border:1px solid #e2e8f0;
  background:#f8fafc;
  font-size:14px;
  transition:.15s ease;
}
.form-group textarea{ min-height:110px; resize:vertical; }
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus{
  border-color:#4f46e5;
  box-shadow:0 0 0 3px rgba(79,70,229,.15);
  background:#fff;
  outline:none;
}
.form-group.full{ grid-column:1/-1; }

/* Party sections */
.sec{
  background:#f8fafc;
  border:1px solid #e5e7eb;
  border-radius:14px;
  padding:14px;
}
.sec-title{
  font-weight:900;
  color:#111827;
  margin-bottom:12px;
}
.party-card{
  background:#fff;
  border:1px solid #eef2f7;
  border-radius:14px;
  padding:14px;
  margin-bottom:12px;
}
.party-top{
  display:flex;
  justify-content:space-between;
  gap:10px;
  align-items:flex-end;
}
.party-grid{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:12px;
  margin-top:12px;
}
@media(max-width:900px){ .party-grid{grid-template-columns:1fr;} }

.add-row{
  border:none;
  background:#e0f2fe;
  color:#075985;
  font-weight:900;
  padding:10px 12px;
  border-radius:12px;
  cursor:pointer;
}
.remove-btn{
  height:42px;width:42px;
  border-radius:12px;
  border:none;
  background:#fee2e2;
  color:#991b1b;
  font-weight:900;
  cursor:pointer;
}

/* Submit row */
.form-submit{
  grid-column:1/-1;
  display:flex;
  gap:10px;
  flex-wrap:wrap;
  margin-top:8px;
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
.submit-btn.secondary{
  background:#6b7280;
}

/* Dark mode (matches your dashboard + sidebar toggle) */
body.dark-mode{background:#0b1220;color:#e5e7eb;}
body.dark-mode .header,
body.dark-mode .section{background:#111827;color:#e5e7eb;}
body.dark-mode .form-group label{color:#cbd5e1;}
body.dark-mode .sec{background:#0f172a;border-color:#1f2937;}
body.dark-mode .sec-title{color:#e5e7eb;}
body.dark-mode .party-card{background:#111827;border-color:#1f2937;}
body.dark-mode .form-group input,
body.dark-mode .form-group select,
body.dark-mode .form-group textarea{
  background:#0f172a;
  border-color:#1f2937;
  color:#e5e7eb;
}
</style>
</head>

<body>

<!-- ✅ Shared resident sidebar (ONLY ONE sidebar) -->
<?php include __DIR__ . '/../admin/components/resident_sidebar.php'; ?>

<main class="main-content">

  <div class="header">
    <h2>Submit Blotter Request</h2>
    <div class="avatar"><?= strtoupper(substr($user_name, 0, 1)); ?></div>
  </div>

  <div class="section">

    <?php if (!empty($error)): ?>
      <div class="err"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['message'])): ?>
      <div class="success">
        <?= htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?>
      </div>
    <?php endif; ?>

    <form method="POST" class="form-grid">

      <div class="form-group">
        <label>Incident Type</label>
        <select name="incident_type_id" id="incidentType" required>
          <option value="" disabled selected>Select incident type</option>
          <?php foreach($types as $t): ?>
            <option value="<?= (int)$t['type_id']; ?>"><?= htmlspecialchars($t['type_name']); ?></option>
          <?php endforeach; ?>
          <option value="OTHER">Others</option>
        </select>
      </div>

      <div class="form-group" id="incidentOtherWrap" style="display:none;">
        <label>If Others, specify</label>
        <input name="incident_type_other" id="incidentOther" placeholder="Type incident here...">
      </div>

      <div class="form-group">
        <label>Incident Date</label>
        <input type="date" name="incident_date" required>
      </div>

      <div class="form-group">
        <label>Incident Time (optional)</label>
        <input type="time" name="incident_time">
      </div>

      <div class="form-group full">
        <label>Location</label>
        <input name="location" required>
      </div>

      <div class="form-group full">
        <label>Details</label>
        <textarea name="details" required></textarea>
      </div>

      <!-- Parties -->
      <div class="form-group full sec">
        <div class="sec-title">Complainants</div>
        <div id="complainants"></div>
        <button type="button" class="add-row" onclick="addPartyRow('COMPLAINANT')">+ Add Complainant</button>
      </div>

      <div class="form-group full sec">
        <div class="sec-title">Respondents</div>
        <div id="respondents"></div>
        <button type="button" class="add-row" onclick="addPartyRow('RESPONDENT')">+ Add Respondent</button>
      </div>

      <div class="form-group full">
        <label style="display:flex;align-items:center;gap:8px;">
          <input type="checkbox" name="serious_crime" value="1" style="width:auto;">
          Serious Crime? (Admin may refer to PNP)
        </label>
      </div>

      <div class="form-submit">
        <button type="submit" name="cancel" class="submit-btn secondary">Cancel</button>
        <button type="submit" name="submit_request" class="submit-btn">Submit Request</button>
      </div>

    </form>

  </div>
</main>

<script>
/* ✅ residents.number as option value */
const RESIDENTS = <?= json_encode(array_map(function($r){
  $label = $r['fullname'];
  if (!empty($r['contact_number'])) $label .= " ({$r['contact_number']})";
  return ['id' => (string)$r['number'], 'name' => $label];
}, $residents)); ?>;

const complainantsEl = document.getElementById('complainants');
const respondentsEl  = document.getElementById('respondents');

let cIdx = 0;
let rIdx = 0;

function escapeHtml(s){
  return (s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
}
function residentOptions(){
  return RESIDENTS.map(r => `<option value="${escapeHtml(r.id)}">${escapeHtml(r.name)}</option>`).join('');
}

function partyCardHtml(prefix, idx){
  return `
    <div class="party-card">
      <div class="party-top">
        <div style="flex:1;">
          <label style="margin-bottom:6px;">Resident (optional)</label>
          <select name="${prefix}_resident_id[${idx}]">
            <option value="">-- Select Resident (optional) --</option>
            ${residentOptions()}
          </select>
        </div>
        <button type="button" class="remove-btn" title="Remove" onclick="this.closest('.party-card').remove()">×</button>
      </div>

      <div class="party-grid">
        <div>
          <label style="margin-bottom:6px;">Full Name (if non-resident)</label>
          <input name="${prefix}_name[${idx}]" placeholder="Type full name if not in residents">
        </div>
        <div>
          <label style="margin-bottom:6px;">Mobile</label>
          <input name="${prefix}_mobile[${idx}]" placeholder="09xxxxxxxxx">
        </div>
        <div style="grid-column:1/-1;">
          <label style="margin-bottom:6px;">Email (optional)</label>
          <input name="${prefix}_email[${idx}]" placeholder="example@email.com">
        </div>
      </div>

      <label style="margin-top:12px;font-size:12px;font-weight:800;color:#334155;">
        <input type="checkbox" name="${prefix}_within[${idx}]" value="1" style="width:auto;margin-right:8px;">
        Within Barangay (manual)
      </label>
    </div>
  `;
}

function addPartyRow(role){
  if(role === 'COMPLAINANT'){
    complainantsEl.insertAdjacentHTML('beforeend', partyCardHtml('complainant', cIdx));
    cIdx++;
  } else {
    respondentsEl.insertAdjacentHTML('beforeend', partyCardHtml('respondent', rIdx));
    rIdx++;
  }
}

// defaults
addPartyRow('COMPLAINANT');
addPartyRow('RESPONDENT');

// incident type others toggle
const incidentType = document.getElementById('incidentType');
const otherWrap = document.getElementById('incidentOtherWrap');
const otherInput = document.getElementById('incidentOther');

incidentType.addEventListener('change', function () {
  if (incidentType.value === 'OTHER') {
    otherWrap.style.display = 'block';
    otherInput.required = true;
  } else {
    otherWrap.style.display = 'none';
    otherInput.required = false;
    otherInput.value = '';
  }
});
</script>

</body>
</html>