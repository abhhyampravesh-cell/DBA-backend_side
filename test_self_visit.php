<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\DistrictBusinessAdvisor::find(1);
if(!$user) {
    $user = App\Models\User::find(1);
}
Auth::login($user);

$controller = new App\Http\Controllers\API\DbaController();
$response = $controller->getSellfVisit();
echo json_encode($response->getData());
