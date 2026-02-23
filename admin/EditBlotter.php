<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['active_page'] = 'blotter';

require "./components/auth.php";
require "../database/log_activity.php";
require_once "../database/pdo_connect.php";

/**
 * Detect resident (within barangay) by contact_number first, fallback to fullname exact match.
 * residents table columns:
 * - resident_id
 * - fullname
 * - contact_number
 */
function find_resident(PDO $pdo, string $fullName = '', string $mobile = ''): ?array
{
    $mobile = trim($mobile);
    $fullName = trim($fullName);

    if ($mobile !== '') {
        $stmt = $pdo->prepare("SELECT resident_id, fullname, contact_number FROM residents WHERE contact_number = ? LIMIT 1");
        $stmt->execute([$mobile]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($r) return $r;
    }

    if ($fullName !== '') {
        $stmt = $pdo->prepare("SELECT resident_id, fullname, contact_number FROM residents WHERE fullname = ? LIMIT 1");
        $stmt->execute([$fullName]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($r) return $r;
    }

    return null;
}

function safe_trim_arr($arr): array {
    if (!is_array($arr)) return [];
    return array_map(fn($v) => trim((string)$v), $arr);
}

/** Upload multiple files */
function upload_blotter_files(int $blotterId, PDO $pdo): void
{
    if (!isset($_FILES['documents']) || !is_array($_FILES['documents']['name'])) return;

    $baseDir = realpath(__DIR__ . "/../uploads");
    if ($baseDir === false) {
        $baseDir = __DIR__ . "/../uploads";
        if (!is_dir($baseDir)) @mkdir($baseDir, 0775, true);
        $baseDir = realpath($baseDir) ?: (__DIR__ . "/../uploads");
    }

    $targetDir = $baseDir . "/blotter";
    if (!is_dir($targetDir)) @mkdir($targetDir, 0775, true);

    $names = $_FILES['documents']['name'];
    $tmp   = $_FILES['documents']['tmp_name'];
    $errs  = $_FILES['documents']['error'];
    $sizes = $_FILES['documents']['size'];

    for ($i=0; $i<count($names); $i++) {
        if ($errs[$i] !== UPLOAD_ERR_OK) continue;
        if ($sizes[$i] > 5 * 1024 * 1024) continue; // 5MB

        $original = basename($names[$i]);
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));

        $allowed = ['jpg','jpeg','png','pdf','doc','docx'];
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

/** Delete selected files */
function delete_blotter_files(PDO $pdo, int $blotterId, array $fileIds): void
{
    if (empty($fileIds)) return;

    $in = implode(",", array_fill(0, count($fileIds), "?"));
    $params = array_merge([$blotterId], $fileIds);

    // fetch paths first
    $sel = $pdo->prepare("SELECT file_id, file_path FROM blotter_files WHERE blotter_id = ? AND file_id IN ($in)");
    $sel->execute($params);
    $rows = $sel->fetchAll(PDO::FETCH_ASSOC);

    // delete rows
    $del = $pdo->prepare("DELETE FROM blotter_files WHERE blotter_id = ? AND file_id IN ($in)");
    $del->execute($params);

    // remove physical files (best-effort)
    foreach ($rows as $r) {
        $abs = realpath(__DIR__ . "/../" . $r['file_path']);
        if ($abs && is_file($abs)) @unlink($abs);
    }
}

// =====================
// LOAD BLOTTER RECORD
// =====================
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: ManageBlotter.php");
    exit();
}

$stmt = $pdo->prepare("
  SELECT 
    b.*,
    COALESCE(it.type_name, b.incident_type_other, 'N/A') AS incident_type_name
  FROM blotter b
  LEFT JOIN incident_types it ON it.type_id = b.incident_type_id
  WHERE b.blotter_id = ?
  LIMIT 1
");
$stmt->execute([$id]);
$blotter = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$blotter) {
    header("Location: ManageBlotter.php");
    exit();
}

// lock edits for settled/dismissed
$statusLower = strtolower((string)$blotter['status']);
$isLocked = in_array($statusLower, ['settled','dismissed'], true);

// Incident types list
$types = $pdo->query("SELECT type_id, type_name FROM incident_types WHERE is_active=1 ORDER BY type_name")
            ->fetchAll(PDO::FETCH_ASSOC);

// Parties
$parties = $pdo->prepare("
  SELECT party_id, role, resident_id, full_name, mobile, address, is_within_barangay
  FROM blotter_parties
  WHERE blotter_id = ?
  ORDER BY role ASC, party_id ASC
");
$parties->execute([$id]);
$allParties = $parties->fetchAll(PDO::FETCH_ASSOC);

$complainants = array_values(array_filter($allParties, fn($p)=>$p['role']==='COMPLAINANT'));
$respondents  = array_values(array_filter($allParties, fn($p)=>$p['role']==='RESPONDENT'));

// Files
$filesStmt = $pdo->prepare("
  SELECT file_id, file_path, original_name, uploaded_at
  FROM blotter_files
  WHERE blotter_id = ?
  ORDER BY file_id DESC
");
$filesStmt->execute([$id]);
$files = $filesStmt->fetchAll(PDO::FETCH_ASSOC);

// =====================
// SAVE CHANGES
// =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save']) && !$isLocked) {

    $incident_type_id = $_POST['incident_type_id'] ?? '';
    $incident_type_other = trim($_POST['incident_type_other'] ?? '');

    $incident_date = $_POST['incident_date'] ?? '';
    $incident_time = $_POST['incident_time'] ?? null;
    $location      = trim($_POST['location'] ?? '');
    $details       = trim($_POST['details'] ?? '');

    $isSerious = isset($_POST['serious_crime']) ? 1 : 0;

    // Multiple complainants/respondents
    $c_names = safe_trim_arr($_POST['complainant_name'] ?? []);
    $c_mobs  = safe_trim_arr($_POST['complainant_mobile'] ?? []);
    $c_addrs = safe_trim_arr($_POST['complainant_address'] ?? []);

    $r_names = safe_trim_arr($_POST['respondent_name'] ?? []);
    $r_mobs  = safe_trim_arr($_POST['respondent_mobile'] ?? []);
    $r_addrs = safe_trim_arr($_POST['respondent_address'] ?? []);

    $complainantsNew = [];
    for ($i=0; $i<count($c_names); $i++) {
        if ($c_names[$i] === '') continue;
        $complainantsNew[] = [
            'name' => $c_names[$i],
            'mobile' => $c_mobs[$i] ?? '',
            'address' => $c_addrs[$i] ?? '',
        ];
    }

    $respondentsNew = [];
    for ($i=0; $i<count($r_names); $i++) {
        if ($r_names[$i] === '') continue;
        $respondentsNew[] = [
            'name' => $r_names[$i],
            'mobile' => $r_mobs[$i] ?? '',
            'address' => $r_addrs[$i] ?? '',
        ];
    }

    if (empty($complainantsNew) || empty($respondentsNew)) {
        $error = "Please enter at least 1 complainant and 1 respondent.";
    } else {

        // Recalculate within-barangay flags
        $anyOutside = false;

        foreach ($complainantsNew as &$p) {
            $res = find_resident($pdo, $p['name'], $p['mobile']);
            if ($res) {
                $p['resident_id'] = $res['resident_id'];
                $p['is_within'] = 1;
                if ($p['mobile'] === '' && !empty($res['contact_number'])) $p['mobile'] = $res['contact_number'];
            } else {
                $p['resident_id'] = null;
                $p['is_within'] = 0;
                $anyOutside = true;
            }
        }
        unset($p);

        foreach ($respondentsNew as &$p) {
            $res = find_resident($pdo, $p['name'], $p['mobile']);
            if ($res) {
                $p['resident_id'] = $res['resident_id'];
                $p['is_within'] = 1;
                if ($p['mobile'] === '' && !empty($res['contact_number'])) $p['mobile'] = $res['contact_number'];
            } else {
                $p['resident_id'] = null;
                $p['is_within'] = 0;
                $anyOutside = true;
            }
        }
        unset($p);

        // Classification rules
        $classification = 'RECORD_ONLY';
        if ($isSerious) $classification = 'PNP_REFERRAL';
        else if (!$anyOutside) $classification = 'FULL_MEDIATION';

        // Incident type handling
        $typeId = null;
        if ($incident_type_id !== '' && $incident_type_id !== 'OTHER') {
            $typeId = (int)$incident_type_id;
            $incident_type_other = null;
        } else if ($incident_type_id === 'OTHER') {
            $typeId = null;
            if ($incident_type_other === '') $incident_type_other = 'Others';
        }

        // Update blotter (status stays the same)
        $up = $pdo->prepare("
          UPDATE blotter
          SET incident_type_id = ?,
              incident_type_other = ?,
              incident_date = ?,
              incident_time = ?,
              location = ?,
              details = ?,
              classification = ?
          WHERE blotter_id = ?
        ");
        $up->execute([
            $typeId,
            $incident_type_other,
            $incident_date,
            ($incident_time ?: null),
            $location,
            $details,
            $classification,
            $id
        ]);

        // Replace parties (simple + consistent)
        $pdo->prepare("DELETE FROM blotter_parties WHERE blotter_id = ?")->execute([$id]);

        $insP = $pdo->prepare("
          INSERT INTO blotter_parties
            (blotter_id, role, resident_id, full_name, mobile, address, is_within_barangay)
          VALUES (?,?,?,?,?,?,?)
        ");

        foreach ($complainantsNew as $p) {
            $insP->execute([$id, 'COMPLAINANT', $p['resident_id'], $p['name'], ($p['mobile'] ?: null), ($p['address'] ?: null), (int)$p['is_within']]);
        }
        foreach ($respondentsNew as $p) {
            $insP->execute([$id, 'RESPONDENT', $p['resident_id'], $p['name'], ($p['mobile'] ?: null), ($p['address'] ?: null), (int)$p['is_within']]);
        }

        // Delete selected files
        $removeIds = $_POST['remove_file_id'] ?? [];
        $removeIds = array_values(array_filter(array_map('intval', (array)$removeIds)));
        delete_blotter_files($pdo, $id, $removeIds);

        // Upload new docs
        upload_blotter_files($id, $pdo);

        if (isset($conn)) {
            log_activity($_SESSION['user_position'] ?? 'Admin', "Updated", "a Blotter Record (" . ($blotter['blotter_no'] ?? '') . ")", $conn);
        }

        $_SESSION['message'] = "Blotter updated successfully.";
        header("Location: ViewBlotter.php?id=" . $id);
        exit();
    }
}

// Cancel/back
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    header("Location: ViewBlotter.php?id=" . $id);
    exit();
}

// prefill values for form
$prefType = $blotter['incident_type_id'] ? (string)$blotter['incident_type_id'] : 'OTHER';
$prefOther = (string)($blotter['incident_type_other'] ?? '');
$prefSerious = (strtoupper((string)$blotter['classification']) === 'PNP_REFERRAL') ? 1 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Edit Blotter</title>
<style>
  body{margin: 0;font-family: "Segoe UI", Tahoma, Arial, sans-serif; background: #f8f9fa;}
  .main{flex:1;margin-left:280px;padding:20px;}
  .card{background:#fff;padding:26px;border-radius:16px;box-shadow:0 8px 26px rgba(0,0,0,.08);}
  .top{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px;}
  .title{font-size:22px;font-weight:900;color:#0f172a;display:flex;gap:10px;align-items:center;flex-wrap:wrap;}
  .badge{display:inline-block;padding:6px 10px;border-radius:999px;background:#eef2ff;color:#3730a3;font-weight:900;font-size:12px;}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:12px;}
  .full{grid-column:1/-1;}
  label{display:block;font-weight:900;margin-bottom:8px;color:#334155;font-size:13px;text-transform:uppercase;letter-spacing:.03em;}
  input,select,textarea{width:100%;padding:12px 14px;border:2px solid #e5e7eb;border-radius:12px;outline:none;}
  input:focus,select:focus,textarea:focus{border-color:#3498db;box-shadow:0 0 0 4px rgba(52,152,219,.12);}
  textarea{min-height:110px;resize:vertical;}
  .actions{display:flex;justify-content:flex-end;gap:10px;margin-top:8px;}
  .btn{border:none;padding:12px 18px;border-radius:12px;font-weight:900;cursor:pointer;}
  .btn-cancel{background:#6c757d;color:#fff;}
  .btn-save{background:linear-gradient(135deg,#3498db,#2980b9);color:#fff;}
  .btn-save:hover{transform:translateY(-1px);box-shadow:0 12px 18px rgba(41,128,185,.22);}
  .hint{font-size:12px;color:#64748b;margin-top:6px;}
  .err{background:#fee2e2;color:#991b1b;padding:12px 14px;border-radius:12px;margin-top:12px;font-weight:800;}
  .sec{background:#f8fafc;border:1px solid #eef2f7;border-radius:16px;padding:14px;}
  .sec-title{font-weight:900;color:#0f172a;margin-bottom:10px;}
  .party-row{display:grid;grid-template-columns:2fr 1fr 2fr auto;gap:10px;margin-bottom:10px;}
  .party-row button{height:46px;width:46px;border-radius:12px;border:none;background:#fee2e2;color:#991b1b;font-weight:900;cursor:pointer;}
  .add-row{border:none;background:#e0f2fe;color:#075985;font-weight:900;padding:10px 12px;border-radius:12px;cursor:pointer;}
  .file-item{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 12px;border:1px solid #eef2f7;border-radius:12px;background:#fff;margin-bottom:8px;}
  a{color:#2563eb;text-decoration:none;font-weight:800;}
  a:hover{text-decoration:underline;}
  .locked{background:#111827;color:#fff;padding:10px 12px;border-radius:12px;font-weight:900;margin-top:10px;}
  @media (max-width: 900px){
    .grid{grid-template-columns:1fr;}
    .party-row{grid-template-columns:1fr;}
    .party-row button{width:100%;}
  }
</style>
</head>
<body>

<?php require "./components/sidebar.php"; ?>

<div class="main">
  <div class="card">
    <div class="top">
      <div class="title">
        Edit Blotter Record
        <span class="badge">Case No: <?= htmlspecialchars($blotter['blotter_no']) ?></span>
        <span class="badge">Status: <?= htmlspecialchars(strtoupper($blotter['status'])) ?></span>
      </div>
      <form method="POST">
        <button type="submit" name="cancel" class="btn btn-cancel">Back</button>
      </form>
    </div>

    <?php if ($isLocked): ?>
      <div class="locked">
        This blotter is already <b><?= htmlspecialchars(strtoupper($blotter['status'])) ?></b>. Editing is disabled.
      </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
      <div class="err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="grid" enctype="multipart/form-data">
      <div>
        <label>Incident Type</label>
        <select name="incident_type_id" id="incidentType" required <?= $isLocked ? 'disabled' : '' ?>>
          <option value="" disabled>Select incident type</option>
          <?php foreach($types as $t): ?>
            <option value="<?= (int)$t['type_id'] ?>" <?= ($prefType === (string)$t['type_id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($t['type_name']) ?>
            </option>
          <?php endforeach; ?>
          <option value="OTHER" <?= ($prefType === 'OTHER') ? 'selected' : '' ?>>Others</option>
        </select>
        <div class="hint">Choose from list or select “Others”.</div>
      </div>

      <div id="incidentOtherWrap" style="<?= ($prefType === 'OTHER') ? '' : 'display:none;' ?>">
        <label>If Others, specify</label>
        <input name="incident_type_other" id="incidentOther"
               value="<?= htmlspecialchars($prefOther) ?>"
               placeholder="Type incident here..."
               <?= ($prefType === 'OTHER' && !$isLocked) ? 'required' : '' ?>
               <?= $isLocked ? 'disabled' : '' ?>>
      </div>

      <div>
        <label>Incident Date</label>
        <input type="date" name="incident_date" required
               value="<?= htmlspecialchars($blotter['incident_date'] ?? '') ?>"
               <?= $isLocked ? 'disabled' : '' ?>>
      </div>

      <div>
        <label>Incident Time (optional)</label>
        <input type="time" name="incident_time"
               value="<?= htmlspecialchars($blotter['incident_time'] ?? '') ?>"
               <?= $isLocked ? 'disabled' : '' ?>>
      </div>

      <div class="full">
        <label>Location</label>
        <input name="location" required
               value="<?= htmlspecialchars($blotter['location'] ?? '') ?>"
               <?= $isLocked ? 'disabled' : '' ?>>
      </div>

      <div class="full">
        <label>Details</label>
        <textarea name="details" required <?= $isLocked ? 'disabled' : '' ?>><?= htmlspecialchars($blotter['details'] ?? '') ?></textarea>
      </div>

      <div class="full sec">
        <div class="sec-title">Complainants</div>
        <div id="complainants"></div>
        <?php if (!$isLocked): ?>
          <button type="button" class="add-row" onclick="addPartyRow('COMPLAINANT')">+ Add Complainant</button>
        <?php endif; ?>
        <div class="hint">If mobile matches a resident contact_number, system marks “within barangay”.</div>
      </div>

      <div class="full sec">
        <div class="sec-title">Respondents</div>
        <div id="respondents"></div>
        <?php if (!$isLocked): ?>
          <button type="button" class="add-row" onclick="addPartyRow('RESPONDENT')">+ Add Respondent</button>
        <?php endif; ?>
      </div>

      <div class="full">
        <label>Serious Crime?</label>
        <div class="hint">
          <label style="text-transform:none;letter-spacing:0;font-weight:800;">
            <input type="checkbox" name="serious_crime" value="1"
                   style="width:auto;margin-right:8px;"
                   <?= $prefSerious ? 'checked' : '' ?>
                   <?= $isLocked ? 'disabled' : '' ?>>
            If checked, classification becomes PNP REFERRAL automatically.
          </label>
        </div>
      </div>

      <div class="full sec">
        <div class="sec-title">Existing Documents</div>
        <?php if (empty($files)): ?>
          <div class="hint">No documents uploaded.</div>
        <?php else: ?>
          <?php foreach($files as $f): ?>
            <div class="file-item">
              <div>
                <a href="../<?= htmlspecialchars($f['file_path']) ?>" target="_blank">
                  <?= htmlspecialchars($f['original_name'] ?: basename($f['file_path'])) ?>
                </a>
                <div class="hint">Uploaded: <?= htmlspecialchars($f['uploaded_at'] ?? '') ?></div>
              </div>
              <?php if (!$isLocked): ?>
                <label style="text-transform:none;letter-spacing:0;font-weight:900;color:#991b1b;">
                  <input type="checkbox" name="remove_file_id[]" value="<?= (int)$f['file_id'] ?>" style="width:auto;margin-right:8px;">
                  Remove
                </label>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="full">
        <label>Upload Additional Documents (optional)</label>
        <input type="file" name="documents[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" <?= $isLocked ? 'disabled' : '' ?>>
        <div class="hint">Allowed: JPG/PNG/PDF/DOC/DOCX (max 5MB each)</div>
      </div>

      <div class="actions full">
        <button type="submit" name="cancel" class="btn btn-cancel">Cancel</button>
        <?php if (!$isLocked): ?>
          <button type="submit" name="save" class="btn btn-save">Save Changes</button>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<script>
  const complainantsEl = document.getElementById('complainants');
  const respondentsEl = document.getElementById('respondents');
  const isLocked = <?= $isLocked ? 'true' : 'false' ?>;

  function escHtml(s){
    return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  }

  function partyRowHtml(role, data){
    const prefix = role === 'COMPLAINANT' ? 'complainant' : 'respondent';
    const name = escHtml(data?.full_name || '');
    const mobile = escHtml(data?.mobile || '');
    const address = escHtml(data?.address || '');
    const disabled = isLocked ? 'disabled' : '';
    const removeBtn = isLocked ? '' : `<button type="button" title="Remove" onclick="this.parentElement.parentElement.remove()">×</button>`;

    return `
      <div class="party-row">
        <div>
          <label style="margin-bottom:6px;">Full Name</label>
          <input name="${prefix}_name[]" required value="${name}" placeholder="Juan Dela Cruz" ${disabled}>
        </div>
        <div>
          <label style="margin-bottom:6px;">Mobile</label>
          <input name="${prefix}_mobile[]" value="${mobile}" placeholder="09xxxxxxxxx" ${disabled}>
        </div>
        <div>
          <label style="margin-bottom:6px;">Address (optional)</label>
          <input name="${prefix}_address[]" value="${address}" placeholder="Address..." ${disabled}>
        </div>
        <div style="display:flex;align-items:end;">
          ${removeBtn}
        </div>
      </div>
    `;
  }

  function addPartyRow(role, data){
    if(role === 'COMPLAINANT') complainantsEl.insertAdjacentHTML('beforeend', partyRowHtml(role, data));
    else respondentsEl.insertAdjacentHTML('beforeend', partyRowHtml(role, data));
  }

  // Prefill existing parties
  const preComplainants = <?= json_encode($complainants, JSON_UNESCAPED_UNICODE) ?>;
  const preRespondents  = <?= json_encode($respondents, JSON_UNESCAPED_UNICODE) ?>;

  if (preComplainants.length) preComplainants.forEach(p => addPartyRow('COMPLAINANT', p));
  else addPartyRow('COMPLAINANT', {});

  if (preRespondents.length) preRespondents.forEach(p => addPartyRow('RESPONDENT', p));
  else addPartyRow('RESPONDENT', {});

  // Incident type others toggle
  const incidentType = document.getElementById('incidentType');
  const otherWrap = document.getElementById('incidentOtherWrap');
  const otherInput = document.getElementById('incidentOther');

  if (incidentType && !isLocked) {
    incidentType.addEventListener('change', () => {
      if (incidentType.value === 'OTHER') {
        otherWrap.style.display = 'block';
        otherInput.required = true;
      } else {
        otherWrap.style.display = 'none';
        otherInput.required = false;
        otherInput.value = '';
      }
    });
  }
</script>

</body>
</html>
