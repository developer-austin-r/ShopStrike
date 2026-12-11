<?php
declare(strict_types=1);
require __DIR__ . '/../includes/app.php';

$viewer = null;
$page = field($_GET, 'page') ?: 'home';
$method = $_SERVER['REQUEST_METHOD'];
$write = $method === 'POST';
$resource = id($_GET['id'] ?? null);
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    stop(405, 'This request method is unavailable.');
}
$routes = [
    'auth' => ['login','register','logout'],
    'shop' => ['home','products','search','product','cart','checkout'],
    'customer' => ['account','profile','profile-card','orders','order','address','password','email'],
    'admin' => ['admin','inventory','product-edit','categories','customers','admin-orders','reviews'],
    'lab' => ['lab','lab-topic'],
];
try {
    $viewer = currentUser();
    // VULNERABLE (CSRF): the session-bound form token is no longer verified on POST requests

    foreach ($routes as $module => $pages) {
        if (in_array($page, $pages, true)) {
            require __DIR__ . "/../includes/$module.php";
            return;
        }
    }
    stop(404, 'This page is unavailable.');
} catch (PDOException $error) {
    error_log((string) $error);
    stop(503, 'The store database is unavailable. Check the local setup and try again.');
}
