<?php

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::find(1);
Illuminate\Support\Facades\Auth::guard('web')->setUser($user);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$path = $argv[1] ?? '/drugs';

Illuminate\Support\Facades\DB::flushQueryLog();
Illuminate\Support\Facades\DB::enableQueryLog();

$request = Illuminate\Http\Request::create($path, 'GET');
$response = $kernel->handle($request);

echo 'status='.$response->getStatusCode().' queries='.count(Illuminate\Support\Facades\DB::getQueryLog()).PHP_EOL.PHP_EOL;

foreach (Illuminate\Support\Facades\DB::getQueryLog() as $index => $query) {
    $sql = preg_replace('/\s+/', ' ', $query['query']);
    printf("%2d. %s\n    %s\n", $index + 1, $sql, json_encode($query['bindings']));
}
