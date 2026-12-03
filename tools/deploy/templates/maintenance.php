<?php

/**
 * One-time maintenance page. DELETE THIS FILE AFTER USE.
 *
 * It is added to an update ZIP automatically when the update contains a new
 * database migration, because the live host gives no SSH and no scheduled
 * tasks: there is no other way to run `php artisan migrate` on it.
 *
 * Guards, in order of how much they matter:
 *
 *   1. The token is 64 random hex characters, baked in at build time and
 *      never written to the repository. Without it this returns 404, so the
 *      page is invisible to anyone who has not been told the address.
 *   2. It only ever runs a fixed list of commands. There is no parameter that
 *      can be used to run something else.
 *   3. It deletes itself as soon as the work succeeds, and says so if it
 *      could not (usually a file permission problem).
 *
 * __RUN_MIGRATIONS__ is true when the update carried migrations.
 * __SEED_CLASS__ names one seeder to run once, or is empty.
 */

const MAINTENANCE_TOKEN = '__TOKEN__';
const RUN_MIGRATIONS = __RUN_MIGRATIONS__;
const SEED_CLASS = '__SEED_CLASS__';
const MOVE_CATALOGUE = __MOVE_CATALOGUE__;

header('Content-Type: text/plain; charset=utf-8');

if (!hash_equals(MAINTENANCE_TOKEN, (string) ($_GET['token'] ?? ''))) {
    http_response_code(404);
    exit("Not found\n");
}

$root = dirname(__DIR__);

require $root . '/vendor/autoload.php';

$app = require_once $root . '/bootstrap/app.php';

/** @var Illuminate\Contracts\Console\Kernel $kernel */
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "TRUSTMED PHARMACY - update maintenance\n";
echo "======================================\n\n";

$failed = false;

/**
 * Runs one artisan command and prints everything it said.
 */
$run = function (string $command) use ($kernel, &$failed): void {
    echo "Running: php artisan {$command}\n";
    echo str_repeat('-', 60) . "\n";

    try {
        $exit = $kernel->call($command);
    } catch (Throwable $e) {
        echo 'FAILED: ' . $e->getMessage() . "\n\n";
        $failed = true;

        return;
    }

    echo $kernel->output();
    echo "Exit code: {$exit}\n\n";

    if ($exit !== 0) {
        $failed = true;
    }
};

// A copy of the database before anything destructive below. Best effort: a
// missing mysqldump must not block an urgent deploy, but it is reported loudly
// so nobody assumes a dump exists when it does not.
echo "Backing up the database first (best effort):\n";
echo str_repeat('-', 60) . "\n";
try {
    $backupExit = $kernel->call('pmas:backup');
    echo $kernel->output();
    if ($backupExit !== 0) {
        echo "Backup did not complete. Continuing anyway.\n\n";
    }
} catch (Throwable $e) {
    echo 'Backup failed: ' . $e->getMessage() . "\nContinuing anyway.\n\n";
}

// Migrations first: if one fails, the caches being stale is the least of the
// problems, but clearing them afterwards is harmless either way.
if (RUN_MIGRATIONS) {
    $run('migrate --force');
} else {
    echo "No migrations in this update.\n\n";
}

// A one-time data import, such as the catalogue read off paper invoices.
// The class name is baked in at build time and never taken from the query
// string, so this page still cannot be told to run anything else. The seeder
// itself is idempotent; running it twice changes nothing.
if (SEED_CLASS !== '') {
    $run('db:seed --class=' . SEED_CLASS . ' --force');
} else {
    echo "No one-time import in this update.\n\n";
}

// The tax-relief move: medical supplies, vitamins and infant formula belong
// on the drugs side. It deletes product rows, so the first visit only lists
// what it would move. A person reviews that list, then opens the same address
// with &apply_move=1 to do it. The list is read-only, so it is safe to show
// even before the move is approved.
if (MOVE_CATALOGUE) {
    $run('pmas:move-products-to-drugs');

    if (($_GET['apply_move'] ?? '') !== '1') {
        echo "REVIEW THE LIST ABOVE.\n";
        echo "Nothing has been moved. If every row is right, open this same\n";
        echo "address once more with &apply_move=1 added to the end.\n";
        echo "This page has NOT deleted itself.\n";
        exit(0);
    }

    $run('pmas:move-products-to-drugs --apply');
} else {
    echo "No catalogue move in this update.\n\n";
}

// Clear first: the files just copied may have changed routes or configuration,
// and a stale cache would hide them. Then rebuild, because an uncached Laravel
// pays for it on every request - measured on this host at 600 ms a page
// uncached versus 96 ms cached. If a step above failed, leave the caches
// unbuilt so the next attempt starts from a clean state.
$run('optimize:clear');

if ($failed) {
    echo "Leaving the caches unbuilt because a step above failed.\n\n";
} else {
    $run('optimize');
}

// The files were copied over a running PHP-FPM. If the host has
// opcache.validate_timestamps=0 (common on production panels), the workers
// keep executing the old compiles - including the old compiled Blade views -
// until the pool restarts. Clearing the opcode cache here makes the files that
// were just copied take effect on the next request, without a panel restart.
echo "Clearing the PHP opcode cache:\n";
echo str_repeat('-', 60) . "\n";
if (function_exists('opcache_reset')) {
    echo @opcache_reset() ? "  opcache cleared\n\n" : "  opcache reset was refused\n\n";
} else {
    echo "  opcache is not enabled\n\n";
}

// The application's own health check: database reachable, key not the leaked
// one, storage writable, no cached files left behind.
$run('pmas:preflight');

// Prove the site still boots as a web request, not just as a console command.
echo "Checking the site answers as normal:\n";
echo str_repeat('-', 60) . "\n";
try {
    $response = $app->handle(
        Illuminate\Http\Request::create('/up', 'GET')
    );
    $status = $response->getStatusCode();
    echo "  GET /up -> {$status}\n\n";

    if ($status >= 400) {
        $failed = true;
        echo "The application did not answer its health check.\n\n";
    }
} catch (Throwable $e) {
    $failed = true;
    echo '  The application threw: ' . $e->getMessage() . "\n\n";
}

if ($failed) {
    echo "SOMETHING FAILED. This page has NOT deleted itself, so the command\n";
    echo "above can be run again once the cause is fixed.\n";
    exit(1);
}

echo "All done. Removing this page.\n";

// The build can drop a public/_version.txt marker into the ZIP so the upload
// can be checked from outside before this page is run. It has done its job
// once we get here.
$marker = __DIR__ . '/_version.txt';
if (is_file($marker)) {
    @unlink($marker);
}

if (@unlink(__FILE__)) {
    echo "It has deleted itself.\n";
} else {
    echo "WARNING: could not delete this file. Delete public/_maintenance.php by hand.\n";
}
