<?php
session_start();
if (isset($_SESSION['admin_id'])) { header('Location: ../admin/dashboard.php'); exit; }
if (isset($_SESSION['emp_id']))   { header('Location: employee_home.php'); exit; }
?>
<!DOCTYPE html>
<html lang="am" dir="ltr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>DTU Academic Staff Satisfaction Survey</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body class="hero-body">

<div class="hero-section">

  <!-- ══ TRANSPARENT NAV (matches Image 1 top bar) ══ -->
  <nav class="hero-nav">
    <!-- Left: Logo + name -->
    <div class="hero-nav-brand">
      <div class="hero-logo-circle">DTU</div>
      <div class="hero-nav-titles">
        <span class="hero-brand-main">DTU</span>
        <span class="hero-brand-sub am">Survey</span>
        <span class="hero-brand-sub en" style="display:none;">Survey</span>
      </div>
    </div>

    <!-- Right: toggles + Login button -->
    <div class="hero-nav-right">
      <button id="langToggle" class="hero-ctrl-btn hero-ctrl-icon" title="Toggle Language">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2"
             stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="2" y1="12" x2="22" y2="12"></line>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
        </svg>
      </button>
      <button id="themeToggle" class="hero-ctrl-btn hero-ctrl-icon" title="Toggle Theme">
        <span id="themeIcon">🌙</span>
      </button>
      <a href="login.php" class="hero-login-btn">
        <span class="am">ግባ</span>
        <span class="en" style="display:none;">Login</span>
      </a>
    </div>
  </nav>

  <!-- ══ CENTER HERO CONTENT (matches Image 1 layout) ══ -->
  <div class="hero-center">

    <!-- Gold label pill -->
    <div class="hero-gold-label">DEBRE TABOR UNIVERSITY</div>

    <!-- Main title -->
    <h1 class="hero-main-title">
      <span class="am">Academic Staff Satisfaction<br>Survey System</span>
      <span class="en" style="display:none;">Academic Staff Satisfaction<br>Survey System</span>
    </h1>

    <!-- Italic quote -->
    <p class="hero-quote">
      "We have a historical duty to answer Tewodros's quest for knowledge!"
    </p>

    <!-- Two side-by-side buttons -->
    <div class="hero-btn-row">
      <a href="login.php" class="hero-btn-solid">
        <span class="am">ጀምር</span>
        <span class="en" style="display:none;">Get Started</span>
      </a>
      <a href="login.php" class="hero-btn-outline">
        <span class="am">ስለ እኛ</span>
        <span class="en" style="display:none;">About Us </span>
      </a>
    </div>

  </div>

  <!-- ══ SCROLL HINT ══ -->
  <div class="hero-scroll-hint">
    <span>SCROLL</span>
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
         fill="none" stroke="currentColor" stroke-width="2"
         stroke-linecap="round" stroke-linejoin="round">
      <polyline points="6 9 12 15 18 9"></polyline>
    </svg>
  </div>

</div><!-- /hero-section -->

<script src="../assets/js/main.js"></script>
</body>
</html>
