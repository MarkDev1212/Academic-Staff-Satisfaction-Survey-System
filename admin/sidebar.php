<?php
if (!function_exists('__')) { require_once '../config/lang_helper.php'; }
$currentPage = basename($_SERVER['PHP_SELF']);
function sidebarLink(string $href, string $icon, string $labelKey, string $current): void {
    $active = (basename($href) === $current) ? ' active' : '';
    $label  = htmlspecialchars(__($labelKey));
    echo "<a href='{$href}' class='sidebar-link{$active}'>
            <span class='sidebar-icon'>{$icon}</span>
            <span class='sidebar-label'>{$label}</span>
          </a>";
}
?>
<aside class="admin-sidebar">
  <div class="sidebar-brand">
    <img src="../assets/img/dtu_logo.jpg"
         alt="DTU Logo"
         class="sidebar-logo-img"
         onerror="this.style.display='none';this.nextElementSibling.style.display='flex'"/>
    <div class="sidebar-logo" style="display:none;">DTU</div>
    <span class="sidebar-brand-text"><?= __('sidebar_brand') ?></span>
  </div>
  <nav class="sidebar-nav">
    <?php sidebarLink('dashboard.php',    '&#9783;',  'sidebar_dashboard',   $currentPage); ?>
    <?php sidebarLink('import_logic.php', '&#128229;','sidebar_import',      $currentPage); ?>
    <?php sidebarLink('comments.php',     '&#128172;','sidebar_comments',    $currentPage); ?>
    <?php sidebarLink('export_pdf.php',   '&#128196;','sidebar_export_pdf',  $currentPage); ?>
    <?php sidebarLink('?export=csv',      '&#128190;','sidebar_export_csv',  ''); ?>
  </nav>
  <div class="sidebar-footer">
    <a href="logout.php" class="sidebar-link sidebar-logout">
      <span class="sidebar-icon">&#128682;</span>
      <span class="sidebar-label"><?= __('sidebar_logout') ?></span>
    </a>
  </div>
</aside>
