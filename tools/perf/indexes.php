<?php

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

foreach (['purchase_batches', 'drugs', 'products', 'issued_items', 'orders', 'customers', 'journal_entries', 'shift_openings', 'till_closings', 'expenses', 'payments', 'stock_cards', 'suppliers', 'users', 'ledgers', 'accounts'] as $table) {
    echo $table.PHP_EOL;
    foreach (Illuminate\Support\Facades\Schema::getIndexes($table) as $index) {
        echo '  '.$index['name'].' ['.implode(',', $index['columns']).']'.PHP_EOL;
    }
}
