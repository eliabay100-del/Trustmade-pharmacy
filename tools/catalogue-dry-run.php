<?php
/**
 * Read-only dry run for moving Medical Supplies / Vitamins / Infant Formula
 * products into the drugs catalogue.
 *
 * Prints, per product: stock, expired stock, batches, sales, any drug with the
 * same name, and a proposed type and packing. Nothing is written.
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Drug;
use App\Models\IssuedItem;
use App\Models\Product;
use Carbon\Carbon;

$targets = ['Medical Supplies', 'Vitamins and Supplements', 'Infant Formula'];

function proposedPacking(string $name): array
{
    if (preg_match('/\bof\s+(\d+)\b/i', $name, $m)) {
        $count = (int) $m[1];

        $base = 'piece';
        if (stripos($name, 'capsule') !== false) {
            $base = 'capsule';
        } elseif (stripos($name, 'sachet') !== false || stripos($name, 'lyte mix') !== false) {
            $base = 'sachet';
        } elseif (stripos($name, 'dextrose') !== false) {
            $base = 'ampoule';
        } elseif (stripos($name, 'plaster') !== false) {
            $base = stripos($name, '5m') !== false ? 'roll' : 'piece';
        } elseif (stripos($name, 'tablet') !== false) {
            $base = 'tablet';
        }

        return ['top' => 'pack', 'top_holds' => $count, 'base' => $base];
    }

    if (stripos($name, 'syrup') !== false) {
        return ['top' => 'bottle'];
    }

    if (stripos($name, 'bandage') !== false) {
        return ['top' => 'roll'];
    }

    if (stripos($name, 'sodium chloride') !== false) {
        return ['top' => 'bag'];
    }

    if (stripos($name, 'cotton wool') !== false || stripos($name, 'gauze swabs') !== false) {
        return ['top' => 'pack'];
    }

    return ['top' => 'piece'];
}

function proposedType(string $category): string
{
    return match ($category) {
        'Medical Supplies' => 'medical_supply',
        'Vitamins and Supplements' => 'supplement',
        'Infant Formula' => 'infant_formula',
        default => 'medicine',
    };
}

function describePacking(array $packing): string
{
    if (isset($packing['base'])) {
        return $packing['top'] . ' ' . $packing['top_holds'] . ' -> ' . $packing['base'];
    }

    return $packing['top'] . ' (sold whole)';
}

$products = Product::with('category')
    ->whereHas('category', fn ($q) => $q->whereIn('name', $targets))
    ->orderBy('category_id')
    ->orderBy('name')
    ->get();

echo 'CATALOGUE MOVE - DRY RUN' . PHP_EOL;
echo 'Database: ' . config('database.connections.mysql.database') . PHP_EOL;
echo 'Generated: ' . now()->toDateTimeString() . PHP_EOL;
echo 'Products in target categories: ' . $products->count() . PHP_EOL;
echo str_repeat('=', 100) . PHP_EOL;

$totalStock = 0;
$totalExpired = 0;
$totalSales = 0;
$clashes = 0;

foreach ($products as $p) {
    $batches = $p->purchaseBatches();
    $stock = (int) (clone $batches)->sum('quantity_remaining');
    $expired = (int) (clone $batches)
        ->whereNotNull('expiry_date')
        ->where('expiry_date', '<', Carbon::today())
        ->sum('quantity_remaining');
    $batchCount = (clone $batches)->count();

    $sales = IssuedItem::where('product_id', $p->id);
    $salesCount = (clone $sales)->count();
    $salesAmount = (float) (clone $sales)->sum('total_amount');

    $clash = Drug::whereRaw('LOWER(name) = ?', [mb_strtolower($p->name)])->first();

    $packing = proposedPacking($p->name);
    $type = proposedType($p->category->name);

    $totalStock += $stock;
    $totalExpired += $expired;
    $totalSales += $salesAmount;
    if ($clash) {
        $clashes++;
    }

    echo PHP_EOL;
    echo $p->name . PHP_EOL;
    echo '  id=' . $p->id
        . '  sku=' . ($p->sku ?? '-')
        . '  category=' . $p->category->name
        . '  active=' . (int) $p->active . PHP_EOL;
    echo '  stock=' . $stock
        . '  expired=' . $expired
        . '  batches=' . $batchCount
        . '  min=' . $p->minimum_stock
        . '  price=' . $p->selling_price . PHP_EOL;
    echo '  sales=' . $salesCount . ' rows / ETB ' . number_format($salesAmount, 2) . PHP_EOL;
    echo '  -> type=' . $type . '  category='
        . ($type === 'medical_supply' ? 'Medical Supplies' : ($type === 'supplement' ? 'Vitamins and Supplements' : 'Infant Formula'))
        . '  packing=' . describePacking($packing) . PHP_EOL;

    if ($clash) {
        echo '  !! CLASH: drug #' . $clash->id . ' "' . $clash->name . ' ' . ($clash->strength ?? '') . '"' . PHP_EOL;
    }
}

echo PHP_EOL . str_repeat('=', 100) . PHP_EOL;
echo 'Total stock (base units): ' . $totalStock . PHP_EOL;
echo 'Total expired stock: ' . $totalExpired . PHP_EOL;
echo 'Total product sales value: ETB ' . number_format($totalSales, 2) . PHP_EOL;
echo 'Name clashes with existing drugs: ' . $clashes . PHP_EOL;

echo PHP_EOL . 'Products that stay in Products:' . PHP_EOL;
foreach (Product::with('category')->whereHas('category', fn ($q) => $q->whereNotIn('name', $targets))->orderBy('name')->get() as $p) {
    echo '  ' . $p->name . ' [' . ($p->category->name ?? '-') . ']' . PHP_EOL;
}
