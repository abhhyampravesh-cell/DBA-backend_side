<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    // mock auth user
    $user = \App\Models\DistrictBusinessAdvisor::first();
    \Illuminate\Support\Facades\Auth::login($user);
    $controller = app()->make('App\Http\Controllers\API\DbaController');
    $req = new \Illuminate\Http\Request();
    $res = $controller->getProfile($req);
    echo json_encode($res);
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n" . $e->getTraceAsString();
}
