<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('category');
            $table->string('description');
            $table->unsignedInteger('price');
            $table->string('image');
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->string('id', 40)->primary();
            $table->string('shopper', 64)->index();
            $table->string('checkout_token', 64)->unique();
            $table->json('items');
            $table->unsignedInteger('amount');
            $table->string('currency', 3);
            $table->string('status')->index();
            $table->string('attempt_key', 80)->unique();
            $table->string('outcome')->default('approve');
            $table->string('claim_token', 64)->nullable();
            $table->string('charge_id', 32)->nullable()->unique();
            $table->string('payment_reference', 40)->nullable();
            $table->string('refund_key', 80)->unique();
            $table->string('error_code')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
        });
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 40);
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->string('operation');
            $table->string('result');
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('code')->nullable();
            $table->timestamp('created_at');
        });
        DB::table('products')->insert([
            ['slug'=>'form-desk-lamp','name'=>'Form desk lamp','category'=>'Lighting','description'=>'A warm, considered addition to your workspace. Walnut and matte ceramic tones, with a compact angled profile.','price'=>8900,'image'=>'lamp.webp'],
            ['slug'=>'studio-keyboard','name'=>'Studio keyboard','category'=>'Technology','description'=>'A compact wireless keyboard with a quiet feel, warm ivory keycaps and a clean, uncluttered footprint.','price'=>12900,'image'=>'keyboard.webp'],
            ['slug'=>'field-notebook','name'=>'Field notebook set','category'=>'Stationery','description'=>'A cloth-bound notebook and a precision pen for ideas, plans and the little things worth remembering.','price'=>2400,'image'=>'notebook.webp'],
            ['slug'=>'everyday-mug','name'=>'Everyday mug','category'=>'Accessories','description'=>'A tactile ceramic mug in deep clay. A simple companion for the first coffee of the day.','price'=>2800,'image'=>'mug.webp'],
        ]);
    }
    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
    }
};
