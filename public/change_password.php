<?php
session_start();
require_once '../config/config.php';
require_once '../config/lang_helper.php';

// Must be a logged-in employee
if (!isset($_SESSION['emp_id'])) { header('Location: login.php'); exit; }

$isForced = !empty($_SESSION['is_temp_password']); // true = came from temp password login
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$current || !$new || !$confirm) {
        $error = __('pwd_error_required');
    } elseif ($new !== $confirm) {
        $error = __('pwd_error_mismatch');
    } elseif (strlen($new) < 6) {
        $error = __('pwd_error_short');
    } elseif ($new === $current) {
        $error = __('pwd_error_same');
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT password FROM employees WHERE emp_id = :id LIMIT 1");
        $stmt->execute([':id' => $_SESSION['emp_id']]);
        $emp  = $stmt->fetch();

        if (!$emp || !password_verify($current, $emp['password'])) {
            $error = __('pwd_error_wrong');
        } else {
            // Update password and clear the temp flag
            $upd = $db->prepare(
                "UPDATE employees SET password = :pwd, is_temp_password = 0 WHERE emp_id = :id"
            );
            $upd->execute([
                ':pwd' => password_hash($new, PASSWORD_BCRYPT),
                ':id'  => $_SESSION['emp_id'],
            ]);

            if ($isForced) {
                // Forced flow: destroy session, redirect to login with success message
                session_destroy();
                header('Location: login.php?pwd_changed=1');
                exit;
            } else {
                // Normal flow: stay logged in, show success
                $_SESSION['is_temp_password'] = 0;
                header('Location: change_password.php?success=1');
                exit;
            }
        }
    }
}

$showSuccess = !$isForced && isset($_GET['success']);
?>
<!DOCTYPE html>
<html lang="<?= currentLang() ?>">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= __('change_password_title') ?> - DTU Survey</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<?php include 'header.php'; ?>
<main class="login-page">
  <div class="login-card">
    <div class="login-logo">DTU</div>
    <h2><?= __('change_password_title') ?></h2>

    <?php if ($isForced): ?>
    <!-- Security notice banner for forced change -->
    <div class="notice-box" style="margin-bottom:18px;border-left-color:#dc2626;background:#fef2f2;">
      <strong style="color:#dc2626;">&#128274; <?= __('pwd_forced_notice_title') ?></strong>
      <p style="margin-top:6px;font-size:0.88rem;color:#7f1d1d;"><?= __('pwd_forced_notice_body') ?></p>
    </div>
    <?php endif; ?>

    <?php if ($error):       ?><p class="error-msg"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if ($showSuccess): ?><p class="success-msg"><?= htmlspecialchars(__('pwd_success')) ?></p><?php endif; ?>

    <form method="POST">
      <div class="field">
        <label><?= __('current_password') ?></label>
        <input type="password" name="current_password" required autocomplete="current-password"/>
      </div>
      <div class="field">
        <label><?= __('new_password') ?></label>
        <input type="password" name="new_password" required autocomplete="new-password"/>
      </div>
      <div class="field">
        <label><?= __('confirm_password') ?></label>
        <input type="password" name="confirm_password" required autocomplete="new-password"/>
      </div>
      <button type="submit" class="btn-submit"><?= __('change_btn') ?></button>
    </form>

    <?php if (!$isForced): ?>
    <div style="margin-top:16px;text-align:center;">
      <a href="employee_home.php" style="font-size:0.88rem;color:var(--text2);">&#8592; <?= __('back_home') ?></a>
    </div>
    <?php endif; ?>
  </div>
</main>
<script src="../assets/js/main.js"></script>
</body>
</html>
