<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

header("X-Frame-Options: SAMEORIGIN");            
header("X-Content-Type-Options: nosniff");        
header("Referrer-Policy: same-origin");
header(
    "Content-Security-Policy: default-src 'self'; "
    . "script-src 'self' 'unsafe-inline'; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
    . "font-src 'self' https://fonts.gstatic.com; "
    . "img-src 'self' data: blob:; "
    . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
);

require dirname(__DIR__) . '/bootstrap/app.php';

if (filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
}

use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Core\Auth;
use App\Core\Url;

Session::iniciar();
Session::verificarInatividade();

if (Session::usuarioId() === null && isset($_COOKIE[\App\Services\LembrarService::COOKIE])) {
    (new \App\Services\LembrarService())->restaurarSessao();
}

$request = Request::capture();
if (Auth::check() && Auth::user()->trocar_senha === 1) {
    
    if ($request->uri() !== '/trocar-senha' && $request->uri() !== '/logout') {
        Url::redirect('/trocar-senha');
    }
}

$router = new Router();
require dirname(__DIR__) . '/routes/web.php';

try {
    $response = $router->dispatch($request);
    
    if (is_string($response)) {
        echo $response;
    }
} catch (\Throwable $e) {
    
    error_log($e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
    
    http_response_code(500);
    echo \App\Core\View::render('errors.500', [], 'layouts.auth');
}