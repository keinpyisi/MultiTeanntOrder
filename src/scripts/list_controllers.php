<?php

$routesFile = 'routes.json';
$routesRaw = file_get_contents($routesFile);
if (strpos($routesRaw, "\xEF\xBB\xBF") === 0) {
    $routesRaw = substr($routesRaw, 3);
}
$routesJson = json_decode($routesRaw, true);

$controllers = [];
foreach ($routesJson as $route) {
    if (isset($route['action'])) {
        $action = $route['action'];
        $parts = explode('@', $action);
        $controller = $parts[0];
        if (! isset($controllers[$controller])) {
            $controllers[$controller] = 0;
        }
        $controllers[$controller]++;
    }
}

ksort($controllers);
foreach ($controllers as $c => $count) {
    echo "$count\t$c\n";
}
