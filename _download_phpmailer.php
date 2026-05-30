<?php
$files = [
    'libs/PHPMailer/Exception.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/Exception.php',
    'libs/PHPMailer/PHPMailer.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/PHPMailer.php',
    'libs/PHPMailer/SMTP.php'      => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/SMTP.php',
];

foreach ($files as $dest => $url) {
    $ctx = stream_context_create(['http' => ['timeout' => 30, 'user_agent' => 'PHP']]);
    $content = @file_get_contents($url, false, $ctx);
    if ($content === false) {
        echo "FAILED: $dest\n";
    } else {
        file_put_contents($dest, $content);
        echo "OK: $dest (" . strlen($content) . " bytes)\n";
    }
}
echo "Done.\n";
