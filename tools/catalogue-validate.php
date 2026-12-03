<?php
/**
 * Read-only gate for the Mayamed catalogue definitions.
 *
 * Run this BEFORE the seeder is allowed anywhere near a database:
 *
 *     php tools/catalogue-validate.php
 *
 * It does not connect to MySQL. It reads the const arrays in
 * database/seeders/MayamedCatalogueSeeder.php and checks the two things that
 * have already gone wrong once:
 *
 *   1. Two definition rows that are really the same drug ("500 mg" vs
 *      "500mg"), which the seeder would write as two catalogue rows.
 *
 *   2. A countable form whose base unit is a container ("pack of 100
 *      tablets" stored as 100 packs). The till cannot sell a tablet from it,
 *      and buying 100 tablets records 100 packs - a silent 100x error in
 *      stock and inventory value.
 *
 * A container base is allowed only for rows listed in the seeder's
 * SOLD_WHOLE allowlist, where the container genuinely is the shelf unit.
 *
 * Exit codes:
 *   0  clean
 *   1  at least one error; do not import
 */

require __DIR__ . '/../vendor/autoload.php';

$seederFile = __DIR__ . '/../database/seeders/MayamedCatalogueSeeder.php';
require $seederFile;

$class = 'Database\\Seeders\\MayamedCatalogueSeeder';

if (! class_exists($class)) {
    fwrite(STDERR, "Could not load {$class} from {$seederFile}\n");
    exit(1);
}

$reflection = new ReflectionClass($class);
$drugs = array_merge($reflection->getConstant('DRUGS'), $reflection->getConstant('LATE_DRUGS'));
$soldWhole = $reflection->getConstant('SOLD_WHOLE');

/** Forms that are counted, not poured or squeezed. */
const COUNTABLE_FORMS = [
    'tablet', 'capsule', 'effervescent tablet', 'suppository', 'pessary',
    'vaginal capsule', 'sachet', 'injection', 'lozenge', 'film',
];

/** Units that hold something else. A vial does not: it is the dose. */
const CONTAINER_UNITS = ['pack', 'box', 'tin', 'bottle', 'tube', 'jar'];

function normalise(?string $value): string
{
    $value = str_replace(['µ', 'μ'], 'u', strtolower((string) $value));

    return (string) preg_replace('/[^a-z0-9]+/', '', $value);
}

function label(array $row): string
{
    return trim($row['name'] . ' ' . ($row['strength'] ?? ''));
}

$errors = [];
$notes = [];
$seen = [];

foreach ($drugs as $index => $row) {
    $packing = $row['packing'] ?? [
        'top' => $row['unit_of_measure'],
        'base' => $row['unit_of_measure'],
    ];

    $name = (string) $row['name'];
    $strength = $row['strength'] ?? null;
    $form = strtolower(trim((string) ($row['form'] ?? '')));
    $top = strtolower((string) $packing['top']);
    $base = strtolower((string) $packing['base']);
    $middle = isset($packing['middle']) ? strtolower((string) $packing['middle']) : null;
    $topHolds = $packing['top_holds'] ?? null;
    $middleHolds = $packing['middle_holds'] ?? null;
    $note = (string) ($row['note'] ?? '');

    // 1. Duplicate identity.
    $key = normalise($name) . '|' . normalise($strength);
    if (isset($seen[$key])) {
        $errors[] = sprintf(
            'DUPLICATE  %s  (rows %d and %d normalise to the same name+strength)',
            label($row),
            $seen[$key],
            $index
        );
    } else {
        $seen[$key] = $index;
    }

    // 2. A countable thing must be counted, not sold as its container.
    if (in_array($base, CONTAINER_UNITS, true) && in_array($form, COUNTABLE_FORMS, true)) {
        if (! array_key_exists($name, $soldWhole)) {
            $errors[] = sprintf(
                'BASE UNIT  %-34s form=%s but base=%s: a %s is a container, not the counted unit',
                label($row),
                $form,
                $base,
                $base
            );
        }
    }

    // 3. A pack that holds something needs to say how many.
    if ($base !== $top && ($topHolds === null || (int) $topHolds < 1)) {
        $errors[] = sprintf(
            'PACK COUNT %-34s top=%s -> base=%s but top_holds is missing',
            label($row),
            $top,
            $base
        );
    }

    // 4. A strip rung with no count divides by one silently.
    if ($middle !== null && ($middleHolds === null || (int) $middleHolds < 1)) {
        $errors[] = sprintf(
            'STRIP COUNT %-33s middle=%s but middle_holds is missing',
            label($row),
            $middle
        );
    }

    // 5. If the note names a strip, the packing should carry it - unless the
    // note is explicitly saying the invoice named no strip.
    if ($middle === null
        && stripos($note, 'strip') !== false
        && preg_match('/no\s+strip/i', $note) !== 1) {
        $errors[] = sprintf(
            'MISSING RUNG %-32s the note mentions a strip but the packing has no middle unit',
            label($row)
        );
    }

    // 6. A pack, box or tin with no note reads like an unfinished row.
    if (in_array($base, ['pack', 'box', 'tin'], true) && $note === '') {
        $notes[] = sprintf('NO NOTE    %-34s base=%s, sold whole with no reason recorded', label($row), $base);
    }
}

// Same molecule, same strength, more than one brand row. Not an error - the
// pharmacy may genuinely stock both - but stock and expiry will not pool.
$molecules = [];
foreach ($drugs as $row) {
    $generic = trim((string) ($row['generic_name'] ?? ''));
    if ($generic === '') {
        continue;
    }
    $key = normalise($generic) . '|' . normalise($row['strength'] ?? '') . '|' . normalise($row['form'] ?? '');
    $molecules[$key][] = $row['name'];
}

$brandGroups = array_filter($molecules, fn (array $names) => count(array_unique($names)) > 1);

echo "Catalogue definition: " . count($drugs) . " drug rows\n";
echo "Sold-whole allowlist: " . count($soldWhole) . " row(s)\n\n";

if ($brandGroups !== []) {
    echo "Same molecule and strength under more than one brand (stock will not pool):\n";
    foreach ($brandGroups as $key => $names) {
        echo '  ' . implode(' / ', array_unique($names)) . "\n";
    }
    echo "\n";
}

if ($notes !== []) {
    echo "Worth a look:\n";
    foreach ($notes as $line) {
        echo '  ' . $line . "\n";
    }
    echo "\n";
}

if ($errors !== []) {
    echo "ERRORS - do not import until these are answered:\n";
    foreach ($errors as $line) {
        echo '  ' . $line . "\n";
    }
    echo "\n" . count($errors) . " error(s).\n";
    exit(1);
}

echo "OK - no duplicate identities and no container used as a counted base.\n";
exit(0);
