<?php
session_start();
require_once '../config/config.php';
require_once '../config/lang_helper.php';
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

// ── PHPMailer ─────────────────────────────────────────────────────────────────
$phpmailerAvailable = (
    file_exists('../libs/PHPMailer/Exception.php') &&
    file_exists('../libs/PHPMailer/PHPMailer.php') &&
    file_exists('../libs/PHPMailer/SMTP.php')
);
if ($phpmailerAvailable) {
    require_once '../libs/PHPMailer/Exception.php';
    require_once '../libs/PHPMailer/PHPMailer.php';
    require_once '../libs/PHPMailer/SMTP.php';
}

// ── Counters ──────────────────────────────────────────────────────────────────
$imported    = 0;
$emailsSent  = 0;
$emailFailed = 0;
$skipped     = 0;
$dbErrors    = [];
$mailErrors  = [];
$processed   = false; // true once a file has been handled

// ── Email sender ──────────────────────────────────────────────────────────────
function sendInvitationEmail(string $toEmail, string $toName, string $plainPassword, string $department = ''): bool|string
{
    global $phpmailerAvailable;
    if (!$phpmailerAvailable) {
        return 'PHPMailer library missing — place Exception.php, PHPMailer.php, SMTP.php in libs/PHPMailer/.';
    }
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 30;
        // Allow self-signed certs on localhost/XAMPP
        $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
        $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = 'DTU Academic Staff Survey — Invitation / ግብዣ';
        $loginUrl  = SURVEY_LOGIN_URL;
        $deptLine  = $department ? "<p><strong>Department / ክፍል:</strong> " . htmlspecialchars($department) . "</p>" : '';
        $mail->Body =
            "<div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;'>"
          . "<div style='background:#1a2340;color:#fff;padding:20px 24px;border-radius:8px 8px 0 0;'>"
          . "<h2 style='margin:0;'>DTU Academic Staff Survey</h2>"
          . "<p style='margin:4px 0 0;opacity:.8;font-size:.9rem;'>ደብረ ታቦር ዩኒቨርሲቲ</p></div>"
          . "<div style='background:#f5f6fa;padding:24px;border-radius:0 0 8px 8px;'>"
          . "<p>Dear <strong>" . htmlspecialchars($toName) . "</strong>,</p>"
          . "<p>You are invited to complete the DTU Academic Staff Satisfaction Survey.</p>"
          . "<p><strong>Login URL:</strong> <a href='" . htmlspecialchars($loginUrl) . "'>" . htmlspecialchars($loginUrl) . "</a></p>"
          . "<p><strong>Email:</strong> " . htmlspecialchars($toEmail) . "</p>"
          . $deptLine
          . "<p><strong>Temporary Password:</strong> <code style='background:#e8f0fe;padding:2px 8px;border-radius:4px;'>" . htmlspecialchars($plainPassword) . "</code></p>"
          . "<p style='color:#5a5f7a;font-size:.88rem;'>Please change your password after first login.</p>"
          . "<hr style='border:none;border-top:1px solid #dde1ec;margin:16px 0;'/>"
          . "<p style='color:#5a5f7a;font-size:.85rem;'>ውድ <strong>" . htmlspecialchars($toName) . "</strong>፣ "
          . "ወደ ስርዓቱ ለመግባት ከላይ ያለውን አድራሻ ተጠቅመው ጊዜያዊ የይለፍ ቃሉን ያስገቡ። ከዚያ የይለፍ ቃልዎን ይቀይሩ።</p>"
          . "</div></div>";
        $mail->AltBody = "Dear {$toName},\nLogin: {$loginUrl}\nEmail: {$toEmail}\nPassword: {$plainPassword}";
        $mail->send();
        return true;
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        return trim($mail->ErrorInfo ?: $e->getMessage());
    }
}

// ── File processing ───────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $processed = true;
    $file = $_FILES['csv_file'];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $dbErrors[] = 'Upload error code: ' . $file['error'];

    } elseif (!in_array($ext, ['csv', 'xlsx'])) {
        $dbErrors[] = __('import_invalid_file');

    } else {

        if (!$phpmailerAvailable) {
            $mailErrors[] = '⚠️ PHPMailer missing — emails will NOT be sent.';
        }

        // ── Parse file into a unified $rows array ─────────────────────────
        $rows = [];

        if ($ext === 'csv') {
            $handle = fopen($file['tmp_name'], 'r');
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") { rewind($handle); }
            fgetcsv($handle); // skip header
            while (($row = fgetcsv($handle)) !== false) {
                $rows[] = $row;
            }
            fclose($handle);

        } else {
            // XLSX — using Shuchkin SimpleXLSX (pure-PHP ZIP parser, no ZipArchive needed)
            require_once '../libs/SimpleXLSX.php';
            $xlsx = SimpleXLSX::parse($file['tmp_name']);

            if (!$xlsx) {
                $dbErrors[] = '❌ Cannot read .xlsx — ' . SimpleXLSX::parseError()
                            . '<br><small>Make sure the file is saved as <strong>.xlsx</strong> '
                            . '(Excel 2007+), not the older <strong>.xls</strong> format. '
                            . 'In Excel: File → Save As → Excel Workbook (*.xlsx).</small>';
            } else {
                // Diagnostic: show sheet count and names
                $sheetCount = $xlsx->sheetsCount();
                $sheetNames = $xlsx->sheetNames();
                $debugInfo  = "Sheets found: <strong>{$sheetCount}</strong> "
                            . '(' . implode(', ', array_map('htmlspecialchars', $sheetNames)) . ')';

                // Try sheet 0 first; fall back to sheet 1 if empty
                $rawRows = $xlsx->rows(0);
                if (empty($rawRows) && $sheetCount > 1) {
                    $rawRows = $xlsx->rows(1);
                    $debugInfo .= ' — sheet 0 was empty, tried sheet 1.';
                }

                $totalDetected = count($rawRows);
                $debugInfo .= " | Rows detected: <strong>{$totalDetected}</strong>";

                if ($totalDetected === 0) {
                    $dbErrors[] = '❌ ' . $debugInfo
                                . '<br>No rows found. Possible causes:<br>'
                                . '&bull; File is an old <strong>.xls</strong> format — re-save as .xlsx.<br>'
                                . '&bull; Data is not on Sheet 1 — move it to the first sheet.<br>'
                                . '&bull; The sheet is empty or all rows are blank.';
                } elseif ($totalDetected === 1) {
                    $dbErrors[] = '⚠️ ' . $debugInfo
                                . '<br>Only the header row was found — no data rows. '
                                . 'Ensure your data starts on <strong>row 2</strong>.';
                } else {
                    // Row 0 = header, data starts at index 1
                    $dataRows = array_slice($rawRows, 1);

                    foreach ($dataRows as $rawRow) {
                        // Normalize to exactly 5 trimmed string values
                        // [0]=emp_id [1]=name [2]=email [3]=password [4]=department
                        $normalized = [];
                        for ($i = 0; $i < 5; $i++) {
                            $normalized[$i] = isset($rawRow[$i]) ? trim((string)$rawRow[$i]) : '';
                        }
                        // Skip rows where emp_id, name AND email are all blank
                        if ($normalized[0] === '' && $normalized[1] === '' && $normalized[2] === '') {
                            continue;
                        }
                        $rows[] = $normalized;
                    }

                    if (empty($rows)) {
                        $dbErrors[] = '⚠️ ' . $debugInfo
                                    . '<br>Header row found but all data rows were blank. '
                                    . 'Check that columns A–E contain: emp_id, name, email, password, department.';
                    }
                    // Show debug info as a notice even on success
                    if (!empty($rows)) {
                        $mailErrors[] = 'ℹ️ ' . $debugInfo . ' | Data rows to process: <strong>' . count($rows) . '</strong>';
                    }
                }
            }
        }

        // ── Unified DB + email loop ───────────────────────────────────────
        if (!empty($rows)) {
            $db   = getDB();
            $stmt = $db->prepare(
                "INSERT INTO employees (emp_id, name, email, password, department, is_temp_password)
                 VALUES (:emp_id, :name, :email, :password, :department, 1)
                 ON DUPLICATE KEY UPDATE
                   name=VALUES(name), email=VALUES(email),
                   password=VALUES(password), department=VALUES(department),
                   is_temp_password=1"
            );

            foreach ($rows as $row) {
                // Normalize CSV rows (may not be pre-normalized)
                $empId      = trim((string)($row[0] ?? ''));
                $name       = trim((string)($row[1] ?? ''));
                $email      = trim((string)($row[2] ?? ''));
                $plainPass  = trim((string)($row[3] ?? ''));
                $department = mb_convert_case(trim((string)($row[4] ?? '')), MB_CASE_TITLE, 'UTF-8');

                // Skip rows missing required fields
                if ($empId === '' || $email === '' || $plainPass === '') {
                    $skipped++;
                    continue;
                }

                // Validate email format
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $skipped++;
                    $dbErrors[] = "Skipped invalid email: <strong>" . htmlspecialchars($email) . "</strong>";
                    continue;
                }

                // 1. Insert / update DB
                try {
                    $stmt->execute([
                        ':emp_id'     => $empId,
                        ':name'       => $name,
                        ':email'      => $email,
                        ':password'   => password_hash($plainPass, PASSWORD_BCRYPT),
                        ':department' => $department,
                    ]);
                    $imported++;
                } catch (\PDOException $e) {
                    $dbErrors[] = "DB error for <strong>" . htmlspecialchars($email) . "</strong>: "
                                . htmlspecialchars($e->getMessage());
                    continue; // don't send email if DB failed
                }

                // 2. Send invitation email
                $result = sendInvitationEmail($email, $name, $plainPass, $department);
                if ($result === true) {
                    $emailsSent++;
                } else {
                    $emailFailed++;
                    $mailErrors[] = "<strong>" . htmlspecialchars($email) . "</strong>: "
                                  . htmlspecialchars((string)$result);
                }
            }
        }
    }
}

$hasResults = $processed;
?>
<!DOCTYPE html>
<html lang="<?= currentLang() ?>">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= __('admin_import_title') ?> - DTU</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <link rel="stylesheet" href="../assets/css/admin.css"/>
</head>
<body class="admin-body sidebar-layout">
<?php include 'sidebar.php'; ?>

<div class="admin-content">
  <div class="admin-topbar">
    <span class="topbar-title"><?= __('admin_import_title') ?></span>
    <div class="topbar-actions">
      <a href="switch_lang.php" class="topbar-icon-btn" title="Switch Language">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
        </svg>
      </a>
      <button id="themeToggle" class="topbar-icon-btn" title="Toggle Theme">
        <span id="themeIcon">🌙</span>
      </button>
      <span class="topbar-user">&#128100; <?= htmlspecialchars($_SESSION['admin_user'] ?? 'Admin') ?></span>
    </div>
  </div>

  <main class="admin-main">
    <h1 class="dash-title">&#128229; <?= __('admin_import_title') ?></h1>

    <?php if (!$phpmailerAvailable): ?>
    <div class="alert alert-warning">
      <strong>&#9888; <?= __('phpmailer_missing') ?></strong>
    </div>
    <?php endif; ?>

    <?php if ($hasResults): ?>
    <!-- ── Result Dashboard ── -->
    <div class="import-report">
      <h3><?= __('import_report_title') ?></h3>
      <div class="report-grid">

        <div class="report-stat <?= $imported > 0 ? 'success' : '' ?>">
          <span class="report-num"><?= $imported ?></span>
          <span class="report-label"><?= __('import_db_count') ?></span>
        </div>

        <div class="report-stat <?= $emailsSent > 0 ? 'success' : '' ?>">
          <span class="report-num"><?= $emailsSent ?></span>
          <span class="report-label"><?= __('import_emails_sent') ?></span>
        </div>

        <div class="report-stat <?= $emailFailed > 0 ? 'danger' : '' ?>">
          <span class="report-num"><?= $emailFailed ?></span>
          <span class="report-label"><?= __('import_emails_failed') ?></span>
        </div>

        <?php if ($skipped > 0): ?>
        <div class="report-stat">
          <span class="report-num"><?= $skipped ?></span>
          <span class="report-label"><?= __('import_skipped') ?></span>
        </div>
        <?php endif; ?>

      </div>

      <?php if ($imported === 0 && empty($dbErrors) && $processed): ?>
      <div class="alert alert-warning" style="margin-top:14px;">
        &#9888; <?= __('import_no_rows') ?>
      </div>
      <?php endif; ?>

      <?php if (!empty($dbErrors)): ?>
      <div style="margin-top:16px;">
        <strong style="font-size:.9rem;color:var(--error);">&#10060; Database / Validation Errors:</strong>
        <?php foreach ($dbErrors as $err): ?>
          <p class="error-msg" style="margin-top:6px;"><?= $err ?></p>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if (!empty($mailErrors)): ?>
      <div style="margin-top:16px;">
        <strong style="font-size:.9rem;color:var(--error);">&#9993; Email Errors:</strong>
        <?php foreach ($mailErrors as $err): ?>
          <p class="error-msg" style="margin-top:6px;"><?= $err ?></p>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($emailsSent > 0 && $emailFailed === 0): ?>
      <div class="alert alert-info" style="margin-top:14px;">
        &#10003; <?= __('import_all_sent') ?>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ── Upload Form ── -->
    <div class="import-card">
      <p>
        <?= __('import_format_note') ?>
        <code>employee_id, full_name, email, temporary_password, department</code>
        &nbsp;(<?= __('import_header_skip') ?>)
      </p>
      <p class="notice-box" style="margin-bottom:1rem;">
        <strong><?= __('import_note') ?></strong> <?= __('import_note_text') ?>
      </p>
      <form method="POST" enctype="multipart/form-data">
        <div class="field">
          <label><?= __('import_file_label') ?></label>
          <input type="file" name="csv_file" accept=".csv,.xlsx" required/>
        </div>
        <button type="submit" class="btn-submit">&#128229; <?= __('import_btn') ?></button>
      </form>
    </div>

  </main>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
