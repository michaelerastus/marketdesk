@extends('layout')
@section('title',$product->name)
@section('content')
<div class="wrap page">
    <a class="back" href="{{ route('shop') }}">← All products</a>
    <div class="product-detail">
        <img class="detail-image" src="{{ asset('assets/'.$product->image) }}" alt="{{ $product->name }}">
        <div class="detail-copy">
            <p class="overline">{{ $product->category }}</p><h1>{{ $product->name }}</h1>
            <p class="detail-price"><x-money :amount="$product->price"/> <small>USD</small></p>
            <p class="lead">{{ $product->description }}</p>
            <form action="{{ route('cart.add',$product) }}" method="post" data-ajax class="add-form">
                @csrf
                <label>Quantity <input type="number" name="quantity" min="1" max="10" value="1" required></label>
                <button class="primary wide" type="submit">Add to bag <span>→</span></button>
            </form>
            <div class="info-strip">Complimentary delivery · Simulated products and payments</div>
        </div>
    </div>
</div>
@endsection
