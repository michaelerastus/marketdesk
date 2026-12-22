@extends('layout')
@section('title','Shopping bag')
@section('content')
<div class="wrap page">
    <a class="back" href="{{ route('shop') }}">← Continue shopping</a>
    <div class="page-heading"><h1>Your bag</h1><p class="muted">{{ array_sum(array_column($items,'quantity')) }} items</p></div>
    @if($items)
    <div class="two-column">
        <section class="panel">
            @foreach($items as $item)
            <div class="cart-row">
                <a href="{{ route('product',$item['slug']) }}"><img src="{{ asset('assets/'.$item['image']) }}" alt="{{ $item['name'] }}"></a>
                <div class="cart-description"><h3>{{ $item['name'] }}</h3><p><x-money :amount="$item['price']"/> each</p>
                    <form class="quantity-control" action="{{ route('cart.update',$item['id']) }}" method="post" data-ajax>
                        @csrf
                        <button name="quantity" value="{{ $item['quantity']-1 }}" type="submit" aria-label="Decrease {{ $item['name'] }}">−</button>
                        <span>{{ $item['quantity'] }}</span>
                        <button name="quantity" value="{{ min(10,$item['quantity']+1) }}" type="submit" aria-label="Increase {{ $item['name'] }}" @disabled($item['quantity']>=10)>+</button>
                    </form>
                </div>
                <div class="cart-tail"><x-money :amount="$item['price']*$item['quantity']"/><form method="post" action="{{ route('cart.update',$item['id']) }}" data-ajax>@csrf<button class="text-button" name="quantity" value="0">Remove</button></form></div>
            </div>
            @endforeach
        </section>
        <aside class="panel order-summary"><h2>Order summary</h2>
            <div class="totals"><div><span>Subtotal</span><x-money :amount="$total"/></div><div><span>Delivery</span><span>Complimentary</span></div><div class="total"><strong>Total <small>USD</small></strong><x-money :amount="$total"/></div></div>
            <a href="{{ route('checkout') }}" class="primary wide">Proceed to checkout <span>→</span></a>
        </aside>
    </div>
    @else
        <div class="panel empty"><h2>Your bag is empty</h2><p>Find something for your workspace.</p><a class="primary" href="{{ route('shop') }}">Explore the store</a></div>
    @endif
</div>
@endsection
