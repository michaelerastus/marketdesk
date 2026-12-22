@extends('layout')
@section('title','Merchant order')
@section('content')
<div class="wrap page">
    <a class="back" href="{{ route('merchant') }}">← Order overview</a>
    <div class="page-heading"><div><p class="overline">Order details</p><h1 class="order-id">{{ $order->id }}</h1></div><x-status :status="$order->status"/></div>
    <div class="two-column">
        <div class="stack">
            <section class="panel">
                <h2>Payment</h2>
                <dl class="facts"><dt>Provider</dt><dd>Atlas Payments</dd><dt>Amount</dt><dd><x-money :amount="$order->amount"/></dd><dt>HTTP response</dt><dd>{{ $order->http_status ?? '—' }}</dd><dt>Charge ID</dt><dd class="mono">{{ $order->charge_id ?? '—' }}</dd>@if($order->payment_reference)<dt>Payment reference</dt><dd class="mono">{{ $order->payment_reference }}</dd>@endif @if($order->error_code)<dt>Result code</dt><dd class="mono">{{ $order->error_code }}</dd>@endif</dl>
                @if(in_array($order->status,['paid','refund_pending']) || ($order->status==='refunding' && $order->updated_at->lt(now()->subSeconds(60))))
                    <form action="{{ route('merchant.refund',$order) }}" method="post" data-ajax data-confirm="Return the full {{ number_format($order->amount/100,2) }} USD simulated payment?">@csrf<button class="outline wide"> {{ $order->status==='paid'?'Issue full refund':'Retry refund verification' }} <span>→</span></button></form>
                @endif
                @if($order->status==='refunded')<p class="info-strip">Refund verified at {{ $order->refunded_at->format('M j, H:i:s') }} UTC.</p>@endif
            </section>
            <section class="panel"><h2>Provider activity</h2><x-events :events="$events"/></section>
        </div>
        <aside class="panel order-summary"><h2>Order summary</h2><x-summary :items="$order->items" :total="$order->amount"/></aside>
    </div>
</div>
@endsection
