<?php
session_start();
require_once '../config/config.php';
require_once '../config/lang_helper.php';

if (!isset($_SESSION['emp_id'])) { header('Location: login.php'); exit; }

// Block access if employee hasn't changed their temporary password yet
if (!empty($_SESSION['is_temp_password'])) { header('Location: change_password.php'); exit; }

$db  = getDB();
$chk = $db->prepare("SELECT has_voted FROM employees WHERE emp_id = :id LIMIT 1");
$chk->execute([':id' => $_SESSION['emp_id']]);
$row = $chk->fetch();
if ($row && $row['has_voted']) { header('Location: thankyou.php?already=1'); exit; }

$empName = htmlspecialchars($_SESSION['emp_name'] ?? '');
?>
<!DOCTYPE html>
<html lang="<?= currentLang() ?>" dir="ltr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>DTU Survey - Home</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<?php include 'header.php'; ?>

<main class="welcome-page">
  <div class="welcome-card">

    <?php if ($empName): ?>
    <div class="emp-welcome-banner">
      <span class="emp-welcome-icon">👋</span>
      <div>
        <p class="emp-welcome-label"><?= __('welcome_back') ?></p>
        <p class="emp-welcome-name"><?= $empName ?></p>
      </div>
    </div>
    <?php endif; ?>

    <div class="intro-box">
      <p><?= __('welcome_intro') ?></p>
      <div class="notice-box">
        <p><strong style="color:red;"><?= __('welcome_note_label') ?></strong>
          <?= __('welcome_note') ?></p>
      </div>
    </div>

    <a href="survey_form.php" class="btn-start"><?= __('start_survey') ?></a>

  </div>
</main>

<script src="../assets/js/main.js"></script>
<script src="../assets/js/chatbot.js"></script>
</body>
</html>
