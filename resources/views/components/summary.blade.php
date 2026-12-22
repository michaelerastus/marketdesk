@props(['items','total'])
<div class="summary-items">
@foreach($items as $item)
    <div class="summary-row">
        <img src="{{ asset('assets/'.$item['image']) }}" alt="" width="64" height="64">
        <div><strong>{{ $item['name'] }}</strong><small>Qty {{ $item['quantity'] }}</small></div>
        <x-money :amount="$item['price']*$item['quantity']"/>
    </div>
@endforeach
</div>
<div class="totals">
    <div><span>Subtotal</span><x-money :amount="$total"/></div>
    <div><span>Delivery</span><span>Complimentary</span></div>
    <div class="total"><strong>Total <small>USD</small></strong><x-money :amount="$total"/></div>
</div>
