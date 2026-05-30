<?php
session_start();
require_once '../config/config.php';
require_once '../config/lang_helper.php';

if (isset($_SESSION['admin_id'])) { header('Location: ../admin/dashboard.php'); exit; }
if (isset($_SESSION['emp_id']))   { header('Location: employee_home.php'); exit; }

$error   = '';
$success = '';
// Show success message after forced password change redirect
if (isset($_GET['pwd_changed'])) {
    $success = __('pwd_changed_login');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['user_email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login && $password) {
        $db = getDB();

        $stmt = $db->prepare("SELECT id, username, password FROM admins WHERE username = :u LIMIT 1");
        $stmt->execute([':u' => $login]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_user'] = $admin['username'];
            $_SESSION['user_role']  = 'admin';
            header('Location: ../admin/dashboard.php');
            exit;
        }

        $stmt = $db->prepare("SELECT emp_id, name, password, department, is_temp_password FROM employees WHERE email = :e LIMIT 1");
        $stmt->execute([':e' => $login]);
        $emp = $stmt->fetch();
        if ($emp && password_verify($password, $emp['password'])) {
            $_SESSION['emp_id']             = $emp['emp_id'];
            $_SESSION['emp_name']           = $emp['name'];
            $_SESSION['emp_department']     = mb_convert_case(trim($emp['department'] ?? ''), MB_CASE_TITLE, 'UTF-8');
            $_SESSION['user_role']          = 'employee';
            $_SESSION['is_temp_password']   = (int)($emp['is_temp_password'] ?? 0);

            // Force password change if still on temporary password
            if ($_SESSION['is_temp_password']) {
                header('Location: change_password.php');
            } else {
                header('Location: employee_home.php');
            }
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
  <title><?= __('login_title') ?> - DTU Survey</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>

<div class="login-controls">
  <span></span>
  <div class="login-controls-right">
    <!-- Globe → server-side language switch -->
    <a href="switch_lang.php" class="ctrl-btn ctrl-btn-icon" title="Toggle Language" id="langToggle">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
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
</div>

<main class="login-page">
  <div class="login-card">
    <div class="login-logo">DTU</div>
    <h2><?= __('login_title') ?></h2>

    <?php if ($error):   ?><p class="error-msg"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="success-msg"><?= htmlspecialchars($success) ?></p><?php endif; ?>

    <form method="POST">
      <div class="field">
        <label><?= __('login_email_label') ?></label>
        <input type="text" name="user_email" required autocomplete="username"
               value="<?= htmlspecialchars($_POST['user_email'] ?? '') ?>"/>
      </div>
      <div class="field">
        <label><?= __('login_password_label') ?></label>
        <input type="password" name="password" required autocomplete="current-password"/>
      </div>
      <div class="login-actions">
        <a href="index.php" class="btn-secondary"><?= __('login_back_home') ?></a>
        <button type="submit" class="btn-submit"><?= __('login_btn') ?></button>
      </div>
    </form>

    <p class="login-hint"><?= __('login_hint') ?></p>
  </div>
</main>

<script src="../assets/js/main.js"></script>
</body>
</html>
