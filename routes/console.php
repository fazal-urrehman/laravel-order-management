<?php
use App\Services\OrderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
Artisan::command('orders:seed-demo', function () {
    if (!app()->environment('local','testing')) { $this->error('Local/test environments only.'); return 1; }
    foreach ([['SKU-A','Notebook',1200,20],['SKU-B','Desk lamp',4500,10]] as [$sku,$name,$price,$stock]) {
        DB::table('products')->insertOrIgnore(['sku'=>$sku,'name'=>$name,'price_cents'=>$price,'stock'=>$stock,'created_at'=>now(),'updated_at'=>now()]);
    }
    $this->info('Demo SKUs available; existing stock and prices were not reset.'); return 0;
});
Artisan::command('orders:place {file : JSON file containing order lines}', function () {
    try {
        $path = $this->argument('file');
        if (!is_file($path) || filesize($path)>65536) throw new DomainException('Use a readable JSON file under 64 KiB.');
        $raw = file_get_contents($path);
        if ($raw === false) throw new DomainException('Unable to read file.');
        $lines = json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        if (!is_array($lines)) throw new DomainException('Expected JSON array.');
        $id = app(OrderService::class)->place($lines);
        $this->info('Placed order '.$id); return 0;
    } catch (DomainException|JsonException $e) { $this->error($e->getMessage()); return 1; }
});
Artisan::command('orders:show {id}', function () {
    try {
        $id = filter_var($this->argument('id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if ($id === false) throw new DomainException('Invalid order ID.');
        $this->line(json_encode(app(OrderService::class)->details($id), JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)); return 0;
    } catch (DomainException $e) { $this->error($e->getMessage()); return 1; }
});
Artisan::command('orders:status {id} {target}', function () {
    try {
        $id = filter_var($this->argument('id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if ($id === false) throw new DomainException('Invalid order ID.');
        $changed = app(OrderService::class)->changeStatus($id,$this->argument('target'));
        $this->info($changed?'Status changed.':'Already in requested status.'); return 0;
    } catch (DomainException $e) { $this->error($e->getMessage()); return 1; }
});
