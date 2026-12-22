@extends('layout')
@section('title','Checkout')
@section('content')
<div class="wrap page">
    <a class="back" href="{{ route('cart') }}">← Back to bag</a>
    <div class="page-heading"><h1>Checkout</h1><span class="small-tag">Sandbox</span></div>
    <div class="two-column">
        <div class="stack">
            <div class="panel"><h2>Order details</h2><p class="muted">This order belongs to your current browser session. No personal or card details are needed.</p><div class="delivery-box"><strong>Demo customer</strong><span>Complimentary delivery · USD</span></div></div>
            <form class="panel" method="post" action="{{ route('checkout.place') }}" data-ajax>
                @csrf<input type="hidden" name="checkout_token" value="{{ $token }}">
                <div class="section-top compact"><h2>Payment method</h2><span class="atlas-brand"><strong>A</strong> Atlas Payments</span></div>
                <p class="muted">A simulated charge will be submitted and verified by our server.</p>
                <fieldset class="payment-choices">
                    <legend>Test outcome</legend>
                    <label class="choice"><input type="radio" name="outcome" value="approve" checked required><span><b>Successful payment</b><small>Approve if the API contract is valid.</small></span></label>
                    <label class="choice"><input type="radio" name="outcome" value="decline"><span><b>Declined payment</b><small>Simulate a payment refusal.</small></span></label>
                </fieldset>
                <button type="submit" class="primary wide">Pay <x-money :amount="$total"/> <span>→</span></button>
                <p class="fine">No real funds are transferred. The order is paid only after Atlas confirms the charge.</p>
            </form>
        </div>
        <aside class="panel order-summary"><h2>Order summary</h2><x-summary :items="$items" :total="$total"/></aside>
    </div>
</div>
@endsection
