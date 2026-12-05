<?php
// Persiapan database baru. Tidak melakukan migrate:fresh atau menghapus database.
$root=dirname(__DIR__);
$version=$argv[1]??'';
$paths=['before'=>'before','refactoring'=>'after-refactoring','reengineering'=>'after-reengineering','test'=>'after-reengineering'];
if(!isset($paths[$version])) throw new RuntimeException('Unknown version');
$project=$root.'/comparison/'.$paths[$version];
require $project.'/vendor/autoload.php';
$app=require $project.'/bootstrap/app.php';
$kernel=$app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
if($version==='test' || getenv('CRATER_TEST_USE_PREFIX')) {
 config(['database.connections.mysql.database'=>getenv('CRATER_TEST_USE_PREFIX') ? 'crater_local' : 'crater_re_test', 'database.connections.mysql.prefix'=>getenv('CRATER_TEST_USE_PREFIX') ? ['before'=>'b_','refactoring'=>'f_','reengineering'=>'e_','test'=>'r_'][$version] : '']);
 Illuminate\Support\Facades\DB::purge('mysql');
}
$database=config('database.connections.mysql.database');
if(strpos($database,'crater_re_')!==0 && !(getenv('CRATER_TEST_USE_PREFIX') && in_array(config('database.connections.mysql.prefix'), ['b_','f_','e_','r_']))) throw new RuntimeException('Demo database required');
$code=$kernel->call('migrate',['--force'=>true]);
echo Illuminate\Support\Facades\Artisan::output();
if($code!==0) exit(1);
if(!Crater\Models\User::exists()) {
 $code=$kernel->call('db:seed',['--force'=>true]);
 echo Illuminate\Support\Facades\Artisan::output();
 if($code!==0)exit(1);
}
if($version!=='test') {
 Crater\Models\Setting::setSetting('profile_complete','COMPLETED');
 Illuminate\Support\Facades\Storage::disk('local')->put('database_created','database_created');
}
echo "Ready: $database\n";
