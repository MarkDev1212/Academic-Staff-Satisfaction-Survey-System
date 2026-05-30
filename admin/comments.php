<?php
session_start();
require_once '../config/config.php';
require_once '../config/lang_helper.php';
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$db = getDB();

$deptRows = $db->query(
    "SELECT DISTINCT JSON_UNQUOTE(JSON_EXTRACT(demographics, '$.department')) AS dept
     FROM survey_responses
     WHERE JSON_EXTRACT(demographics, '$.department') IS NOT NULL
       AND JSON_UNQUOTE(JSON_EXTRACT(demographics, '$.department')) != ''
     ORDER BY dept"
)->fetchAll();
$departments = array_map(
    fn($d) => mb_convert_case(trim($d), MB_CASE_TITLE, 'UTF-8'),
    array_unique(array_column($deptRows, 'dept'))
);
sort($departments);

$filterDept    = mb_convert_case(trim($_GET['dept'] ?? ''), MB_CASE_TITLE, 'UTF-8');
$filterGender  = trim($_GET['gender'] ?? '');
$filterService = trim($_GET['service'] ?? '');

$where = []; $params = [];
if ($filterDept !== '') {
    $where[] = "LOWER(JSON_UNQUOTE(JSON_EXTRACT(demographics, '$.department'))) = :dept";
    $params[':dept'] = strtolower($filterDept);
}
if ($filterGender  !== '') { $where[] = "JSON_UNQUOTE(JSON_EXTRACT(demographics, '$.gender'))       = :gender";  $params[':gender']  = $filterGender; }
if ($filterService !== '') { $where[] = "JSON_UNQUOTE(JSON_EXTRACT(demographics, '$.service_years'))= :service"; $params[':service'] = $filterService; }

$sql  = "SELECT id, demographics, text_answers, created_at FROM survey_responses";
if ($where) { $sql .= " WHERE " . implode(" AND ", $where); }
$sql .= " ORDER BY created_at DESC LIMIT 200";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$responses = $stmt->fetchAll();

$textFieldKeys = [
    'low_reasons'         => 'text_low_reasons',
    'services_improve'    => 'text_services_improve',
    'staff_advice'        => 'text_staff_advice',
    'additional_comments' => 'text_additional_comments',
];
?>
<!DOCTYPE html>
<html lang="<?= currentLang() ?>">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= __('admin_comments_title') ?> - DTU</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <link rel="stylesheet" href="../assets/css/admin.css"/>
</head>
<body class="admin-body sidebar-layout">
<?php include 'sidebar.php'; ?>

<div class="admin-content">
  <!-- Fixed Topbar -->
  <div class="admin-topbar">
    <span class="topbar-title"><?= __('admin_comments_title') ?></span>
    <div class="topbar-actions">
      <!-- Language toggle -->
      <a href="switch_lang.php" class="topbar-icon-btn" title="Switch Language">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
        </svg>
      </a>
      <!-- Theme toggle -->
      <button id="themeToggle" class="topbar-icon-btn" title="Toggle Theme">
        <span id="themeIcon">🌙</span>
      </button>
      <span class="topbar-user">&#128100; <?= htmlspecialchars($_SESSION['admin_user'] ?? 'Admin') ?></span>
    </div>
  </div>

  <main class="admin-main">
    <h1 class="dash-title">&#128172; <?= __('admin_comments_title') ?></h1>

    <form method="GET" class="filter-bar">
      <div class="filter-group">
        <label><?= __('comments_filter_dept') ?></label>
        <select name="dept">
          <option value=""><?= __('comments_all_depts') ?></option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= htmlspecialchars($d) ?>" <?= $filterDept === $d ? 'selected' : '' ?>><?= htmlspecialchars($d) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-group">
        <label><?= __('comments_filter_gender') ?></label>
        <select name="gender">
          <option value=""><?= __('comments_all') ?></option>
          <option value="male"   <?= $filterGender === 'male'   ? 'selected' : '' ?>><?= __('gender_male') ?></option>
          <option value="female" <?= $filterGender === 'female' ? 'selected' : '' ?>><?= __('gender_female') ?></option>
        </select>
      </div>
      <div class="filter-group">
        <label><?= __('comments_filter_service') ?></label>
        <select name="service">
          <option value=""><?= __('comments_all') ?></option>
          <option value="1-5"  <?= $filterService === '1-5'  ? 'selected' : '' ?>>1–5 <?= __('comments_yrs') ?></option>
          <option value="5-10" <?= $filterService === '5-10' ? 'selected' : '' ?>>5–10 <?= __('comments_yrs') ?></option>
          <option value="10+"  <?= $filterService === '10+'  ? 'selected' : '' ?>>10+ <?= __('comments_yrs') ?></option>
        </select>
      </div>
      <button type="submit" class="btn-submit" style="padding:8px 20px;">&#128269; <?= __('comments_filter_btn') ?></button>
      <a href="comments.php" class="btn-prev" style="padding:8px 16px;text-decoration:none;">&#10006; <?= __('comments_clear_btn') ?></a>
    </form>

    <p style="color:var(--text2);margin-bottom:16px;"><strong><?= count($responses) ?></strong> <?= __('comments_showing') ?></p>

    <?php if (empty($responses)): ?>
      <div class="alert alert-info"><?= __('comments_no_results') ?></div>
    <?php endif; ?>

    <div class="comments-list">
      <?php foreach ($responses as $resp):
        $demo = json_decode($resp['demographics'], true) ?? [];
        $text = json_decode($resp['text_answers'], true) ?? [];
        $hasText = false;
        foreach ($textFieldKeys as $key => $_) { if (!empty($text[$key])) { $hasText = true; break; } }
        if (!$hasText) continue;
      ?>
      <div class="comment-card">
        <div class="comment-meta">
          <span class="tag tag-dept"><?= htmlspecialchars(mb_convert_case(trim($demo['department'] ?? 'Unknown'), MB_CASE_TITLE, 'UTF-8')) ?></span>
          <span class="tag tag-gender"><?= htmlspecialchars(ucfirst($demo['gender'] ?? '')) ?></span>
          <span class="tag tag-service"><?= htmlspecialchars($demo['service_years'] ?? '') ?> <?= __('comments_yrs') ?></span>
          <span class="tag tag-rank"><?= htmlspecialchars($demo['rank'] ?? '') ?></span>
          <span class="comment-date">&#128336; <?= htmlspecialchars($resp['created_at']) ?></span>
        </div>
        <div class="comment-body">
          <?php foreach ($textFieldKeys as $key => $labelKey): ?>
            <?php if (!empty($text[$key])): ?>
            <div class="comment-field">
              <span class="comment-field-label"><?= __($labelKey) ?></span>
              <p class="comment-text"><?= nl2br(htmlspecialchars($text[$key])) ?></p>
            </div>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
