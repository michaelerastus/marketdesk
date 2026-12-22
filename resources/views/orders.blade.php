@extends('layout')
@section('title','My orders')
@section('content')
<div class="wrap page">
    <div class="page-heading"><h1>My orders</h1><a class="outline" href="{{ route('shop') }}">Continue shopping</a></div>
    <div class="panel">
        @forelse($orders as $order)
            <a class="order-list-row" href="{{ route('order',$order) }}"><div><strong>{{ $order->id }}</strong><small>{{ $order->created_at->format('M j, Y · H:i') }} UTC</small></div><x-status :status="$order->status"/><x-money :amount="$order->amount"/><span>→</span></a>
        @empty
            <div class="empty"><h2>No orders yet</h2><p>Your orders from this browser appear here.</p><a class="primary" href="{{ route('shop') }}">Shop essentials</a></div>
        @endforelse
        @include('pagination',['paginator'=>$orders])
    </div>
</div>
@endsection
