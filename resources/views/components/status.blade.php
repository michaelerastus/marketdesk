@props(['status'])
@php
$label = match($status) {
    'paid'=>'Paid','refunded'=>'Refunded','rejected'=>'Payment rejected','declined'=>'Declined',
    'unconfirmed'=>'Verification pending','refund_pending'=>'Refund pending',
    'processing'=>'Processing','refunding'=>'Refunding',default=>'Awaiting payment'
};
$kind = match($status) {
    'paid'=>'green','rejected','declined'=>'red','refunded'=>'slate',
    default=>'amber'
};
@endphp
<span class="status {{ $kind }}"><span></span>{{ $label }}</span>
