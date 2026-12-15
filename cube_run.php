<?php
require "/var/www/vendor/autoload.php"; $app = require "/var/www/bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
auth()->login(App\Modules\User\Infrastructure\Persistence\Models\User::find(1));
$req = Illuminate\Http\Request::create('/items/combo-cube/70119?modal=1','GET');
$req->setUserResolver(fn() => auth()->user());
app()->instance('request',$req);
$html = app(App\Modules\ItemAssembly\Presentation\Http\ComboCubeController::class)->show($req, 70119, app(App\Modules\ItemAssembly\Application\Services\ComboCube::class), app(App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector::class))->render();
file_put_contents('/var/www/storage/app/cube.html', $html);
echo strlen($html);
