// ===== THEME — apply immediately to avoid flash =====
(function () {
  const saved = localStorage.getItem('theme') || 'light';
  document.documentElement.setAttribute('data-theme', saved);
})();

function updateThemeIcon(theme) {
  const icon = document.getElementById('themeIcon');
  if (icon) icon.textContent = theme === 'dark' ? '☀️' : '🌙';
}

document.addEventListener('DOMContentLoaded', function () {

  // ── Apply saved theme icon ────────────────────────────────────────────────
  const savedTheme = localStorage.getItem('theme') || 'light';
  updateThemeIcon(savedTheme);

  // ── Theme toggle ──────────────────────────────────────────────────────────
  const themeBtn = document.getElementById('themeToggle');
  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      localStorage.setItem('theme', next);
      updateThemeIcon(next);
    });
  }

  // ── Language toggle — now server-side via switch_lang.php ─────────────────
  // The langToggle button is rendered as an <a> tag pointing to switch_lang.php
  // No JS needed for language switching.

  // ── Survey form validation (used by survey_form.php) ─────────────────────
  // NOTE: The multi-step wizard in survey_form.php handles its own per-step
  // validation inline. This listener only validates the Likert sections (A-F)
  // as a final safety net on submit. The last step (open-ended questions) is
  // intentionally not required here.
  const form = document.getElementById('surveyForm');
  if (form) {
    form.addEventListener('submit', function (e) {
      // Only validate the 6 Likert sections — demographics are validated per-step
      const sections = ['A','B','C','D','E','F'];
      const counts = { A:8, B:6, C:6, D:6, E:6, F:7 };
      let missing = false;
      outer: for (const sec of sections) {
        for (let i = 0; i < counts[sec]; i++) {
          if (!form.querySelector(`input[name="q_${sec}_${i}"]:checked`)) {
            missing = true;
            const inputs = form.querySelectorAll(`input[name="q_${sec}_${i}"]`);
            if (inputs.length) {
              inputs[0].closest('tr')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            break outer;
          }
        }
      }
      if (missing) {
        e.preventDefault();
        alert(document.getElementById('validateMsg')?.dataset.msg
          || 'Please answer all required questions.');
      }
    });
  }
});
