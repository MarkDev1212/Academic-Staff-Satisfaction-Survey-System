<?php
session_start();
require_once '../config/lang_helper.php';
if (isset($_SESSION['admin_id'])) { header('Location: ../admin/dashboard.php'); exit; }
if (isset($_SESSION['emp_id']))   { header('Location: employee_home.php'); exit; }
?>
<!DOCTYPE html>
<html lang="<?= currentLang() ?>" dir="ltr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= __('site_title') ?> — Survey</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body class="hero-body">

<div class="hero-section">

  <nav class="hero-nav">
    <div class="hero-nav-brand">
      <div class="hero-logo-circle">DTU</div>
      <div class="hero-nav-titles">
        <span class="hero-brand-main">DTU</span>
        <span class="hero-brand-sub">Survey</span>
      </div>
    </div>

    <div class="hero-nav-right">
      <!-- Globe → server-side language switch -->
      <a href="switch_lang.php" class="hero-ctrl-btn hero-ctrl-icon" title="Toggle Language" id="langToggle">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2"
             stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="2" y1="12" x2="22" y2="12"></line>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
        </svg>
      </a>
      <button id="themeToggle" class="hero-ctrl-btn hero-ctrl-icon" title="Toggle Theme">
        <span id="themeIcon">🌙</span>
      </button>
      <a href="login.php" class="hero-login-btn"><?= __('nav_login') ?></a>
    </div>
  </nav>

  <div class="hero-center">
    <div class="hero-gold-label"><?= __('hero_university') ?></div>

    <h1 class="hero-main-title">
      <?= nl2br(htmlspecialchars(__('hero_title'))) ?>
    </h1>

    <p class="hero-quote"><?= htmlspecialchars(__('hero_quote')) ?></p>

    <div class="hero-btn-row">
      <a href="login.php" class="hero-btn-solid"><?= __('hero_get_started') ?></a>
      <a href="login.php" class="hero-btn-outline"><?= __('hero_about') ?></a>
    </div>
  </div>

  <div class="hero-scroll-hint">
    <span><?= __('hero_scroll') ?></span>
    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
         fill="none" stroke="currentColor" stroke-width="2"
         stroke-linecap="round" stroke-linejoin="round">
      <polyline points="6 9 12 15 18 9"></polyline>
    </svg>
  </div>

</div>

<script src="../assets/js/main.js"></script>
</body>
</html>
