<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact Us</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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

h1,h2,h4,h5{
  font-family:'Merriweather', serif;
}

.blue-text{
  color:#334D94;
}

/* ===== NAVBAR ===== */
.navbar-custom{
  background:var(--primary-dark)!important;
  transition:all .3s ease;
}

.navbar-custom .nav-link,
.navbar-custom .navbar-brand{
  color:#fff!important;
  font-weight:600;
}

.navbar-custom .nav-link:hover{
  text-decoration:underline;
}

.nav-shrink{
  padding-top:6px!important;
  padding-bottom:6px!important;
  box-shadow:0 15px 35px rgba(0,0,0,.3);
}

.logo-img{
  width:70px;
  transition:.3s;
}

.nav-shrink .logo-img{
  width:60px;
}

.navbar-toggler-icon{
  background-image:url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='white' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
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
  background:url('img/seal.png') no-repeat right 8% bottom 15%;
  background-size:280px;
  opacity:0.08;
  pointer-events:none;
}

.hero-content{
  position:relative;
  z-index:2;
  text-align:center;
}

/* ===== PREMIUM CARDS ===== */
.glass-card{
  background:rgba(255,255,255,0.85);
  backdrop-filter:blur(18px);
  border-radius:20px;
  padding:40px;
  box-shadow:0 30px 60px rgba(0,0,0,0.08);
  transition:all .4s ease;
}

.glass-card:hover{
  transform:translateY(-8px);
  box-shadow:0 40px 70px rgba(0,0,0,0.12);
}

.section-accent{
  width:70px;
  height:4px;
  background:var(--accent);
  border-radius:50px;
  margin-bottom:25px;
}

/* ===== ICON STYLE ===== */
.contact-icon{
  font-size:1.3rem;
  padding:12px;
  border-radius:50%;
  background:var(--accent-soft);
  color:var(--primary-dark);
  margin-right:12px;
  transition:all .3s ease;
}

.contact-icon:hover{
  transform:scale(1.15);
  background:rgba(59,151,151,0.25);
  box-shadow:0 0 20px rgba(59,151,151,0.5);
}

/* ===== MAP PREMIUM ===== */
.map-wrapper{
  overflow:hidden;
  border-radius:20px;
  box-shadow:0 30px 60px rgba(0,0,0,0.08);
}

.map-wrapper iframe{
  width:100%;
  height:420px;
  border:0;
  transition:transform .6s ease;
}

.map-wrapper:hover iframe{
  transform:scale(1.03);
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

<!-- NAVBAR -->
<nav id="mainNav" class="navbar navbar-expand-md navbar-custom shadow-sm py-2">
<div class="container">
  <a class="navbar-brand d-flex align-items-center" href="index.php">
    <img src="img/logo.png" class="logo-img me-2">
    <div>
      <span class="d-block fw-bold">BARANGAY</span>
      <span class="d-block small">INFORMATION MANAGEMENT SYSTEM</span>
    </div>
  </a>

  <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
    <span class="navbar-toggler-icon"></span>
  </button>

  <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
    <ul class="navbar-nav">
      <li class="nav-item"><a class="nav-link" href="index.php">HOME</a></li>
      <li class="nav-item"><a class="nav-link" href="about.php">ABOUT US</a></li>
      <li class="nav-item"><a class="nav-link" href="contactUs.php">CONTACT US</a></li>
      <li class="nav-item ms-md-3 mt-2 mt-md-0">
        <a class="btn btn-orange" href="login.php">LOGIN</a>
      </li>
    </ul>
  </div>
</div>
</nav>

<!-- HERO -->
<section class="hero">
<div class="container hero-content fade-ultra">
  <h1 class="display-5 fw-bold">Contact Us</h1>
  <p class="lead mt-3">
    <strong>Reach Out and Let’s Elevate Barangay Governance Together</strong>
  </p>
</div>
</section>

<!-- CONTENT -->
<div class="container my-5">
  <div class="row g-5">

    <!-- CONTACT INFO -->
    <div class="col-md-6 fade-ultra">
      <div class="glass-card">

        <div class="section-accent"></div>

        <h2 class="blue-text mb-3">
          Barangay Information Management System (BIMS)
        </h2>

        <p class="mb-4">
          We value transparency, accessibility, and efficiency. If you have any
          inquiries or require assistance, our team is ready to support you.
        </p>

        <h5 class="blue-text mb-4">Official Contact Information</h5>

        <p><i class="fas fa-map-marker-alt contact-icon"></i>
        Barangay 468, Sampaloc, Manila, Metro Manila</p>

        <p><i class="fas fa-phone contact-icon"></i>
        0286823982</p>

        <p><i class="fas fa-envelope contact-icon"></i>
        onward468z46@gmail.com</p>

        <p><i class="fas fa-clock contact-icon"></i>
        Monday – Friday: 8:00 AM – 5:00 PM</p>

      </div>
    </div>

    <!-- MAP -->
    <div class="col-md-6 fade-ultra">
      <div class="map-wrapper">
        <iframe 
          src="https://www.google.com/maps/embed?pb=!4v1767610789062!6m8!1m7!1s2uM77A1pkY5pbd6k33sd4A!2m2!1d14.6070647755383!2d120.987571768974!3f147.17724253750146!4f-13.59450317540535!5f0.7820865974627469"
          loading="lazy">
        </iframe>
      </div>
    </div>

  </div>
</div>

<!-- FOOTER (UNCHANGED) -->
<footer class="footer text-white pt-5 pb-4 mt-5" style="background-color: #132440;">
  <div class="container text-md-left">
    <div class="row text-md-left">

      <div class="col-md-4 col-lg-4 col-xl-4 mx-auto mt-3">
        <h5 class="text-uppercase mb-4 font-weight-bold">Barangay System</h5>
        <p>Empowering communities with efficient and transparent digital services for better governance and connection.</p>
      </div>

      <div class="col-md-3 col-lg-2 col-xl-2 mx-auto mt-3">
        <h5 class="text-uppercase mb-4 font-weight-bold">Quick Links</h5>
        <p><a href="index.php" class="text-white" style="text-decoration: none;">Home</a></p>
        <p><a href="about.php" class="text-white" style="text-decoration: none;">About Us</a></p>
        <p><a href="contactUs.php" class="text-white" style="text-decoration: none;">Contact</a></p>
      </div>

      <div class="col-md-4 col-lg-3 col-xl-3 mx-auto mt-3">
        <h5 class="text-uppercase mb-4 font-weight-bold">Contact</h5>
        <p><i class="fas fa-home me-2"></i> Barangay 468, Sampaloc, Manila, Metro Manila</p>
        <p><i class="fas fa-envelope me-2"></i> onward468z46@gmail.com</p>
        <p><i class="fas fa-phone me-2"></i> 0286823982</p>
      </div>

    </div>

    <hr class="mb-4">

    <div class="row align-items-center">
      <div class="col-md-7 col-lg-8">
        <p>© 2025 Barangay 468 Infomation Management System. All Rights Reserved.</p>
      </div>

      <div class="col-md-5 col-lg-4">
        <div class="text-center text-md-end">
          <a href="#" class="text-white me-2"><i class="fab fa-facebook-f"></i></a>
          <a href="#" class="text-white me-2"><i class="fab fa-twitter"></i></a>
          <a href="#" class="text-white me-2"><i class="fab fa-instagram"></i></a>
        </div>
      </div>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Navbar shrink
window.addEventListener('scroll',function(){
  const nav=document.getElementById('mainNav');
  if(window.scrollY>40){nav.classList.add('nav-shrink');}
  else{nav.classList.remove('nav-shrink');}
});

// Ultra fade reveal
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