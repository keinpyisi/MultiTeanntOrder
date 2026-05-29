<?php

/**
 * Postman Collection Generator & Parameter Tracer
 *
 * This script automates:
 * 1. Extracting routes from Laravel (php artisan route:list --json)
 * 2. Tracing parameters from Controllers and Input classes
 * 3. Updating the Postman collection with correct JSON bodies and Query params
 */
$baseDir = dirname(__DIR__); // src directory
$rootDir = dirname($baseDir); // project root
$collectionFile = $rootDir.'/docs/f-order-tenant-api.postman_collection.json';
$routesJson = $baseDir.'/routes.json';

echo "Building Postman Collection Updates...\n";

// 1. Generate routes.json
echo "Running artisan route:list...\n";
chdir($baseDir);
exec('php artisan route:list --json > routes.json');

if (! file_exists($routesJson)) {
    exit("Error: Failed to generate routes.json\n");
}

$routesList = json_decode(file_get_contents($routesJson), true);
if (! $routesList) {
    exit("Error: routes.json is empty or invalid JSON\n");
}

// 2. Load Postman Collection
if (! file_exists($collectionFile)) {
    exit("Error: Postman collection not found at $collectionFile\n");
}
$content = file_get_contents($collectionFile);
if (substr($content, 0, 3) == "\xEF\xBB\xBF") {
    $content = substr($content, 3);
}
$collection = json_decode($content, true);

/**
 * Find file recursively
 */
function findFile($dir, $filename)
{
    if (! is_dir($dir)) {
        return null;
    }
    $it = new RecursiveDirectoryIterator($dir);
    foreach (new RecursiveIteratorIterator($it) as $file) {
        if ($file->getFilename() === $filename) {
            return $file->getPathname();
        }
    }

    return null;
}

/**
 * Get parameters from Controller method using token_get_all
 */
function getParametersFromController($controllerFile, $methodName, $baseDir, $routeName = null)
{
    if (! $controllerFile || ! file_exists($controllerFile)) {
        return [];
    }
    $content = file_get_contents($controllerFile);

    $tokens = token_get_all($content);
    $inMethod = false;
    $braceCount = 0;
    $methodBody = '';

    for ($i = 0; $i < count($tokens); $i++) {
        $token = $tokens[$i];
        if (is_array($token) && $token[0] === T_FUNCTION) {
            for ($j = $i + 1; $j < count($tokens); $j++) {
                if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) {
                    if ($tokens[$j][1] === $methodName) {
                        $inMethod = true;
                        $i = $j;
                        break;
                    } else {
                        break;
                    }
                } elseif ($tokens[$j] === '{' || $tokens[$j] === '(') {
                    // continue
                }
            }
        }

        if ($inMethod) {
            if ($token === '{') {
                $braceCount++;
                if ($braceCount > 0) {
                    $methodBody .= $token;
                }
            } elseif ($token === '}') {
                $braceCount--;
                if ($braceCount > 0) {
                    $methodBody .= $token;
                } elseif ($braceCount === 0) {
                    $inMethod = false;
                    break;
                }
            } else {
                if ($braceCount > 0) {
                    $methodBody .= is_array($token) ? $token[1] : $token;
                }
            }
        }
    }

    if (empty($methodBody)) {
        return [];
    }

    $params = [];
    // Trace Input classes
    if (preg_match('/new\s+([a-zA-Z0-9_]+Input)/', $methodBody, $m)) {
        $params = array_merge($params, getParametersFromInputClass($m[1], $baseDir));
    } elseif (preg_match('/([a-zA-Z0-9_]+Input)::fromRequest/', $methodBody, $m)) {
        $params = array_merge($params, getParametersFromInputClass($m[1], $baseDir));
    }

    // Trace $request->input('...')
    preg_match_all('/\$request(?:s)?->(?:input|get|query)\(\'([a-zA-Z0-9_]+)\'/', $methodBody, $reqMatches);
    $params = array_merge($params, $reqMatches[1]);

    // Trace $input->field
    preg_match_all('/\$input(?:s)?->([a-zA-Z0-9_]+)/', $methodBody, $inputPropMatches);
    $params = array_merge($params, $inputPropMatches[1]);

    return array_unique($params);
}

/**
 * Get public properties from Input class
 */
function getParametersFromInputClass($className, $baseDir)
{
    $file = findFile($baseDir.'/app/Http/Inputs', $className.'.php');
    if (! $file) {
        return [];
    }

    $content = file_get_contents($file);
    preg_match_all('/public\s+(?:[^$]*)\$([a-zA-Z0-9_]+)/', $content, $matches);
    $props = $matches[1];

    return array_diff($props, ['request', 'user', 'tenant', 'data', 'model', 'attributes', 'per_page', 'page']);
}

/**
 * Update request in collection item
 */
function updateRequestParams(&$item, $params, $method)
{
    if (empty($params)) {
        return;
    }
    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
        $bodyData = [];
        foreach ($params as $p) {
            $bodyData[$p] = '';
        }
        $item['request']['body'] = [
            'mode' => 'raw',
            'raw' => json_encode($bodyData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'options' => ['raw' => ['language' => 'json']],
        ];
    } elseif ($method === 'GET') {
        if (! isset($item['request']['url']['query'])) {
            $item['request']['url']['query'] = [];
        }
        foreach ($params as $p) {
            $exists = false;
            foreach ($item['request']['url']['query'] as $q) {
                if (isset($q['key']) && $q['key'] === $p) {
                    $exists = true;
                    break;
                }
            }
            if (! $exists) {
                $item['request']['url']['query'][] = ['key' => $p, 'value' => ''];
            }
        }
    }
}

/**
 * Search and update item in collection items recursively
 */
function updateCollectionItem(&$items, $name, $params, $method)
{
    $found = false;
    foreach ($items as &$item) {
        if (isset($item['item'])) {
            if (updateCollectionItem($item['item'], $name, $params, $method)) {
                $found = true;
            }
        } elseif (isset($item['name']) && $item['name'] === $name) {
            updateRequestParams($item, $params, $method);
            $found = true;
        }
    }

    return $found;
}

/**
 * Create a new Postman request item for a missing route
 */
function createNewRequestItem($name, $path, $method, $params)
{
    $baseUrlVars = ['{{base_url}}'];
    $pathParts = explode('/', ltrim($path, '/'));

    // Replace dynamic segments {tenant} etc with Postman vars {{tenant}}
    foreach ($pathParts as &$part) {
        if (preg_match('/^{(.*)}$/', $part, $m)) {
            $part = '{{'.$m[1].'}}';
        }
    }

    $item = [
        'name' => $name,
        'request' => [
            'method' => $method,
            'header' => [],
            'url' => [
                'raw' => '{{base_url}}/'.implode('/', $pathParts),
                'host' => ['{{base_url}}'],
                'path' => $pathParts,
            ],
        ],
        'response' => [],
    ];

    updateRequestParams($item, $params, $method);

    return $item;
}

// Ensure "Auto-Generated" folder exists
$autoGenFolder = null;
foreach ($collection['item'] as &$folder) {
    if (isset($folder['name']) && $folder['name'] === 'Auto-Generated') {
        $autoGenFolder = &$folder;
        break;
    }
}
if (! $autoGenFolder) {
    $collection['item'][] = [
        'name' => 'Auto-Generated',
        'item' => [],
    ];
    $autoGenFolder = &$collection['item'][count($collection['item']) - 1];
}

$updatedCount = 0;
$newCount = 0;

foreach ($routesList as $route) {
    $name = $route['name'] ?? null;
    if (! $name) {
        continue;
    }

    $methods = explode('|', $route['method']);
    $method = $methods[0] === 'HEAD' ? ($methods[1] ?? 'GET') : $methods[0];

    $action = $route['action'];
    if (strpos($action, '@') === false) {
        continue;
    }

    [$controllerClass, $methodName] = explode('@', $action);
    $controllerNameArr = explode('\\', $controllerClass);
    $controllerName = end($controllerNameArr);

    $controllerFile = findFile($baseDir.'/app/Http/Controllers', $controllerName.'.php');
    $params = getParametersFromController($controllerFile, $methodName, $baseDir, $name);

    if (! updateCollectionItem($collection['item'], $name, $params, $method)) {
        // Route exists in Laravel but not in Postman collection
        $autoGenFolder['item'][] = createNewRequestItem($name, $route['uri'], $method, $params);
        $newCount++;
    } else {
        $updatedCount++;
    }
}

file_put_contents($collectionFile, json_encode($collection, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
@unlink($routesJson);

echo "Sync Complete!\n";
echo "- Updated routes: $updatedCount\n";
echo "- Newly added to 'Auto-Generated' folder: $newCount\n";
echo "Collection saved to: $collectionFile\n";
