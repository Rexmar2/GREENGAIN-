<?php
// GreenGain - main configuration
session_start();

// Composer packages (google/apiclient, vlucas/phpdotenv). Run: composer install
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
    if (class_exists('Dotenv\\Dotenv')) {
        Dotenv\Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
    }
}

require_once __DIR__ . '/../functions/helpers.php';
require_once __DIR__ . '/../functions/activity.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/redirect.php';
require_once __DIR__ . '/../functions/sessions.php';
require_once __DIR__ . '/../functions/disposals.php';

// Must match your folder name in htdocs
define('BASE_URL', getenv('GG_BASE_URL') ?: 'http://localhost/GREENGAIN_IT64');

define('DB_HOST', getenv('GG_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('GG_DB_NAME') ?: 'it64');
define('DB_USER', getenv('GG_DB_USER') ?: 'root');
define('DB_PASS', getenv('GG_DB_PASS') ?: '');

// ---- Google OAuth ----

define('GOOGLE_CLIENT_ID',     $_ENV['GOOGLE_CLIENT_ID']     ?? '');
define('GOOGLE_CLIENT_SECRET', $_ENV['GOOGLE_CLIENT_SECRET'] ?? '');
define('GOOGLE_REDIRECT_URI',  $_ENV['GOOGLE_REDIRECT_URI']  ?? BASE_URL . '/auth/google-callback.php');
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Connection Failed: " . $e->getMessage());
}