<?php
declare(strict_types=1);

session_start();
$autoload = __DIR__ . '/../vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Router.php';
foreach (glob(__DIR__ . '/../app/Models/*.php') as $file) require_once $file;
require_once __DIR__ . '/../pdf/ticket.php';
require_once __DIR__ . '/../pdf/report.php';
require_once __DIR__ . '/../mail/SendConfirmation.php';
require_once __DIR__ . '/../mail/AlertMailer.php';
foreach (glob(__DIR__ . '/../app/Controllers/*.php') as $file) require_once $file;

$router = new Router();
$router->add('GET', '/', 'EventController', 'index');
$router->add('GET', '/events/create', 'EventController', 'showCreate');
$router->add('GET', '/dashboard', 'EventController', 'dashboard');
$router->add('GET', '/events/unregister', 'EventController', 'unregister');
$router->add('POST', '/api/events', 'ApiController', 'events');
$router->add('POST', '/api/events/create', 'ApiController', 'createEvent');
$router->add('POST', '/api/events/register', 'ApiController', 'register');
$router->add('GET', '/api/stats', 'ApiController', 'stats');
$router->add('GET', '/pdf/ticket', 'PdfController', 'ticket');
$router->add('GET', '/pdf/report', 'PdfController', 'report');
$router->dispatch();
