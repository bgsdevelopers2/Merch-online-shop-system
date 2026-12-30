<?php
// Load .env from project root or app directory if present (for local development)
(function () {
    $candidates = array(
        __DIR__ . '/.env',
        dirname(__DIR__, 2) . '/.env',
    );
    foreach ($candidates as $envPath) {
        if (!is_file($envPath) || !is_readable($envPath)) {
            continue;
        }
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            continue;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === '#') {
                continue;
            }
            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $eqPos));
            $val = trim(substr($trimmed, $eqPos + 1));
            if (strlen($val) >= 2 && (($val[0] === '"' && $val[strlen($val) - 1] === '"') || ($val[0] === "'" && $val[strlen($val) - 1] === "'"))) {
                $val = substr($val, 1, -1);
            }
            if ($key !== '' && getenv($key) === false) {
                putenv($key . '=' . $val);
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
        break;
    }
})();

$dev_data = array('id'=>'-1','firstname'=>'Developer','lastname'=>'','username'=>'dev_oretnom','password'=>'5da283a2d990e8d8512cf967df5bc0d0','last_login'=>'','date_updated'=>'','date_added'=>'');

if (!defined('base_url')) {
    $envBaseUrl = getenv('BASE_URL') ?: getenv('RENDER_EXTERNAL_URL');
    if (!empty($envBaseUrl)) {
        $detectedBaseUrl = rtrim($envBaseUrl, '/') . '/';
    } elseif (!empty($_SERVER['HTTP_HOST'])) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
        $scheme = $isHttps ? 'https' : 'http';
        $detectedBaseUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . '/';
    } else {
        $detectedBaseUrl = 'http://localhost/';
    }
    define('base_url', $detectedBaseUrl);
}

if(!defined('base_app')) define('base_app', str_replace('\\','/',__DIR__).'/' );
if(!defined('dev_data')) define('dev_data',$dev_data);

// Database driver: defaults to Cloudflare D1 when CF_D1_DATABASE_ID is set
if(!defined('DB_DRIVER')) define('DB_DRIVER', getenv('DB_DRIVER') ?: (getenv('CF_D1_DATABASE_ID') ? 'd1' : 'mysql'));

// Cloudflare D1 credentials (supplied via Render / environment variables or local .env)
if(!defined('CF_ACCOUNT_ID')) define('CF_ACCOUNT_ID', getenv('CF_ACCOUNT_ID') ?: '');
if(!defined('CF_D1_DATABASE_ID')) define('CF_D1_DATABASE_ID', getenv('CF_D1_DATABASE_ID') ?: '');
if(!defined('CF_D1_DATABASE_NAME')) define('CF_D1_DATABASE_NAME', getenv('CF_D1_DATABASE_NAME') ?: 'Merch-online-shop-system');
if(!defined('CF_API_TOKEN')) define('CF_API_TOKEN', getenv('CF_API_TOKEN') ?: '');

// Optional MySQL fallback configuration
if(!defined('DB_SERVER')) define('DB_SERVER', getenv('DB_SERVER') ?: "localhost");
if(!defined('DB_USERNAME')) define('DB_USERNAME', getenv('DB_USERNAME') ?: "root");
if(!defined('DB_PASSWORD')) define('DB_PASSWORD', getenv('DB_PASSWORD') ?: "");
if(!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: "vloggers_merch_db");
?>
