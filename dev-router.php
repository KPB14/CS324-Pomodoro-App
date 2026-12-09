<?php
declare(strict_types=1);

// Router for the loopback-only PHP development server, optionally behind cloudflared.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if ($path === '/') {
    $path = '/index.php';
}
// Serve only allowlisted project routes.
$root = realpath(__DIR__);
$file = realpath(__DIR__ . $path);
$relative = $file === false ? '' : str_replace('\\', '/', substr($file, strlen($root)));
$allowed = preg_match('~^/(?:index\.php|logic-test\.html|Pages/[^/]+\.(?:php|html)|API/(?:login|logout|register|tasks|request-reset)\.php|CSS/[^/]+\.css|JS/[^/]+\.js)$~D', $relative);
if ($file === false || !is_file($file) || !str_starts_with($file, $root . DIRECTORY_SEPARATOR) || !$allowed) {
    http_response_code(404);
    echo 'Not found';
    return;
}

// Only enable proxy headers explicitly, with the server bound to 127.0.0.1.
if (getenv('DEV_TRUST_LOCAL_PROXY') === '1'
    && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
    require $file;
    return;
}

$types = ['html' => 'text/html; charset=utf-8', 'css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8'];
header('Content-Type: ' . $types[pathinfo($file, PATHINFO_EXTENSION)]);
readfile($file);
