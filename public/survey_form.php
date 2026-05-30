<?php
session_start();
require_once '../config/lang_helper.php';
if (!isset($_SESSION['emp_id']) || ($_SESSION['user_role'] ?? '') !== 'employee') {
    header('Location: login.php'); exit;
}
// Block access if employee hasn't changed their temporary password yet
if (!empty($_SESSION['is_temp_password'])) { header('Location: change_password.php'); exit; }
require_once '../config/config.php';
$db  = getDB();
$chk = $db->prepare("SELECT has_voted FROM employees WHERE emp_id = :id LIMIT 1");
$chk->execute([':id' => $_SESSION['emp_id']]);
$row = $chk->fetch();
if ($row && $row['has_voted']) { header('Location: thankyou.php?already=1'); exit; }

// ── Survey sections — keys driven by JSON translations ────────────────────────
$sections = [
  'A' => [
    'title_key' => 'sec_A_title',
    'items' => [
      ['am'=>'የዉጤት ትኮር አሞላል ስራን መሰረት ያደረገ ነው።','en'=>'The Work Is Based on Outcome-oriented Approach.'],
      ['am'=>'በትምህርት ክፍሉ አስፈላጊ ሰራተኞች ተቀጥረዋል።','en'=>'Necessary staff are employed in the department'],
      ['am'=>'በትምህርት ክፍሉ ወሰጥ ከስራ ዉጭ የሆነ ሰራተኛ አለ','en'=>'There is a inactive staff in the department'],
      ['am'=>'መመሪያዎች ደንቦች በትክክለኛው ጊዜ ይቅርባሉ','en'=>'Guidelines and issues are interpreted on time'],
      ['am'=>'በየ ደረጃው ተጠያቂነት እና ግልጸኝነት ያለው አሰርና ስርዓት ተዘርግቷል','en'=>'A system and process that ensure accountablity and transparency at every level has beeen establishd.'],
      ['am'=>'ወጥ የሆነ የአሰራር ስርዓት አለ','en'=>'There is a consistent work system'],
      ['am'=>'ትግባር እና ኃላፊነት በግልጽ  ተለይቷል','en'=>'Roles and responsibilities are clearly assigned'],
      ['am'=>'በስራ ክፍሉ የተሻሻሉ አሰራሮች አሉ','en'=>'There are improved practices in the workplace.'],
    ]
  ],
  'B' => [
    'title_key' => 'sec_B_title',
    'items' => [
      ['am'=>'በትምህርት ክፍሉ አስፈላጊ ግብዓት በተገቢው ጊዜ ይቀርባል','en'=>'Necessary resources are provided on time'],
      ['am'=>'በትምህርት ክፍሉ ቢሮ ቁሳቁስ የተሟሉ ነናቸው','en'=>'Office equipment is complete and adequate'],
      ['am'=>'የግብዓት እጥረት አለ','en'=>'There is  shortage of resources'],
      ['am'=>'ማራኪ (ምቹ) የስራ አካባቢ አለ','en'=>'There is a comfortable work environment'],
      ['am'=>'በስራ ላይ እንድንቆይ የሚያደርጉ በቂ መዝናኛዎች አሉ','en'=>'There are enough entertainments keep us in work.'],
      ['am'=>'የሰራተኛዉ  የስራ ሁኔታ የሚደግፉ ማህበራት ተቋቁመዋል','en'=>'Satisfactory social associations have been established'],
    ]
  ],
  'C' => [
    'title_key' => 'sec_C_title',
    'items' => [
      ['am'=>'በመመሪያ የተፈቀዱ  ጥቅማ ጥቅሞች ለሰራተኞች ይደርሳሉ','en'=>'Entitled benefits reach employees on time'],
      ['am'=>'በዩኒቨርሲቲው የማበረታቻ ስርዓት አለ','en'=>'The university has a benefit system'],
      ['am'=>'የሚሰጠው ማበረታቻ አፈጽጸም ግልጸኝነት አለው','en'=>'The benefits given are adequate'],
      ['am'=>'የሚሰጠው ማበረታቻ መንፈሳዊ ዉድድር ይፈጥራል','en'=>'The benefits create spiritual motivation'],
      ['am'=>'የማበረታቻ ስርዓቱ ስራን መሰረት ያደረ ነው','en'=>'The benefit system is merit-based'],
      ['am'=>'የማበረታቻ አሸናፊዎች የሚታመንባቸዉና  የሚታወቁ ናቸው','en'=>'Benefit procedures are transparent and known'],
    ]
  ],
  'D' => [
    'title_key' => 'sec_D_title',
    'items' => [
      ['am'=>'ኃላፊዎች  መመሪያዎችንና አሰራሮችን በማያሻማ ሁኔታ ያስተላልፋሉ','en'=>'Supervisors manage staff in a satisfactory manner'],
      ['am'=>'የሚሰጡ ድጋፍ እና ክትትል አስፈላጊ ናቸው','en'=>'Support and follow-up given are necessary'],
      ['am'=>'የማናጅመንቱ አሰራር አሰታፊ ነው','en'=>'The communication system is participatory'],
      ['am'=>'በየ ደረጃው የሚደረጉ ግንኙነቶች ፈጣን ናቸው','en'=>'Communications at all levels are fast'],
      ['am'=>'በትምህርት ክፍሉ የስራ ጫና የለም','en'=>'Work roles in the department are clear'],
      ['am'=>'በየ ደረጃው የሚደረጉ ግንኙነቶች ግልጽ ናቸው','en'=>'Communications at all levels are effective'],
    ]
  ],
  'E' => [
    'title_key' => 'sec_E_title',
    'items' => [
      ['am'=>'ተገቢ የአቅም ግንባታ ስልጠና ይሰጣል','en'=>'Appropriate capacity-building training is provided'],
      ['am'=>'የውስጥና የውጭ ልምድ ልውውጥ ይደረጋል','en'=>'Internal and external experience sharing/exchanges are conducted.'],
      ['am'=>'የሚሰጡ ስልጠናዎች የታቀዱና ተገቢ ናቸው','en'=>'Trainings provided are well-planned and relevant.'],
      ['am'=>'በአዋጆች፣ ደንቦች፣ መመሪያዎች እና አሰራሮች ላይ አስተማሪ ውይይቶች ይደረጋሉ','en'=>'Educational discussions are held on policies, regulations, directives, and procedures.'],
      ['am'=>'የሚሰጡ ስልጠናዎች ጥራት ያላቸው የማሰልጠኛ ሰነዶች አሏቸው','en'=>'Trainings provided use high-quality training materials/documents'],
      ['am'=>'የሚሰጡ ስልጠናዎች የመፈፀም ብቃትን የሚጨምሩ ናቸው','en'=>'Trainings provided enhance implementation capacity.'],
     
    ]
  ],
  'F' => [
    'title_key' => 'sec_F_title',
    'items' => [
      ['am'=>'በዩኒቨርሲቲው መልካም አስተዳደር ችግር የለም','en'=>'There are no good governance problems at the university'],
      ['am'=>'የዩኒቨርሲቲው አመራር ለመልካም አስተዳደር ጉዳዮች ትኩረት ያደርጋል','en'=>'University management gives attention to good governance'],
      ['am'=>'የሚነሱ የመልካም አስተዳደር ጉዳዮች ፈጣን ምላሽ ይሰጣቸዋል','en'=>'Good governance issues get timely responses'],
      ['am'=>'የቅሬታ ማስተናገጃ ስርዓት አለ','en'=>'There is a grievance handling system'],
      ['am'=>'የሚቀርቡ ቅሬታዎች ተገቢና ፈጣን ምላሽ ይሰጣቸዋል','en'=>'Complaints receive fair and timely responses'],
      ['am'=>'ብልሹ አሰራሮችን ለማረም ጥረት ይደረጋል','en'=>'Efforts are made to improve corrupt practices'],
      ['am'=>'ፍትሃዊ የሆነ የዲሲፕሊን እርምጃ ይወሰዳል','en'=>'Fair disciplinary measures are taken'],
    ]
  ],
];

$lang       = currentLang();
$scale_keys = ['scale_very_high','scale_high','scale_medium','scale_low','scale_very_low'];
$scale_vals = ['5','4','3','2','1'];
$totalSteps = count($sections) + 2;
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="ltr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>DTU Survey Form</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>
<?php include 'header.php'; ?>
<main class="survey-main">

  <!-- Hidden span carries the validation message for JS -->
  <span id="validateMsg" data-msg="<?= htmlspecialchars(__('validate_all')) ?>" style="display:none;"></span>

  <!-- Progress Bar -->
  <div class="wizard-progress">
    <div class="wizard-step-label">
      <?= sprintf(__('survey_step_label'), '<span id="currentStep">1</span>', $totalSteps) ?>
    </div>
    <div class="wizard-bar-track">
      <div class="wizard-bar-fill" id="wizardBarFill" style="width:<?= round(100/$totalSteps) ?>%"></div>
    </div>
  </div>

  <form id="surveyForm" action="submit.php" method="POST" novalidate>

    <!-- STEP 1: General Info -->
    <div class="wizard-step active" data-step="1" style="display:block;">
      <section class="form-section">
        <h2 class="section-title"><?= __('survey_general_info') ?></h2>

        <div class="form-row">
          <label for="sel_gender"><?= __('q_gender') ?></label>
          <select id="sel_gender" name="gender" class="survey-select" required>
            <option value="" disabled selected><?= isEnglish() ? '— Select —' : '— ይምረጡ —' ?></option>
            <option value="male"><?= __('gender_male') ?></option>
            <option value="female"><?= __('gender_female') ?></option>
          </select>
        </div>

        <div class="form-row">
          <label for="sel_age"><?= __('q_age') ?></label>
          <select id="sel_age" name="age" class="survey-select" required>
            <option value="" disabled selected><?= isEnglish() ? '— Select —' : '— ይምረጡ —' ?></option>
            <option value="18-28">18–28</option>
            <option value="29-38">29–38</option>
            <option value="39-50">39–50</option>
            <option value="51+"><?= __('age_51plus') ?></option>
          </select>
        </div>

        <div class="form-row">
          <label for="sel_education"><?= __('q_education') ?></label>
          <select id="sel_education" name="education" class="survey-select" required>
            <option value="" disabled selected><?= isEnglish() ? '— Select —' : '— ይምረጡ —' ?></option>
            <option value="bachelor"><?= __('edu_bachelor') ?></option>
            <option value="masters"><?= __('edu_masters') ?></option>
            <option value="phd"><?= __('edu_phd') ?></option>
          </select>
        </div>

        <div class="form-row">
          <label for="sel_rank"><?= __('q_rank') ?></label>
          <select id="sel_rank" name="rank" class="survey-select" required>
            <option value="" disabled selected><?= isEnglish() ? '— Select —' : '— ይምረጡ —' ?></option>
            <option value="grad_asst_1"><?= __('rank_grad1') ?></option>
            <option value="grad_asst_2"><?= __('rank_grad2') ?></option>
            <option value="asst_lecturer"><?= __('rank_asst_lec') ?></option>
            <option value="lecturer"><?= __('rank_lec') ?></option>
            <option value="asst_professor"><?= __('rank_asst_prof') ?></option>
            <option value="assoc_professor"><?= __('rank_assoc_prof') ?></option>
            <option value="professor"><?= __('rank_prof') ?></option>
          </select>
        </div>

        <div class="form-row">
          <label for="sel_service"><?= __('q_service') ?></label>
          <select id="sel_service" name="service_years" class="survey-select" required>
            <option value="" disabled selected><?= isEnglish() ? '— Select —' : '— ይምረጡ —' ?></option>
            <option value="1-5"><?= __('service_1_5') ?></option>
            <option value="5-10"><?= __('service_5_10') ?></option>
            <option value="10+"><?= __('service_10plus') ?></option>
          </select>
        </div>

      </section>
      <div class="wizard-nav">
        <span></span>
        <button type="button" class="btn-next"><?= __('btn_next') ?></button>
      </div>
    </div>

    <!-- STEPS 2-7: Likert Sections -->
    <?php $stepNum = 2; foreach ($sections as $secKey => $sec): ?>
    <div class="wizard-step" data-step="<?= $stepNum ?>" style="display:none;">
      <section class="form-section likert-section">
        <h2 class="section-title"><?= __($sec['title_key']) ?></h2>
        <div class="table-wrapper">
          <table class="likert-table">
            <thead>
              <tr>
                <th class="num-col">#</th>
                <th class="q-col"><?= __('questions_col') ?></th>
                <?php foreach ($scale_keys as $sk): ?>
                  <th class="scale-col"><?= __($sk) ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($sec['items'] as $qi => $item):
                $qname = "q_{$secKey}_{$qi}";
                $qtext = htmlspecialchars($item[$lang] ?? $item['am']);
              ?>
              <tr>
                <td class="num-col"><?= $qi + 1 ?></td>
                <td class="q-col"><?= $qtext ?></td>
                <?php foreach ($scale_vals as $val): ?>
                  <td class="scale-col"><input type="radio" name="<?= $qname ?>" value="<?= $val ?>"/></td>
                <?php endforeach; ?>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
      <div class="wizard-nav">
        <button type="button" class="btn-prev"><?= __('btn_prev') ?></button>
        <button type="button" class="btn-next"><?= __('btn_next') ?></button>
      </div>
    </div>
    <?php $stepNum++; endforeach; ?>

    <!-- STEP 8: Additional Questions -->
    <div class="wizard-step" data-step="<?= $totalSteps ?>" style="display:none;">
      <section class="form-section">
        <h2 class="section-title"><?= __('survey_additional') ?></h2>

        <div class="form-row">
          <p><?= __('q_overall_satisfaction') ?></p>
          <div class="radio-group wrap">
            <?php foreach ([1,2,3,4,5] as $v):
              $scaleKey = ['scale_very_low','scale_low','scale_medium','scale_high','scale_very_high'][$v-1];
            ?>
            <label><input type="radio" name="overall_satisfaction" value="<?= $v ?>"/> <?= __($scaleKey) ?></label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="form-row">
          <label for="low_reasons"><?= __('q_low_reasons') ?></label>
          <textarea id="low_reasons" name="low_reasons" rows="4" class="full-width"></textarea>
        </div>

        <div class="form-row">
          <p><?= __('q_uni_performance') ?></p>
          <div class="radio-group wrap">
            <?php foreach ([1,2,3,4,5] as $v):
              $scaleKey = ['scale_very_low','scale_low','scale_medium','scale_high','scale_very_high'][$v-1];
            ?>
            <label><input type="radio" name="university_performance" value="<?= $v ?>"/> <?= __($scaleKey) ?></label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="form-row">
          <label for="services_improve"><?= __('q_services_improve') ?></label>
          <textarea id="services_improve" name="services_improve" rows="4" class="full-width"></textarea>
        </div>

        <div class="form-row">
          <label for="staff_advice"><?= __('q_staff_advice') ?></label>
          <textarea id="staff_advice" name="staff_advice" rows="4" class="full-width"></textarea>
        </div>

        <div class="form-row">
          <label for="additional_comments"><?= __('q_additional_comments') ?></label>
          <textarea id="additional_comments" name="additional_comments" rows="4" class="full-width"></textarea>
        </div>
      </section>

      <div class="wizard-nav">
        <button type="button" class="btn-prev"><?= __('btn_prev') ?></button>
        <button type="submit" class="btn-submit"><?= __('btn_submit') ?></button>
      </div>
    </div>

  </form>
</main>

<script src="../assets/js/main.js"></script>
<script src="../assets/js/chatbot.js"></script>
<script>
(function () {
  const TOTAL = <?= $totalSteps ?>;
  let current = 1;
  const barFill = document.getElementById('wizardBarFill');
  const stepLbl = document.getElementById('currentStep');
  const msg     = document.getElementById('validateMsg')?.dataset.msg || 'Please answer all questions.';

  const stepFields = {
    1: ['gender', 'age', 'education', 'rank', 'service_years'],
    2: <?= json_encode(array_map(fn($i) => "q_A_{$i}", range(0, count($sections['A']['items'])-1))) ?>,
    3: <?= json_encode(array_map(fn($i) => "q_B_{$i}", range(0, count($sections['B']['items'])-1))) ?>,
    4: <?= json_encode(array_map(fn($i) => "q_C_{$i}", range(0, count($sections['C']['items'])-1))) ?>,
    5: <?= json_encode(array_map(fn($i) => "q_D_{$i}", range(0, count($sections['D']['items'])-1))) ?>,
    6: <?= json_encode(array_map(fn($i) => "q_E_{$i}", range(0, count($sections['E']['items'])-1))) ?>,
    7: <?= json_encode(array_map(fn($i) => "q_F_{$i}", range(0, count($sections['F']['items'])-1))) ?>,
    8: [], // last step — textareas only, no required radio fields
  };

  // Show step n — clamps to [1, TOTAL] and updates current
  function showStep(n) {
    n = Math.max(1, Math.min(n, TOTAL));
    current = n;

    document.querySelectorAll('.wizard-step').forEach(s => {
      s.style.display = 'none';
      s.classList.remove('active');
    });
    const target = document.querySelector(`.wizard-step[data-step="${n}"]`);
    if (target) { target.style.display = 'block'; target.classList.add('active'); }
    if (barFill) barFill.style.width = Math.round((n / TOTAL) * 100) + '%';
    if (stepLbl) stepLbl.textContent = n;
    (document.querySelector('.wizard-progress') || document.body).scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  // Validate all required fields on step n; highlight invalid ones in red
  function validateStep(n) {
    const names  = stepFields[n] || [];
    const form   = document.getElementById('surveyForm');
    const stepEl = document.querySelector(`.wizard-step[data-step="${n}"]`);
    let firstInvalid = null;

    // Clear previous red highlights on this step
    stepEl?.querySelectorAll('.field-error').forEach(el => el.classList.remove('field-error'));

    for (const name of names) {
      const selectEl = form.querySelector(`select[name="${name}"]`);
      if (selectEl) {
        if (!selectEl.value) {
          selectEl.classList.add('field-error');
          if (!firstInvalid) firstInvalid = selectEl;
        }
      } else {
        if (!form.querySelector(`input[name="${name}"]:checked`)) {
          const radios    = form.querySelectorAll(`input[name="${name}"]`);
          const container = radios[0]?.closest('tr') || radios[0]?.closest('.form-row');
          if (container) {
            container.classList.add('field-error');
            if (!firstInvalid) firstInvalid = container;
          }
        }
      }
    }

    if (firstInvalid) {
      firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
      setTimeout(() => stepEl?.querySelectorAll('.field-error').forEach(el => el.classList.remove('field-error')), 3000);
      alert(msg);
      return false;
    }
    return true;
  }

  // Next — validate THEN advance (never mutate current before validation)
  document.querySelectorAll('.btn-next').forEach(btn => {
    btn.addEventListener('click', () => {
      if (validateStep(current)) showStep(current + 1);
    });
  });

  // Prev — just go back, no validation needed
  document.querySelectorAll('.btn-prev').forEach(btn => {
    btn.addEventListener('click', () => showStep(current - 1));
  });

  // Submit — validate last step before allowing form to post
  document.getElementById('surveyForm').addEventListener('submit', e => {
    if (!validateStep(TOTAL)) e.preventDefault();
  });

  showStep(1);
})();
</script>
</body>
</html>
