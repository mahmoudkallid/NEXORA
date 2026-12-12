<?php

use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$errors = [];
$names = [];
$routes = app('router')->getRoutes();
foreach ($routes as $route) {
    if ($route->getName()) {
        if (isset($names[$route->getName()])) {
            $errors[] = 'Duplicate route name: '.$route->getName();
        }
        $names[$route->getName()] = true;
    }
    $action = $route->getAction('controller');
    if ($action) {
        [$class, $method] = array_pad(explode('@', $action), 2, '__invoke');
        if (! class_exists($class) || ! method_exists($class, $method)) {
            $errors[] = 'Unresolved controller action: '.$action;
        }
    }
}
$report = ['date' => '2026-11-28', 'routes' => count($routes), 'named_routes' => count($names),
    'route_cache_loaded' => $app->routesAreCached(), 'configuration_cached' => $app->configurationIsCached(), 'errors' => $errors];
file_put_contents(__DIR__.'/../docs/final/route-checks.json', json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL);
echo json_encode($report).PHP_EOL;
exit($errors ? 1 : 0);
