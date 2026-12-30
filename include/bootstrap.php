<?php
declare(strict_types=1);

/* APIs must never print PHP warnings/notices as HTML. */
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
ob_start();

require_once __DIR__ . '/environment.php';

/** Return JSON even when the application fails before functions.php is loaded. */
function bootstrap_json_error(string $message, int $status = 500): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    http_response_code($status);
    echo json_encode([
        'success' => false,
        'message' => $message,
    ]);
    exit;
}

/* Register handlers before loading .env or any application dependency. */
register_shutdown_function(function (): void {
    $error = error_get_last();
    $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
    if (!$error || !in_array($error['type'], $fatalTypes, true)) {
        return;
    }

    error_log('Fatal PHP error: ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
    bootstrap_json_error('Internal server error. Check the PHP error log.', 500);
});

set_exception_handler(function ($exception): void {
    error_log(get_class($exception) . ': ' . $exception->getMessage());
    $isConfigurationError = $exception instanceof AppConfigurationException;
    $message = $isConfigurationError || env_value('APP_DEBUG', '0') === '1'
        ? $exception->getMessage()
        : 'Internal server error.';
    bootstrap_json_error($message, 500);
});

set_error_handler(function ($severity, $message, $file, $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

load_environment_file(APP_ROOT . '/.env');

date_default_timezone_set((string) env_value('APP_TIMEZONE', 'UTC'));

$autoload = APP_ROOT . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

require_once APP_ROOT . '/include/database.php';
require_once APP_ROOT . '/include/functions.php';
require_once APP_ROOT . '/include/calculations.php';
require_once APP_ROOT . '/include/theme.php';
require_once APP_ROOT . '/include/encryption.php';
require_once APP_ROOT . '/include/auth.php';
require_once APP_ROOT . '/include/permission.php';
require_once APP_ROOT . '/include/day-lock.php';
require_once APP_ROOT . '/include/mail.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header("Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Vary: Origin');

// Browser API calls use the Bearer header, not cookies. Do not expose the API
// to arbitrary origins even when ALLOWED_ORIGINS formerly contained "*".
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
$configured = array_filter(array_map('trim', explode(',', (string) env_value('ALLOWED_ORIGINS', ''))));
$host = (string) ($_SERVER['HTTP_HOST'] ?? '');
$host = preg_match('/^[A-Za-z0-9.\-\[\]:]+$/D', $host) ? $host : '';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$sameOrigin = $host !== '' ? $scheme . '://' . $host : '';
$appUrl = (string) env_value('APP_URL', '');
$appParts = parse_url($appUrl);
$appOrigin = '';
if (is_array($appParts) && in_array(strtolower((string) ($appParts['scheme'] ?? '')), ['http', 'https'], true)
    && !empty($appParts['host'])) {
    $appOrigin = strtolower((string) $appParts['scheme']) . '://' . strtolower((string) $appParts['host']);
    if (!empty($appParts['port'])) {
        $appOrigin .= ':' . (int) $appParts['port'];
    }
}
$permitted = $origin === '' ||
    ($sameOrigin !== '' && hash_equals($sameOrigin, $origin)) ||
    ($appOrigin !== '' && hash_equals($appOrigin, $origin)) ||
    (in_array($origin, $configured, true) && $origin !== '*' && $origin !== 'null');
if (!$permitted) {
    bootstrap_json_error('Cross-origin request is not permitted.', 403);
}
if ($origin !== '' && $permitted) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}
