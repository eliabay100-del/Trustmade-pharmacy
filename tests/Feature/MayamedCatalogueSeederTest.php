<?php

namespace Tests\Feature;

use App\Models\Drug;
use App\Models\DrugCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use Database\Seeders\MayamedCatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Mayamed catalogue seeder.
 *
 * Three things are being defended here. First, that it files every invoiced
 * item under a real category - a catalogue row pointing at nothing is worse
 * than a missing row, because it looks complete. Second, that it is idempotent:
 * a seeder that duplicates rows every time it runs turns a catalogue into noise
 * within a week. Third, that the packing it writes is the packing the invoice
 * describes, because every sale, purchase and stock count divides by it.
 */
class MayamedCatalogueSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function seedCatalogue(): void
    {
        $this->seed(MayamedCatalogueSeeder::class);
    }

    public function test_it_creates_every_drug_from_the_invoices(): void
    {
        $this->seedCatalogue();

        $expected = [
            'Amoxicillin|250mg/5ml',
            'Amoxicillin|125mg/5ml',
            'Cledomox|457mg/5ml',
            'Negazole Suspension|125mg/5ml',
            'Klamoks|156mg/5ml',
            'Valcodin|5mg/160mg',
            'Azithromycin|250mg',
            'Azithromycin|500 mg',
            'Ciflosin|500mg',
            'Cipro-Vir|500mg',
            'Vigafos|3g',
            'Metornorm|60ml',
            'Indometacine|25mg',
            'Albendazole|400mg',
            'Albendazole Suspension|20ml',
            'X Worm|500mg',
            'Pregabaline|75mg',
            'Sodium Valproate|200mg',
            'Levuar|1g',
            'Kepprolin|100mg/ml',
            'OneGaba|300mg',
            'Libitus Cough Syrup|',
            'Medofed|',
            'Netracort Ointment|',
            'Ketoconazole Shampoo|100ml',
            'Tetracycline Skin Ointment|3%',
            'Acretine|0.025%',
            'Foban|2%',
            'Clotrimazole Cream|',
            'Zocon Eye Drop|',
            'Zoxan D|',
            'Pylocain|30g',
            'Cycloget|400mg',
            'Gynozole|400mg',
            'Polygynax|',
            'Duphaston|10mg',
            'Coronis|6.25mg',
            'Cal D Lift|1000mg/800IU',
            'Vital Iron Drops|',
        ];

        foreach ($expected as $row) {
            [$name, $strength] = array_pad(explode('|', $row), 2, null);

            // A trailing "|" means the invoice states no strength, which the
            // column stores as NULL - not as an empty string.
            if ($strength === '') {
                $strength = null;
            }

            // whereNull, not where('strength', null): the latter compiles to
            // "strength = NULL" and matches nothing.
            $query = Drug::where('name', $name);
            $found = ($strength === null ? $query->whereNull('strength') : $query->where('strength', $strength))->exists();

            $this->assertTrue($found, "Missing drug: {$name} {$strength}");
        }

        $this->assertSame(count($expected), Drug::count());
    }

    public function test_it_creates_every_product_from_the_invoices(): void
    {
        $this->seedCatalogue();

        foreach ([
            'HY-ALC-130', 'MS-FAC-050', 'VS-KID-200', 'VS-RVPC-30',
            'VS-RVMX-30', 'VS-RVMG-30', 'VS-PWRG-30', 'VS-REZU-30',
            'MS-SYR-020', 'MS-SYR-005', 'HY-HP2-130',
        ] as $sku) {
            $this->assertTrue(Product::where('sku', $sku)->exists(), "Missing product SKU: {$sku}");
        }

        $this->assertSame(11, Product::count());
    }

    public function test_it_creates_the_new_categories_and_reuses_the_existing_ones(): void
    {
        $this->seedCatalogue();

        foreach ([
            'Anthelmintics', 'Neurology and Antiepileptics', 'Respiratory',
            'Dermatology', 'Ophthalmology', 'Gynecological', 'Gastrointestinal',
            'Hormonal Medications',
        ] as $name) {
            $this->assertTrue(DrugCategory::where('name', $name)->exists(), "Missing drug category: {$name}");
        }

        $this->assertTrue(ProductCategory::where('name', 'Vitamins and Supplements')->exists());

        // Existing categories must be reused, not duplicated.
        $this->assertSame(1, DrugCategory::where('name', 'Antibiotics')->count());
        $this->assertSame(1, DrugCategory::where('name', 'Chronic Care')->count());
        $this->assertSame(1, ProductCategory::where('name', 'Medical Supplies')->count());
    }

    /** Nothing may point at a category that does not exist. */
    public function test_no_row_points_at_a_missing_category(): void
    {
        $this->seedCatalogue();

        foreach (Drug::all() as $drug) {
            $this->assertNotNull(
                DrugCategory::find($drug->category_id),
                "{$drug->name} points at a category that does not exist"
            );
        }

        foreach (Product::all() as $product) {
            $this->assertNotNull(
                ProductCategory::find($product->category_id),
                "{$product->name} points at a category that does not exist"
            );
        }
    }

    public function test_the_two_albendazole_lines_become_one_drug_and_two_batches_later(): void
    {
        // "Alwo of 100" and "Aldaz 10x5" are the same active ingredient and
        // strength under two brands. One catalogue row, two batches.
        $this->seedCatalogue();

        $this->assertSame(1, Drug::where('name', 'Albendazole')->where('strength', '400mg')->count());
    }

    /**
     * The three shapes the invoice writes packing in must come out as the right
     * number of rungs, with the right factors. Every sale divides by these.
     */
    public function test_the_invoice_packing_becomes_the_right_rungs(): void
    {
        $this->seedCatalogue();

        // "2*14": a pack of 2 strips of 14 tablets.
        $valcodin = Drug::where('name', 'Valcodin')->firstOrFail();
        $this->assertSame(
            [
                ['key' => 'top', 'name' => 'pack', 'factor' => 28, 'sellable' => true],
                ['key' => 'middle', 'name' => 'strip', 'factor' => 14, 'sellable' => true],
                ['key' => 'base', 'name' => 'tablet', 'factor' => 1, 'sellable' => true],
            ],
            $valcodin->packingLevels()
        );

        // "of 30": a pack of 30 capsules, no strip named.
        $onegaba = Drug::where('name', 'OneGaba')->firstOrFail();
        $this->assertSame(
            [
                ['key' => 'top', 'name' => 'pack', 'factor' => 30, 'sellable' => true],
                ['key' => 'base', 'name' => 'capsule', 'factor' => 1, 'sellable' => true],
            ],
            $onegaba->packingLevels()
        );

        // A bottle has nothing inside it that is sold separately: one rung.
        $kepprolin = Drug::where('name', 'Kepprolin')->firstOrFail();
        $this->assertSame(
            [['key' => 'top', 'name' => 'bottle', 'factor' => 1, 'sellable' => true]],
            $kepprolin->packingLevels()
        );
    }

    public function test_it_does_not_duplicate_a_drug_that_already_exists(): void
    {
        // Azithromycin 500 mg is already in the catalogue. The invoice also
        // carries it, so the seeder must recognise the match instead of adding
        // a second row that competes with the first in search.
        $existingCategory = DrugCategory::create(['name' => 'Antibiotics']);

        Drug::create([
            'name' => 'Azithromycin', 'strength' => '500 mg', 'unit_of_measure' => 'tablet',
            'units_per_strip' => 3, 'strips_per_pack' => 1, 'category_id' => $existingCategory->id,
        ]);

        $this->seedCatalogue();

        $this->assertSame(1, Drug::where('strength', '500 mg')->count());
        $this->assertSame(1, Drug::where('strength', '250mg')->count());

        // The invoice says "of 3", so the row becomes a pack of three tablets.
        // The old 3-per-strip geometry described the same physical pack.
        $existing = Drug::where('strength', '500 mg')->firstOrFail();
        $this->assertSame('pack', $existing->unit_top);
        $this->assertSame(3, $existing->unitsPerTop());
        $this->assertNull($existing->unit_middle);
    }

    /**
     * The brand-only lines have no strength on the invoice. A naive lookup
     * would treat them as new on every run and report "created" forever, so
     * this checks the second run changes nothing.
     */
    public function test_rows_without_a_strength_are_not_recreated_each_run(): void
    {
        $this->seedCatalogue();

        $before = Drug::whereNull('strength')->pluck('id')->sort()->values()->all();

        $this->seedCatalogue();

        $this->assertSame(
            $before,
            Drug::whereNull('strength')->pluck('id')->sort()->values()->all(),
            'A brand with no stated strength was created again on the second run.'
        );
        $this->assertSame(
            8,
            count($before),
            'Expected Libitus, Medofed, Netracort, Clotrimazole Cream, Zocon, Zoxan D, Polygynax and Vital Iron Drops to have no strength.'
        );
    }

    public function test_running_it_twice_changes_nothing(): void
    {
        $this->seedCatalogue();

        $drugs = Drug::count();
        $products = Product::count();
        $drugCategories = DrugCategory::count();
        $productCategories = ProductCategory::count();

        $snapshot = Drug::orderBy('id')->get([
            'id', 'name', 'strength', 'category_id', 'unit_top', 'top_holds',
            'unit_middle', 'middle_holds', 'unit_base', 'units_per_strip', 'strips_per_pack',
        ])->toArray();

        $this->seedCatalogue();

        $this->assertSame($drugs, Drug::count(), 'A second run created duplicate drugs.');
        $this->assertSame($products, Product::count(), 'A second run created duplicate products.');
        $this->assertSame($drugCategories, DrugCategory::count(), 'A second run created duplicate categories.');
        $this->assertSame($productCategories, ProductCategory::count());
        $this->assertEquals(
            $snapshot,
            Drug::orderBy('id')->get([
                'id', 'name', 'strength', 'category_id', 'unit_top', 'top_holds',
                'unit_middle', 'middle_holds', 'unit_base', 'units_per_strip', 'strips_per_pack',
            ])->toArray(),
            'A second run altered existing rows.'
        );
    }

    public function test_brands_without_a_stated_ingredient_keep_it_blank(): void
    {
        // These carry a brand but no active ingredient on the invoice.
        // Inventing one would be guessing at a medicine.
        $this->seedCatalogue();

        $this->assertNull(Drug::where('name', 'Libitus Cough Syrup')->first()->generic_name);
        $this->assertNull(Drug::where('name', 'Netracort Ointment')->first()->strength);
        $this->assertNull(Drug::where('name', 'Zoxan D')->first()->generic_name);
        $this->assertNull(Drug::where('name', 'Medofed')->first()->generic_name);
        $this->assertSame('Fluconazole', Drug::where('name', 'Zocon Eye Drop')->first()->generic_name);
    }

    /**
     * Nothing is invented: where the paper says how many are inside, the drug
     * is divided; where it does not, the drug is sold whole.
     */
    public function test_unknown_contents_are_sold_whole_rather_than_guessed(): void
    {
        $this->seedCatalogue();

        // Vigafos is billed by the pack and the invoice never says how many
        // sachets are inside, so there is exactly one rung.
        $vigafos = Drug::where('name', 'Vigafos')->firstOrFail();
        $this->assertCount(1, $vigafos->packingLevels());
        $this->assertSame('pack', $vigafos->packingLevels()[0]['name']);

        // A tube of cream is a single sellable unit, never a "strip of cream".
        $foban = Drug::where('name', 'Foban')->firstOrFail();
        $this->assertSame(
            [['key' => 'top', 'name' => 'tube', 'factor' => 1, 'sellable' => true]],
            $foban->packingLevels()
        );
    }

    public function test_products_are_active_and_have_a_reorder_level(): void
    {
        $this->seedCatalogue();

        foreach (Product::all() as $product) {
            $this->assertTrue((bool) $product->active, "{$product->name} is not active.");
            $this->assertGreaterThan(0, (float) $product->minimum_stock);
        }
    }

    public function test_the_unpriceable_rezumin_line_says_so(): void
    {
        // That line had a quantity but no batch, expiry or price, so it can be
        // listed but not purchased. Whoever buys it needs to know why.
        $this->seedCatalogue();

        $this->assertStringContainsString(
            'no batch, expiry or price',
            (string) Product::where('sku', 'VS-REZU-30')->first()->description
        );
    }
}
