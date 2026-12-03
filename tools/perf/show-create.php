<?php

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

foreach (['drugs', 'products', 'purchase_batches', 'issued_items', 'orders'] as $table) {
    echo "=== {$table} ===\n";
    echo Illuminate\Support\Facades\DB::selectOne("SHOW CREATE TABLE `{$table}`")->{'Create Table'}."\n\n";
}
