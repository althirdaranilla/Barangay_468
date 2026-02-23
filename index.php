<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Barangay Information Management System</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <link rel="icon" href="favicon.ico" type="image/x-icon" />

  <!-- Government-style typography -->
  <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

  <!-- Perf: preload hero bg -->
  <link rel="preload" as="image" href="img/bg.png">

  <style>
    :root{
      --primary-dark:#132440;
      --accent:#3B9797;
      --accent-hover:#018790;
      --light-bg:#e9ecf5;
      --text:#1f2937;
      --muted:#6b7280;
    }

    /* ===== LOADER ===== */
    #loader{
      position:fixed;
      width:100%;
      height:100vh;
      background:var(--primary-dark);
      display:flex;
      justify-content:center;
      align-items:center;
      z-index:9999;
      color:#fff;
      font-size:2rem;
      font-weight:800;
      letter-spacing:0.5px;
      font-family: 'Inter', sans-serif;
    }

    /* ===== SCROLL BAR ===== */
    #progressBar{
      position:fixed;
      top:0;
      left:0;
      height:4px;
      background:var(--accent);
      width:0%;
      z-index:9999;
    }

    /* ===== GLOBAL ===== */
    body{
      font-family:'Inter', sans-serif;
      scroll-behavior:smooth;
      background:#fff;
      color:var(--text);
    }
    h1,h2,h3,h4,h5{
      font-family:'Merriweather', serif;
      letter-spacing:0.2px;
    }

    /* ===== NAVBAR ===== */
    .navbar-custom{
      background:var(--primary-dark) !important;
      transition: all .25s ease;
    }

    .navbar-custom .nav-link{
      color:#fff !important;
      margin-left:10px;
      font-weight:700;
      letter-spacing:0.3px;
      opacity:.95;
    }
    .navbar-custom .nav-link:hover{ text-decoration: underline; }

    .logo-img{
      width:70px;
      height:auto;
      object-fit:contain;
      background:transparent;
      transition: width .25s ease;
    }

    .navbar-toggler-icon{
      background-image:url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='white' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
    }
    .navbar-toggler{
      border-color: rgba(255,255,255,0.5);
    }

    /* Navbar shrink on scroll */
    .navbar-custom.nav-shrink{
      padding-top:.25rem !important;
      padding-bottom:.25rem !important;
      box-shadow: 0 10px 25px rgba(0,0,0,0.25);
    }
    .navbar-custom.nav-shrink .logo-img{ width:58px; }

    /* ===== BUTTON ===== */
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
      box-shadow:0 10px 20px rgba(0,0,0,0.25);
      color:#fff;
    }

    /* ===== HERO (subtle zoom parallax) ===== */
    .hero{
      height:100vh;
      display:flex;
      align-items:center;
      position:relative;
      color:#fff;
      overflow:hidden;
      background:#0b1220;
    }
    .hero-bg{
      position:absolute;
      inset:0;
      background:url('img/bg.png') no-repeat center center/cover;
      transform: scale(1.06);
      will-change: transform;
    }
    .hero::before{
      content:"";
      position:absolute;
      inset:0;
      background:rgba(19,36,64,0.65);
      pointer-events:none;
      z-index:1;
    }

    /* Government seal watermark overlay (add img/seal.png) */
    .hero::after{
      content:"";
      position:absolute;
      inset:0;
      background: url('img/seal.png') no-repeat right 6% bottom 10%;
      background-size: 260px;
      opacity:0.12;
      filter: grayscale(100%);
      pointer-events:none;
      z-index:2;
    }

    .hero-content{
      position:relative;
      z-index:3;
    }

    /* ===== SECTIONS ===== */
    .section{
      padding:70px 20px;
    }
    .section-light{ background:#ffffff; }
    .section-alt{ background:var(--light-bg); }

    .section-title{
      color:#334D94;
      font-weight:800;
      margin-bottom:18px;
    }
    .section-text{
      font-size:1em;
      color:#444;
      line-height:1.75;
      font-family:'Inter', sans-serif;
    }
    .img-soft{
      width:100%;
      border-radius:12px;
      box-shadow:0 10px 25px rgba(0,0,0,0.12);
    }

    /* ===== KEY COMPONENTS ===== */
    .component-grid{
      display:flex;
      justify-content:center;
      gap:40px;
      flex-wrap:wrap;
      margin-top:28px;
    }
    .component-item{
      width:220px;
      text-align:center;
      padding:16px 12px;
      border-radius:14px;
      transition: transform .25s ease, box-shadow .25s ease;
      background: rgba(255,255,255,0.55);
      backdrop-filter: blur(8px);
    }
    .component-item:hover{
      transform: translateY(-6px);
      box-shadow: 0 18px 30px rgba(0,0,0,0.12);
    }
    .component-item img{
      width:60px; height:60px;
    }

    /* ===== REPORT ===== */
    .report-summary h2{
      color:#334D94;
      font-weight:800;
    }

    /* ===== REVEAL (stagger) ===== */
    .reveal{
      opacity:0;
      transform: translateY(18px);
      transition: opacity .7s ease, transform .7s ease;
      will-change: opacity, transform;
    }
    .reveal.show{
      opacity:1;
      transform: translateY(0);
    }

    /* MOBILE */
    @media (max-width: 768px){
      .hero{ text-align:center; }
      .hero::after{
        background-position: center bottom 8%;
        background-size: 200px;
      }
    }
  </style>
</head>

<body>

  <div id="loader">Loading...</div>
  <div id="progressBar"></div>

  <!-- NAVBAR (UNCHANGED LINKS) -->
  <nav id="mainNav" class="navbar navbar-expand-md navbar-custom shadow-sm py-2">
    <div class="container">
      <!-- Brand can still scroll to top of this page -->
      <a class="navbar-brand d-flex align-items-center" href="#home">
        <img src="img/logo.png" alt="Logo" class="logo-img me-2" loading="lazy">
        <div class="brand-text">
          <span class="d-block text-white fw-bold">BARANGAY</span>
          <span class="d-block text-white small">INFORMATION MANAGEMENT SYSTEM</span>
        </div>
      </a>

      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
        <ul class="navbar-nav">
          <!-- DO NOT CHANGE: separate PHP pages -->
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
  <section id="home" class="hero">
    <div class="hero-bg" id="heroBg" aria-hidden="true"></div>

    <div class="container hero-content">
      <div class="row align-items-center">
        <div class="col-lg-7">
          <h1 class="display-5 fw-bold reveal" data-delay="0">Barangay Information Management System</h1>
          <p class="lead mt-3 reveal" data-delay="120">
            <strong>Barangay Information Management System</strong> makes things easier, connects everyone,
            and helps your community succeed.
          </p>
          <div class="reveal" data-delay="220">
            <a href="login.php" class="btn btn-orange btn-lg mt-2">LOGIN</a>
          </div>
          <div class="mt-4 small text-white-50 reveal" data-delay="320">
            Seal watermark file: <strong>img/seal.png</strong> (optional)
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- INTRO (IMAGE + TEXT) -->
  <section class="section section-light">
    <div class="container">
      <div class="row align-items-center g-5">
        <div class="col-lg-6 reveal" data-delay="0">
          <img src="img/overview.png" alt="Barangay System Overview" class="img-soft" loading="lazy">
        </div>
        <div class="col-lg-6 reveal" data-delay="120">
          <h2 class="section-title">Empowering Communities Through Technology</h2>
          <p class="section-text">
            The Barangay Information Management System helps streamline processes, reduce paperwork,
            and improve communication between residents and officials. With real-time data access,
            organized records, and digital services, the system boosts efficiency and promotes transparency
            at the grassroots level.
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- KEY COMPONENTS (ICONS + TEXT) -->
  <section class="section section-alt text-center">
    <div class="container">
      <h2 class="section-title reveal" data-delay="0">
        Barangay Information Management System Consists of Several Key Components and Initiatives
      </h2>

      <div class="component-grid reveal" data-delay="120">
        <div class="component-item">
          <img src="img/dashboard.png" alt="Dashboard" loading="lazy">
          <p class="mt-3 mb-0">Dashboard and Records Management</p>
        </div>

        <div class="component-item">
          <img src="img/residents.png" alt="Residents" loading="lazy">
          <p class="mt-3 mb-0">Resident Information & Services</p>
        </div>

        <div class="component-item">
          <img src="img/community.png" alt="Community" loading="lazy">
          <p class="mt-3 mb-0">Community Engagement Tools</p>
        </div>

        <div class="component-item">
          <img src="img/reports.png" alt="Reports" loading="lazy">
          <p class="mt-3 mb-0">Reports & Analytics</p>
        </div>
      </div>
    </div>
  </section>

  <!-- OUR SERVICES (TEXT) -->
  <section class="section section-light text-center">
    <div class="container">
      <h2 class="section-title reveal" data-delay="0" style="font-size:2em;">Our Services</h2>
      <p class="reveal" data-delay="120" style="font-size:1em; color:#555; max-width: 800px; margin:0 auto;">
        Our Barangay Information Management System offers fast and convenient services like incident reporting,
        certificate issuance, business permit processing, and barangay clearance requests—all done digitally to save time
        and reduce paperwork.
      </p>
    </div>
  </section>

  <!-- CERTIFICATE (IMAGE LEFT, TEXT RIGHT) -->
  <section class="section section-alt">
    <div class="container">
      <div class="row align-items-center g-5">
        <div class="col-lg-6 reveal" data-delay="0">
          <img src="img/certificate.png" alt="Certificate Request" class="img-soft" loading="lazy">
        </div>
        <div class="col-lg-6 reveal" data-delay="120">
          <h3 class="section-title">Certificate Request</h3>
          <p class="section-text">
            The Certificate Request facility in Barangay Information Management System (BIMS) enables citizens to apply
            effortlessly for different certificates like residency certificates, clearance certificates. Citizens are enabled
            to put forth their application for the requested certificates online from their platform through necessary
            information and attached documents. Request is approved and processed by barangay officers; they print and issue
            a digitally generated certificate. Residents can subsequently download the certificate or choose to retrieve a
            printed copy at the barangay office. This electronic system simplifies the request process, minimizing paperwork
            and waiting time, and making for efficient and transparent delivery of services to the people.
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- CLEARANCE (IMAGE RIGHT, TEXT LEFT) -->
  <section class="section section-light">
    <div class="container">
      <div class="row align-items-center g-5">
        <div class="col-lg-6 order-lg-2 reveal" data-delay="0">
          <img src="img/clearance.png" alt="Barangay Clearance" class="img-soft" loading="lazy">
        </div>
        <div class="col-lg-6 order-lg-1 reveal" data-delay="120">
          <h3 class="section-title">Barangay Clearance</h3>
          <p class="section-text">
            The Barangay Clearance module of the Barangay Information Management System (BIMS) allows residents to apply and
            secure barangay clearances promptly and easily. Residents can apply online by filling out their personal details
            and purpose of the clearance using the BMS platform. Barangay officials process the application and issue the
            clearance electronically upon verification. Residents can then opt to download the clearance or collect a printed
            copy at the barangay office. This process is simplified to decrease wait time, reduce paperwork, and enhance
            effective and clear delivery of services to the community and barangay staff.
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- BLOTTER (IMAGE LEFT, TEXT RIGHT) -->
  <section class="section section-alt">
    <div class="container">
      <div class="row align-items-center g-5">
        <div class="col-lg-6 reveal" data-delay="0">
          <img src="img/busin.png" alt="File Blotter" class="img-soft" loading="lazy">
        </div>
        <div class="col-lg-6 reveal" data-delay="120">
          <h3 class="section-title">File Blotter</h3>
          <p class="section-text">
            The File Blotter in the Barangay Information Management System (BIMS) is used to record and manage incidents,
            complaints, and disputes reported within the community. Through the BIMS platform, barangay officials can log
            detailed information about each case, including the type of incident, involved parties, and actions taken. This
            digital system ensures that all reports are securely stored, easily searchable, and properly tracked. It helps
            barangay officials respond promptly, monitor case progress, and maintain transparency. The File Blotter streamlines
            the documentation process, reduces manual errors, and supports fair and organized handling of community concerns.
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- REPORT SUMMARY -->
  <section class="section section-alt report-summary">
    <div class="container">
      <div class="text-center mb-4 reveal" data-delay="0">
        <h2 class="fw-bold">Report Summary</h2>
        <p class="text-muted">Visual insights and data trends based on barangay operations and activities.</p>
      </div>

      <div class="row justify-content-center reveal" data-delay="120">
        <div class="col-md-8 text-center">
          <img src="img/graph.png" alt="Barangay Report Graph" class="img-fluid rounded shadow" loading="lazy">
        </div>
      </div>
    </div>
  </section>

  <!-- ===== FOOTER (UNCHANGED) ===== -->
  <footer class="footer text-white pt-5 pb-4" style="background-color: #132440;">
    <div class="container text-md-left">
      <div class="row text-md-left">

        <div class="col-md-4 col-lg-4 col-xl-4 mx-auto mt-3">
          <h5 class="text-uppercase mb-4 font-weight-bold">Barangay System</h5>
          <p>Empowering communities with efficient and transparent digital services for better governance and connection.</p>
        </div>

        <div class="col-md-3 col-lg-2 col-xl-2 mx-auto mt-3">
          <h5 class="text-uppercase mb-4 font-weight-bold">Quick Links</h5>
          <p><a href="homepage.php" class="text-white" style="text-decoration: none;">Home</a></p>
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
          <p>© 2025 Barangay 468 Information Management System. All Rights Reserved.</p>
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
    // Loader
    window.addEventListener('load', function () {
      document.getElementById("loader").style.display = "none";
    });

    // Progress bar + navbar shrink + hero zoom parallax
    const nav = document.getElementById('mainNav');
    const heroBg = document.getElementById('heroBg');

    function onScroll(){
      const winScroll = document.documentElement.scrollTop || document.body.scrollTop;
      const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
      const scrolled = height ? (winScroll / height) * 100 : 0;
      document.getElementById("progressBar").style.width = scrolled + "%";

      // Navbar shrink
      if(winScroll > 40) nav.classList.add('nav-shrink');
      else nav.classList.remove('nav-shrink');

      // Subtle hero zoom parallax
      if(heroBg){
        const maxScroll = Math.min(winScroll, window.innerHeight);
        const t = maxScroll / window.innerHeight;   // 0..1
        const scale = 1.08 - (t * 0.06);            // 1.08 -> 1.02
        const y = t * 18;                           // slight translate
        heroBg.style.transform = `scale(${scale}) translateY(${y}px)`;
      }
    }
    window.addEventListener('scroll', onScroll, { passive:true });
    onScroll();

    // Smooth scroll only for same-page anchors (brand #home etc.)
    document.querySelectorAll('a[href^="#"]').forEach(a=>{
      a.addEventListener('click', (e)=>{
        const href = a.getAttribute('href');
        const target = document.querySelector(href);
        if(!target) return;
        e.preventDefault();
        target.scrollIntoView({ behavior:'smooth', block:'start' });
      });
    });

    // Scroll reveal with STAGGER
    const revealEls = document.querySelectorAll('.reveal');
    const revealObserver = new IntersectionObserver((entries)=>{
      entries.forEach(entry=>{
        if(!entry.isIntersecting) return;
        const el = entry.target;
        const delay = Number(el.getAttribute('data-delay') || 0);
        el.style.transitionDelay = `${delay}ms`;
        el.classList.add('show');
        revealObserver.unobserve(el);
      });
    }, { threshold: 0.15 });

    revealEls.forEach(el=>revealObserver.observe(el));
  </script>

</body>
</html>