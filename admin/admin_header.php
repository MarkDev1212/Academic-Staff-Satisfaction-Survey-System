<?php
// Admin header — included at top of every admin page
// Requires lang_helper to already be loaded by the parent page.
if (!function_exists('__')) {
    require_once '../config/lang_helper.php';
}
?>
<div class="admin-topbar-lang">
  <a href="switch_lang.php" class="ctrl-btn ctrl-btn-icon" title="Toggle Language" id="langToggle">
    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
         fill="none" stroke="currentColor" stroke-width="2"
         stroke-linecap="round" stroke-linejoin="round">
      <circle cx="12" cy="12" r="10"></circle>
      <line x1="2" y1="12" x2="22" y2="12"></line>
      <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
    </svg>
  </a>
  <button id="themeToggle" class="ctrl-btn ctrl-btn-icon" title="Toggle Theme">
    <span id="themeIcon">🌙</span>
  </button>
</div>
