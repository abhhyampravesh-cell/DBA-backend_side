<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Total visitors: " . DB::table('visitors')->count() . "\n";
echo "Advisors visits: " . json_encode(DB::table('visitors')->select('user_id', 'id')->limit(5)->get()) . "\n";
