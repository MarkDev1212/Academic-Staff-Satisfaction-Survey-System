<?php
session_start();
require_once '../config/config.php';
require_once '../config/lang_helper.php';

// Must be a logged-in employee
if (!isset($_SESSION['emp_id']) || ($_SESSION['user_role'] ?? '') !== 'employee') {
    header('Location: login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: survey_form.php');
    exit;
}

$emp_id = $_SESSION['emp_id'];

// Collect demographics
$demographics = [
    'gender'        => $_POST['gender'] ?? '',
    'age'           => $_POST['age'] ?? '',
    'education'     => $_POST['education'] ?? '',
    'rank'          => $_POST['rank'] ?? '',
    'service_years' => $_POST['service_years'] ?? '',
    'department'    => $_SESSION['emp_department'] ?? '',
];

// Collect Likert answers
$sections = ['A','B','C','D','E','F'];
$answers  = [];
foreach ($sections as $sec) {
    $i = 0;
    while (isset($_POST["q_{$sec}_{$i}"])) {
        $answers["q_{$sec}_{$i}"] = (int)$_POST["q_{$sec}_{$i}"];
        $i++;
    }
}

$answers['overall_satisfaction']   = (int)($_POST['overall_satisfaction'] ?? 0);
$answers['university_performance'] = (int)($_POST['university_performance'] ?? 0);

// Text answers
$text_answers = [
    'low_reasons'         => htmlspecialchars($_POST['low_reasons'] ?? ''),
    'services_improve'    => htmlspecialchars($_POST['services_improve'] ?? ''),
    'staff_advice'        => htmlspecialchars($_POST['staff_advice'] ?? ''),
    'additional_comments' => htmlspecialchars($_POST['additional_comments'] ?? ''),
];

try {
    $db = getDB();

    // Insert response WITHOUT employee ID (anonymity preserved)
    $stmt = $db->prepare(
        "INSERT INTO survey_responses (demographics, answers, text_answers)
         VALUES (:demo, :ans, :txt)"
    );
    $stmt->execute([
        ':demo' => json_encode($demographics, JSON_UNESCAPED_UNICODE),
        ':ans'  => json_encode($answers),
        ':txt'  => json_encode($text_answers, JSON_UNESCAPED_UNICODE),
    ]);

    // Mark employee as voted (decoupled — no emp_id stored in survey_responses)
    $upd = $db->prepare("UPDATE employees SET has_voted = 1 WHERE emp_id = :id");
    $upd->execute([':id' => $emp_id]);

    $_SESSION['submitted'] = true;
    header('Location: thankyou.php');
    exit;
} catch (Exception $e) {
    $error = __('submit_error') ?? 'Error saving response. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="<?= currentLang() ?>">
<head><meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title><?= __('thankyou_title') ?> - DTU</title>
<link rel="stylesheet" href="../assets/css/style.css"/></head>
<body>
<?php include 'header.php'; ?>
<main class="welcome-page">
  <div class="welcome-card">
    <p style="color:var(--error,#dc2626);font-weight:600;"><?= htmlspecialchars($error ?? '') ?></p>
    <a href="survey_form.php" class="btn-start"><?= __('btn_prev') ?></a>
  </div>
</main>
<script src="../assets/js/main.js"></script>
</body></html>
