@extends('layout')
@section('title','Order details')
@section('content')
<div class="wrap page">
    <a class="back" href="{{ route('orders') }}">← My orders</a>
    @php
        $paid = $order->status==='paid';
        $refunded = $order->status==='refunded';
        $failed = in_array($order->status,['rejected','declined']);
        $retry = in_array($order->status,['pending','declined','rejected','unconfirmed']) || ($order->status==='processing' && $order->updated_at->lt(now()->subSeconds(60)));
    @endphp
    <div class="order-banner {{ $paid?'success':($failed?'failure':'') }}">
        <div><x-status :status="$order->status"/><h1>{{ $paid?'Payment successful':($failed?'Payment unsuccessful':($refunded?'Your order was refunded':'Order received')) }}</h1>
        <p>
            @if($paid) Atlas Payments verified the charge. Your simulated order is confirmed.
            @elseif($failed) Your order is saved and remains unpaid. You can retry without creating a duplicate order.
            @elseif($refunded) Atlas Payments confirmed that the funds were returned.
            @else The payment has not been confirmed. Your order status will update after verification.
            @endif
        </p></div>
        <div class="receipt-total"><small>Order total</small><x-money :amount="$order->amount"/></div>
    </div>
    <div class="two-column">
        <div class="stack">
            <section class="panel">
                <div class="section-top compact"><h2>Payment details</h2><span class="atlas-brand"><strong>A</strong> Atlas Payments</span></div>
                <dl class="facts"><dt>Order ID</dt><dd class="mono">{{ $order->id }}</dd><dt>Payment status</dt><dd><x-status :status="$order->status"/></dd><dt>Provider response</dt><dd>{{ $order->http_status ? 'HTTP '.$order->http_status : 'Awaiting response' }}</dd>
                @if($order->error_code)<dt>Result code</dt><dd><code class="error-code">{{ $order->error_code }}</code></dd>@endif
                @if($order->charge_id)<dt>Charge ID</dt><dd class="mono">{{ $order->charge_id }}</dd>@endif
                @if($order->payment_reference)<dt>Payment reference</dt><dd class="mono">{{ $order->payment_reference }}</dd>@endif
                @if($order->paid_at)<dt>Verified at</dt><dd>{{ $order->paid_at->format('M j, H:i:s') }} UTC</dd>@endif
                </dl>
                @if($retry)
                    <form action="{{ route('order.retry',$order) }}" method="post" data-ajax>@csrf<button class="primary wide">Retry payment <span>→</span></button></form>
                @elseif(!$paid&&!$refunded)
                    <a class="outline wide" href="{{ route('order',$order) }}">Refresh order status <span>↻</span></a>
                @else
                    <a class="primary wide" href="{{ route('shop') }}">Continue shopping <span>→</span></a>
                @endif
            </section>
            <section class="panel"><h2>Payment activity</h2><x-events :events="$events"/></section>
        </div>
        <aside class="panel order-summary"><h2>Order summary</h2><x-summary :items="$order->items" :total="$order->amount"/></aside>
    </div>
</div>
@endsection
