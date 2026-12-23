<?php
use App\Controlador;
use App\Excepciones\ErrorHttp;
use App\Reloj;
use App\RepositorioPDO;
use App\ServicioParada;

$ruta = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

// Con "php -S" deja que el servidor entregue los archivos estáticos.
if (PHP_SAPI === 'cli-server' && $ruta !== '/' && $ruta !== '/index.php' && is_file(__DIR__ . $ruta)) {
    return false;
}

require __DIR__ . '/../vendor/autoload.php';

$archivo = getenv('APP_CONFIG') ?: __DIR__ . '/../config/config.php';
$config = require is_file($archivo) ? $archivo : __DIR__ . '/../config/ejemplo.php';
date_default_timezone_set($config['zona']);

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$controlador = null;
try {
    $repo = new RepositorioPDO(RepositorioPDO::conectar($config));
    $reloj = new Reloj($config['reloj']);
    $controlador = new Controlador($repo, new ServicioParada($repo, $reloj), $reloj);
    $controlador->atender($_SERVER['REQUEST_METHOD'], $ruta);
} catch (ErrorHttp $e) {
    http_response_code($e::CODIGO);
    $controlador->vista('error', ['codigo' => $e::CODIGO, 'mensaje' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><h1>500</h1><p>No se pudo completar la operación. No se guardó ningún cambio.</p>';
}
