<?php
// Load environment variables from .env file if they aren't loaded yet
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $envVariables = parse_ini_file($envFile);
    if ($envVariables) {
        foreach ($envVariables as $key => $value) {
            if (!isset($_ENV[$key])) {
                $_ENV[$key] = $value;
            }
        }
    }
}

// Define SMTP configuration constants
define('SMTP_HOST', $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com');
define('SMTP_PORT', $_ENV['SMTP_PORT'] ?? 587);
define('SMTP_USER', $_ENV['SMTP_USER'] ?? '');
define('SMTP_PASS', $_ENV['SMTP_PASS'] ?? '');
?>
