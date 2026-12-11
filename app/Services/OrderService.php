<?php
namespace App\Services;
use App\Domain\OrderRules;
use DomainException;
use Illuminate\Support\Facades\DB;
final class OrderService {
    public function place(array $lines): int {
        $quantities = OrderRules::normalize($lines);
        return DB::transaction(function () use ($quantities): int {
            $items = []; $total = 0;
            // Lock each SKU in deterministic order to reduce deadlock risk.
            foreach ($quantities as $sku => $quantity) {
                $product = DB::table('products')->where('sku',$sku)->lockForUpdate()->first();
                if (!$product || $product->stock < $quantity) throw new DomainException('Unavailable quantity for '.$sku);
                $price = (int)$product->price_cents;
                $total += $quantity * $price;
                $items[] = ['product_id'=>$product->id,'quantity'=>$quantity,'unit_price_cents'=>$price];
            }
            $now = now();
            $id = DB::table('orders')->insertGetId(['status'=>'placed','total_cents'=>$total,'created_at'=>$now,'updated_at'=>$now]);
            foreach ($items as $item) {
                DB::table('products')->where('id',$item['product_id'])->decrement('stock',$item['quantity'],['updated_at'=>$now]);
                DB::table('order_items')->insert(['order_id'=>$id]+$item);
            }
            $this->event($id,null,'placed');
            return $id;
        },3);
    }
    public function changeStatus(int $id,string $target): bool {
        return DB::transaction(function () use ($id,$target): bool {
            $order = DB::table('orders')->where('id',$id)->lockForUpdate()->first();
            if (!$order) throw new DomainException('Order not found.');
            if (!OrderRules::transition($order->status,$target)) return false;
            if ($target === 'cancelled') {
                $items = DB::table('order_items')->join('products','products.id','=','order_items.product_id')
                    ->where('order_id',$id)->select('products.sku','order_items.product_id','order_items.quantity')->orderBy('products.sku')->get();
                foreach ($items as $item) {
                    DB::table('products')->where('id',$item->product_id)->lockForUpdate()->first();
                    DB::table('products')->where('id',$item->product_id)->increment('stock',$item->quantity,['updated_at'=>now()]);
                }
            }
            DB::table('orders')->where('id',$id)->update(['status'=>$target,'updated_at'=>now()]);
            $this->event($id,$order->status,$target);
            return true;
        },3);
    }
    public function details(int $id): array {
        // Lock the order so its status and event history describe the same state.
        return DB::transaction(function () use ($id): array {
            $order = DB::table('orders')->where('id',$id)->lockForUpdate()->first();
            if (!$order) throw new DomainException('Order not found.');
            return ['order'=>$order,'items'=>DB::table('order_items')->where('order_id',$id)->orderBy('id')->get(),'events'=>DB::table('order_events')->where('order_id',$id)->orderBy('id')->get()];
        });
    }
    private function event(int $id,?string $from,string $to): void {
        DB::table('order_events')->insert(['order_id'=>$id,'from_status'=>$from,'to_status'=>$to,'created_at'=>now()]);
    }
}
