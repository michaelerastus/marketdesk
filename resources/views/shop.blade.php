@extends('layout')
@section('title','Shop')
@section('content')
<div class="wrap">
    <section class="hero">
        <div class="hero-copy">
            <span class="overline">The workspace collection</span>
            <h1>Make room<br>for better work.</h1>
            <p>Considered objects for the places where your best ideas happen.</p>
            <a class="primary" href="#collection">Explore the collection <span>↓</span></a>
        </div>
        <div class="hero-media">
            <img src="{{ asset('assets/lamp.webp') }}" alt="Walnut Form desk lamp on a warm studio table" fetchpriority="high">
            <a href="{{ route('product','form-desk-lamp') }}" class="featured"><span>Form desk lamp</span><strong>$89.00 →</strong></a>
        </div>
    </section>
    <section class="collection" id="collection">
        <div class="section-top"><div><p class="overline">Selected for your desk</p><h2>Everyday essentials</h2></div><p class="muted">{{ $products->count() }} products</p></div>
        <form method="get" action="{{ route('shop') }}" class="filters">
            <div class="pills" aria-label="Categories">
                <a class="{{ !$category ? 'selected':'' }}" href="{{ route('shop') }}#collection">All</a>
                @foreach($categories as $group)
                <a class="{{ $group===$category?'selected':'' }}" href="{{ route('shop',['category'=>$group]) }}#collection">{{ $group }}</a>
                @endforeach
            </div>
            <div class="search"><input type="search" name="q" value="{{ $q }}" placeholder="Search essentials" aria-label="Search essentials" maxlength="60"><button class="outline" type="submit">Search</button></div>
        </form>
        <div class="product-grid">
        @forelse($products as $product)
            <article class="product-card">
                <a href="{{ route('product',$product->slug) }}" class="product-image"><img src="{{ asset('assets/'.$product->image) }}" alt="{{ $product->name }}" width="645" height="609" loading="lazy"></a>
                <div class="product-meta"><div><p>{{ $product->category }}</p><a href="{{ route('product',$product->slug) }}"><h3>{{ $product->name }}</h3></a></div><x-money :amount="$product->price"/></div>
                <form action="{{ route('cart.add',$product) }}" method="post" data-ajax>@csrf<input type="hidden" name="quantity" value="1"><button class="outline wide" type="submit">Add to bag <span>+</span></button></form>
            </article>
        @empty
            <div class="empty">No products match your search. <a href="{{ route('shop') }}">View all products.</a></div>
        @endforelse
        </div>
    </section>
    <div class="benefits"><div><strong>Thoughtful essentials</strong><small>Curated for the modern workspace.</small></div><div><strong>Simple checkout</strong><small>Powered by Atlas Payments.</small></div><div><strong>Order tracking</strong><small>View and verify your order anytime in this browser.</small></div></div>
</div>
@endsection
