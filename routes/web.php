<?php

use App\Http\Controllers\StoreController as Store;
use App\Http\Controllers\MerchantController as Merchant;
use Illuminate\Support\Facades\Route;

Route::get('/', [Store::class,'index'])->name('shop');
Route::get('/products/{slug}', [Store::class,'product'])->name('product');
Route::get('/cart',[Store::class,'cart'])->name('cart');
Route::post('/cart/{product}/add',[Store::class,'add'])->name('cart.add')->block(15,15);
Route::post('/cart/{product}/update',[Store::class,'update'])->name('cart.update')->block(15,15);
Route::get('/checkout',[Store::class,'checkout'])->name('checkout')->block(15,15);
Route::post('/checkout',[Store::class,'place'])->middleware('throttle:checkout')->name('checkout.place')->block(40,40);
Route::get('/orders',[Store::class,'orders'])->name('orders');
Route::get('/orders/{order}',[Store::class,'order'])->name('order');
Route::post('/orders/{order}/retry',[Store::class,'retry'])->middleware('throttle:payment-retry')->name('order.retry')->block(40,40);
Route::get('/merchant/login',[Merchant::class,'login'])->name('merchant.login');
Route::post('/merchant/login',[Merchant::class,'authenticate'])->middleware('throttle:merchant-login')->name('merchant.authenticate');
Route::middleware('merchant')->prefix('merchant')->group(function () {
    Route::get('/',[Merchant::class,'index'])->name('merchant');
    Route::post('/logout',[Merchant::class,'logout'])->name('merchant.logout');
    Route::get('/orders/{order}',[Merchant::class,'order'])->name('merchant.order');
    Route::post('/orders/{order}/refund',[Merchant::class,'refund'])->middleware('throttle:refund')->name('merchant.refund')->block(40,40);
});
