<?php
session_start();
require_once '../config/config.php';
require_once '../config/lang_helper.php';
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$db = getDB();

// CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $all = $db->query("SELECT * FROM survey_responses ORDER BY created_at DESC")->fetchAll();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="dtu_survey_responses.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['ID','Gender','Age','Education','Rank','Service Years','Department','Answers','Text Answers','Created At']);
    foreach ($all as $row) {
        $d = json_decode($row['demographics'], true);
        $t = json_decode($row['text_answers'], true);
        fputcsv($out, [$row['id'], $d['gender']??'', $d['age']??'', $d['education']??'',
            $d['rank']??'', $d['service_years']??'', $d['department']??'',
            $row['answers'], json_encode($t, JSON_UNESCAPED_UNICODE), $row['created_at']]);
    }
    fclose($out); exit;
}

// ── Analytics ─────────────────────────────────────────────────────────────────
$total   = (int)$db->query("SELECT COUNT(*) FROM survey_responses")->fetchColumn();
$allRows = $db->query("SELECT demographics, answers FROM survey_responses")->fetchAll();

// Per-gender accumulators
$genderSums   = ['male' => 0, 'female' => 0];
$genderCounts = ['male' => 0, 'female' => 0];

// Per-department: store raw Likert scores so we can compute a true mean
// Structure: $deptData[$dept] = ['sum' => float, 'count' => int, 'responses' => int]
$deptData = [];

// Per-section accumulators
$sectionSums   = [];
$sectionCounts = [];

foreach ($allRows as $r) {
    $demo = json_decode($r['demographics'], true) ?? [];
    $ans  = json_decode($r['answers'], true) ?? [];

    $gender = strtolower(trim($demo['gender'] ?? ''));
    $dept   = mb_convert_case(trim($demo['department'] ?? '') ?: 'Unknown', MB_CASE_TITLE, 'UTF-8');

    // Initialise department bucket
    if (!isset($deptData[$dept])) {
        $deptData[$dept] = ['sum' => 0.0, 'count' => 0, 'responses' => 0];
    }

    // Accumulate Likert scores (q_A_0 … q_F_n)
    $respSum = 0; $respCount = 0;
    foreach ($ans as $key => $val) {
        if (preg_match('/^q_([A-F])_\d+$/', $key, $m)) {
            $sec = $m[1];
            $sectionSums[$sec]   = ($sectionSums[$sec]   ?? 0) + (float)$val;
            $sectionCounts[$sec] = ($sectionCounts[$sec] ?? 0) + 1;
            $respSum   += (float)$val;
            $respCount++;
        }
    }

    if ($respCount > 0) {
        // Department: accumulate raw scores and item count for a true mean
        $deptData[$dept]['sum']       += $respSum;
        $deptData[$dept]['count']     += $respCount;
        $deptData[$dept]['responses'] += 1;

        // Gender: use per-response mean (1–5) then convert to %
        if (isset($genderCounts[$gender])) {
            $genderSums[$gender]   += $respSum / $respCount;
            $genderCounts[$gender] += 1;
        }
    }
}

// ── Gender averages (%) ───────────────────────────────────────────────────────
$maleAvg   = $genderCounts['male']   > 0
    ? round(($genderSums['male']   / $genderCounts['male'])   / 5 * 100, 1) : 0;
$femaleAvg = $genderCounts['female'] > 0
    ? round(($genderSums['female'] / $genderCounts['female']) / 5 * 100, 1) : 0;

// ── Department averages (%) — true mean of all Likert items per dept ──────────
// Formula: (sum of all item scores in dept) / (total items answered in dept) / 5 * 100
$deptAvgs = [];
foreach ($deptData as $dept => $data) {
    if ($data['count'] > 0) {
        $deptAvgs[$dept] = round(($data['sum'] / $data['count']) / 5 * 100, 1);
    }
}
// Sort highest → lowest
arsort($deptAvgs);

// ── Overall average (%) — weighted across all responses ──────────────────────
$totalLikertSum   = array_sum(array_column($deptData, 'sum'));
$totalLikertCount = array_sum(array_column($deptData, 'count'));
$overallAvg = $totalLikertCount > 0
    ? round(($totalLikertSum / $totalLikertCount) / 5 * 100, 1) : 0;

// ── Top / Least satisfied departments ────────────────────────────────────────
$topDept  = !empty($deptAvgs) ? array_key_first($deptAvgs) : 'N/A';
$lastDept = !empty($deptAvgs) ? array_key_last($deptAvgs)  : 'N/A';

// ── Section means (1–5 scale) ─────────────────────────────────────────────────
$sectionMeans = [];
foreach ($sectionSums as $sec => $sum) {
    $sectionMeans[$sec] = $sectionCounts[$sec] > 0
        ? round($sum / $sectionCounts[$sec], 2) : 0;
}

$sectionLabelKeys = [
    'A' => 'sec_A_title', 'B' => 'sec_B_title', 'C' => 'sec_C_title',
    'D' => 'sec_D_title', 'E' => 'sec_E_title', 'F' => 'sec_F_title',
];

$recent = $db->query("SELECT id, demographics, created_at FROM survey_responses ORDER BY created_at DESC LIMIT 8")->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= currentLang() ?>">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= __('admin_dashboard_title') ?> - DTU</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
  <link rel="stylesheet" href="../assets/css/admin.css"/>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
</head>
<body class="admin-body sidebar-layout">

<?php include 'sidebar.php'; ?>

<div class="admin-content">

  <!-- ── Fixed Topbar ── -->
  <div class="admin-topbar">
    <span class="topbar-title"><?= __('admin_dashboard_title') ?></span>
    <div class="topbar-actions">

      <!-- Export CSV -->
      <a href="?export=csv" class="topbar-btn">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        <?= __('admin_export_csv') ?>
      </a>

      <!-- Export PDF -->
      <a href="export_pdf.php" class="topbar-btn">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
        <?= __('admin_export_pdf') ?>
      </a>

      <!-- Language toggle (Globe SVG) -->
      <a href="switch_lang.php" class="topbar-icon-btn" title="Switch Language">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"/>
          <line x1="2" y1="12" x2="22" y2="12"/>
          <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
        </svg>
      </a>

      <!-- Theme toggle (Moon/Sun) -->
      <button id="themeToggle" class="topbar-icon-btn" title="Toggle Theme">
        <span id="themeIcon">🌙</span>
      </button>

      <!-- User chip -->
      <span class="topbar-user">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <?= htmlspecialchars($_SESSION['admin_user'] ?? 'Admin') ?>
      </span>
    </div>
  </div>

  <main class="admin-main">
    <h1 class="dash-title"><?= __('admin_dashboard_title') ?></h1>

    <!-- KPI Cards -->
    <div class="kpi-grid">

      <div class="kpi-card kpi-blue">
        <div class="kpi-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#4f8ef7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="18" y="3" width="4" height="18"/><rect x="10" y="8" width="4" height="13"/><rect x="2" y="13" width="4" height="8"/></svg>
        </div>
        <div class="kpi-body">
          <div class="kpi-num"><?= $total ?></div>
          <div class="kpi-label"><?= __('kpi_total') ?></div>
        </div>
      </div>

      <div class="kpi-card kpi-green">
        <div class="kpi-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
        </div>
        <div class="kpi-body">
          <div class="kpi-num"><?= $overallAvg ?>%</div>
          <div class="kpi-label"><?= __('kpi_avg_satisfaction') ?></div>
        </div>
      </div>

      <div class="kpi-card kpi-teal">
        <div class="kpi-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0d9488" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
        </div>
        <div class="kpi-body">
          <div class="kpi-num kpi-num-sm"><?= htmlspecialchars($topDept) ?></div>
          <div class="kpi-label"><?= __('kpi_top_dept') ?></div>
        </div>
      </div>

      <div class="kpi-card kpi-red">
        <div class="kpi-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        </div>
        <div class="kpi-body">
          <div class="kpi-num kpi-num-sm"><?= htmlspecialchars($lastDept) ?></div>
          <div class="kpi-label"><?= __('kpi_low_dept') ?></div>
        </div>
      </div>

    </div>

    <!-- Charts Row -->
    <div class="charts-grid-2">
      <div class="chart-card">
        <h3 class="chart-title"><?= __('chart_gender_gap') ?></h3>
        <div class="chart-canvas-wrap">
          <canvas id="genderChart"></canvas>
        </div>
      </div>
      <div class="chart-card">
        <h3 class="chart-title"><?= __('chart_section_means') ?></h3>
        <div class="section-alerts">
          <?php foreach ($sectionMeans as $sec => $mean): ?>
          <div class="section-alert-row">
            <span class="section-name"><?= __($sectionLabelKeys[$sec] ?? $sec) ?></span>
            <span class="section-score"><?= number_format($mean, 2) ?></span>
            <?php if ($mean < 3.0): ?>
              <span class="badge badge-danger"><?= __('badge_action_required') ?></span>
            <?php elseif ($mean < 3.5): ?>
              <span class="badge badge-warning"><?= __('badge_needs_attention') ?></span>
            <?php else: ?>
              <span class="badge badge-success"><?= __('badge_good') ?></span>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="chart-canvas-wrap">
          <canvas id="sectionChart"></canvas>
        </div>
      </div>
    </div>

    <!-- Departmental Ranking -->
    <?php if (!empty($deptAvgs)): ?>
    <div class="chart-card" style="margin-bottom:24px;">
      <h3 class="chart-title"><?= __('chart_dept_ranking') ?></h3>
      <div class="chart-canvas-wrap" style="min-height:<?= max(320, count($deptAvgs) * 48) ?>px;">
        <canvas id="deptChart"></canvas>
      </div>
    </div>
    <?php endif; ?>

    <!-- Recent Responses -->
    <div class="table-card">
      <h3 class="chart-title"><?= __('recent_responses') ?></h3>
      <div class="table-wrapper">
        <table class="admin-table">
          <thead>
            <tr>
              <th>#</th>
              <th><?= __('col_gender') ?></th>
              <th><?= __('col_age') ?></th>
              <th><?= __('col_education') ?></th>
              <th><?= __('col_rank') ?></th>
              <th><?= __('col_service') ?></th>
              <th><?= __('col_department') ?></th>
              <th><?= __('col_date') ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent as $r):
              $d = json_decode($r['demographics'], true); ?>
            <tr>
              <td><?= $r['id'] ?></td>
              <td><?= htmlspecialchars($d['gender'] ?? '') ?></td>
              <td><?= htmlspecialchars($d['age'] ?? '') ?></td>
              <td><?= htmlspecialchars($d['education'] ?? '') ?></td>
              <td><?= htmlspecialchars($d['rank'] ?? '') ?></td>
              <td><?= htmlspecialchars($d['service_years'] ?? '') ?></td>
              <td><?= htmlspecialchars($d['department'] ?? '') ?></td>
              <td><?= htmlspecialchars($r['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div><!-- /admin-content -->

<script>
// Register datalabels plugin globally
Chart.register(ChartDataLabels);

// Shared datalabel style for vertical bars (value on top)
const dlTop = {
  anchor: 'end',
  align: 'top',
  offset: 4,
  font: { weight: 'bold', size: 13 },
  color: getComputedStyle(document.documentElement).getPropertyValue('--text').trim() || '#1a1d2e',
  clip: false,
};

// Shared datalabel style for horizontal bars (value at end)
const dlEnd = {
  anchor: 'end',
  align: 'right',
  offset: 6,
  font: { weight: 'bold', size: 12 },
  color: getComputedStyle(document.documentElement).getPropertyValue('--text').trim() || '#1a1d2e',
  clip: false,
  formatter: v => v + '%',
};

// Shared axis tick font
const tickFont = { size: 13 };

// ── Gender Bar Chart ──────────────────────────────────────────────
new Chart(document.getElementById('genderChart'), {
  type: 'bar',
  data: {
    labels: [
      '<?= __('gender_male') ?> (<?= $genderCounts['male'] ?>)',
      '<?= __('gender_female') ?> (<?= $genderCounts['female'] ?>)'
    ],
    datasets: [{
      data: [<?= $maleAvg ?>, <?= $femaleAvg ?>],
      backgroundColor: ['rgba(79,142,247,0.85)', 'rgba(247,111,142,0.85)'],
      borderColor: ['#4f8ef7', '#f76f8e'],
      borderWidth: 2,
      borderRadius: 8,
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    layout: { padding: { top: 28 } },
    scales: {
      y: {
        min: 0, max: 110,
        ticks: { callback: v => v <= 100 ? v + '%' : '', font: tickFont },
        grid: { color: 'rgba(128,128,128,0.12)' }
      },
      x: { ticks: { font: tickFont } }
    },
    plugins: {
      legend: { display: false },
      datalabels: { ...dlTop, formatter: v => v + '%' }
    }
  }
});

// ── Section Bar Chart ─────────────────────────────────────────────
const secLabels = <?= json_encode(array_values(array_map(
    fn($k) => __($sectionLabelKeys[$k] ?? $k),
    array_keys($sectionMeans)
))) ?>;
const secAvgs = <?= json_encode(array_values($sectionMeans)) ?>;

new Chart(document.getElementById('sectionChart'), {
  type: 'bar',
  data: {
    labels: secLabels,
    datasets: [{
      data: secAvgs,
      backgroundColor: secAvgs.map(v =>
        v < 3.0 ? 'rgba(220,38,38,0.75)' : v < 3.5 ? 'rgba(234,179,8,0.75)' : 'rgba(22,163,74,0.75)'
      ),
      borderRadius: 6,
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    layout: { padding: { top: 28 } },
    scales: {
      y: {
        min: 0, max: 6,
        ticks: { stepSize: 1, font: tickFont },
        grid: { color: 'rgba(128,128,128,0.12)' }
      },
      x: { ticks: { font: { size: 11 } } }
    },
    plugins: {
      legend: { display: false },
      datalabels: { ...dlTop, formatter: v => v.toFixed(2) }
    }
  }
});

<?php if (!empty($deptAvgs)): ?>
// ── Departmental Horizontal Bar Chart (sorted highest → lowest) ──
// Labels include response count: "Dept Name (n responses)"
const deptLabels = <?= json_encode(array_map(
    fn($dept) => $dept . ' (' . $deptData[$dept]['responses'] . ')',
    array_keys($deptAvgs)
)) ?>;
const deptData   = <?= json_encode(array_values($deptAvgs)) ?>;
const deptColors = deptData.map(v =>
    v >= 70 ? 'rgba(22,163,74,0.75)' : v >= 50 ? 'rgba(79,142,247,0.75)' : 'rgba(220,38,38,0.75)'
);

new Chart(document.getElementById('deptChart'), {
  type: 'bar',
  data: {
    labels: deptLabels,
    datasets: [{
      data: deptData,
      backgroundColor: deptColors,
      borderRadius: 6,
    }]
  },
  options: {
    indexAxis: 'y',
    responsive: true,
    maintainAspectRatio: false,
    layout: { padding: { right: 60 } },
    scales: {
      x: {
        min: 0, max: 110,
        ticks: { callback: v => v <= 100 ? v + '%' : '', font: tickFont },
        grid: { color: 'rgba(128,128,128,0.12)' }
      },
      y: { ticks: { font: { size: 12 } } }
    },
    plugins: {
      legend: { display: false },
      tooltip: {
        callbacks: {
          label: ctx => ' Avg: ' + ctx.parsed.x + '%',
          afterLabel: ctx => {
            const responses = <?= json_encode(array_values(array_column($deptData, 'responses'))) ?>;
            return 'Responses: ' + (responses[ctx.dataIndex] ?? '');
          }
        }
      },
      datalabels: { ...dlEnd }
    }
  }
});
<?php endif; ?>
</script>
<script src="../assets/js/main.js"></script>
</body>
</html>
