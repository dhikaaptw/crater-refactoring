<?php
// Integration probe: each scenario is rolled back; only crater_re_test is allowed.
$root = dirname(__DIR__);
$version = $argv[1] ?? '';
$paths = ['before' => 'before', 'refactoring' => 'after-refactoring', 'reengineering' => 'after-reengineering'];
if (!isset($paths[$version])) { throw new RuntimeException('Choose before/refactoring/reengineering'); }
$project = $root.'/comparison/'.$paths[$version];
require $project.'/vendor/autoload.php';
$app = require $project.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.connections.mysql.database' => getenv('CRATER_TEST_USE_PREFIX') ? 'crater_local' : 'crater_re_test', 'database.connections.mysql.prefix' => getenv('CRATER_TEST_USE_PREFIX') ? 'r_' : '']);
Illuminate\Support\Facades\DB::purge('mysql');
use Crater\Models\{Invoice, InvoiceItem, Tax, User, Customer, CompanySetting};
use Illuminate\Support\Facades\DB;
$user = User::firstOrFail();
$company = $user->companies()->firstOrFail();
$currency = (int) CompanySetting::getSetting('currency', $company->id);
$customer = Customer::firstOrCreate(['email'=>'demo-re@example.com'], ['name'=>'Pelanggan Demo RE', 'company_id'=>$company->id, 'currency_id'=>$currency]);
$otherCustomer = Customer::firstOrCreate(['email'=>'other-re@example.com'], ['name'=>'Pelanggan Lain', 'company_id'=>$company->id, 'currency_id'=>$currency]);
function requestFor($method, $changes = []) {
    global $app, $user, $company, $currency, $customer;
    $item = ['name'=>'Jasa Demo', 'quantity'=>1, 'price'=>10000, 'discount_type'=>'fixed', 'discount'=>0, 'discount_val'=>0, 'tax'=>0, 'total'=>10000];
    $data = array_replace(['invoice_date'=>'2026-12-05', 'due_date'=>'2026-12-20', 'invoice_number'=>'RE-DEMO', 'template_name'=>'invoice1', 'customer_id'=>$customer->id, 'currency_id'=>$currency, 'discount_type'=>'fixed', 'discount'=>0, 'discount_val'=>0, 'sub_total'=>20000, 'total'=>20000, 'tax'=>0, 'exchange_rate'=>1, 'items'=>[$item, $item], 'taxes'=>[], 'customFields'=>[]], $changes);
    $request = Crater\Http\Requests\InvoicesRequest::create('/api/v1/invoices', $method, $data);
    $request->headers->set('company', $company->id);
    $request->setUserResolver(fn() => $user);
    $app->instance('request', $request);
    return $request;
}
function snapshot($invoice) {
    return ['invoice'=>Invoice::findOrFail($invoice->id)->getAttributes(), 'items'=>InvoiceItem::where('invoice_id',$invoice->id)->orderBy('id')->get()->toArray(), 'taxes'=>Tax::where('invoice_id',$invoice->id)->orderBy('id')->get()->toArray()];
}
$taxType=Crater\Models\TaxType::firstOrCreate(['name'=>'Pajak Demo','company_id'=>$company->id],['percent'=>10,'compound_tax'=>false]);
$tax=['name'=>'Pajak Demo', 'percent'=>10, 'amount'=>2000, 'compound_tax'=>false, 'tax_type_id'=>$taxType->id];
$scenarios=[];
$scenarios['create_normal'] = function() {
    $invoice=Invoice::createInvoice(requestFor('POST'));
    return ['passed'=>$invoice->total===20000 && $invoice->items->count()===2, 'total'=>$invoice->total, 'items'=>$invoice->items->count(), 'due_amount'=>$invoice->due_amount];
};
$scenarios['update_normal'] = function() {
    $invoice=Invoice::createInvoice(requestFor('POST'));
    $updated=$invoice->updateInvoice(requestFor('PUT', ['total'=>25000, 'sub_total'=>25000]));
    return ['passed'=>$updated->total===25000 && (int)$updated->due_amount===25000 && $updated->items->count()===2, 'total'=>$updated->total, 'due_amount'=>$updated->due_amount, 'items'=>$updated->items->count()];
};
$scenarios['paid_customer_change_rejected'] = function() use ($otherCustomer) {
    $invoice=Invoice::createInvoice(requestFor('POST'));
    $invoice->update(['due_amount'=>15000]);
    $before=snapshot($invoice);
    $result=$invoice->updateInvoice(requestFor('PUT',['customer_id'=>$otherCustomer->id]));
    return ['passed'=>$result==='customer_cannot_be_changed_after_payment_is_added' && snapshot($invoice)===$before, 'error'=>$result];
};
$scenarios['total_below_paid_rejected'] = function() {
    $invoice=Invoice::createInvoice(requestFor('POST'));
    $invoice->update(['due_amount'=>15000]);
    $before=snapshot($invoice);
    $result=$invoice->updateInvoice(requestFor('PUT',['total'=>4000]));
    return ['passed'=>$result==='total_invoice_amount_must_be_more_than_paid_amount' && snapshot($invoice)===$before,'error'=>$result];
};
$scenarios['create_item_failure_rollback'] = function() {
    $before=Invoice::count(); $items=InvoiceItem::count(); $counter=0; $caught=false;
    InvoiceItem::creating(function() use (&$counter) { if(++$counter===2) throw new RuntimeException('SIMULATED_ITEM_FAILURE'); });
    try { Invoice::createInvoice(requestFor('POST')); } catch(RuntimeException $e) { if($e->getMessage()!=='SIMULATED_ITEM_FAILURE') throw $e; $caught=true; }
    return ['passed'=>$caught && Invoice::count()===$before && InvoiceItem::count()===$items, 'remaining_invoices'=>Invoice::count()-$before, 'remaining_items'=>InvoiceItem::count()-$items];
};
$scenarios['update_item_failure_rollback'] = function() {
    $invoice=Invoice::createInvoice(requestFor('POST')); $before=snapshot($invoice); $counter=0; $caught=false;
    InvoiceItem::creating(function() use (&$counter) { if(++$counter===2) throw new RuntimeException('SIMULATED_ITEM_FAILURE'); });
    try { $invoice->updateInvoice(requestFor('PUT',['total'=>30000])); } catch(RuntimeException $e) { if($e->getMessage()!=='SIMULATED_ITEM_FAILURE') throw $e; $caught=true; }
    $after=snapshot($invoice);
    return ['passed'=>$caught && $after===$before, 'total_before'=>$before['invoice']['total'], 'total_after'=>$after['invoice']['total'], 'items_before'=>count($before['items']), 'items_after'=>count($after['items'])];
};
$scenarios['create_tax_failure_rollback'] = function() use ($tax) {
    $before=Invoice::count(); $items=InvoiceItem::count(); $caught=false;
    Tax::creating(function() { throw new RuntimeException('SIMULATED_TAX_FAILURE'); });
    try { Invoice::createInvoice(requestFor('POST',['taxes'=>[$tax]])); } catch(RuntimeException $e) { if($e->getMessage()!=='SIMULATED_TAX_FAILURE') throw $e; $caught=true; }
    return ['passed'=>$caught && Invoice::count()===$before && InvoiceItem::count()===$items, 'remaining_invoices'=>Invoice::count()-$before,'remaining_items'=>InvoiceItem::count()-$items];
};
$scenarios['update_tax_failure_rollback'] = function() use ($tax) {
    $invoice=Invoice::createInvoice(requestFor('POST',['taxes'=>[$tax]])); $before=snapshot($invoice); $caught=false;
    Tax::creating(function() { throw new RuntimeException('SIMULATED_TAX_FAILURE'); });
    try { $invoice->updateInvoice(requestFor('PUT',['total'=>30000,'taxes'=>[$tax]])); } catch(RuntimeException $e) { if($e->getMessage()!=='SIMULATED_TAX_FAILURE') throw $e; $caught=true; }
    $after=snapshot($invoice);
    return ['passed'=>$caught && $after===$before,'total_before'=>$before['invoice']['total'],'total_after'=>$after['invoice']['total'], 'taxes_before'=>count($before['taxes']),'taxes_after'=>count($after['taxes'])];
};
$results=[];
foreach($scenarios as $name=>$scenario) {
    DB::beginTransaction();
    try { $results[$name]=$scenario(); }
    catch(Throwable $e) { $results[$name]=['passed'=>false,'unexpected_error'=>get_class($e).': '.$e->getMessage()]; }
    finally { InvoiceItem::flushEventListeners(); Tax::flushEventListeners(); while(DB::transactionLevel()>0) DB::rollBack(); }
}
$report=['version'=>$version,'database'=>config('database.connections.mysql.database'), 'table_prefix'=>config('database.connections.mysql.prefix'),'passed'=>count(array_filter($results,fn($r)=>$r['passed'])),'total'=>count($results),'scenarios'=>$results];
if(!is_dir(__DIR__.'/results')) mkdir(__DIR__.'/results');
file_put_contents(__DIR__.'/results/'.$version.'.json',json_encode($report,JSON_PRETTY_PRINT).PHP_EOL);
echo json_encode($report,JSON_PRETTY_PRINT).PHP_EOL;
exit($report['passed']===$report['total']?0:1);
