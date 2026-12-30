<?php
// Load .env file if present (for local development; Render env vars take precedence)
$envPaths = [__DIR__ . '/.env', dirname(__DIR__) . '/.env'];
foreach ($envPaths as $envPath) {
    if (is_file($envPath) && is_readable($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) continue;
            if (strpos($line, '=') === false) continue;
            list($key, $val) = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            if ((substr($val, 0, 1) === '"' && substr($val, -1) === '"') ||
                (substr($val, 0, 1) === "'" && substr($val, -1) === "'")) {
                $val = substr($val, 1, -1);
            }
            if (getenv($key) === false) {
                putenv("$key=$val");
                $_ENV[$key] = $val;
            }
        }
        break;
    }
}

$dev_data = array('id'=>'-1','firstname'=>'Developer','lastname'=>'','username'=>'dev_oretnom','password'=>'5da283a2d990e8d8512cf967df5bc0d0','last_login'=>'','date_updated'=>'','date_added'=>'');

$base_url = getenv('APP_URL') ?: getenv('RENDER_EXTERNAL_URL');
if (!$base_url) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        || (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base_url = $scheme . '://' . $host . '/';
    if (!empty($_SERVER['SCRIPT_NAME']) && strpos($_SERVER['SCRIPT_NAME'], '/purchase_order/') === 0) {
        $base_url .= 'purchase_order/';
    }
} else {
    $base_url = rtrim($base_url, '/') . '/';
}

if(!defined('base_url')) define('base_url', $base_url);
if(!defined('base_app')) define('base_app', str_replace('\\','/',__DIR__).'/' );
if(!defined('dev_data')) define('dev_data',$dev_data);

// Cloudflare D1 Configuration
$d1AccountId = getenv('CLOUDFLARE_ACCOUNT_ID') ?: (getenv('D1_ACCOUNT_ID') ?: '');
$d1DatabaseId = getenv('CLOUDFLARE_D1_DATABASE_ID') ?: (getenv('D1_DATABASE_ID') ?: '');
$d1ApiToken = getenv('CLOUDFLARE_API_TOKEN') ?: (getenv('D1_API_TOKEN') ?: '');

if(!defined('D1_ACCOUNT_ID')) define('D1_ACCOUNT_ID', $d1AccountId);
if(!defined('D1_DATABASE_ID')) define('D1_DATABASE_ID', $d1DatabaseId);
if(!defined('D1_API_TOKEN')) define('D1_API_TOKEN', $d1ApiToken);

// Legacy MySQL fallback constants
if(!defined('DB_SERVER')) define('DB_SERVER', getenv('DB_SERVER') ?: "localhost");
if(!defined('DB_USERNAME')) define('DB_USERNAME', getenv('DB_USERNAME') ?: "root");
if(!defined('DB_PASSWORD')) define('DB_PASSWORD', getenv('DB_PASSWORD') ?: "");
if(!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: "purchase_order_db");
?>
