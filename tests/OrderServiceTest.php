<?php
namespace Tests;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use DomainException;
class OrderServiceTest extends TestCase {
    use RefreshDatabase;
    public function createApplication() {
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        if ($app['config']->get('database.default') !== 'mysql' || !str_ends_with((string)$app['config']->get('database.connections.mysql.database'),'_test')) throw new \RuntimeException('Use a disposable MySQL database ending in _test.');
        return $app;
    }
    protected function setUp(): void {
        parent::setUp();
        DB::table('products')->insert([['sku'=>'A','name'=>'A','price_cents'=>1200,'stock'=>10],['sku'=>'B','name'=>'B','price_cents'=>4500,'stock'=>5]]);
    }
    private function service(): OrderService { return app(OrderService::class); }
    private function place(): int { return $this->service()->place([['sku'=>'A','quantity'=>2],['sku'=>'B','quantity'=>1]]); }
    public function test_order_totals_stock_and_price_snapshot(): void {
        $id = $this->place();
        $this->assertDatabaseHas('orders',['id'=>$id,'status'=>'placed','total_cents'=>6900]);
        $this->assertDatabaseHas('products',['sku'=>'A','stock'=>8]);
        $this->assertDatabaseHas('products',['sku'=>'B','stock'=>4]);
        DB::table('products')->where('sku','A')->update(['price_cents'=>9999]);
        $this->assertDatabaseHas('order_items',['order_id'=>$id,'quantity'=>2,'unit_price_cents'=>1200]);
        $this->assertDatabaseHas('order_events',['order_id'=>$id,'from_status'=>null,'to_status'=>'placed']);
    }
    public function test_insufficient_stock_leaves_no_order_or_stock_change(): void {
        try { $this->service()->place([['sku'=>'A','quantity'=>2],['sku'=>'B','quantity'=>6]]); $this->fail('Expected rejection'); } catch (DomainException) {}
        $this->assertDatabaseCount('orders',0); $this->assertDatabaseCount('order_items',0); $this->assertDatabaseCount('order_events',0);
        $this->assertDatabaseHas('products',['sku'=>'A','stock'=>10]);
        $this->assertDatabaseHas('products',['sku'=>'B','stock'=>5]);
    }
    public function test_cancellation_restores_stock_once(): void {
        $id = $this->place();
        $this->assertTrue($this->service()->changeStatus($id,'cancelled'));
        $this->assertFalse($this->service()->changeStatus($id,'cancelled'));
        $this->assertDatabaseHas('products',['sku'=>'A','stock'=>10]);
        $this->assertDatabaseHas('products',['sku'=>'B','stock'=>5]);
        $this->assertDatabaseHas('orders',['id'=>$id,'status'=>'cancelled']);
        $this->assertDatabaseCount('order_events',2);
    }
    public function test_fulfilled_order_cannot_be_cancelled(): void {
        $id = $this->place(); $this->service()->changeStatus($id,'fulfilled');
        try { $this->service()->changeStatus($id,'cancelled'); $this->fail('Expected rejection'); } catch (DomainException) {}
        $this->assertDatabaseHas('orders',['id'=>$id,'status'=>'fulfilled']);
        $this->assertDatabaseHas('products',['sku'=>'A','stock'=>8]);
        $this->assertDatabaseCount('order_events',2);
    }
    public function test_transaction_rolls_back_after_partial_write(): void {
        // Inject an exception after the event insert but before the transaction commits.
        DB::listen(function ($query) { if (str_starts_with(strtolower($query->sql),'insert into `order_events`')) throw new \RuntimeException('Injected failure'); });
        try { $this->place(); $this->fail('Expected injected failure'); } catch (\RuntimeException $e) { $this->assertSame('Injected failure',$e->getMessage()); }
        $this->assertDatabaseCount('orders',0); $this->assertDatabaseCount('order_items',0); $this->assertDatabaseCount('order_events',0);
        $this->assertDatabaseHas('products',['sku'=>'A','stock'=>10]);
    }
}
