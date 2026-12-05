<?php
// Runtime adapter for demo only. Original application source stays intact.
$root=dirname(__DIR__);
$version=getenv('CRATER_DEMO_PROJECT');
$prefixes=['before'=>'b_','after-refactoring'=>'f_','after-reengineering'=>'e_'];
if(!isset($prefixes[$version])) throw new RuntimeException('Unknown demo version');
$project=$root.'/comparison/'.$version;
$path=urldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH));
if($path!=='/' && is_file($project.'/public'.$path)) return false;
require $project.'/vendor/autoload.php';
$app=require $project.'/bootstrap/app.php';
$app->afterBootstrapping(Illuminate\Foundation\Bootstrap\LoadConfiguration::class,function($app) use($version) {
    // Satu database demo bersama agar data UI ketiga versi selalu sama.
    $databases=['before'=>'crater_re_before','after-refactoring'=>'crater_re_before','after-reengineering'=>'crater_re_before'];
    $app['config']->set('database.connections.mysql.database',$databases[$version]);
    $app['config']->set('database.connections.mysql.prefix','');
    // Port berbeda tetap berbagi cookie XSRF-TOKEN pada host yang sama.
    // Demo menggunakan sesi cookie yang konsisten agar token dan sesi berpasangan.
    $app['config']->set('session.cookie','crater_comparison_session');
});
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
$response=$kernel->handle($request=Illuminate\Http\Request::capture());
$response->send();
$kernel->terminate($request,$response);
