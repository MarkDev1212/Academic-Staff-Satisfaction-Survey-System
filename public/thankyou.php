<?php
session_start();
require_once '../config/lang_helper.php';
?>
<!DOCTYPE html>
<html lang="<?= currentLang() ?>">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= __('thankyou_title') ?> - DTU Survey</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<?php include 'header.php'; ?>
<main class="welcome-page">
  <div class="welcome-card thankyou-card">
    <div class="thankyou-icon">✓</div>
    <h2><?= __('thankyou_title') ?></h2>
    <p><?= __('thankyou_msg') ?></p>
    <a href="index.php" class="btn-start"><?= __('back_home') ?></a>
  </div>
</main>
<script src="../assets/js/main.js"></script>
</body>
</html>
