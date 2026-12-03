<?php

$routes = json_decode(file_get_contents(__DIR__.'/routes.json'), true);

$roots = [__DIR__.'/../../app', __DIR__.'/../../resources', __DIR__.'/../../public', __DIR__.'/../../tests'];
$files = [];
foreach ($roots as $root) {
    if (! is_dir($root)) continue;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile() && preg_match('/\.(php|blade\.php|js)$/', $file->getFilename())) {
            $files[] = $file->getPathname();
        }
    }
}

$haystack = '';
foreach ($files as $file) {
    $haystack .= "\n".file_get_contents($file);
}

$unused = [];
foreach ($routes as $route) {
    $name = $route['name'] ?? null;
    if (! $name) continue;
    if (str_contains($name, 'sanctum') || str_contains($name, 'storage.')) continue;
    // Exact quoted usage, or a prefix used by route() concatenation.
    if (str_contains($haystack, "'{$name}'") || str_contains($haystack, "\"{$name}\"")) continue;
    $unused[] = [$name, $route['method'], $route['uri']];
}

foreach ($unused as [$name, $method, $uri]) {
    echo str_pad($name, 36).' '.str_pad($method, 12).' /'.$uri.PHP_EOL;
}

echo PHP_EOL.count($unused).' route name(s) not referenced in app/, resources/, public/ or tests/.'.PHP_EOL;
