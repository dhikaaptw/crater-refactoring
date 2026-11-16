<?php

// Pemeriksaan integrasi formatter dengan database lokal. Tidak menyimpan dokumen.
// Dijalankan pada proses terpisah agar kelas before/after tidak berbenturan.
$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
if (($argv[1] ?? '') === 'before') {
    require $root.'/refactoring-code/before/SerialNumberFormatter.php';
} elseif (($argv[1] ?? '') !== 'after') {
    fwrite(STDERR, "Pilih before atau after.\n");
    exit(1);
}

$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$company = Crater\Models\Company::firstOrFail();
$customer = Crater\Models\Customer::where('company_id', $company->id)->first();
$results = [];

foreach (['invoice' => Crater\Models\Invoice::class, 'estimate' => Crater\Models\Estimate::class, 'payment' => Crater\Models\Payment::class] as $name => $model) {
    foreach (['configured' => null, 'custom' => '{{SERIES:DEMO}}{{DELIMITER:-}}{{SEQUENCE:5}}'] as $scenario => $format) {
        $request = Illuminate\Http\Request::create('/', 'GET', $format === null ? [] : ['format' => $format]);
        $app->instance('request', $request);
        $formatter = (new Crater\Services\SerialNumberFormatter())
            ->setCompany($company->id)->setCustomer($customer->id ?? null)
            ->setModel($model)->setModelObject();
        $results[$name.'/'.$scenario] = $formatter->getNextNumber();
    }
}

echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
