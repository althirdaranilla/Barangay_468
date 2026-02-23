<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['active_page'] = 'blotter';

require "./components/auth.php";
require "../database/connection.php";      // ✅ for $conn (log_activity)
require "../database/log_activity.php";
require_once "../database/pdo_connect.php"; // ✅ for $pdo

/** ✅ Get next AUTO_INCREMENT for preview Case No */
function getNextAutoIncrement(PDO $pdo, string $table): int {
    try {
        $st = $pdo->prepare("
            SELECT AUTO_INCREMENT AS next_id
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
            LIMIT 1
        ");
        $st->execute([$table]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return (int)($row['next_id'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

$nextId = getNextAutoIncrement($pdo, 'blotter');
$caseNoPreview = $nextId > 0
    ? ("BLT-" . date("Y") . "-" . str_pad((string)$nextId, 6, "0", STR_PAD_LEFT))
    : ("BLT-" . date("Y") . "-XXXXXX");

/** Upload multiple files */
function upload_blotter_files(int $blotterId, PDO $pdo): void
{
    if (!isset($_FILES['documents']) || !is_array($_FILES['documents']['name'])) return;

    $baseDir = __DIR__ . "/../uploads";
    if (!is_dir($baseDir)) @mkdir($baseDir, 0775, true);

    $targetDir = $baseDir . "/blotter";
    if (!is_dir($targetDir)) @mkdir($targetDir, 0775, true);

    $names = $_FILES['documents']['name'];
    $tmp   = $_FILES['documents']['tmp_name'];
    $errs  = $_FILES['documents']['error'];
    $sizes = $_FILES['documents']['size'];

    for ($i = 0; $i < count($names); $i++) {
        if (($errs[$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
        if (($sizes[$i] ?? 0) > 5 * 1024 * 1024) continue; // 5MB

        $original = basename((string)$names[$i]);
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));

        $allowed = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
        if (!in_array($ext, $allowed, true)) continue;

        $newName = "BLT_" . $blotterId . "_" . date("Ymd_His") . "_" . bin2hex(random_bytes(4)) . "." . $ext;
        $destAbs = $targetDir . "/" . $newName;

        if (@move_uploaded_file($tmp[$i], $destAbs)) {
            $relative = "uploads/blotter/" . $newName;
            $st = $pdo->prepare("INSERT INTO blotter_files(blotter_id, file_path, original_name) VALUES(?,?,?)");
            $st->execute([$blotterId, $relative, $original]);
        }
    }
}

function clean_arr($v): array {
    return array_map(fn($x)=>trim((string)$x), is_array($v) ? $v : []);
}

/* INCIDENT TYPES */
$types = $pdo->query("SELECT type_id, type_name FROM incident_types WHERE is_active=1 ORDER BY type_name")
             ->fetchAll(PDO::FETCH_ASSOC);

/* RESIDENTS (use residents.number as unique key) */
$residents = $pdo->query("SELECT number, fullname, contact_number, email FROM residents ORDER BY fullname")
                 ->fetchAll(PDO::FETCH_ASSOC);

$error = "";

/* CANCEL */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    header("Location: ManageBlotter.php");
    exit();
}

/* SAVE */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {

    $incident_type_id     = $_POST['incident_type_id'] ?? '';
    $incident_type_other  = trim($_POST['incident_type_other'] ?? '');

    $incident_date = $_POST['incident_date'] ?? '';
    $incident_time = $_POST['incident_time'] ?? null;
    $location      = trim($_POST['location'] ?? '');
    $details       = trim($_POST['details'] ?? '');

    $isSerious = isset($_POST['serious_crime']) ? 1 : 0;

    // COMPLAINANTS
    $c_resid  = clean_arr($_POST['complainant_resident_id'] ?? []);
    $c_name   = clean_arr($_POST['complainant_name'] ?? []);
    $c_mob    = clean_arr($_POST['complainant_mobile'] ?? []);
    $c_email  = clean_arr($_POST['complainant_address'] ?? []); // email field
    $c_within = $_POST['complainant_within'] ?? [];

    // RESPONDENTS
    $r_resid  = clean_arr($_POST['respondent_resident_id'] ?? []);
    $r_name   = clean_arr($_POST['respondent_name'] ?? []);
    $r_mob    = clean_arr($_POST['respondent_mobile'] ?? []);
    $r_email  = clean_arr($_POST['respondent_address'] ?? []); // email field
    $r_within = $_POST['respondent_within'] ?? [];

    $complainants = [];
    $respondents  = [];

    $maxC = max(count($c_resid), count($c_name), count($c_mob), count($c_email), 1);
    for ($i=0; $i<$maxC; $i++){
        $rid = $c_resid[$i] ?? '';
        $nm  = $c_name[$i] ?? '';
        $mb  = $c_mob[$i] ?? '';
        $em  = $c_email[$i] ?? '';
        $withinManual = isset($c_within[$i]) ? 1 : 0;

        if ($rid === '' && $nm === '') continue;

        $complainants[] = [
            'resident_no' => ($rid !== '' ? (int)$rid : null),
            'name' => $nm,
            'mobile' => $mb,
            'email' => $em,
            'within_manual' => $withinManual
        ];
    }

    $maxR = max(count($r_resid), count($r_name), count($r_mob), count($r_email), 1);
    for ($i=0; $i<$maxR; $i++){
        $rid = $r_resid[$i] ?? '';
        $nm  = $r_name[$i] ?? '';
        $mb  = $r_mob[$i] ?? '';
        $em  = $r_email[$i] ?? '';
        $withinManual = isset($r_within[$i]) ? 1 : 0;

        if ($rid === '' && $nm === '') continue;

        $respondents[] = [
            'resident_no' => ($rid !== '' ? (int)$rid : null),
            'name' => $nm,
            'mobile' => $mb,
            'email' => $em,
            'within_manual' => $withinManual
        ];
    }

    if (empty($complainants) || empty($respondents)) {
        $error = "Please add at least 1 complainant and 1 respondent.";
    } else {

        // TYPE
        $typeId = null;
        if ($incident_type_id !== '' && $incident_type_id !== 'OTHER') {
            $typeId = (int)$incident_type_id;
            $incident_type_other = null;
        } elseif ($incident_type_id === 'OTHER') {
            $typeId = null;
            if ($incident_type_other === '') $incident_type_other = 'Others';
        }

        $status = 'ongoing';

        // Insert blotter first
        $stmt = $pdo->prepare("INSERT INTO blotter
            (incident_type_id, incident_type_other, incident_date, incident_time, location, details, classification, status)
            VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $typeId,
            $incident_type_other,
            $incident_date,
            ($incident_time ?: null),
            $location,
            $details,
            'RECORD_ONLY',
            $status
        ]);

        $blotterId = (int)$pdo->lastInsertId();

        // ✅ REAL Case No (correct after insert)
        $blotterNo = "BLT-" . date("Y") . "-" . str_pad((string)$blotterId, 6, "0", STR_PAD_LEFT);
        $pdo->prepare("UPDATE blotter SET blotter_no=? WHERE blotter_id=?")->execute([$blotterNo, $blotterId]);

        // Build resident map using residents.number
        $ids = [];
        foreach ($complainants as $p) if (!empty($p['resident_no'])) $ids[] = (int)$p['resident_no'];
        foreach ($respondents  as $p) if (!empty($p['resident_no'])) $ids[] = (int)$p['resident_no'];
        $ids = array_values(array_unique($ids));

        $resMap = [];
        if (!empty($ids)) {
            $place = implode(',', array_fill(0, count($ids), '?'));
            $rs = $pdo->prepare("SELECT number, fullname, contact_number, email FROM residents WHERE number IN ($place)");
            $rs->execute($ids);
            foreach ($rs->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $resMap[(int)$r['number']] = $r;
            }
        }

        $anyOutside = false;

        $insP = $pdo->prepare("INSERT INTO blotter_parties
            (blotter_id, role, resident_id, full_name, mobile, address, is_within_barangay)
            VALUES (?,?,?,?,?,?,?)");

        $insertParty = function(array $p, string $role) use (&$anyOutside, $insP, $blotterId, $resMap) {
            $residentNo = $p['resident_no'];
            $fullName   = $p['name'];
            $mobile     = $p['mobile'];
            $email      = $p['email'];
            $within     = 0;

            if (!empty($residentNo)) {
                if (!isset($resMap[$residentNo])) die("Invalid resident selected.");
                $r = $resMap[$residentNo];

                $fullName = $r['fullname'];
                if ($mobile === '' && !empty($r['contact_number'])) $mobile = $r['contact_number'];
                if ($email === '' && !empty($r['email'])) $email = $r['email'];

                $within = 1;
            } else {
                $within = ($p['within_manual'] == 1) ? 1 : 0;
            }

            if ($within == 0) $anyOutside = true;

            $insP->execute([
                $blotterId,
                $role,
                $residentNo ?: null,
                $fullName ?: null,
                $mobile ?: null,
                $email ?: null,
                $within
            ]);
        };

        foreach ($complainants as $p) $insertParty($p, 'COMPLAINANT');
        foreach ($respondents  as $p) $insertParty($p, 'RESPONDENT');

        // CLASSIFICATION
        if ($isSerious) $classification = 'PNP_REFERRAL';
        elseif (!$anyOutside) $classification = 'FULL_MEDIATION';
        else $classification = 'RECORD_ONLY';

        $pdo->prepare("UPDATE blotter SET classification=? WHERE blotter_id=?")->execute([$classification, $blotterId]);

        upload_blotter_files($blotterId, $pdo);

        if (isset($conn)) {
            log_activity($_SESSION['user_position'] ?? 'Admin', "Added", "a Blotter Record ($blotterNo)", $conn);
        }

        $_SESSION['message'] = "Blotter saved successfully. Case No: $blotterNo";
        header("Location: ViewBlotter.php?id=" . $blotterId);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Add Blotter</title>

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

    /* Glass header */
    .header{
      background:rgba(255,255,255,.75);
      backdrop-filter:blur(12px);
      padding:18px 22px;
      border-radius:18px;
      margin-bottom:22px;
      display:flex;
      justify-content:space-between;
      align-items:center;
      gap:12px;
      flex-wrap:wrap;
      box-shadow:0 10px 35px rgba(0,0,0,.08);
    }
    .header-left{
      display:flex;
      flex-direction:column;
      gap:8px;
      min-width:260px;
    }
    .title{
      font-size:20px;
      font-weight:900;
      color:#0f172a;
      display:flex;
      align-items:center;
      gap:10px;
      flex-wrap:wrap;
    }

    .badge{
      display:inline-flex;
      align-items:center;
      padding:6px 10px;
      border-radius:999px;
      font-weight:900;
      font-size:12px;
      background:#eef2ff;
      color:#3730a3;
      white-space:nowrap;
    }
    .badge.status{
      background:#dbeafe;
      color:#1e3a8a;
    }

    .btn{
      border:none;
      padding:10px 16px;
      border-radius:12px;
      font-weight:900;
      cursor:pointer;
      transition:.15s ease;
      display:inline-flex;
      align-items:center;
      justify-content:center;
      gap:8px;
      text-decoration:none;
      user-select:none;
    }
    .btn:hover{ transform:translateY(-1px); }
    .btn-cancel{ background:#9ca3af; color:#fff; }
    .btn-save{
      background:linear-gradient(135deg,#6366f1,#4f46e5);
      color:#fff;
    }

    /* Section cards */
    .section{
      background:#fff;
      border-radius:18px;
      padding:20px;
      box-shadow:0 10px 30px rgba(0,0,0,.05);
      margin-bottom:20px;
    }
    .section-title{
      font-size:15px;
      font-weight:900;
      color:#0f172a;
      margin-bottom:12px;
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:10px;
      flex-wrap:wrap;
    }

    .grid{
      display:grid;
      grid-template-columns:1fr 1fr;
      gap:14px;
    }
    .full{ grid-column:1 / -1; }
    @media(max-width:900px){
      .grid{ grid-template-columns:1fr; }
    }

    label{
      display:block;
      font-weight:800;
      margin-bottom:8px;
      color:#334155;
      font-size:12px;
      text-transform:uppercase;
      letter-spacing:.03em;
    }

    input, select, textarea{
      width:100%;
      padding:12px 14px;
      border:2px solid #e5e7eb;
      border-radius:12px;
      outline:none;
      transition:.15s ease;
      background:#fff;
      color:#0f172a;
      font-family:inherit;
    }
    textarea{ min-height:120px; resize:vertical; }
    input:focus, select:focus, textarea:focus{
      border-color:#6366f1;
      box-shadow:0 0 0 4px rgba(99,102,241,.12);
    }

    .hint{
      margin-top:6px;
      font-size:12px;
      color:#64748b;
      font-weight:700;
    }

    .err{
      background:#fee2e2;
      color:#991b1b;
      padding:12px 14px;
      border-radius:12px;
      margin-bottom:16px;
      font-weight:800;
    }

    /* Party blocks */
    .party-wrap{
      background:#f8fafc;
      border:1px solid #e5e7eb;
      border-radius:16px;
      padding:14px;
    }

    .party-card{
      background:#fff;
      border:1px solid #eef2f7;
      border-radius:14px;
      padding:14px;
      margin-bottom:12px;
      box-shadow:0 8px 22px rgba(0,0,0,.04);
    }

    .party-top{
      display:flex;
      justify-content:space-between;
      gap:10px;
      align-items:flex-end;
      flex-wrap:wrap;
    }

    .party-grid{
      display:grid;
      grid-template-columns:1fr 1fr;
      gap:12px;
      margin-top:12px;
    }
    @media(max-width:900px){
      .party-grid{ grid-template-columns:1fr; }
    }

    .remove-btn{
      height:42px;
      width:42px;
      border-radius:12px;
      border:none;
      background:#fee2e2;
      color:#991b1b;
      font-weight:900;
      cursor:pointer;
      transition:.15s ease;
    }
    .remove-btn:hover{ transform:translateY(-1px); }

    .add-row{
      border:none;
      background:#e0f2fe;
      color:#075985;
      font-weight:900;
      padding:10px 12px;
      border-radius:12px;
      cursor:pointer;
      transition:.15s ease;
      display:inline-flex;
      gap:8px;
      align-items:center;
    }
    .add-row:hover{ transform:translateY(-1px); }

    .actions{
      display:flex;
      justify-content:flex-end;
      gap:10px;
      flex-wrap:wrap;
      margin-top:14px;
    }

    /* Dark mode */
    body.dark-mode{
      background:#0b1220 !important;
      animation:none;
      color:#e5e7eb;
    }
    body.dark-mode .header,
    body.dark-mode .section{
      background:#111827 !important;
      color:#e5e7eb !important;
      border:1px solid rgba(255,255,255,.06);
    }
    body.dark-mode .title{ color:#e5e7eb !important; }
    body.dark-mode label{ color:#cbd5e1 !important; }
    body.dark-mode .badge{ background:#1e293b; color:#e5e7eb; }
    body.dark-mode .badge.status{ background:#0f172a; color:#e5e7eb; }
    body.dark-mode input,
    body.dark-mode select,
    body.dark-mode textarea{
      background:#0f172a !important;
      color:#e5e7eb !important;
      border-color:#1f2937 !important;
    }
    body.dark-mode .party-wrap{
      background:#0f172a !important;
      border-color:#1f2937 !important;
    }
    body.dark-mode .party-card{
      background:#111827 !important;
      border-color:#1f2937 !important;
    }
    body.dark-mode .hint{ color:#94a3b8 !important; }
  </style>
</head>

<body>
<?php require "./components/sidebar.php"; ?>

<div class="main-content">

  <div class="header">
    <div class="header-left">
      <div class="title">
        Add Blotter Record
        <span class="badge">Case No (Preview): <?= htmlspecialchars($caseNoPreview) ?></span>
        <span class="badge status">Status: ONGOING</span>
      </div>
      <div class="hint">Fill up the details below. Complainant and respondent are required.</div>
    </div>

    <form method="POST" style="margin:0;">
      <button type="submit" name="cancel" class="btn btn-cancel">Back</button>
    </form>
  </div>

  <?php if (!empty($error)): ?>
    <div class="err"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data">

    <div class="section">
      <div class="section-title">Incident Information</div>

      <div class="grid">
        <div>
          <label>Incident Type</label>
          <select name="incident_type_id" id="incidentType" required>
            <option value="" disabled selected>Select incident type</option>
            <?php foreach($types as $t): ?>
              <option value="<?= (int)$t['type_id'] ?>"><?= htmlspecialchars($t['type_name']) ?></option>
            <?php endforeach; ?>
            <option value="OTHER">Others</option>
          </select>
          <div class="hint">Choose from list or select “Others”.</div>
        </div>

        <div id="incidentOtherWrap" style="display:none;">
          <label>If Others, specify</label>
          <input name="incident_type_other" id="incidentOther" placeholder="Type incident here...">
        </div>

        <div>
          <label>Incident Date</label>
          <input type="date" name="incident_date" required>
        </div>

        <div>
          <label>Incident Time (optional)</label>
          <input type="time" name="incident_time">
        </div>

        <div class="full">
          <label>Location</label>
          <input name="location" required placeholder="e.g., Padre Campa st., Sampaloc, Manila">
        </div>

        <div class="full">
          <label>Details</label>
          <textarea name="details" required placeholder="Write full details..."></textarea>
        </div>
      </div>
    </div>

    <div class="section">
      <div class="section-title">
        <span>Complainants</span>
        <button type="button" class="add-row" onclick="addPartyRow('COMPLAINANT')">+ Add Complainant</button>
      </div>
      <div class="party-wrap">
        <div id="complainants"></div>
      </div>
    </div>

    <div class="section">
      <div class="section-title">
        <span>Respondents</span>
        <button type="button" class="add-row" onclick="addPartyRow('RESPONDENT')">+ Add Respondent</button>
      </div>
      <div class="party-wrap">
        <div id="respondents"></div>
      </div>
    </div>

    <div class="section">
      <div class="section-title">Additional</div>

      <div class="grid">
        <div class="full">
          <label>Serious Crime?</label>
          <div class="hint" style="margin-top:0;">
            <label style="text-transform:none;letter-spacing:0;font-weight:800;margin:0;">
              <input type="checkbox" name="serious_crime" value="1" style="width:auto;margin-right:8px;">
              If checked, classification becomes <b>PNP REFERRAL</b> automatically.
            </label>
          </div>
        </div>

        <div class="full">
          <label>Upload Written Documents (optional)</label>
          <input type="file" name="documents[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
          <div class="hint">Allowed: JPG/PNG/PDF/DOC/DOCX (max 5MB each)</div>
        </div>
      </div>

      <div class="actions">
        <button type="submit" name="cancel" class="btn btn-cancel">Cancel</button>
        <button type="submit" name="save" class="btn btn-save">Save Blotter</button>
      </div>
    </div>

  </form>
</div>

<script>
  // ✅ dropdown value is residents.number
  const RESIDENTS = <?= json_encode(array_map(function($r){
    $label = $r['fullname'];
    if (!empty($r['email'])) $label .= " ({$r['email']})";
    return ['id' => (string)$r['number'], 'name' => $label, 'mobile' => (string)($r['contact_number'] ?? ''), 'email' => (string)($r['email'] ?? '')];
  }, $residents)); ?>;

  const complainantsEl = document.getElementById('complainants');
  const respondentsEl  = document.getElementById('respondents');

  let cIdx = 0;
  let rIdx = 0;

  function escapeHtml(s){
    return (s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
  }

  function residentOptions(){
    return RESIDENTS.map(r => `<option value="${r.id}">${escapeHtml(r.name)}</option>`).join('');
  }

  function partyCardHtml(prefix, idx){
    return `
      <div class="party-card">
        <div class="party-top">
          <div style="flex:1;min-width:240px;">
            <label style="margin-bottom:6px;">Resident (optional)</label>
            <select name="${prefix}_resident_id[${idx}]" class="resident-select" data-prefix="${prefix}" data-idx="${idx}">
              <option value="">-- Select Resident (optional) --</option>
              ${residentOptions()}
            </select>
            <div class="hint">If selected, system marks “within barangay” automatically.</div>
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
            <label style="margin-bottom:6px;">Email</label>
            <input name="${prefix}_address[${idx}]" placeholder="Email address...">
          </div>
        </div>

        <label style="margin-top:12px;font-size:12px;font-weight:900;color:#334155;text-transform:none;">
          <input type="checkbox" name="${prefix}_within[${idx}]" value="1" style="width:auto;margin-right:8px;">
          Within Barangay (manual)
        </label>
        <div class="hint" style="margin-top:4px;">Check if person is within barangay but not registered in residents.</div>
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

  // Add default 1 each
  addPartyRow('COMPLAINANT');
  addPartyRow('RESPONDENT');

  // Incident type "Others"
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