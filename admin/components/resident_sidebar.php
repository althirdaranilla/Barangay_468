<?php
require_once __DIR__ . "/getIcon.php";

/*
  Resident pages should set:
  $_SESSION['active_page'] =
    'dashboard' | 'request_documents' | 'request_blotter' | 'manage_requests'
*/
$active_page = $_SESSION['active_page'] ?? 'dashboard';

$nav_items = [
  [
    'name' => 'Dashboard',
    'icon' => 'dashboard',
    'url'  => 'Dashboard.php',
    'active' => ($active_page === 'dashboard'),
    'expandable' => false,
    'submenu' => []
  ],
  [
    'name' => 'Request Documents',
    'icon' => 'documents',
    'url'  => 'RequestDocuments.php',
    'active' => ($active_page === 'request_documents'),
    'expandable' => false,
    'submenu' => []
  ],
  [
    'name' => 'Request Blotter',
    'icon' => 'blotter',
    'url'  => 'BlotterRequest.php',
    'active' => ($active_page === 'request_blotter'),
    'expandable' => false,
    'submenu' => []
  ],
  [
    'name' => 'Manage Requests',
    'icon' => 'reports',
    'url'  => 'ManageRequests.php',
    'active' => ($active_page === 'manage_requests'),
    'expandable' => false,
    'submenu' => []
  ],
];
?>

<style>
html, body { margin:0; padding:0; }

/* ===== SIDEBAR ===== */
.res-sidebar{
  position:fixed; top:0; left:0;
  width:280px; height:100vh;
  background: linear-gradient(180deg,#1e3c72,#2a5298);
  overflow-y:auto;
  z-index:9999;
  transition: width .25s ease, transform .25s ease;
  box-shadow: 4px 0 20px rgba(0,0,0,.15);
}

/* collapse */
.res-sidebar.collapsed{ width:85px; }
.res-sidebar.collapsed .brand-text,
.res-sidebar.collapsed .res-nav-link span,
.res-sidebar.collapsed .brand-divider { display:none; }
.res-sidebar.collapsed .res-nav-link{ justify-content:center; }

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
  width:60px;
  height:60px;
  border-radius:50%;
  background:#fff;
  display:flex;
  align-items:center;
  justify-content:center;
  box-shadow:0 6px 18px rgba(0,0,0,0.25);
  flex:0 0 40px;
}

.res-logo-img{
  width:66px;       /* fixed */
  height:66px;      /* fixed */
  max-width:none;   /* prevents auto shrinking */
  max-height:none;
  object-fit:contain;
  border-radius:50%;
  display:block;
  transform: translateY(1px);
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
.res-nav-menu{ list-style:none; padding:0; margin:0; }
.res-nav-menu li{ list-style:none; }

.res-nav-link{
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
.res-nav-link:hover{
  background:rgba(255,255,255,.14);
  transform:translateX(3px);
}
.res-nav-link.active{
  background:#fff;
  color:#1e3c72;
  border-left-color:#ffcc00;
  font-weight:900;
}

.res-nav-icon{
  width:22px; height:22px;
  display:flex; align-items:center; justify-content:center;
  flex:0 0 22px;
}
.res-nav-icon svg{ width:100%; height:100%; }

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
  .res-sidebar{ transform:translateX(-100%); }
  .res-sidebar.mobile-open{ transform:translateX(0); }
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

/* ===== Dark mode ===== */
body.dark-mode{ background:#0b1220; color:#e5e7eb; }
body.dark-mode .res-sidebar{ background: linear-gradient(180deg,#0b1220,#111827); }
body.dark-mode .logout-box{ background:#1e293b; color:#fff; }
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

<div class="res-sidebar" id="sidebar">
  <button class="sidebar-toggle" id="sidebarToggle" title="Toggle Sidebar">☰</button>

  <div class="brand">
    <div class="logo-wrap">
      <img src="../img/logo.png" alt="Barangay Logo" class="res-logo-img">
    </div>
    <div class="brand-text">
      Barangay System<br>Resident Panel
    </div>
  </div>
  <div class="brand-divider"></div>

  <ul class="res-nav-menu">
    <?php foreach ($nav_items as $item): ?>
      <li>
        <a href="<?= $item['url'] ?>"
           class="res-nav-link <?= $item['active'] ? 'active' : '' ?>">
          <div class="res-nav-icon"><?= getIcon($item['icon']) ?></div>
          <span><?= $item['name'] ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="sidebar-actions">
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

  // Close modal when clicking outside
  document.getElementById("logoutModal").addEventListener("click", function(e){
    if (e.target === this) closeLogoutModal();
  });
});
</script>