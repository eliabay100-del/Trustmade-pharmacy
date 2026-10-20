<?php

namespace Database\Seeders;

use App\Models\Drug;
use App\Models\DrugCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

/**
 * Catalogue from the Mayamed Trading PLC invoices.
 *
 * Only the catalogue is seeded here: the categories, the drugs and the retail
 * products. The purchases themselves are a separate step, because a purchase
 * creates batches, and a batch needs an expiry date and a price - both of which
 * are taken from the same paper but verified separately.
 *
 * Idempotent by design. Every row is matched on its natural key and updated in
 * place, so running this twice changes nothing and running it after you have
 * hand-corrected something will not undo your correction unless the value
 * differs from what is defined below.
 *
 * HOW THE PACKING IS READ
 * -----------------------
 * The invoice descriptions carry the packing in two shapes:
 *
 *   "2*14", "10*10", "3*10"   -> that many strips of that many tablets
 *   "of 6", "of 30", "of 100" -> that many in the pack, with no strip named
 *
 * Those become the rungs on the drug: a pack of strips of tablets is three
 * rungs, a pack of 30 capsules is two, and a bottle or a tube is one. Nothing
 * is assumed: where the paper does not say what is inside, the row is sold
 * whole, and where one drug arrives in two different pack sizes the size the
 * row carries is recorded in its note.
 *
 * Minimum stock is still a placeholder: the invoices carry no reorder level.
 */
class MayamedCatalogueSeeder extends Seeder
{
    /**
     * Every drug category this seeder files something under.
     *
     * The first group already exists on the current install and is only listed
     * so that this seeder also works against a fresh database, where none of
     * them exist yet. firstOrCreate() finds an existing row and leaves its
     * description alone; it only writes a description when it creates the row.
     *
     * The second group is genuinely new and comes from the invoices.
     */
    private const DRUG_CATEGORIES = [
        'Antibiotics' => 'Antibacterial medicines.',
        'Analgesics and Antipyretics' => 'Pain relief and fever reducers.',
        'Chronic Care' => 'Long-term conditions: cardiovascular, metabolic, endocrine.',
        'Vitamins and Supplements' => 'Vitamins, minerals and supplements.',
        'Gastrointestinal' => 'Stomach, bowel and haemorrhoid medicines.',
        'Hormonal Medications' => 'Hormones and hormone-related medicines.',
        // --- new, required by the invoices ---
        'Anthelmintics' => 'Deworming medicines: albendazole, mebendazole.',
        'Neurology and Antiepileptics' => 'Epilepsy, neuropathic pain and related nervous-system medicines.',
        'Respiratory' => 'Cough, cold and airway medicines.',
        'Dermatology' => 'Topical corticosteroids, antifungals and skin preparations.',
        'Ophthalmology' => 'Eye drops and ophthalmic preparations.',
        'Gynecological' => 'Vaginal and gynecological preparations.',
    ];

    /**
     * Every product category this seeder files something under.
     */
    private const PRODUCT_CATEGORIES = [
        'Hygiene Products' => 'Soaps, antiseptics and hand hygiene.',
        'Medical Supplies' => 'Consumables and dressings used in the pharmacy.',
        'Vitamins and Supplements' => 'Vitamin and mineral supplements, including syrups and softgels.',
    ];

    /**
     * Drugs from the invoices. Keyed by category name, resolved at run time.
     *
     * name is what staff see and search for, so it keeps the brand name where
     * the brand is what the invoice and the shelf label use. generic_name is
     * where the active ingredient goes, which is what makes a later "show me
     * everything that is a statin" possible.
     *
     * Left null deliberately: lines that carry a brand with no stated active
     * ingredient on the paper. Guessing the generic from the brand name is how
     * a pharmacy ends up dispensing the wrong thing, so they stay blank until
     * someone confirms them against the box.
     *
     * packing, when present, is:
     *   top / top_holds          the purchase unit and what one holds
     *   middle / middle_holds    the strip, when the paper names one
     *   base                     the smallest thing that leaves the shelf
     * With no packing key the row is one rung, sold as it arrives.
     */
    private const DRUGS = [
        // --- Antibiotics -----------------------------------------------------
        [
            'name' => 'Amoxicillin', 'generic_name' => 'Amoxicillin', 'strength' => '250mg/5ml',
            'form' => 'oral suspension', 'unit_of_measure' => 'bottle',
            'category' => 'Antibiotics',
            'note' => 'Amyn brand, 100ml bottle. Distinct from the existing Amoxicillin 500mg capsule.',
        ],
        [
            'name' => 'Amoxicillin', 'generic_name' => 'Amoxicillin', 'strength' => '125mg/5ml',
            'form' => 'oral suspension', 'unit_of_measure' => 'bottle',
            'category' => 'Antibiotics',
            'note' => 'The smaller paediatric suspension. A different strength is a different drug record.',
        ],
        [
            'name' => 'Cledomox', 'generic_name' => 'Amoxicillin/Clavulanate', 'strength' => '457mg/5ml',
            'form' => 'oral suspension', 'unit_of_measure' => 'bottle',
            'category' => 'Antibiotics',
        ],
        [
            'name' => 'Negazole Suspension', 'generic_name' => 'Metronidazole', 'strength' => '125mg/5ml',
            'form' => 'oral suspension', 'unit_of_measure' => 'bottle',
            'category' => 'Antibiotics',
        ],
        [
            'name' => 'Klamoks', 'generic_name' => 'Amoxicillin/Clavulanate', 'strength' => '156mg/5ml',
            'form' => 'oral suspension', 'unit_of_measure' => 'bottle',
            'category' => 'Antibiotics',
        ],
        [
            'name' => 'Valcodin', 'generic_name' => 'Amoxicillin/Clavulanate', 'strength' => '5mg/160mg',
            'form' => 'tablet', 'unit_of_measure' => 'tablet',
            'packing' => ['top' => 'pack', 'top_holds' => 2, 'middle' => 'strip', 'middle_holds' => 14, 'base' => 'tablet'],
            'category' => 'Antibiotics',
            'note' => 'Dispersible, 2*14 on the invoice: 2 strips of 14 tablets.',
        ],
        [
            'name' => 'Azithromycin', 'generic_name' => 'Azithromycin', 'strength' => '250mg',
            'form' => 'tablet', 'unit_of_measure' => 'tablet',
            'packing' => ['top' => 'pack', 'top_holds' => 6, 'base' => 'tablet'],
            'category' => 'Antibiotics',
            'note' => 'Azitro 250mg of 6: a pack of six tablets, no strip named.',
        ],
        [
            'name' => 'Azithromycin', 'generic_name' => 'Azithromycin', 'strength' => '500 mg',
            'form' => 'tablet', 'unit_of_measure' => 'tablet',
            'packing' => ['top' => 'pack', 'top_holds' => 3, 'base' => 'tablet'],
            'category' => 'Antibiotics',
            'note' => 'Azitro 500mg of 3. The strength is written "500 mg" here because that is how the existing row is spelled.',
        ],
        [
            'name' => 'Ciflosin', 'generic_name' => 'Ciprofloxacin', 'strength' => '500mg',
            'form' => 'tablet', 'unit_of_measure' => 'tablet',
            'packing' => ['top' => 'pack', 'top_holds' => 10, 'base' => 'tablet'],
            'category' => 'Antibiotics',
            'note' => 'Ciprofloxacin 500mg of 10.',
        ],
        [
            'name' => 'Cipro-Vir', 'generic_name' => 'Ciprofloxacin', 'strength' => '500mg',
            'form' => 'tablet', 'unit_of_measure' => 'tablet',
            'packing' => ['top' => 'pack', 'top_holds' => 14, 'base' => 'tablet'],
            'category' => 'Antibiotics',
            'note' => 'Of 14 and of 20 both appear on the invoices. The row carries the 14; buy the 20-pack as 20 tablets until it is split into its own row.',
        ],
        [
            'name' => 'Vigafos', 'generic_name' => 'Fosfomycin', 'strength' => '3g',
            'form' => 'sachet', 'unit_of_measure' => 'pack',
            'category' => 'Antibiotics',
            'note' => 'The invoice says "Sachet" but bills it by the pack and never says how many are inside, so it is sold whole.',
        ],
        [
            'name' => 'Metornorm', 'generic_name' => 'Metronidazole', 'strength' => '60ml',
            'form' => 'syrup', 'unit_of_measure' => 'bottle',
            'category' => 'Antibiotics',
            'note' => 'Metronidazole syrup 60ml. A different preparation from Negazole suspension.',
        ],

        // --- Analgesics and Antipyretics -------------------------------------
        [
            'name' => 'Indometacine', 'generic_name' => 'Indometacin', 'strength' => '25mg',
            'form' => 'capsule', 'unit_of_measure' => 'capsule',
            'packing' => ['top' => 'pack', 'top_holds' => 10, 'middle' => 'strip', 'middle_holds' => 10, 'base' => 'capsule'],
            'category' => 'Analgesics and Antipyretics',
            'note' => 'Spelled "Indometacine" on the invoice, which is the brand spelling. 10*10.',
        ],

        // --- Anthelmintics ---------------------------------------------------
        [
            'name' => 'Albendazole', 'generic_name' => 'Albendazole', 'strength' => '400mg',
            'form' => 'tablet', 'unit_of_measure' => 'tablet',
            'packing' => ['top' => 'box', 'top_holds' => 100, 'base' => 'tablet'],
            'category' => 'Anthelmintics',
            'note' => 'Covers both invoiced lines: Alwo 400mg of 100 (box) and Aldaz 400mg 10*5 (pack). The row carries the 100 box; buy the 50-tablet pack as 50 tablets.',
        ],
        [
            'name' => 'Albendazole Suspension', 'generic_name' => 'Albendazole', 'strength' => '20ml',
            'form' => 'oral suspension', 'unit_of_measure' => 'bottle',
            'category' => 'Anthelmintics',
            'note' => 'Aldenda 20ml. The invoice states the volume, not the strength.',
        ],
        [
            'name' => 'X Worm', 'generic_name' => null, 'strength' => '500mg',
            'form' => 'tablet', 'unit_of_measure' => 'pack',
            'category' => 'Anthelmintics',
            'note' => 'Of 1: one tablet in a pack, sold as that one unit. Generic left blank because the invoice only gives the brand.',
        ],

        // --- Neurology and Antiepileptics ------------------------------------
        [
            'name' => 'Pregabaline', 'generic_name' => 'Pregabalin', 'strength' => '75mg',
            'form' => 'capsule', 'unit_of_measure' => 'capsule',
            'packing' => ['top' => 'pack', 'top_holds' => 2, 'middle' => 'strip', 'middle_holds' => 12, 'base' => 'capsule'],
            'category' => 'Neurology and Antiepileptics',
            'note' => 'Probion brand, 2*12.',
        ],
        [
            'name' => 'Sodium Valproate', 'generic_name' => 'Sodium Valproate', 'strength' => '200mg',
            'form' => 'tablet', 'unit_of_measure' => 'tablet',
            'packing' => ['top' => 'pack', 'top_holds' => 10, 'middle' => 'strip', 'middle_holds' => 10, 'base' => 'tablet'],
            'category' => 'Neurology and Antiepileptics',
            'note' => 'SSP (sodium valproate semisodium) 200mg, 10*10.',
        ],
        [
            'name' => 'Levuar', 'generic_name' => 'Levetiracetam', 'strength' => '1g',
            'form' => 'tablet', 'unit_of_measure' => 'tablet',
            'packing' => ['top' => 'pack', 'top_holds' => 3, 'middle' => 'strip', 'middle_holds' => 10, 'base' => 'tablet'],
            'category' => 'Neurology and Antiepileptics',
            'note' => '3*10 on the invoice: 3 strips of 10 tablets.',
        ],
        [
            'name' => 'Kepprolin', 'generic_name' => 'Levetiracetam', 'strength' => '100mg/ml',
            'form' => 'syrup', 'unit_of_measure' => 'bottle',
            'category' => 'Neurology and Antiepileptics',
        ],
        [
            'name' => 'OneGaba', 'generic_name' => 'Gabapentin', 'strength' => '300mg',
            'form' => 'capsule', 'unit_of_measure' => 'capsule',
            'packing' => ['top' => 'pack', 'top_holds' => 30, 'base' => 'capsule'],
            'category' => 'Neurology and Antiepileptics',
            'note' => 'Of 30 capsules, no strip named.',
        ],

        // --- Respiratory -----------------------------------------------------
        [
            'name' => 'Libitus Cough Syrup', 'generic_name' => null, 'strength' => null,
            'form' => 'syrup', 'unit_of_measure' => 'bottle',
            'category' => 'Respiratory',
        ],
        [
            'name' => 'Medofed', 'generic_name' => null, 'strength' => null,
            'form' => 'syrup', 'unit_of_measure' => 'bottle',
            'category' => 'Respiratory',
            'note' => 'Compound syrup; the invoice names no active ingredients.',
        ],

        // --- Dermatology -----------------------------------------------------
        [
            'name' => 'Netracort Ointment', 'generic_name' => 'Hydrocortisone', 'strength' => null,
            'form' => 'ointment', 'unit_of_measure' => 'tube',
            'category' => 'Dermatology',
            'note' => 'No strength stated on the invoice.',
        ],
        [
            'name' => 'Ketoconazole Shampoo', 'generic_name' => 'Ketoconazole', 'strength' => '100ml',
            'form' => 'shampoo', 'unit_of_measure' => 'bottle',
            'category' => 'Dermatology',
        ],
        [
            'name' => 'Tetracycline Skin Ointment', 'generic_name' => 'Tetracycline', 'strength' => '3%',
            'form' => 'ointment', 'unit_of_measure' => 'tube',
            'category' => 'Dermatology',
        ],
        [
            'name' => 'Acretine', 'generic_name' => null, 'strength' => '0.025%',
            'form' => 'cream', 'unit_of_measure' => 'tube',
            'category' => 'Dermatology',
            'note' => 'The invoice gives the strength and form but no active ingredient.',
        ],
        [
            'name' => 'Foban', 'generic_name' => 'Fusidic Acid', 'strength' => '2%',
            'form' => 'cream', 'unit_of_measure' => 'tube',
            'category' => 'Dermatology',
            'note' => '15g tube.',
        ],
        [
            'name' => 'Clotrimazole Cream', 'generic_name' => 'Clotrimazole', 'strength' => null,
            'form' => 'cream', 'unit_of_measure' => 'tube',
            'category' => 'Dermatology',
        ],

        // --- Ophthalmology ---------------------------------------------------
        [
            'name' => 'Zocon Eye Drop', 'generic_name' => 'Fluconazole', 'strength' => null,
            'form' => 'eye drop', 'unit_of_measure' => 'tube',
            'category' => 'Ophthalmology',
            'note' => 'Zocon is fluconazole per the invoice; no strength stated.',
        ],
        [
            'name' => 'Zoxan D', 'generic_name' => null, 'strength' => null,
            'form' => 'eye drop', 'unit_of_measure' => 'tube',
            'category' => 'Ophthalmology',
            'note' => 'No active ingredient or strength on the invoice; the D is not an ingredient name.',
        ],

        // --- Gastrointestinal ------------------------------------------------
        [
            'name' => 'Pylocain', 'generic_name' => null, 'strength' => '30g',
            'form' => 'ointment', 'unit_of_measure' => 'tube',
            'category' => 'Gastrointestinal',
            'note' => 'Anti-haemorrhoid ointment, 30g.',
        ],

        // --- Gynecological ---------------------------------------------------
        [
            'name' => 'Cycloget', 'generic_name' => 'Progesterone', 'strength' => '400mg',
            'form' => 'pessary', 'unit_of_measure' => 'pessary',
            'packing' => ['top' => 'pack', 'top_holds' => 15, 'base' => 'pessary'],
            'category' => 'Gynecological',
            'note' => 'Of 15 pessaries.',
        ],
        [
            'name' => 'Gynozole', 'generic_name' => null, 'strength' => '400mg',
            'form' => 'vaginal capsule', 'unit_of_measure' => 'capsule',
            'packing' => ['top' => 'pack', 'top_holds' => 3, 'base' => 'capsule'],
            'category' => 'Gynecological',
            'note' => 'Of 3 vaginal capsules.',
        ],
        [
            'name' => 'Polygynax', 'generic_name' => null, 'strength' => null,
            'form' => 'pessary', 'unit_of_measure' => 'pessary',
            'packing' => ['top' => 'pack', 'top_holds' => 6, 'base' => 'pessary'],
            'category' => 'Gynecological',
            'note' => 'Of 6 pessaries.',
        ],

        // --- Hormonal Medications --------------------------------------------
        [
            'name' => 'Duphaston', 'generic_name' => 'Dydrogesterone', 'strength' => '10mg',
            'form' => 'tablet', 'unit_of_measure' => 'tablet',
            'packing' => ['top' => 'pack', 'top_holds' => 20, 'base' => 'tablet'],
            'category' => 'Hormonal Medications',
            'note' => 'Of 20 tablets.',
        ],

        // --- Chronic Care ----------------------------------------------------
        [
            'name' => 'Coronis', 'generic_name' => 'Carvedilol', 'strength' => '6.25mg',
            'form' => 'tablet', 'unit_of_measure' => 'tablet',
            'packing' => ['top' => 'pack', 'top_holds' => 2, 'middle' => 'strip', 'middle_holds' => 14, 'base' => 'tablet'],
            'category' => 'Chronic Care',
            'note' => 'Cardiovascular. Written "Corinis" on one invoice; the existing row is spelled Coronis. 2*14.',
        ],

        // --- Vitamins and Supplements ----------------------------------------
        [
            'name' => 'Cal D Lift', 'generic_name' => 'Calcium/Vitamin D3', 'strength' => '1000mg/800IU',
            'form' => 'effervescent tablet', 'unit_of_measure' => 'tablet',
            'packing' => ['top' => 'pack', 'top_holds' => 20, 'base' => 'tablet'],
            'category' => 'Vitamins and Supplements',
            'note' => '20 effervescent tablets per pack.',
        ],
        [
            'name' => 'Vital Iron Drops', 'generic_name' => null, 'strength' => null,
            'form' => 'drops', 'unit_of_measure' => 'tube',
            'category' => 'Vitamins and Supplements',
            'note' => 'Billed by the tube; the invoice gives no strength.',
        ],
    ];

    /** Retail products from the invoices. SKUs follow the existing CAT-NAME-SIZE shape. */
    private const PRODUCTS = [
        [
            'name' => 'Denatured Alcohol 70%, 130ml', 'sku' => 'HY-ALC-130',
            'category' => 'Hygiene Products',
            'description' => 'Denatured alcohol 70%, 130ml bottle. Mayamed invoice CA-00009817.',
        ],
        [
            'name' => 'Facemask 3 layers (Surgical) of 50', 'sku' => 'MS-FAC-050',
            'category' => 'Medical Supplies',
            'description' => 'Three-layer surgical face mask, 50 per box. Mayamed invoice CA-00009817.',
        ],
        [
            'name' => 'Kidovit Syrup 200ml', 'sku' => 'VS-KID-200',
            'category' => 'Vitamins and Supplements',
            'description' => 'Multivitamin syrup, 200ml. Mayamed invoice CA-00009743.',
        ],
        [
            'name' => 'Revamp Capsules (Vit B1, B2, B6) of 30', 'sku' => 'VS-RVPC-30',
            'category' => 'Vitamins and Supplements',
            'description' => 'Vitamin B complex (B1, B2, B6), 30 capsules. Mayamed invoice CA-00009743.',
        ],
        [
            'name' => 'Revamp Max Capsules of 30', 'sku' => 'VS-RVMX-30',
            'category' => 'Vitamins and Supplements',
            'description' => 'Revamp Max, 30 capsules. Mayamed invoice CA-00009743.',
        ],
        [
            'name' => 'Revamp Max Gold (Multivitamin & multimineral) of 30', 'sku' => 'VS-RVMG-30',
            'category' => 'Vitamins and Supplements',
            'description' => 'Multivitamin and multimineral, 30 capsules. Mayamed invoice CA-00009743.',
        ],
        [
            'name' => 'Power Plus Gold of 30', 'sku' => 'VS-PWRG-30',
            'category' => 'Vitamins and Supplements',
            'description' => 'Power Plus Gold, 30 capsules. Mayamed invoice CA-00009743.',
        ],
        [
            'name' => 'Rezumin (Multivitamin) of 30', 'sku' => 'VS-REZU-30',
            'category' => 'Vitamins and Supplements',
            // Flagged: the invoice line carried a quantity but no batch, no
            // expiry and no price, so it cannot be purchased - only listed.
            'description' => 'Multivitamin, 30 capsules. NOTE: the invoice line had no batch, expiry or price, so it cannot be entered as a purchase until Mayamed supplies them.',
        ],
        [
            'name' => 'Disposable Syringe 20ml of 50', 'sku' => 'MS-SYR-020',
            'category' => 'Medical Supplies',
            'description' => 'Disposable syringe, 20ml, 50 per box. Mayamed invoice CRSI-ST1-01-0005510.',
        ],
        [
            'name' => 'Disposable Syringe 5ml of 100', 'sku' => 'MS-SYR-005',
            'category' => 'Medical Supplies',
            'description' => 'Disposable syringe, 5ml, 100 per box. Mayamed invoice CRSI-ST1-01-0005510.',
        ],
        [
            'name' => 'Hydrogen Peroxide 3%, 130ml', 'sku' => 'HY-HP2-130',
            'category' => 'Hygiene Products',
            'description' => 'Hydrogen peroxide 3%, 130ml bottle. Mayamed invoice CRSI-ST1-01-0005739.',
        ],
    ];

    /**
     * Invoiced items deliberately matched to a row that already exists rather
     * than duplicated. Recorded here so the decision is visible instead of
     * looking like an omission.
     */
    private const MATCHED = [
        'E-Mox 250mg/5ml (Amoxicillin)' => 'same strength as the existing Amoxicillin 250mg/5ml, so one row; the two brands become separate batches at purchase time',
        'Amox+Clav 457mg/5ml (Cledomox)' => 'already in the catalogue as Cledomox 457mg/5ml',
        'Cipro-Vir 500mg of 20' => 'same brand and strength as the of-14 row; see that row\'s note',
        'Azithromycin 500mg of 3' => 'already in the catalogue as Azithromycin 500 mg, tablet',
        'Azithromycin 250mg of 6' => 'already in the catalogue as Azithromycin 250mg',
    ];

    /** Placeholder reorder levels, in whole packs. */
    private const DRUG_MIN_STOCK = 10;
    private const PRODUCT_MIN_STOCK = 5;

    /**
     * Progress output. Written through the command when one is attached, and
     * silently skipped when the seeder is called directly, so the class can be
     * used from a test or a console script without a command.
     */
    private function say(string $line): void
    {
        $this->command?->line($line);
    }

    public function run(): void
    {
        [$drugCategories, $newDrugCategories] = $this->ensureCategories(DrugCategory::class, self::DRUG_CATEGORIES);
        [$productCategories, $newProductCategories] = $this->ensureCategories(ProductCategory::class, self::PRODUCT_CATEGORIES);

        $created = 0;
        $updated = 0;

        foreach (self::DRUGS as $row) {
            $categoryId = $this->categoryId($drugCategories, $row['category']);

            // A bare where('strength', null) compiles to "strength = NULL",
            // which matches no row in SQL, so those would look brand new on
            // every run and always report "created". whereNull is the only
            // correct form.
            $query = Drug::where('name', $row['name']);
            $existing = ($row['strength'] === null
                    ? $query->whereNull('strength')
                    : $query->where('strength', $row['strength']))
                ->first();

            $packing = $row['packing'] ?? [
                'top' => $row['unit_of_measure'],
                'base' => $row['unit_of_measure'],
            ];

            $attributes = [
                'generic_name' => $row['generic_name'],
                'form' => $row['form'],
                'category_id' => $categoryId,

                // The rungs the invoice describes. The model mirrors the
                // old unit_of_measure / units_per_strip / strips_per_pack
                // columns from these on save, so nothing here writes them.
                'unit_top' => $packing['top'],
                'top_holds' => $packing['top_holds'] ?? null,
                'unit_middle' => $packing['middle'] ?? null,
                'middle_holds' => $packing['middle_holds'] ?? null,
                'unit_base' => $packing['base'],
                'sell_top' => true,
                'sell_middle' => isset($packing['middle']),
                'sell_base' => true,
            ];

            // The reorder level is an operational setting, not a fact from the
            // invoice. Only a brand new row gets the placeholder; an existing
            // row keeps whatever the pharmacy has already set.
            if (! $existing) {
                $attributes['minimum_stock_level'] = self::DRUG_MIN_STOCK;
            }

            $drug = Drug::updateOrCreate(
                ['name' => $row['name'], 'strength' => $row['strength']],
                $attributes
            );

            $existing ? $updated++ : $created++;
            $this->say(sprintf('  %s %-38s %-12s [%s]', $existing ? 'updated' : 'created', $drug->name, $drug->strength ?? '-', $row['category']));
        }

        $productsCreated = 0;
        $productsUpdated = 0;

        foreach (self::PRODUCTS as $row) {
            $existing = Product::where('sku', $row['sku'])->first();

            Product::updateOrCreate(
                ['sku' => $row['sku']],
                [
                    'name' => $row['name'],
                    'category_id' => $this->categoryId($productCategories, $row['category']),
                    'description' => $row['description'],
                    'minimum_stock' => self::PRODUCT_MIN_STOCK,
                    'active' => true,
                ]
            );

            $existing ? $productsUpdated++ : $productsCreated++;
            $this->say(sprintf('  %s %-46s [%s]', $existing ? 'updated' : 'created', $row['name'], $row['category']));
        }

        $this->say("");
        $this->say(sprintf(
            'Categories created: %d drug, %d product. Drugs created %d, updated %d. Products created %d, updated %d.',
            count($newDrugCategories),
            count($newProductCategories),
            $created,
            $updated,
            $productsCreated,
            $productsUpdated
        ));

        if (self::MATCHED !== []) {
            $this->say("");
            $this->say('Matched to existing rows rather than duplicated:');
            foreach (self::MATCHED as $item => $why) {
                $this->say("  {$item} - {$why}");
            }
        }
    }

    /**
     * Ensure every category this seeder depends on exists.
     *
     * Lists categories that already exist on the current install alongside the
     * new ones, so the seeder works on a fresh database too. firstOrCreate()
     * leaves an existing row - and its description - untouched.
     *
     * @param  class-string  $model
     * @param  array<string, string>  $categories
     * @return array{0: array<string, int>, 1: array<int, string>} ids by name, and the names actually created
     */
    private function ensureCategories(string $model, array $categories): array
    {
        $ids = [];
        $created = [];

        foreach ($model::all() as $existing) {
            $ids[$existing->name] = $existing->id;
        }

        foreach ($categories as $name => $description) {
            if (isset($ids[$name])) {
                continue;
            }

            $ids[$name] = $model::firstOrCreate(['name' => $name], ['description' => $description])->id;
            $created[] = $name;
        }

        return [$ids, $created];
    }

    /** @param array<string, int> $categories */
    private function categoryId(array $categories, string $name): int
    {
        if (! isset($categories[$name])) {
            throw new \RuntimeException("Category \"{$name}\" was not created; refusing to file a catalogue row under nothing.");
        }

        return $categories[$name];
    }
}
