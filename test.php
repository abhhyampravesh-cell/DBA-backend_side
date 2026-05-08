$req = new \Illuminate\Http\Request();
$req->replace(['ama_code'=>'AMA001', 'password'=>'123456']);
$ctrl = new \App\Http\Controllers\API\DbaController();
echo $ctrl->loginSubmit($req)->getContent();
