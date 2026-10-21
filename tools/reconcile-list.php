<?php
/** Compact, read-only reconciliation list for the catalogue move. */

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Drug;
use App\Models\IssuedItem;
use App\Models\Product;

$moveCategories = ['Medical Supplies', 'Vitamins and Supplements', 'Infant Formula'];
$moveSkus = ['HY-ALC-130', 'HY-HP2-130', 'HY-DET-250', 'HY-SAV-250', 'PC-SAN-500'];
$flagSkus = ['OT-HWB-2L', 'OT-PIL-WK'];

foreach (Product::with('category')->orderBy('category_id')->orderBy('name')->get() as $p) {
    $cat = $p->category->name ?? '-';
    $move = in_array($cat, $moveCategories, true) || in_array($p->sku, $moveSkus, true);
    $flag = in_array($p->sku, $flagSkus, true);

    $batches = $p->purchaseBatches();
    $stock = (int) (clone $batches)->sum('quantity_remaining');
    $expired = (int) (clone $batches)->whereNotNull('expiry_date')
        ->where('expiry_date', '<', now()->toDateString())->sum('quantity_remaining');
    $sales = IssuedItem::where('product_id', $p->id)->count();
    $clash = Drug::whereRaw('LOWER(name) = ?', [mb_strtolower($p->name)])->exists();

    printf(
        "%s|%d|%s|%s|%s|%s|%d|%d|%d|%s|%s\n",
        $move ? 'MOVE' : ($flag ? 'FLAG' : 'STAY'),
        $p->id,
        $p->name,
        $p->sku ?? '-',
        $cat,
        $p->minimum_stock,
        $stock,
        $expired,
        $sales,
        $clash ? 'CLASH' : '-',
        $p->selling_price
    );
}
