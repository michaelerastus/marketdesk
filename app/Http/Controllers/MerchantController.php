<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentEvent;
use App\Services\Checkout;
use Illuminate\Http\Request;

final class MerchantController
{
    public function login()
    {
        return view('merchant-login');
    }

    public function authenticate(Request $request)
    {
        $key = (string) config('marketdesk.admin_token');
        $input = $request->validate(['token'=>'required|string|max:128'])['token'];
        if (strlen($key)<32 || !hash_equals($key,$input)) {
            return back()->withErrors(['token'=>'Check your merchant access key.']);
        }
        $request->session()->regenerate(true);
        $request->session()->put('merchant', hash('sha256',$key));
        return redirect()->route('merchant');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('merchant');
        $request->session()->regenerate(true);
        return redirect()->route('shop');
    }

    public function index(Request $request)
    {
        $status = $request->query('status','');
        $q = $request->query('q','');
        $q = is_string($q) ? trim(substr($q, 0, 40)) : '';
        $status = is_string($status) ? $status : '';
        $statuses = ['pending','processing','paid','rejected','declined','unconfirmed','refunding','refund_pending','refunded'];
        $orders = Order::query()
            ->when(in_array($status,$statuses,true),fn($query)=>$query->where('status',$status))
            ->when(is_string($q)&&$q!=='',fn($query)=>$query->where('id','like','%'.substr($q,0,40).'%'))
            ->latest()->paginate(15)->withQueryString();
        $summary = [
            'gross'=>Order::whereNotNull('paid_at')->sum('amount'),
            'refunded'=>Order::where('status','refunded')->sum('amount'),
            'paid'=>Order::whereNotNull('paid_at')->count(),
            'attention'=>Order::whereIn('status',['rejected','declined','unconfirmed','refund_pending'])->count(),
        ];
        return view('merchant',compact('orders','summary','statuses','status','q'));
    }

    public function order(Order $order)
    {
        $events = $order->events()->limit(30)->get();
        return view('merchant-order', compact('order','events'));
    }

    public function refund(Order $order, Checkout $checkout)
    {
        $checkout->refund($order);
        return redirect()->route('merchant.order',$order);
    }
}
