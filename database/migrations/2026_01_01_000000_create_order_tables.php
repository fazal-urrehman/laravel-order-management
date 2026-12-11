<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('sku', 40)->unique();
            $t->string('name');
            $t->unsignedInteger('price_cents');
            $t->unsignedInteger('stock');
            $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('status', 16)->index();
            $t->unsignedBigInteger('total_cents');
            $t->timestamps();
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('quantity');
            $t->unsignedInteger('unit_price_cents');
            $t->unique(['order_id','product_id']);
        });
        Schema::create('order_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->string('from_status',16)->nullable();
            $t->string('to_status',16);
            $t->timestamp('created_at');
            $t->index(['order_id','id']);
        });
    }
    public function down(): void {
        foreach (['order_events','order_items','orders','products'] as $table) Schema::dropIfExists($table);
    }
};
