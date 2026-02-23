<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>About Us</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<!-- Premium Typography -->
<link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>

:root{
  --primary-dark:#132440;
  --accent:#3B9797;
  --accent-soft:rgba(59,151,151,0.15);
}

/* ===== GLOBAL ===== */
body{
  font-family:'Inter', sans-serif;
  background:#f4f6fb;
}

h1,h2,h3,h4,h5{
  font-family:'Merriweather', serif;
}

.blue-text{
  color:#334D94;
}

/* ===== NAVBAR ===== */
.navbar-custom{
  background-color:#132440!important;
  transition:.3s ease;
}

.navbar-custom .nav-link,
.navbar-custom .navbar-brand{
  color:#fff!important;
  font-weight:600;
}

.navbar-custom .nav-link:hover{
  text-decoration:underline;
}

.logo-img{
  width:70px;
}

/* ===== HERO ===== */
.hero{
  position:relative;
  background:url('img/bg.png') no-repeat center center/cover;
  padding:140px 0;
  color:white;
  overflow:hidden;
}

.hero::before{
  content:"";
  position:absolute;
  inset:0;
  background:linear-gradient(to bottom right, rgba(19,36,64,0.9), rgba(19,36,64,0.7));
}

.hero::after{
  content:"";
  position:absolute;
  inset:0;
  background:url('img/seal.png') no-repeat right 10% bottom 15%;
  background-size:260px;
  opacity:0.08;
  pointer-events:none;
}

.hero-content{
  position:relative;
  z-index:2;
}

/* ===== PREMIUM FEATURE SECTIONS ===== */
.premium-section{
  padding:50px 0;
}

.glass-box{
  background:rgba(255,255,255,0.85);
  backdrop-filter:blur(18px);
  border-radius:18px;
  padding:35px;
  box-shadow:0 25px 55px rgba(0,0,0,0.08);
  transition:all .4s ease;
}

.glass-box:hover{
  transform:translateY(-8px);
  box-shadow:0 35px 70px rgba(0,0,0,0.12);
}

.icon-image{
  width:90px;
  transition:transform .4s ease;
}

.glass-box:hover .icon-image{
  transform:scale(1.1);
}

/* ===== FADE STAGGER ===== */
.fade-ultra{
  opacity:0;
  transform:translateY(25px);
  transition:all .9s ease;
}

.fade-ultra.show{
  opacity:1;
  transform:translateY(0);
}

/* ===== FOOTER ===== */
.footer a:hover{
  color:#3B9797!important;
  text-decoration:underline;
}

.btn-orange{
      background-color:var(--accent);
      border:none;
      padding:8px 18px;
      font-weight:800;
      border-radius:10px;
      transition: background-color .3s ease, transform .2s ease, box-shadow .2s ease;
      color:#fff;
    }
    .btn-orange:hover{
      background-color:var(--accent-hover);
      transform: translateY(-2px);
      box-shadow:0 10px 20px rgba(36, 40, 84, 0.8);
      color:#fff;
    }

</style>
</head>

<body>

<!-- Navbar (UNCHANGED LINKS) -->
<nav class="navbar navbar-expand-md navbar-light navbar-custom shadow-sm">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="#">
      <img src="img/logo.png" alt="Logo" class="logo-img me-2">
      <div>
        <span class="d-block fw-bold text-white">BARANGAY</span>
        <span class="d-block small text-white">INFORMATION MANAGEMENT SYSTEM</span>
      </div>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link fw-semibold text-white" href="index.php">HOME</a></li>
        <li class="nav-item"><a class="nav-link fw-semibold text-white" href="about.php">ABOUT US</a></li>
        <li class="nav-item"><a class="nav-link fw-semibold text-white" href="contactUs.php">CONTACT US</a></li>
        <li class="nav-item ms-md-3 mt-2 mt-md-0">
          <a class="btn btn-orange text-white" href="login.php">LOGIN</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- HERO -->
<section class="hero text-center">
  <div class="container hero-content fade-ultra">
    <h1 class="display-5 fw-bold">About Us</h1>
    <p class="lead mt-3">
      <strong>Transforming Barangay Governance Through Innovation</strong>
    </p>
  </div>
</section>

<!-- FEATURES -->
<div class="container premium-section">

  <!-- Feature 1 -->
  <div class="row mb-4 fade-ultra">
    <div class="col-md-12">
      <div class="glass-box d-flex align-items-center gap-4">
        <img src="img/fast.png" class="icon-image">
        <div>
          <h5 class="blue-text">Fast and Convenient Access</h5>
          <p class="mb-0">
            The Barangay Management System allows residents to access certificates,
            permits, and complaint services through a unified digital platform.
          </p>
        </div>
      </div>
    </div>
  </div>

  <!-- Feature 2 -->
  <div class="row mb-4 fade-ultra">
    <div class="col-md-12">
      <div class="glass-box d-flex align-items-center gap-4">
        <img src="img/24.png" class="icon-image">
        <div>
          <h5 class="blue-text">24/7 Availability</h5>
          <p class="mb-0">
            Services are accessible anytime, ensuring residents can engage
            with barangay operations beyond traditional office hours.
          </p>
        </div>
      </div>
    </div>
  </div>

  <!-- Feature 3 -->
  <div class="row mb-4 fade-ultra">
    <div class="col-md-12">
      <div class="glass-box d-flex align-items-center gap-4">
        <img src="img/process.png" class="icon-image">
        <div>
          <h5 class="blue-text">Easy Clearance & Certificate Processing</h5>
          <p class="mb-0">
            Residents can request documents online, eliminating long queues
            and improving efficiency.
          </p>
        </div>
      </div>
    </div>
  </div>

  <!-- Feature 4 -->
  <div class="row mb-4 fade-ultra">
    <div class="col-md-12">
      <div class="glass-box d-flex align-items-center gap-4">
        <img src="img/annoucement.png" class="icon-image">
        <div>
          <h5 class="blue-text">Timely Barangay Announcements</h5>
          <p class="mb-0">
            Real-time updates keep residents informed about events,
            notices, and government initiatives.
          </p>
        </div>
      </div>
    </div>
  </div>

  <!-- Feature 5 -->
  <div class="row fade-ultra">
    <div class="col-md-12">
      <div class="glass-box d-flex align-items-center gap-4">
        <img src="img/complaint.png" class="icon-image">
        <div>
          <h5 class="blue-text">Transparent Complaint Handling</h5>
          <p class="mb-0">
            Residents can submit and track complaints digitally,
            promoting accountability and transparency.
          </p>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- FOOTER (UNCHANGED) -->
<footer class="footer text-white pt-5 pb-4" style="background-color: #132440;">
  <div class="container text-md-left">
    <div class="row text-md-left">
      <div class="col-md-4 mx-auto mt-3">
        <h5 class="text-uppercase mb-4 font-weight-bold">Barangay System</h5>
        <p>Empowering communities with efficient and transparent digital services for better governance and connection.</p>
      </div>

      <div class="col-md-3 mx-auto mt-3">
        <h5 class="text-uppercase mb-4 font-weight-bold">Quick Links</h5>
        <p><a href="index.php" class="text-white" style="text-decoration: none;">Home</a></p>
        <p><a href="about.php" class="text-white" style="text-decoration: none;">About Us</a></p>
        <p><a href="contactUs.php" class="text-white" style="text-decoration: none;">Contact</a></p>
      </div>

      <div class="col-md-4 mx-auto mt-3">
        <h5 class="text-uppercase mb-4 font-weight-bold">Contact</h5>
        <p><i class="fas fa-home me-2"></i> Barangay 468, Sampaloc, Manila</p>
        <p><i class="fas fa-envelope me-2"></i> onward468z46@gmail.com</p>
        <p><i class="fas fa-phone me-2"></i> 0286823982</p>
      </div>
    </div>

    <hr class="mb-4">

    <div class="text-center">
      © 2025 Barangay 468 Information Management System. All Rights Reserved.
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
const ultra=document.querySelectorAll('.fade-ultra');
const ultraObserver=new IntersectionObserver(entries=>{
  entries.forEach(entry=>{
    if(entry.isIntersecting){
      entry.target.classList.add('show');
      ultraObserver.unobserve(entry.target);
    }
  });
},{threshold:0.2});
ultra.forEach(el=>ultraObserver.observe(el));
</script>

</body>
</html>