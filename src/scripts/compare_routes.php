<?php

$routesFile = 'routes.json';
$postmanFile = '../docs/f-order-tenant-api.postman_collection.json';

if (! file_exists($routesFile)) {
    exit("routes.json not found\n");
}
if (! file_exists($postmanFile)) {
    exit("Postman collection not found\n");
}

$routesRaw = file_get_contents($routesFile);
// Remove BOM if exists
if (strpos($routesRaw, "\xEF\xBB\xBF") === 0) {
    $routesRaw = substr($routesRaw, 3);
}
$routesJson = json_decode($routesRaw, true);

$postmanRaw = file_get_contents($postmanFile);
if (strpos($postmanRaw, "\xEF\xBB\xBF") === 0) {
    $postmanRaw = substr($postmanRaw, 3);
}
$postmanJson = json_decode($postmanRaw, true);

if ($routesJson === null) {
    exit('Error decoding routes.json: '.json_last_error_msg()."\n");
}
if ($postmanJson === null) {
    exit('Error decoding Postman collection: '.json_last_error_msg()."\n");
}

// Extract all actual API routes
$actualRoutes = [];
foreach ($routesJson as $route) {
    if (strpos($route['uri'], 'api/backend/') === 0) {
        $actualRoutes[] = [
            'method' => $route['method'],
            'uri' => $route['uri'],
            'name' => $route['name'],
        ];
    }
}

// Function to recursively get all items from Postman collection
function getPostmanRequests($items, &$requests = [])
{
    foreach ($items as $item) {
        if (isset($item['request'])) {
            $method = $item['request']['method'];
            $rawUrl = $item['request']['url']['raw'];
            // Normalize URL: remove base_url and common prefixes
            $path = str_replace(['{{base_url}}', '{{base_url}}/', '{{base_url}}/api', '/api'], ['', '', '', ''], $rawUrl);
            $path = 'api/'.ltrim($path, '/');
            // Normalize placeholders like {{tenant}}, {{id}} to {tenant}, {id}
            $path = preg_replace('/\{\{(.*?)\}\}/', '{$1}', $path);

            $requests[] = [
                'name' => $item['name'],
                'method' => $method,
                'path' => $path,
            ];
        }
        if (isset($item['item'])) {
            getPostmanRequests($item['item'], $requests);
        }
    }
}

$postmanRequests = [];
getPostmanRequests($postmanJson['item'], $postmanRequests);

// Comparison
$missingInPostman = [];
$extraInPostman = [];

foreach ($actualRoutes as $actual) {
    if ($actual['name'] === 'tenant.back.user.back_api_login') {
        continue;
    } // Skip login/logout if needed, but better check all

    $found = false;
    foreach ($postmanRequests as $postman) {
        $actualMethods = explode('|', $actual['method']);
        if (in_array($postman['method'], $actualMethods)) {
            // Normalize actual URI for comparison
            $actualUri = str_replace('{tenant}', '{tenant}', $actual['uri']);
            if ($actualUri === $postman['path']) {
                $found = true;
                break;
            }
        }
        // Also check by name if path match fails (Postman name often matches route name)
        if ($actual['name'] === $postman['name']) {
            $found = true;
            break;
        }
    }
    if (! $found) {
        // Debug: why not found?
        /*
        if (strpos($actual['uri'], 'inventories') !== false) {
            echo "Failed to match actual: {$actual['method']} {$actual['uri']}\n";
            foreach ($postmanRequests as $p) {
                if (strpos($p['path'], 'inventories') !== false) {
                    echo "  Against postman: {$p['method']} {$p['path']}\n";
                }
            }
        }
        */
        $missingInPostman[] = $actual;
    }
}

foreach ($postmanRequests as $postman) {
    if (strpos($postman['path'], 'api/backend/') !== 0) {
        continue;
    }

    $found = false;
    foreach ($actualRoutes as $actual) {
        $actualMethods = explode('|', $actual['method']);
        if (in_array($postman['method'], $actualMethods)) {
            if ($actual['uri'] === $postman['path']) {
                $found = true;
                break;
            }
        }
        if ($actual['name'] === $postman['name']) {
            $found = true;
            break;
        }
    }
    if (! $found) {
        $extraInPostman[] = $postman;
    }
}

echo "--- ROUTES MISSING IN POSTMAN ---\n";
foreach ($missingInPostman as $m) {
    echo "{$m['method']} {$m['uri']} ({$m['name']})\n";
}

echo "\n--- EXTRA ROUTES IN POSTMAN (NOT IN LARAVEL) ---\n";
foreach ($extraInPostman as $e) {
    echo "{$e['method']} {$e['path']} ({$e['name']})\n";
}
