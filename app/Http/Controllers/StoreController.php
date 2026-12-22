<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\Checkout;
use App\Services\ShoppingBag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class StoreController
{
    public function __construct(private ShoppingBag $bag) {}

    public function index(Request $request)
    {
        $q = $request->query('q', '');
        $q = is_string($q) ? trim(substr($q, 0, 60)) : '';
        $category = $request->query('category', '');
        $categories = Product::distinct()->orderBy('category')->pluck('category');
        $products = Product::query()->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.substr($q,0,60).'%'))
            ->when(is_string($category) && $categories->contains($category), fn ($query) => $query->where('category', $category))
            ->orderBy('id')->get();
        return view('shop', compact('products','categories','q','category'));
    }

    public function product(string $slug)
    {
        return view('product', ['product'=>Product::where('slug',$slug)->firstOrFail()]);
    }

    public function cart(Request $request)
    {
        $items = $this->bag->items($request->session());
        return view('cart', ['items'=>$items,'total'=>$this->bag->total($items)]);
    }

    public function add(Request $request, Product $product)
    {
        $data = $request->validate(['quantity'=>'required|integer|min:1|max:10']);
        $this->bag->change($request->session(), $product->id, (int) $data['quantity'], true);
        return redirect()->route('cart')->with('notice', $product->name.' added to your bag.');
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate(['quantity'=>'required|integer|min:0|max:10']);
        $this->bag->change($request->session(), $product->id, (int) $data['quantity']);
        return redirect()->route('cart');
    }

    public function checkout(Request $request)
    {
        $items = $this->bag->items($request->session());
        if (! $items) {
            return redirect()->route('cart');
        }
        $this->bag->shopper($request->session());
        if (! $request->session()->has('checkout_token')) {
            $request->session()->put('checkout_token', Str::random(40));
        }
        return view('checkout', ['items'=>$items,'total'=>$this->bag->total($items),'token'=>$request->session()->get('checkout_token')]);
    }

    public function place(Request $request, Checkout $checkout)
    {
        $data = $request->validate(['checkout_token'=>'required|string|size:40','outcome'=>'required|in:approve,decline']);
        $session = $request->session();
        $shopper = $this->bag->shopper($session);
        $existing = Order::where('checkout_token',$data['checkout_token'])->where('shopper',$shopper)->first();
        if ($existing) {
            // A duplicate submission returns the existing order. Explicit retry is separate.
            return redirect()->route('order',$existing);
        }
        abort_unless(hash_equals((string)$session->get('checkout_token',''), $data['checkout_token']), 409);
        $items = $this->bag->items($session);
        abort_unless(count($items) > 0, 409);
        $order = DB::transaction(fn () => Order::firstOrCreate(['checkout_token'=>$data['checkout_token']],[
            'id'=>'MD-'.strtoupper((string)Str::ulid()),
            'shopper'=>$shopper,'items'=>$items,'amount'=>$this->bag->total($items),'currency'=>'USD',
            'status'=>'pending','attempt_key'=>'md-charge-'.Str::uuid(),'refund_key'=>'md-refund-'.Str::uuid(),
        ]),3);
        abort_unless($order->shopper === $shopper, 404);
        $session->forget(['bag','checkout_token']);
        $checkout->pay($order, $data['outcome']);
        return redirect()->route('order',$order);
    }

    private function own(Request $request, Order $order): void
    {
        abort_unless($request->session()->has('shopper') &&
            hash_equals($order->shopper, (string) $request->session()->get('shopper')),404);
    }

    public function order(Request $request, Order $order)
    {
        $this->own($request,$order);
        $events = $order->events()->limit(12)->get();
        return view('order', compact('order','events'));
    }

    public function orders(Request $request)
    {
        $orders = Order::where('shopper',$this->bag->shopper($request->session()))->latest()->paginate(12);
        return view('orders', compact('orders'));
    }

    public function retry(Request $request, Order $order, Checkout $checkout)
    {
        $this->own($request, $order);
        $checkout->pay($order, 'approve');
        return redirect()->route('order',$order);
    }
}
