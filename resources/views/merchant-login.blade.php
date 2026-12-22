@extends('layout')
@section('title','Merchant sign in')
@section('content')
<div class="wrap page"><section class="panel login-panel">
    <p class="overline">MarketDesk merchant</p><h1>Welcome back</h1><p class="muted">Enter your merchant access key to manage orders and refunds.</p>
    <form method="post" action="{{ route('merchant.authenticate') }}" data-ajax>
        @csrf<label class="field">Access key<input type="password" name="token" required maxlength="128" autocomplete="current-password" placeholder="Enter access key"></label>
        <button class="primary wide">Open merchant console <span>→</span></button>
    </form>
</section></div>
@endsection
