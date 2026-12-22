@extends('layout')
@section('title','Merchant overview')
@section('content')
<div class="wrap page">
    <div class="section-top dashboard-heading"><div><p class="overline">Merchant workspace</p><h1>Order overview</h1></div>
        <form action="{{ route('merchant.logout') }}" method="post" data-ajax>@csrf<button class="outline">Sign out</button></form>
    </div>
    <section class="metrics">
        <div class="metric focal"><small>Net simulated sales</small><strong><x-money :amount="$summary['gross']-$summary['refunded']"/></strong><span>Verified payments less refunds</span></div>
        <div class="metric"><small>Gross sales</small><strong><x-money :amount="$summary['gross']"/></strong><span>Lifetime</span></div>
        <div class="metric"><small>Verified orders</small><strong>{{ $summary['paid'] }}</strong><span>Includes refunded orders</span></div>
        <div class="metric"><small>Needs attention</small><strong>{{ $summary['attention'] }}</strong><span>Payment and refund issues</span></div>
    </section>
    <section class="panel ledger">
        <div class="section-top ledger-head"><div><h2>Orders</h2><p class="muted">Manage payments and review provider responses.</p></div><a href="{{ route('merchant') }}" class="outline">Refresh</a></div>
        <form method="get" action="{{ route('merchant') }}" class="ledger-filters">
            <input name="q" value="{{ is_string($q)?$q:'' }}" placeholder="Search order ID" aria-label="Search order ID" maxlength="40">
            <select name="status" aria-label="Order status"><option value="">All statuses</option>@foreach($statuses as $state)<option value="{{ $state }}" @selected($state===$status)>{{ ucfirst(str_replace('_',' ',$state)) }}</option>@endforeach</select>
            <button class="outline">Apply filters</button>
        </form>
        <div class="ledger-table">
            <div class="ledger-row ledger-label"><span>Order</span><span>Created</span><span>Amount</span><span>Status</span><span>Response</span><span></span></div>
            @forelse($orders as $order)
                <a class="ledger-row" href="{{ route('merchant.order',$order) }}"><strong class="mono">{{ $order->id }}</strong><span>{{ $order->created_at->format('M j · H:i') }}</span><x-money :amount="$order->amount"/><x-status :status="$order->status"/><span class="http {{ $order->http_status>=400?'bad':'' }}">{{ $order->http_status ?? '—' }}</span><span>→</span></a>
            @empty
                <div class="empty"><h3>No matching orders</h3><p>Orders will appear here when a shopper checks out.</p></div>
            @endforelse
        </div>
        @include('pagination',['paginator'=>$orders])
    </section>
</div>
@endsection
