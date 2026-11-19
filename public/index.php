<?php
// Suppress error output to browser — errors must NEVER appear inside HTML/JS/SSE streams.
// Log to file instead. This overrides Laragon's php.ini display_errors=On.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);

require '../helpers.php';

require basePath('Framework/Router.php');
require basePath('Framework/Session.php');

Session::start();

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

$router = new Router;

$url = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];


$routes = require basePath('routes.php');

$router->dispatch($url, $method);
