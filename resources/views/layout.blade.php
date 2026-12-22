<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title','Workspace essentials') · MarketDesk</title>
    <link rel="stylesheet" href="{{ asset('assets/store.css') }}">
    <link rel="icon" href="{{ asset('assets/brand.svg') }}">
    <script src="{{ asset('assets/store.js') }}" defer></script>
</head>
@php($bagCount = array_sum(session('bag', [])))
<body>
<header class="site-head">
    <div class="wrap navigation">
        <a class="brand" href="{{ route('shop') }}"><span class="brand-mark"><i></i><i></i></span>marketdesk<span class="period">.</span></a>
        <nav aria-label="Main navigation" class="main-nav">
            <a href="{{ route('shop') }}" @if(request()->routeIs('shop','product')) aria-current="page" @endif>Store</a>
            <a href="{{ route('orders') }}" @if(request()->routeIs('orders','order')) aria-current="page" @endif>My orders</a>
        </nav>
        <div class="header-actions">
            <a class="merchant-link" href="{{ route('merchant') }}">Merchant</a>
            <a class="bag-button" href="{{ route('cart') }}">Bag <span id="bag-count">{{ $bagCount }}</span></a>
        </div>
    </div>
</header>
<main id="main" tabindex="-1">
    @if(session('notice'))<div class="wrap notice" role="status">{{ session('notice') }}</div>@endif
    @if($errors->any())<div class="wrap notice danger" role="alert">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
<footer class="site-foot">
    <div class="wrap foot-content"><span>MarketDesk · Workspace essentials</span><span>Sandbox store — simulated payments only.</span></div>
</footer>
<div id="navigation-error" class="navigation-error" role="alert" hidden></div>
</body>
</html>
