<?php
session_start();

require("../vendor/autoload.php");

use PhpOffice\PhpWord\TemplateProcessor;
use Dompdf\Dompdf;
use Dompdf\Options;

require "../database/connection.php";
require "../database/log_activity.php";
require "./components/getIcon.php";
require "./components/auth.php";

$isAdmin = true;
$admin_name = $_SESSION['user_name'] ?? 'Admin';
$user_role  = $_SESSION['user_position'] ?? 'Admin';

$_SESSION['active_page'] = 'certificate';

if (isset($conn)) {
    log_activity($user_role, "Viewed", "Certificate Requests", $conn);
}

/**
 * ======================
 * WORD PRINT (KEEP EXISTING)
 * ======================
 */
function get_template($template_name) {
    $templates = [
        'job-seeker' => 'Barangay-Certificate-Number-job-seeker.docx',
        'calamity'   => 'BARANGAY-CERTIFICATION-CALAMITY-1.docx',
        'good-moral' => 'Certificate-of-Good-Moral-Character.docx',
        'residency'  => 'Certificate-of-Residency.docx'
    ];
    return $templates[$template_name] ?? '';
}

function print_certificate($template, $id, $full_name, $birthdate, $address) {
    $template_path = get_template($template);
    if ($template_path === '') {
        die("Template not found.");
    }

    $birthdateObj = date_create($birthdate);
    $birthdate_str = $birthdateObj ? $birthdateObj->format('F-j-Y') : '';
    $age = 0;
    if ($birthdateObj) {
        $age = $birthdateObj->diff(new DateTime('now'))->y;
    }

    $now = new DateTime('now');
    $now->setTimezone(new DateTimeZone("Etc/GMT-8"));
    $year = $now->format('Y');
    $month = $now->format('F');
    $day = $now->format('jS');

    $filename = "CertificateRequest-$id.docx";

    header("Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document");
    header('Content-Description: File Transfer');
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header("Content-Disposition: attachment; filename=\"$filename\"");

    $document = new TemplateProcessor("document_templates/$template_path");
    $document->setValue('name', $full_name);

    switch ($template) {
        case 'job-seeker':
            $document->setValue('age', $age);
            $document->setValue('address', $address);
            $document->setValue('future', (int)$year + 1);
            break;
        case 'calamity':
        case 'good-moral':
            $document->setValue('age', $age);
            $document->setValue('address', $address);
            break;
        case 'residency':
            $document->setValue('birthdate', $birthdate_str);
            $document->setValue('address', $address);
            break;
        default:
            break;
    }

    $document->setValue('day', $day);
    $document->setValue('month', $month);
    $document->setValue('year', $year);

    $document->saveAs('php://output');
    exit();
}

/**
 * ======================
 * STATUS COLORS
 * ======================
 */
$statusColors = [
    'Printing' => '#17a2b8',
    'Approved' => '#28a745',
    'Rejected' => '#dc3545',
    'Pending'  => '#ffc107',
];

/**
 * ======================
 * FETCH CERTIFICATE DATA
 * ======================
 */
$certificateRequests = [];
$sql_certificate = "SELECT * FROM certificate_requests ORDER BY date_requested DESC";
$result_certificate = $conn->query($sql_certificate);
if ($result_certificate === false) {
    die("Error retrieving certificate requests: " . $conn->error);
}
while ($row = $result_certificate->fetch_assoc()) {
    $certificateRequests[] = $row;
}

/**
 * ======================
 * AJAX ACTIONS (NO RELOAD)
 * ======================
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === '1') {
    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';
    $id     = $_POST['id'] ?? '';
    $ids    = $_POST['ids'] ?? [];

    try {
        if ($action === 'approve' || $action === 'reject') {
            $status = ($action === 'approve') ? 'Approved' : 'Rejected';

            $stmt = $conn->prepare("UPDATE certificate_requests SET status=? WHERE id=?");
            $stmt->bind_param("ss", $status, $id);
            $stmt->execute();
            $stmt->close();

            log_activity($user_role, "Processed", "a Certificate Request", $conn);

            echo json_encode(['ok' => true, 'message' => "Request $status."]);
            exit();
        }

        if ($action === 'delete') {
            $stmt = $conn->prepare("DELETE FROM certificate_requests WHERE id=?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $stmt->close();

            log_activity($user_role, "Deleted", "a Certificate Request", $conn);

            echo json_encode(['ok' => true, 'message' => "Request deleted."]);
            exit();
        }

        if ($action === 'bulkApprove') {
            if (!is_array($ids) || count($ids) === 0) {
                echo json_encode(['ok' => false, 'message' => "No selected requests."]);
                exit();
            }

            // Build placeholders for IN (?,?,?)
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql = "UPDATE certificate_requests SET status='Approved' WHERE id IN ($placeholders)";

            $stmt = $conn->prepare($sql);
            // bind_param needs types string like "sss"
            $types = str_repeat('s', count($ids));
            $stmt->bind_param($types, ...$ids);
            $stmt->execute();
            $stmt->close();

            log_activity($user_role, "Processed", "Bulk Approved Certificate Requests", $conn);

            echo json_encode(['ok' => true, 'message' => "Bulk approved successfully."]);
            exit();
        }

        echo json_encode(['ok' => false, 'message' => "Invalid action."]);
        exit();

    } catch (Exception $e) {
        echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

/**
 * ======================
 * NORMAL POST ACTIONS
 * (Edit + Print Word)
 * ======================
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Edit
    if (isset($_POST['edit'])) {
        $_SESSION['current_data'] = $_POST['id'];
        header('Location: EditCertificate.php');
        exit();
    }

    // Print Word (keep existing)
    if (isset($_POST['print'])) {
        $id        = $_POST['id'];
        $full_name = $_POST['full_name'];
        $address   = $_POST['address'];
        $birthdate = $_POST['birthdate'];
        $type      = $_POST['type'];

        $template = "";
        switch ($type) {
            case "Certificate of Good Moral Character":
                $template = 'good-moral';
                break;
            case "Residency Certificate":
                $template = 'residency';
                break;
            case "Indigency Certificate":
                $template = 'calamity';
                break;
            case "Employment Certificate":
                $template = 'job-seeker';
                break;
            default:
                $template = '';
                break;
        }

        if ($template === '') {
            die("Unknown certificate type/template.");
        }

        log_activity($user_role, "Generated", "a Certificate Request", $conn);
        print_certificate($template, $id, $full_name, $birthdate, $address);
    }
}

/**
 * ======================
 * EXPORT PDF REPORT (ALL)
 * ======================
 */
if (isset($_GET['export_pdf']) && $_GET['export_pdf'] === '1') {
    // Build a clean HTML report
    $html = '
    <html>
    <head>
      <style>
        body{ font-family: DejaVu Sans, sans-serif; font-size:12px; }
        h2{ margin:0 0 10px 0; }
        .meta{ margin:0 0 12px 0; color:#555; }
        table{ width:100%; border-collapse:collapse; }
        th,td{ border:1px solid #ddd; padding:8px; text-align:left; }
        th{ background:#f2f2f2; }
      </style>
    </head>
    <body>
      <h2>Certificate Requests Report</h2>
      <div class="meta">Generated: ' . date('Y-m-d H:i') . '</div>
      <table>
        <thead>
          <tr>
            <th>Certificate ID</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Purpose</th>
            <th>Type</th>
            <th>Date Requested</th>
            <th>Date Issued</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>';

    foreach ($certificateRequests as $r) {
        $full = trim(($r['first_name'] ?? '') . ' ' . ($r['middle_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
        $html .= '
          <tr>
            <td>' . htmlspecialchars($r['id'] ?? '') . '</td>
            <td>' . htmlspecialchars($full) . '</td>
            <td>' . htmlspecialchars($r['email'] ?? '') . '</td>
            <td>' . htmlspecialchars($r['purpose'] ?? '') . '</td>
            <td>' . htmlspecialchars($r['certificate_type'] ?? '') . '</td>
            <td>' . htmlspecialchars($r['date_requested'] ?? '') . '</td>
            <td>' . htmlspecialchars($r['date_issued'] ?? '') . '</td>
            <td>' . htmlspecialchars($r['status'] ?? '') . '</td>
          </tr>';
    }

    $html .= '</tbody></table></body></html>';

    $options = new Options();
    $options->set('isRemoteEnabled', true);

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();

    $filename = "certificate_report_" . date("Y-m-d") . ".pdf";
    header("Content-Type: application/pdf");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    echo $dompdf->output();
    exit();
}

/**
 * ======================
 * STATS COUNTS
 * ======================
 */
$total = count($certificateRequests);
$pending = 0; $approved = 0; $rejected = 0; $printing = 0;
foreach ($certificateRequests as $r) {
    $s = $r['status'] ?? '';
    if ($s === 'Pending') $pending++;
    elseif ($s === 'Approved') $approved++;
    elseif ($s === 'Rejected') $rejected++;
    elseif ($s === 'Printing') $printing++;
}

// For avatar initial
$avatarLetter = strtoupper(substr($admin_name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin - Certificate Requests</title>

  <!-- DataTables -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

  <style>
    *{margin:0;padding:0;box-sizing:border-box}
    html,body{height:100%}
    body{
      font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
      background:#f8f9fa;
      min-height:100vh;
      display:flex;
      overflow-x:hidden;
    }

    /* MAIN CONTENT */
    .admin-main-content{
      flex:1;
      margin-left:280px;
      padding:20px;
      width:calc(100% - 280px);
      min-height:100vh;
    }

    .admin-header{
      background:#fff;
      padding:20px 30px;
      border-radius:15px;
      margin-bottom:20px;
      display:flex;
      justify-content:space-between;
      align-items:center;
      box-shadow:0 5px 20px rgba(0,0,0,0.1);
      gap:15px;
    }

    .admin-welcome-text{font-size:22px;font-weight:700;color:#333}
    .admin-header-right{display:flex;align-items:center;gap:12px;flex-wrap:wrap}

    .admin-avatar{
      width:40px;height:40px;border-radius:50%;
      background:linear-gradient(135deg,#4a90e2,#357abd);
      display:flex;align-items:center;justify-content:center;
      color:#fff;font-weight:700;
    }

    /* TOP STATS */
    .stats-grid{
      display:grid;
      grid-template-columns: repeat(4, minmax(160px, 1fr));
      gap:14px;
      margin-bottom:18px;
    }
    .stat-card{
      background:#fff;
      border-radius:14px;
      padding:16px;
      box-shadow:0 5px 16px rgba(0,0,0,0.08);
      border:1px solid rgba(0,0,0,0.04);
    }
    .stat-label{color:#6b7280;font-weight:600;font-size:13px;margin-bottom:6px}
    .stat-value{font-size:26px;font-weight:800;color:#111827;line-height:1}
    .stat-sub{margin-top:8px;font-size:12px;color:#6b7280}

    /* SECTION */
    .admin-dashboard-section{
      background:#fff;
      padding:22px;
      border-radius:15px;
      box-shadow:0 5px 20px rgba(0,0,0,0.1);
    }

    .section-header{
      display:flex;
      justify-content:space-between;
      align-items:center;
      margin-bottom:14px;
      gap:12px;
      flex-wrap:wrap;
    }

    .section-title{font-size:18px;font-weight:800;color:#333}

    .top-actions{
      display:flex;
      gap:10px;
      flex-wrap:wrap;
      align-items:center;
    }

    .btn-soft{
      border:none;
      padding:10px 14px;
      border-radius:10px;
      font-weight:700;
      cursor:pointer;
      transition:transform .15s ease, box-shadow .15s ease;
    }
    .btn-soft:active{transform:translateY(1px)}
    .btn-approve{background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff}
    .btn-pdf{background:linear-gradient(135deg,#0ea5e9,#2563eb);color:#fff}
    .btn-refresh{background:#111827;color:#fff}

    /* TABLE */
    .badge-status{
      padding:6px 10px;border-radius:999px;font-weight:800;font-size:12px;color:#fff;display:inline-block;
      min-width:90px;text-align:center;
    }

    .action-buttons{display:flex;gap:10px;align-items:center;justify-content:flex-start}
    .btn-icon{
      width:34px;height:34px;border-radius:50%;
      border:none;background:transparent;cursor:pointer;
      display:flex;align-items:center;justify-content:center;
      transition:background .2s ease;
    }
    .btn-icon:hover{background:rgba(0,0,0,.06)}
    .btn-approve-icon{color:#16a34a}
    .btn-reject-icon{color:#dc2626}
    .btn-edit-icon{color:#2563eb}
    .btn-print-icon{color:#0ea5e9}
    .btn-delete-icon{color:#ef4444}

    /* CHECKBOX */
    .row-check{width:18px;height:18px;cursor:pointer}

    /* MOBILE SIDEBAR TOGGLE BUTTON */
    .admin-mobile-menu{
      display:none;
      position:fixed;
      top:16px;
      left:16px;
      z-index:1200;
      background:rgba(255,255,255,0.92);
      border:none;
      border-radius:10px;
      padding:10px;
      cursor:pointer;
      box-shadow:0 10px 30px rgba(0,0,0,0.12);
    }

    /* RESPONSIVE */
    @media(max-width: 1100px){
      .stats-grid{grid-template-columns: repeat(2, minmax(160px, 1fr));}
    }
    @media(max-width: 768px){
      .admin-main-content{margin-left:0;width:100%}
      .admin-mobile-menu{display:block}
      .admin-header{padding:18px}
      .stats-grid{grid-template-columns:1fr}
    }

    /* MODAL */
    .modal-backdrop-custom{
      position:fixed;inset:0;background:rgba(0,0,0,0.55);
      display:none;align-items:center;justify-content:center;
      z-index:2000;
      padding:14px;
    }
    .modal-card{
      width:100%;max-width:420px;background:#fff;border-radius:16px;
      box-shadow:0 20px 60px rgba(0,0,0,.25);
      overflow:hidden;
    }
    .modal-head{padding:16px 18px;border-bottom:1px solid #eee;font-weight:900}
    .modal-body{padding:16px 18px;color:#374151}
    .modal-actions{padding:14px 18px;border-top:1px solid #eee;display:flex;justify-content:flex-end;gap:10px}
    .btn-cancel{background:#e5e7eb;color:#111827}
    .btn-danger{background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff}
    .btn-ok{background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff}
  </style>
</head>

<body>

<?php require "./components/sidebar.php"; ?>

<button class="admin-mobile-menu" id="mobileMenuBtn" aria-label="Open menu">
  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
    <path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/>
  </svg>
</button>

<div class="admin-main-content">

  <div class="admin-header">
    <div class="admin-welcome-text">Certificate Requests</div>
    <div class="admin-header-right">
      <div class="admin-avatar"><?php echo $avatarLetter; ?></div>
    </div>
  </div>

  <!-- STATS -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-label">Total Requests</div>
      <div class="stat-value" data-count="<?php echo $total; ?>">0</div>
      <div class="stat-sub">All time</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Pending</div>
      <div class="stat-value" data-count="<?php echo $pending; ?>">0</div>
      <div class="stat-sub">Needs action</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Approved</div>
      <div class="stat-value" data-count="<?php echo $approved; ?>">0</div>
      <div class="stat-sub">Ready to print</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Rejected</div>
      <div class="stat-value" data-count="<?php echo $rejected; ?>">0</div>
      <div class="stat-sub">Not accepted</div>
    </div>
  </div>

  <div class="admin-dashboard-section">

    <div class="section-header">
      <div class="section-title">List of Certificate Requests</div>

      <div class="top-actions">
        <button class="btn-soft btn-approve" id="bulkApproveBtn">Bulk Approve</button>
        <a class="btn-soft btn-pdf" href="?export_pdf=1">Export PDF Report</a>
        <button class="btn-soft btn-refresh" onclick="location.reload()">Refresh</button>
      </div>
    </div>

    <div class="table-responsive">
      <table id="certificateTable" class="table table-striped align-middle" style="width:100%">
        <thead>
          <tr>
            <th style="width:38px;">
              <input type="checkbox" id="checkAll" class="row-check">
            </th>
            <th>Certificate ID</th>
            <th>Fullname</th>
            <th>Email</th>
            <th>Purpose</th>
            <th>Type</th>
            <th>Date Requested</th>
            <th>Date Issued</th>
            <th>Status</th>
            <th style="width:150px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($certificateRequests as $request): ?>
            <?php
              $id = $request['id'] ?? '';
              $full = trim(($request['first_name'] ?? '') . ' ' . ($request['middle_name'] ?? '') . ' ' . ($request['last_name'] ?? ''));
              $status = $request['status'] ?? 'Pending';
              $statusColor = $statusColors[$status] ?? '#6c757d';
            ?>
            <tr data-id="<?php echo htmlspecialchars($id); ?>">
              <td>
                <input type="checkbox" class="row-check rowSelect" value="<?php echo htmlspecialchars($id); ?>">
              </td>
              <td><?php echo htmlspecialchars($id); ?></td>
              <td><?php echo htmlspecialchars($full); ?></td>
              <td><?php echo htmlspecialchars($request['email'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($request['purpose'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($request['certificate_type'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($request['date_requested'] ?? ''); ?></td>
              <td><?php echo htmlspecialchars($request['date_issued'] ?? ''); ?></td>
              <td>
                <span class="badge-status" style="background:<?php echo $statusColor; ?>">
                  <?php echo htmlspecialchars($status); ?>
                </span>
              </td>
              <td>
                <div class="action-buttons">
                  <?php if ($status === 'Pending'): ?>
                    <button class="btn-icon btn-approve-icon js-approve" title="Approve">
                      <?php echo getIcon('approve'); ?>
                    </button>
                    <button class="btn-icon btn-reject-icon js-reject" title="Reject">
                      <?php echo getIcon('reject'); ?>
                    </button>
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">
                      <button class="btn-icon btn-edit-icon" title="Edit" type="submit" name="edit">
                        <?php echo getIcon('edit'); ?>
                      </button>
                    </form>
                  <?php elseif ($status === 'Approved'): ?>
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">
                      <button class="btn-icon btn-edit-icon" title="Edit" type="submit" name="edit">
                        <?php echo getIcon('edit'); ?>
                      </button>
                    </form>
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">
                      <input type="hidden" name="full_name" value="<?php echo htmlspecialchars($request['first_name'] . " " . (strlen($request['middle_name'] ?? '') ? substr($request['middle_name'],0,1) . ". " : "") . $request['last_name']); ?>">
                      <input type="hidden" name="birthdate" value="<?php echo htmlspecialchars($request['birthdate'] ?? ''); ?>">
                      <input type="hidden" name="address" value="<?php echo htmlspecialchars($request['address'] ?? ''); ?>">
                      <input type="hidden" name="type" value="<?php echo htmlspecialchars($request['certificate_type'] ?? ''); ?>">
                      <button class="btn-icon btn-print-icon" title="Print (Word)" type="submit" name="print">
                        <?php echo getIcon('print'); ?>
                      </button>
                    </form>
                  <?php else: ?>
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">
                      <button class="btn-icon btn-edit-icon" title="Edit" type="submit" name="edit">
                        <?php echo getIcon('edit'); ?>
                      </button>
                    </form>
                  <?php endif; ?>

                  <button class="btn-icon btn-delete-icon js-delete" title="Delete">
                    <?php echo getIcon('delete'); ?>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

<!-- CONFIRM MODAL -->
<div class="modal-backdrop-custom" id="confirmModal">
  <div class="modal-card">
    <div class="modal-head" id="modalTitle">Confirm</div>
    <div class="modal-body" id="modalBody">Are you sure?</div>
    <div class="modal-actions">
      <button class="btn-soft btn-cancel" id="modalCancel">Cancel</button>
      <button class="btn-soft btn-ok" id="modalConfirm">Confirm</button>
    </div>
  </div>
</div>

<!-- Toast (simple) -->
<div id="toast" style="position:fixed;right:18px;bottom:18px;z-index:3000;display:none;
  background:#111827;color:#fff;padding:12px 14px;border-radius:12px;box-shadow:0 12px 30px rgba(0,0,0,.25);font-weight:700;">
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

<script>
  // Sidebar mobile toggle (uses your sidebar class)
  const mobileMenuBtn = document.getElementById('mobileMenuBtn');
  const sidebar = document.querySelector('.admin-sidebar');
  if (mobileMenuBtn && sidebar) {
    mobileMenuBtn.addEventListener('click', () => sidebar.classList.toggle('active'));
  }

  // Expandable submenu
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

  // Animated counters
  function animateCount(el, to) {
    const duration = 700;
    const start = 0;
    const startTime = performance.now();
    function tick(now){
      const p = Math.min((now - startTime) / duration, 1);
      const val = Math.floor(start + (to - start) * p);
      el.textContent = val.toLocaleString();
      if (p < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }
  document.querySelectorAll('.stat-value[data-count]').forEach(el => {
    animateCount(el, parseInt(el.dataset.count || '0', 10));
  });

  // DataTables
  $(document).ready(function() {
    $('#certificateTable').DataTable({
      pageLength: 10,
      lengthMenu: [5,10,25,50,100],
      order: [[6, 'desc']], // date requested
      columnDefs: [
        { orderable: false, targets: [0, 9] }
      ]
    });
  });

  // Check all
  const checkAll = document.getElementById('checkAll');
  function getSelectedIds() {
    return Array.from(document.querySelectorAll('.rowSelect:checked')).map(cb => cb.value);
  }
  if (checkAll) {
    checkAll.addEventListener('change', function() {
      document.querySelectorAll('.rowSelect').forEach(cb => cb.checked = checkAll.checked);
    });
  }

  // Modal
  const modal = document.getElementById('confirmModal');
  const modalTitle = document.getElementById('modalTitle');
  const modalBody = document.getElementById('modalBody');
  const modalCancel = document.getElementById('modalCancel');
  const modalConfirm = document.getElementById('modalConfirm');

  let modalAction = null;

  function openModal(title, body, confirmText, confirmClass, actionFn) {
    modalTitle.textContent = title;
    modalBody.textContent = body;
    modalConfirm.textContent = confirmText || 'Confirm';
    modalConfirm.className = 'btn-soft ' + (confirmClass || 'btn-ok');
    modalAction = actionFn;
    modal.style.display = 'flex';
  }

  function closeModal() {
    modal.style.display = 'none';
    modalAction = null;
  }

  modalCancel.addEventListener('click', closeModal);
  modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });
  modalConfirm.addEventListener('click', async () => {
    if (typeof modalAction === 'function') await modalAction();
    closeModal();
  });

  // Toast
  const toast = document.getElementById('toast');
  function showToast(msg, ok=true){
    toast.textContent = msg;
    toast.style.background = ok ? '#111827' : '#b91c1c';
    toast.style.display = 'block';
    setTimeout(()=> toast.style.display='none', 2200);
  }

  // AJAX helper
  async function postAjax(payload) {
    const fd = new FormData();
    fd.append('ajax', '1');
    Object.keys(payload).forEach(k => {
      if (Array.isArray(payload[k])) {
        payload[k].forEach(v => fd.append(k + '[]', v));
      } else {
        fd.append(k, payload[k]);
      }
    });

    const res = await fetch(window.location.href, { method: 'POST', body: fd });
    return await res.json();
  }

  // Single approve/reject/delete buttons
  document.querySelectorAll('.js-approve').forEach(btn => {
    btn.addEventListener('click', () => {
      const tr = btn.closest('tr');
      const id = tr.dataset.id;
      openModal(
        'Approve Request',
        'Approve this certificate request?',
        'Approve',
        'btn-ok',
        async () => {
          const r = await postAjax({ action:'approve', id });
          if (r.ok) {
            showToast(r.message, true);
            setTimeout(()=> location.reload(), 400); // fast refresh after AJAX success
          } else showToast(r.message, false);
        }
      );
    });
  });

  document.querySelectorAll('.js-reject').forEach(btn => {
    btn.addEventListener('click', () => {
      const tr = btn.closest('tr');
      const id = tr.dataset.id;
      openModal(
        'Reject Request',
        'Reject this certificate request?',
        'Reject',
        'btn-danger',
        async () => {
          const r = await postAjax({ action:'reject', id });
          if (r.ok) {
            showToast(r.message, true);
            setTimeout(()=> location.reload(), 400);
          } else showToast(r.message, false);
        }
      );
    });
  });

  document.querySelectorAll('.js-delete').forEach(btn => {
    btn.addEventListener('click', () => {
      const tr = btn.closest('tr');
      const id = tr.dataset.id;
      openModal(
        'Delete Request',
        'Delete this certificate request permanently?',
        'Delete',
        'btn-danger',
        async () => {
          const r = await postAjax({ action:'delete', id });
          if (r.ok) {
            showToast(r.message, true);
            tr.remove(); // instant remove row
          } else showToast(r.message, false);
        }
      );
    });
  });

  // Bulk approve
  const bulkApproveBtn = document.getElementById('bulkApproveBtn');
  bulkApproveBtn.addEventListener('click', () => {
    const ids = getSelectedIds();
    if (ids.length === 0) return showToast('Select at least 1 request.', false);

    openModal(
      'Bulk Approve',
      `Approve ${ids.length} selected request(s)?`,
      'Approve All',
      'btn-ok',
      async () => {
        const r = await postAjax({ action:'bulkApprove', ids });
        if (r.ok) {
          showToast(r.message, true);
          setTimeout(()=> location.reload(), 500);
        } else showToast(r.message, false);
      }
    );
  });

</script>

</body>
</html>