<?php
session_start();
require_once '../config/config.php';
require_once '../config/lang_helper.php';

if (isset($_SESSION['admin_id'])) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, password FROM admins WHERE username = :u");
        $stmt->execute([':u' => $username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_user'] = $username;
            header('Location: dashboard.php');
            exit;
        }
    }
    $error = __('login_error');
}
?>
<!DOCTYPE html>
<html lang="<?= currentLang() ?>">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= __('admin_login_title') ?> - DTU Survey</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<div class="login-controls">
  <span></span>
  <div class="login-controls-right">
    <a href="switch_lang.php" class="ctrl-btn ctrl-btn-icon" title="Toggle Language" id="langToggle">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
           stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="2" y1="12" x2="22" y2="12"></line>
        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
      </svg>
    </a>
    <button id="themeToggle" class="ctrl-btn ctrl-btn-icon" title="Toggle Theme">
      <span id="themeIcon">🌙</span>
    </button>
  </div>
</div>
<main class="login-page">
  <div class="login-card">
    <div class="login-logo">DTU</div>
    <h2><?= __('admin_login_title') ?></h2>
    <?php if ($error): ?>
      <p class="error-msg"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="POST">
      <div class="field">
        <label><?= __('admin_username_label') ?></label>
        <input type="text" name="username" required autocomplete="username"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"/>
      </div>
      <div class="field">
        <label><?= __('login_password_label') ?></label>
        <input type="password" name="password" required autocomplete="current-password"/>
      </div>
      <div class="login-actions">
        <a href="../public/index.php" class="btn-secondary"><?= __('login_back_home') ?></a>
        <button type="submit" class="btn-submit"><?= __('login_btn') ?></button>
      </div>
    </form>
  </div>
</main>
<script src="../assets/js/main.js"></script>
</body>
</html>
