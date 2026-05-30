<?php
session_start();
require_once '../config/config.php';
require_once '../config/lang_helper.php';
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$db = getDB();

$total   = (int)$db->query("SELECT COUNT(*) FROM survey_responses")->fetchColumn();
$allRows = $db->query("SELECT demographics, answers FROM survey_responses")->fetchAll();

$genderSums = ['male'=>0,'female'=>0];
$genderCounts = ['male'=>0,'female'=>0];
$deptData = []; // ['sum'=>float, 'count'=>int, 'responses'=>int]
$sectionSums = []; $sectionCounts = [];

foreach ($allRows as $r) {
    $demo = json_decode($r['demographics'], true) ?? [];
    $ans  = json_decode($r['answers'], true) ?? [];
    $gender = strtolower(trim($demo['gender'] ?? ''));
    // Normalize department to Title Case — same as dashboard.php
    $dept = mb_convert_case(trim($demo['department'] ?? '') ?: 'Unknown', MB_CASE_TITLE, 'UTF-8');

    if (!isset($deptData[$dept])) {
        $deptData[$dept] = ['sum' => 0.0, 'count' => 0, 'responses' => 0];
    }

    $respSum = 0; $respCount = 0;
    foreach ($ans as $key => $val) {
        if (preg_match('/^q_([A-F])_\d+$/', $key, $m)) {
            $sec = $m[1];
            $sectionSums[$sec]   = ($sectionSums[$sec] ?? 0) + (float)$val;
            $sectionCounts[$sec] = ($sectionCounts[$sec] ?? 0) + 1;
            $respSum += (float)$val; $respCount++;
        }
    }

    if ($respCount > 0) {
        $deptData[$dept]['sum']       += $respSum;
        $deptData[$dept]['count']     += $respCount;
        $deptData[$dept]['responses'] += 1;
        if (isset($genderCounts[$gender])) {
            $genderSums[$gender]   += $respSum / $respCount;
            $genderCounts[$gender] += 1;
        }
    }
}

// Correct formula: raw score sum / item count / 5 * 100 (matches dashboard.php)
$maleAvg   = $genderCounts['male']   > 0 ? round(($genderSums['male']   / $genderCounts['male'])   / 5 * 100, 1) : 0;
$femaleAvg = $genderCounts['female'] > 0 ? round(($genderSums['female'] / $genderCounts['female']) / 5 * 100, 1) : 0;

$deptAvgs = [];
foreach ($deptData as $dept => $data) {
    if ($data['count'] > 0) {
        $deptAvgs[$dept] = round(($data['sum'] / $data['count']) / 5 * 100, 1);
    }
}
arsort($deptAvgs);

$totalLikertSum   = array_sum(array_column($deptData, 'sum'));
$totalLikertCount = array_sum(array_column($deptData, 'count'));
$overallAvg = $totalLikertCount > 0 ? round(($totalLikertSum / $totalLikertCount) / 5 * 100, 1) : 0;

// deptCounts for table (number of responses per dept)
$deptCounts = array_map(fn($d) => $d['responses'], $deptData);

$sectionLabelKeys = [
    'A' => 'sec_A_title', 'B' => 'sec_B_title', 'C' => 'sec_C_title',
    'D' => 'sec_D_title', 'E' => 'sec_E_title', 'F' => 'sec_F_title',
];
$sectionMeans = [];
foreach ($sectionSums as $sec => $sum) {
    $sectionMeans[$sec] = $sectionCounts[$sec] > 0 ? round($sum / $sectionCounts[$sec], 2) : 0;
}

$generatedAt = date('F j, Y \a\t H:i');
?>
<!DOCTYPE html>
<html lang="<?= currentLang() ?>">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>DTU Survey Report</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <style>
    @media print {
      .no-print { display: none !important; }
      body { margin: 0; }
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Segoe UI', Arial, sans-serif; background: var(--bg); color: var(--text); }

    /* ── Toolbar ── */
    .no-print {
      background: var(--header-bg); color: #fff; padding: 0 24px;
      height: 56px; display: flex; align-items: center; justify-content: space-between;
      position: sticky; top: 0; z-index: 100;
      box-shadow: 0 2px 10px rgba(0,0,0,0.25);
    }
    .no-print-left { display: flex; align-items: center; gap: 12px; }
    .no-print-title { font-weight: 700; font-size: 0.95rem; }
    .no-print-right { display: flex; align-items: center; gap: 8px; }

    .back-btn {
      display: inline-flex; align-items: center; gap: 6px;
      color: rgba(255,255,255,0.85); text-decoration: none; font-size: 0.82rem;
      padding: 6px 14px; border: 1px solid rgba(255,255,255,0.28); border-radius: 20px;
      transition: background 0.2s;
    }
    .back-btn:hover { background: rgba(255,255,255,0.15); }

    /* Icon buttons in toolbar */
    .pdf-icon-btn {
      width: 36px; height: 36px; border-radius: 50%;
      background: rgba(255,255,255,0.12);
      border: 1.5px solid rgba(255,255,255,0.22);
      color: #fff; cursor: pointer; font-size: 1rem;
      display: inline-flex; align-items: center; justify-content: center;
      text-decoration: none;
      transition: background 0.2s, transform 0.18s;
      flex-shrink: 0;
    }
    .pdf-icon-btn:hover { background: var(--primary); border-color: var(--primary); transform: scale(1.1); }
    .pdf-icon-btn svg { stroke: #fff; pointer-events: none; }

    /* Action buttons */
    .pdf-action-btn {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 8px 18px; border-radius: 6px; border: none;
      font-size: 0.85rem; font-weight: 700; cursor: pointer;
      transition: background 0.2s, transform 0.15s;
    }
    .pdf-action-btn:hover { transform: translateY(-1px); }
    .btn-print    { background: #4f8ef7; color: #fff; }
    .btn-print:hover { background: #3a7af5; }
    .btn-download { background: #16a34a; color: #fff; }
    .btn-download:hover { background: #15803d; }
    .btn-download:disabled { background: #6b7280; cursor: not-allowed; transform: none; }

    /* ── Report Page ── */
    .report-page {
      max-width: 900px; margin: 24px auto;
      background: var(--surface); border-radius: 10px;
      box-shadow: 0 4px 24px rgba(0,0,0,0.1); overflow: hidden;
    }
    .report-header {
      background: #1a2340; color: #fff;
      padding: 28px 36px; display: flex; align-items: center; gap: 20px;
    }
    .report-logo {
      width: 64px; height: 64px; border-radius: 50%;
      background: rgba(255,255,255,0.15); border: 2px solid rgba(255,255,255,0.4);
      display: flex; align-items: center; justify-content: center;
      font-weight: 900; font-size: 14px; flex-shrink: 0;
    }
    .report-header-text h1 { font-size: 1.35rem; font-weight: 800; }
    .report-header-text p  { font-size: 0.85rem; opacity: 0.8; margin-top: 5px; }

    .report-body { padding: 32px 36px; }

    .kpi-row { display: flex; gap: 16px; margin-bottom: 28px; flex-wrap: wrap; }
    .kpi-box {
      flex: 1; min-width: 140px; border-radius: 8px;
      padding: 16px 20px; text-align: center; border: 1px solid var(--border);
    }
    .kpi-box.blue  { background: #eff6ff; border-color: #bfdbfe; }
    .kpi-box.green { background: #f0fdf4; border-color: #bbf7d0; }
    .kpi-box.teal  { background: #f0fdfa; border-color: #99f6e4; }
    .kpi-box.red   { background: #fef2f2; border-color: #fecaca; }
    [data-theme="dark"] .kpi-box.blue  { background: #1e3a5f; border-color: #1e40af; }
    [data-theme="dark"] .kpi-box.green { background: #052e16; border-color: #14532d; }
    [data-theme="dark"] .kpi-box.teal  { background: #042f2e; border-color: #134e4a; }
    [data-theme="dark"] .kpi-box.red   { background: #450a0a; border-color: #7f1d1d; }
    .kpi-num { font-size: 2rem; font-weight: 800; color: #1a56db; line-height: 1; }
    .kpi-box.green .kpi-num { color: #16a34a; }
    .kpi-box.teal  .kpi-num { color: #0d9488; font-size: 1.1rem; }
    .kpi-box.red   .kpi-num { color: #dc2626; font-size: 1.1rem; }
    .kpi-lbl { font-size: 0.78rem; color: var(--text2); margin-top: 4px; }

    .section-heading {
      font-size: 1rem; font-weight: 700; color: var(--section-head);
      border-bottom: 2px solid var(--border); padding-bottom: 8px; margin-bottom: 16px;
    }
    .charts-row { display: flex; gap: 20px; margin-bottom: 28px; flex-wrap: wrap; }
    .chart-box { flex: 1; min-width: 260px; }
    .chart-box h4 { font-size: 0.85rem; color: var(--text2); margin-bottom: 10px; font-weight: 600; }

    .dept-table { width: 100%; border-collapse: collapse; font-size: 0.88rem; margin-bottom: 28px; }
    .dept-table th { background: var(--table-head-bg); color: #fff; padding: 9px 12px; text-align: left; }
    .dept-table td { padding: 8px 12px; border-bottom: 1px solid var(--border); color: var(--text); }
    .dept-table tr:nth-child(even) td { background: var(--table-row-alt); }
    .rank-badge { display: inline-block; width: 24px; height: 24px; border-radius: 50%; background: #1a56db; color: #fff; font-size: 0.75rem; font-weight: 700; text-align: center; line-height: 24px; }
    .rank-badge.gold   { background: #f59e0b; }
    .rank-badge.silver { background: #9ca3af; }
    .rank-badge.bronze { background: #b45309; }
    .score-bar-wrap { background: var(--border); border-radius: 99px; height: 8px; width: 120px; display: inline-block; vertical-align: middle; }
    .score-bar-fill { height: 100%; border-radius: 99px; }

    .section-table { width: 100%; border-collapse: collapse; font-size: 0.88rem; margin-bottom: 28px; }
    .section-table th { background: var(--table-head-bg); color: #fff; padding: 9px 12px; text-align: left; }
    .section-table td { padding: 8px 12px; border-bottom: 1px solid var(--border); color: var(--text); }
    .badge-danger  { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 2px 8px; border-radius: 12px; font-size: 0.75rem; font-weight: 700; }
    .badge-warning { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; padding: 2px 8px; border-radius: 12px; font-size: 0.75rem; font-weight: 700; }
    .badge-success { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; padding: 2px 8px; border-radius: 12px; font-size: 0.75rem; font-weight: 700; }

    .report-footer {
      background: var(--surface2); border-top: 1px solid var(--border);
      padding: 16px 36px; font-size: 0.78rem; color: var(--text2);
      display: flex; justify-content: space-between;
    }
  </style>
</head>
<body>

<!-- Toolbar -->
<div class="no-print">
  <div class="no-print-left">
    <span class="no-print-title">&#128196; DTU Survey — PDF Report Preview</span>
  </div>
  <div class="no-print-right">
    <a href="dashboard.php" class="back-btn">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
      <?= __('sidebar_dashboard') ?>
    </a>

    <!-- Language toggle — server-side -->
    <a href="switch_lang.php" class="pdf-icon-btn" title="Switch Language">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
           fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/>
        <line x1="2" y1="12" x2="22" y2="12"/>
        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
      </svg>
    </a>

    <!-- Theme toggle -->
    <button id="themeToggle" class="pdf-icon-btn" title="Toggle Theme">
      <span id="themeIcon">🌙</span>
    </button>

    <button class="pdf-action-btn btn-print" onclick="window.print()">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
      <?= __('btn_print') ?? 'Print' ?>
    </button>

    <button class="pdf-action-btn btn-download" id="downloadPdfBtn">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      <?= __('btn_download_pdf') ?? 'Download PDF' ?>
    </button>
  </div>
</div>

<!-- Report -->
<div class="report-page">
  <div class="report-header">
    <div class="report-logo">DTU</div>
    <div class="report-header-text">
      <h1><?= __('report_title') ?? 'Academic Staff Satisfaction Survey' ?></h1>
      <p>Debre Tabor University &nbsp;|&nbsp; <?= __('report_summary') ?? 'Summary Report' ?> &nbsp;|&nbsp; <?= __('report_generated') ?? 'Generated' ?>: <?= $generatedAt ?></p>
    </div>
  </div>

  <div class="report-body">

    <!-- KPI Row -->
    <div class="kpi-row">
      <div class="kpi-box blue">
        <div class="kpi-num"><?= $total ?></div>
        <div class="kpi-lbl"><?= __('kpi_total') ?></div>
      </div>
      <div class="kpi-box green">
        <div class="kpi-num"><?= $overallAvg ?>%</div>
        <div class="kpi-lbl"><?= __('kpi_avg_satisfaction') ?></div>
      </div>
      <div class="kpi-box teal">
        <div class="kpi-num" style="font-size:1rem;"><?= htmlspecialchars(array_key_first($deptAvgs) ?? 'N/A') ?></div>
        <div class="kpi-lbl"><?= __('kpi_top_dept') ?></div>
      </div>
      <div class="kpi-box red">
        <div class="kpi-num" style="font-size:1rem;"><?= htmlspecialchars(array_key_last($deptAvgs) ?? 'N/A') ?></div>
        <div class="kpi-lbl"><?= __('kpi_low_dept') ?></div>
      </div>
    </div>

    <!-- Charts -->
    <h2 class="section-heading"><?= __('report_gender_section') ?? 'Gender & Section Analysis' ?></h2>
    <div class="charts-row">
      <div class="chart-box">
        <h4><?= __('chart_gender_gap') ?></h4>
        <canvas id="pdfGenderChart" height="180"></canvas>
      </div>
      <div class="chart-box">
        <h4><?= __('chart_section_means') ?></h4>
        <canvas id="pdfSectionChart" height="180"></canvas>
      </div>
    </div>

    <!-- Dept Ranking -->
    <?php if (!empty($deptAvgs)): ?>
    <h2 class="section-heading"><?= __('chart_dept_ranking') ?></h2>
    <table class="dept-table">
      <thead>
        <tr>
          <th>#</th>
          <th><?= __('col_department') ?></th>
          <th><?= __('col_responses') ?? 'Responses' ?></th>
          <th><?= __('kpi_avg_satisfaction') ?></th>
          <th><?= __('col_score_bar') ?? 'Score' ?></th>
        </tr>
      </thead>
      <tbody>
        <?php $rank = 1; foreach ($deptAvgs as $dept => $avg): ?>
        <tr>
          <td>
            <?php if ($rank === 1): ?><span class="rank-badge gold"><?= $rank ?></span>
            <?php elseif ($rank === 2): ?><span class="rank-badge silver"><?= $rank ?></span>
            <?php elseif ($rank === 3): ?><span class="rank-badge bronze"><?= $rank ?></span>
            <?php else: ?><span class="rank-badge"><?= $rank ?></span>
            <?php endif; ?>
          </td>
          <td><?= htmlspecialchars($dept) ?></td>
          <td><?= $deptCounts[$dept] ?></td>
          <td><strong><?= $avg ?>%</strong></td>
          <td>
            <span class="score-bar-wrap">
              <span class="score-bar-fill" style="width:<?= $avg ?>%;background:<?= $avg >= 70 ? '#16a34a' : ($avg >= 50 ? '#1a56db' : '#dc2626') ?>;"></span>
            </span>
          </td>
        </tr>
        <?php $rank++; endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>

    <!-- Section Scores -->
    <h2 class="section-heading"><?= __('report_section_alerts') ?? 'Section Mean Scores & Alerts' ?></h2>
    <table class="section-table">
      <thead>
        <tr>
          <th><?= __('col_section') ?? 'Section' ?></th>
          <th><?= __('col_mean_score') ?? 'Mean Score (1–5)' ?></th>
          <th><?= __('col_status') ?? 'Status' ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($sectionMeans as $sec => $mean): ?>
        <tr>
          <td><?= __($sectionLabelKeys[$sec] ?? $sec) ?></td>
          <td><?= number_format($mean, 2) ?></td>
          <td>
            <?php if ($mean < 3.0): ?>
              <span class="badge-danger"><?= __('badge_action_required') ?></span>
            <?php elseif ($mean < 3.5): ?>
              <span class="badge-warning"><?= __('badge_needs_attention') ?></span>
            <?php else: ?>
              <span class="badge-success"><?= __('badge_good') ?></span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

  </div>

  <div class="report-footer">
    <span>Debre Tabor University &mdash; Academic Staff Satisfaction Survey System</span>
    <span><?= __('report_confidential') ?? 'Confidential — For Internal Use Only' ?></span>
  </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
new Chart(document.getElementById('pdfGenderChart'), {
  type: 'bar',
  data: {
    labels: ['<?= __('gender_male') ?> (<?= $genderCounts['male'] ?>)', '<?= __('gender_female') ?> (<?= $genderCounts['female'] ?>)'],
    datasets: [{
      data: [<?= $maleAvg ?>, <?= $femaleAvg ?>],
      backgroundColor: ['rgba(79,142,247,0.85)', 'rgba(247,111,142,0.85)'],
      borderRadius: 6,
    }]
  },
  options: {
    responsive: true,
    scales: { y: { min: 0, max: 100, ticks: { callback: v => v + '%' } } },
    plugins: { legend: { display: false } }
  }
});

new Chart(document.getElementById('pdfSectionChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_values(array_map(fn($k) => __($sectionLabelKeys[$k] ?? $k), array_keys($sectionMeans)))) ?>,
    datasets: [{
      data: <?= json_encode(array_values($sectionMeans)) ?>,
      backgroundColor: <?= json_encode(array_values(array_map(
          fn($v) => $v < 3.0 ? 'rgba(220,38,38,0.75)' : ($v < 3.5 ? 'rgba(234,179,8,0.75)' : 'rgba(22,163,74,0.75)'),
          $sectionMeans
      ))) ?>,
      borderRadius: 6,
    }]
  },
  options: {
    responsive: true,
    scales: { y: { min: 0, max: 5 } },
    plugins: { legend: { display: false } }
  }
});
</script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
document.getElementById('downloadPdfBtn').addEventListener('click', async function () {
  const btn = this;
  btn.disabled = true;
  btn.textContent = '⏳ Generating...';
  try {
    const { jsPDF } = window.jspdf;
    const reportEl = document.querySelector('.report-page');
    const prevBg = reportEl.style.background;
    reportEl.style.background = '#ffffff';
    const canvas = await html2canvas(reportEl, { scale: 2, useCORS: true, logging: false, backgroundColor: '#ffffff' });
    reportEl.style.background = prevBg;
    const imgData = canvas.toDataURL('image/jpeg', 0.95);
    const pdf = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
    const pageW = pdf.internal.pageSize.getWidth();
    const pageH = pdf.internal.pageSize.getHeight();
    const imgH  = (canvas.height * pageW) / canvas.width;
    let yPos = 0; let remaining = imgH;
    while (remaining > 0) {
      pdf.addImage(imgData, 'JPEG', 0, yPos, pageW, imgH);
      remaining -= pageH;
      if (remaining > 0) { pdf.addPage(); yPos -= pageH; }
    }
    pdf.save('DTU_Survey_Report_' + new Date().toISOString().slice(0,10) + '.pdf');
  } catch (err) {
    alert('PDF generation failed: ' + err.message);
  }
  btn.disabled = false;
  btn.innerHTML = '&#11015; <?= __('btn_download_pdf') ?? 'Download PDF' ?>';
});
</script>
</body>
</html>
