<?php
if (!function_exists('__')) {
    require_once '../config/lang_helper.php';
}
?>
<header class="site-header">
  <div class="header-inner">
    <div class="header-logo">
      <img src="../assets/img/dtu_logo.jpg"
           alt="DTU Logo"
           class="header-logo-img"/>
      <div class="header-titles">
        <span class="am-title"><?= __('site_title') ?></span>
        <span class="en-title"><?= __('site_subtitle') ?></span>
      </div>
    </div>
    <div class="header-controls">
      <?php if (isset($_SESSION['emp_id'])): ?>
        <a href="change_password.php" class="ctrl-btn"><?= __('nav_change_password') ?></a>
        <a href="logout.php" class="ctrl-btn admin-login-btn"><?= __('nav_logout') ?></a>
      <?php else: ?>
        <a href="login.php" class="ctrl-btn admin-login-btn"><?= __('nav_login') ?></a>
      <?php endif; ?>
      <a href="switch_lang.php" class="ctrl-btn ctrl-btn-icon" title="Toggle Language" id="langToggle">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2"
             stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="2" y1="12" x2="22" y2="12"></line>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
        </svg>
      </a>
      <button id="themeToggle" class="ctrl-btn" title="Toggle Theme">
        <span id="themeIcon">🌙</span>
      </button>
    </div>
  </div>
  <div class="header-subtitle">
    <p><?= __('survey_title') ?></p>
    <p class="sub"><?= __('survey_subtitle') ?></p>
  </div>
</header>
