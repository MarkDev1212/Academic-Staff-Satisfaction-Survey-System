<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'dtu_survey');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ── SMTP Configuration ────────────────────────────────────────────────────────
// Update these values with your Gmail address and App Password.
// Gmail App Password: https://myaccount.google.com/apppasswords
define('SMTP_HOST',       'smtp.gmail.com');
define('SMTP_PORT',       465);
define('SMTP_USER',       'markosabebemark@gmail.com');
define('SMTP_PASS',       'mnajovytdnvayoma');   // 16-char App Password, no spaces
define('SMTP_FROM_NAME',  'DTU Survey System');
define('SURVEY_LOGIN_URL','http://localhost/dtu-accadami/public/login.php');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}
