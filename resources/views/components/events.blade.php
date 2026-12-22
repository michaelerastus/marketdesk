@props(['events'])
<div class="event-list">
@forelse($events as $event)
    <div class="event-row">
        <div><strong>{{ $event->operation }}</strong><small>{{ $event->created_at->format('M j, H:i:s') }} UTC</small></div>
        <div class="event-result"><span class="http {{ $event->http_status>=400?'bad':'' }}">{{ $event->http_status ? 'HTTP '.$event->http_status : 'No response' }}</span><strong>{{ $event->result }}</strong>@if($event->code)<code>{{ $event->code }}</code>@endif</div>
    </div>
@empty
    <p class="muted">There are no payment requests for this order yet.</p>
@endforelse
</div>
