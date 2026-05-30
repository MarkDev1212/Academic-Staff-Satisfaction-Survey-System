<?php
// Legacy redirect — unified login now handles both roles
header('Location: login.php');
exit;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $db   = getDB();
        $stmt = $db->prepare(
            "SELECT emp_id, name, password FROM employees WHERE email = :e LIMIT 1"
        );
        $stmt->execute([':e' => $email]);
        $emp = $stmt->fetch();

        if ($emp && password_verify($password, $emp['password'])) {
            $_SESSION['emp_id']   = $emp['emp_id'];
            $_SESSION['emp_name'] = $emp['name'];
            header('Location: survey_form.php');
            exit;
        }
    }
    $error = 'Invalid credentials. / የተሳሳተ መረጃ ነው።';
}
?>
<!DOCTYPE html>
<html lang="am">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Employee Login - DTU Survey</title>
  <link rel="stylesheet" href="../assets/css/style.css"/>
</head>
<body>

<!-- Mini top bar (toggles only) -->
<div class="login-controls">
  <span></span>
  <div class="login-controls-right">
    <button id="langToggle" class="ctrl-btn ctrl-btn-icon" title="Toggle Language">
      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
           stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="2" y1="12" x2="22" y2="12"></line>
        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
      </svg>
    </button>
    <button id="themeToggle" class="ctrl-btn ctrl-btn-icon" title="Toggle Theme">
      <span id="themeIcon">🌙</span>
    </button>
  </div>
</div>

<main class="login-page">
  <div class="login-card">
    <div class="login-logo">DTU</div>
    <h2 class="am">የሰራተኞች መግቢያ</h2>
    <h2 class="en" style="display:none;">Employee Login</h2>
    <?php if ($error): ?>
      <p class="error-msg"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>
    <form method="POST">
      <div class="field">
        <label class="am">ኢሜይል</label>
        <label class="en" style="display:none;">Email</label>
        <input type="email" name="email" required autocomplete="username"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>
      </div>
      <div class="field">
        <label class="am">የይለፍ ቃል</label>
        <label class="en" style="display:none;">Password</label>
        <input type="password" name="password" required autocomplete="current-password"/>
      </div>
      <div class="login-actions">
        <a href="index.php" class="btn-secondary">
          <span class="am">← ወደ መነሻ</span>
          <span class="en" style="display:none;">← Back to Home</span>
        </a>
        <button type="submit" class="btn-submit">
          <span class="am">ግባ</span>
          <span class="en" style="display:none;">Login</span>
        </button>
      </div>
    </form>
  </div>
</main>

<script src="../assets/js/main.js"></script>
<script src="../assets/js/chatbot.js"></script>
</body>
</html>
