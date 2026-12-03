<?php

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$migration = require __DIR__.'/../../database/migrations/2026_10_22_000002_add_hot_path_indexes.php';
$migration->up();

echo "Hot-path indexes applied.\n";
