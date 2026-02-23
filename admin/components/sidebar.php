<?php
require_once __DIR__ . "/getIcon.php";
$active_page = $_SESSION['active_page'] ?? '';

$nav_items = [
    [
        'name' => 'Dashboard',
        'icon' => 'dashboard',
        'url' => 'Dashboard.php',
        'active' => $active_page == "dashboard",
        'expandable' => false,
        'submenu' => []
    ],
    [
        'name' => 'Brgy. Officials and Staffs',
        'icon' => 'users',
        'url' => '',
        'active' => $active_page == "officials" || $active_page == "staff",
        'expandable' => true,
        'submenu' => [
            ['name'=>'Manage Officials','url'=>'ManageOfficials.php'],
            ['name'=>'Manage Staffs','url'=>'ManageStaffs.php'],
        ]
    ],
    [
        'name' => 'Documents',
        'icon' => 'documents',
        'url' => '',
        'active' => $active_page == "clearance" || $active_page == "permit" || $active_page == "certificate",
        'expandable' => true,
        'submenu' => [
            ['name'=>'Manage Clearance Request','url'=>'ClearanceRequest.php'],
            ['name'=>'Manage Certificate Request','url'=>'CertificateRequest.php'],
            // ['name'=>'Manage Business Permit Request','url'=>'BusinessPermitRequest.php'],
        ]
    ],
    [
        'name' => 'Blotter Records',
        'icon' => 'blotter',
        'url' => '',
        'active' => ($active_page == "blotter" || $active_page == "blotter_requests"),
        'expandable' => true,
        'submenu' => [
            ['name'=>'Manage Blotter','url'=>'ManageBlotter.php'],
            ['name'=>'Manage Blotter Requests','url'=>'BlotterRequests.php'],
        ]
    ],
    [
        'name' => 'Residents',
        'icon' => 'residents',
        'url' => 'Residents.php',
        'active' => $active_page == "residents",
        'expandable' => false,
        'submenu' => []
    ],
    [
        'name' => 'Households',
        'icon' => 'households',
        'url' => 'Households.php',
        'active' => $active_page == "household",
        'expandable' => false,
        'submenu' => []
    ],
    [
        'name' => 'Activity Logs',
        'icon' => 'logs',
        'url' => 'AuditLogs.php',
        'active' => $active_page == "audit",
        'expandable' => false,
        'submenu' => []
    ],
    [
        'name' => 'Announcements',
        'icon' => 'announcements',
        'url' => 'Announcements.php',
        'active' => $active_page == "announcements",
        'expandable' => false,
        'submenu' => []
    ],
    [
        'name' => 'Reports',
        'icon' => 'reports',
        'url' => '',
        'active' => $active_page == "clearanceReport" || $active_page == "certificateReport" || $active_page == "blotterReport",
        'expandable' => true,
        'submenu' => [
            ['name'=>'Population Report','url'=>'managePopulationIssuance.php'],
            ['name'=>'Clearance Issuance','url'=>'manageClearanceIssuance.php'],
            ['name'=>'Certificate Issuance','url'=>'manageCertificateIssuance.php'],
            ['name'=>'Blotter Report','url'=>'blotterReport.php'],
        ]
    ],
];
?>

<style>
html, body { margin:0; padding:0; }

/* ===== SIDEBAR ===== */
.admin-sidebar{
  position:fixed; top:0; left:0;
  width:280px; height:100vh;
  background: linear-gradient(180deg,#1e3c72,#2a5298);
  overflow-y:auto;
  z-index:9999;
  transition: width .25s ease, transform .25s ease;
  box-shadow: 4px 0 20px rgba(0,0,0,.15);
}

/* collapse */
.admin-sidebar.collapsed{ width:85px; }
.admin-sidebar.collapsed .brand-text,
.admin-sidebar.collapsed .admin-nav-link span,
.admin-sidebar.collapsed .admin-dropdown-icon,
.admin-sidebar.collapsed .admin-submenu,
.admin-sidebar.collapsed .brand-divider { display:none; }
.admin-sidebar.collapsed .admin-nav-link{ justify-content:center; }

/* toggle btn */
.sidebar-toggle{
  position:absolute;
  top:18px;
  right:-15px;
  width:32px;height:32px;
  border:none;border-radius:50%;
  background:#fff;
  cursor:pointer;
  box-shadow:0 4px 10px rgba(0,0,0,.25);
  display:flex;align-items:center;justify-content:center;
  font-weight:900;
}

/* BRAND (logo left, text right) */
.brand{
  display:flex;
  align-items:center;
  gap:12px;
  padding:14px 16px 10px 16px;
}

.logo-wrap{
  width:64px; height:64px;
  border-radius:50%;
  background:#fff;
  display:flex;
  align-items:center;
  justify-content:center;
  box-shadow:0 6px 18px rgba(0,0,0,0.25);
  overflow:hidden;
  flex:0 0 64px;
}

.admin-logo-img{
  width:105%;
  height:105%;
  object-fit:contain;
  border-radius:50%;
  display:block;
}

.brand-text{
  color:#fff;
  font-weight:900;
  font-size:13px;
  line-height:1.15;
}

.brand-divider{
  margin: 6px 16px 14px 16px;
  border-bottom: 1px solid rgba(255,255,255,0.25);
}

/* Menu */
.admin-nav-menu{ list-style:none; padding:0; margin:0; }
.admin-nav-menu li{ list-style:none; }

.admin-nav-link{
  display:flex; align-items:center;
  gap:14px;
  padding:12px 18px;
  color:rgba(255,255,255,.92);
  text-decoration:none;
  border-left:3px solid transparent;
  transition:.2s ease;
  cursor:pointer;
  position:relative;
}
.admin-nav-link:hover{
  background:rgba(255,255,255,.14);
  transform:translateX(3px);
}
.admin-nav-link.active{
  background:#fff;
  color:#1e3c72;
  border-left-color:#ffcc00;
  font-weight:900;
}

.admin-nav-icon{
  width:22px; height:22px;
  display:flex; align-items:center; justify-content:center;
  flex:0 0 22px;
}
.admin-nav-icon svg{ width:100%; height:100%; }

/* dropdown caret */
.admin-dropdown-icon{
  margin-left:auto;
  width:18px;height:18px;
  transition: transform .25s ease;
  opacity:.9;
}
.admin-nav-link.expanded .admin-dropdown-icon{ transform:rotate(180deg); }

/* submenu (clickable + not cut) */
.admin-submenu{
  max-height:0;
  overflow:hidden;
  transition:max-height .28s ease;
  background:rgba(0,0,0,.14);
}
.admin-submenu.expanded{
  max-height: 1400px;
  overflow: visible;
}

.admin-submenu-item{
  display:flex; align-items:center;
  gap:10px;
  padding:10px 18px 10px 52px;
  color:rgba(255,255,255,.90);
  text-decoration:none;
  font-size:14px;
  border-left:3px solid transparent;
  transition:.2s ease;
}
.admin-submenu-item:hover{
  background:rgba(255,255,255,.14);
  border-left-color:rgba(255,255,255,.6);
}

/* ✅ Fix: tiny bullet (prevents "huge white dot") */
.submenu-bullet{
  width:10px;height:10px; flex:0 0 10px;
  opacity:.9;
}

/* footer actions */
.sidebar-actions{
  position: sticky;
  bottom: 0;
  padding: 12px 12px 16px;
  background: linear-gradient(180deg, rgba(0,0,0,0) 0%, rgba(0,0,0,.20) 35%, rgba(0,0,0,.25) 100%);
}

.action-btn{
  width:100%;
  border:none;
  border-radius:10px;
  padding:10px 12px;
  cursor:pointer;
  font-weight:900;
  margin-top:10px;
  transition:.15s ease;
}
.action-btn.dark{ background:rgba(255,255,255,.12); color:#fff; }
.action-btn.logout{ background:rgba(231,76,60,.92); color:#fff; }
.action-btn:hover{ transform: translateY(-1px); }

/* mobile overlay */
.sidebar-overlay{
  display:none;
  position:fixed;top:0;left:0;width:100%;height:100%;
  background:rgba(0,0,0,.45);
  z-index:9000;
}
@media(max-width:768px){
  .admin-sidebar{ transform:translateX(-100%); }
  .admin-sidebar.mobile-open{ transform:translateX(0); }
  .sidebar-overlay.active{ display:block; }
}

/* ===== Logout Modal ===== */
.logout-modal{
  display:none;
  position:fixed;
  inset:0;
  background:rgba(0,0,0,.5);
  backdrop-filter:blur(5px);
  z-index:12000;
  justify-content:center;
  align-items:center;
}
.logout-box{
  background:#fff;
  padding:30px;
  border-radius:16px;
  width:90%;
  max-width:420px;
  text-align:center;
  box-shadow:0 10px 40px rgba(0,0,0,.25);
  animation:pop .25s ease;
}
@keyframes pop{
  from{transform:scale(.92);opacity:0;}
  to{transform:scale(1);opacity:1;}
}
.logout-actions{
  margin-top:20px;
  display:flex;
  gap:12px;
  justify-content:center;
}
.confirm-btn{
  background:#e74c3c;
  color:#fff;
  border:none;
  padding:10px 18px;
  border-radius:10px;
  font-weight:900;
  cursor:pointer;
}
.cancel-btn{
  background:#9ca3af;
  color:#fff;
  border:none;
  padding:10px 18px;
  border-radius:10px;
  font-weight:900;
  cursor:pointer;
}
.confirm-btn:hover{ background:#c0392b; }
.cancel-btn:hover{ background:#6b7280; }

/* ===== Dark mode (also affects dashboard containers if present) ===== */
body.dark-mode{ background:#0b1220; color:#e5e7eb; }
body.dark-mode .admin-sidebar{ background: linear-gradient(180deg,#0b1220,#111827); }

body.dark-mode .main-content,
body.dark-mode .header,
body.dark-mode .dashboard-section,
body.dark-mode .stat-card{
  background:#0f172a !important;
  color:#e5e7eb !important;
}
body.dark-mode .header{ border:1px solid rgba(255,255,255,.06); }
body.dark-mode .section-title,
body.dark-mode .stat-title{ color:#cbd5e1 !important; }

body.dark-mode .logout-box{
  background:#1e293b;
  color:#fff;
}
</style>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Logout Modal -->
<div id="logoutModal" class="logout-modal">
  <div class="logout-box">
    <h3 style="margin:0 0 10px;">Confirm Logout</h3>
    <p style="margin:0 0 0; opacity:.9;">Are you sure you want to log out?</p>
    <div class="logout-actions">
      <button class="confirm-btn" onclick="confirmLogout()">Yes, Log out</button>
      <button class="cancel-btn" onclick="closeLogoutModal()">Cancel</button>
    </div>
  </div>
</div>

<div class="admin-sidebar" id="sidebar">
  <button class="sidebar-toggle" id="sidebarToggle" title="Toggle Sidebar">☰</button>

  <div class="brand">
    <div class="logo-wrap">
      <img src="../img/logo2.png" alt="Barangay Logo" class="admin-logo-img">
    </div>
    <div class="brand-text">
      Barangay System<br>Admin Panel
    </div>
  </div>
  <div class="brand-divider"></div>

  <ul class="admin-nav-menu">
    <?php foreach ($nav_items as $item): ?>
      <li class="admin-nav-item">
        <a href="<?= $item['url'] ?: 'javascript:void(0);' ?>"
           class="admin-nav-link <?= $item['expandable'] ? 'expandable' : '' ?> <?= $item['active'] ? 'active' : '' ?>">
          <div class="admin-nav-icon"><?= getIcon($item['icon']) ?></div>
          <span><?= $item['name'] ?></span>

          <?php if ($item['expandable']): ?>
            <div class="admin-dropdown-icon">
              <svg viewBox="0 0 24 24" fill="currentColor"><path d="M7 10l5 5 5-5z"/></svg>
            </div>
          <?php endif; ?>
        </a>

        <?php if (!empty($item['submenu'])): ?>
          <ul class="admin-submenu <?= $item['active'] ? 'expanded' : '' ?>">
            <?php foreach ($item['submenu'] as $sub): ?>
              <li>
                <a href="<?= $sub['url'] ?>" class="admin-submenu-item">
                  <svg class="submenu-bullet" viewBox="0 0 10 10" fill="currentColor" aria-hidden="true">
                    <circle cx="5" cy="5" r="3"></circle>
                  </svg>
                  <span><?= $sub['name'] ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="sidebar-actions">
    <button class="action-btn dark" id="darkToggle">🌙 Toggle Dark Mode</button>
    <button class="action-btn logout" onclick="showLogoutModal()">Log out</button>
  </div>
</div>

<script>
function showLogoutModal(){
  document.getElementById('logoutModal').style.display = 'flex';
}
function closeLogoutModal(){
  document.getElementById('logoutModal').style.display = 'none';
}
function confirmLogout(){
  window.location.href = '../logout.php';
}

document.addEventListener("DOMContentLoaded", function () {
  const sidebar  = document.getElementById("sidebar");
  const toggleBtn = document.getElementById("sidebarToggle");
  const overlay  = document.getElementById("sidebarOverlay");
  const darkBtn  = document.getElementById("darkToggle");

  // Restore dark mode
  if (localStorage.getItem("darkMode") === "enabled") {
    document.body.classList.add("dark-mode");
  }

  darkBtn.addEventListener("click", function(){
    document.body.classList.toggle("dark-mode");
    localStorage.setItem(
      "darkMode",
      document.body.classList.contains("dark-mode") ? "enabled" : "disabled"
    );
  });

  // Toggle collapse / mobile open
  toggleBtn.addEventListener("click", function(){
    if (window.innerWidth <= 768) {
      sidebar.classList.toggle("mobile-open");
      overlay.classList.toggle("active");
    } else {
      sidebar.classList.toggle("collapsed");
    }
  });

  overlay.addEventListener("click", function(){
    sidebar.classList.remove("mobile-open");
    overlay.classList.remove("active");
  });

  // Dropdown toggle + auto-close other dropdowns
  document.querySelectorAll(".admin-nav-link.expandable").forEach(link => {
    link.addEventListener("click", function (e) {
      e.preventDefault();

      const currentSubmenu = this.parentElement.querySelector(".admin-submenu");
      if (!currentSubmenu) return;

      document.querySelectorAll(".admin-submenu").forEach(sm => {
        if (sm !== currentSubmenu) sm.classList.remove("expanded");
      });
      document.querySelectorAll(".admin-nav-link.expandable").forEach(lk => {
        if (lk !== this) lk.classList.remove("expanded");
      });

      currentSubmenu.classList.toggle("expanded");
      this.classList.toggle("expanded");
    });
  });

  // Close modal when clicking outside the box
  document.getElementById("logoutModal").addEventListener("click", function(e){
    if (e.target === this) closeLogoutModal();
  });
});
</script>

