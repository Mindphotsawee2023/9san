<li class="ticket">
    <div class="ticket-top">
        <span class="ticket-kind">{{ $ticket['kind_label'] }}</span>
        <span class="status-chip" data-state="{{ $ticket['status_state'] }}">{{ $ticket['status_label'] }}</span>
    </div>
    <strong class="ticket-code">{{ $ticket['code'] }}</strong>
    <span class="ticket-title">{{ $ticket['title'] }}</span>
    @if ($ticket['date_text'])
        <span class="ticket-when">{{ $ticket['date_text'] }} · {{ $ticket['time_text'] }}</span>
    @endif
    <span class="ticket-meta">
        {{ __('ผู้จอง') }}: {{ $ticket['name'] }}
        @if ($ticket['payment_label']) · {{ $ticket['payment_label'] }} @endif
    </span>
</li>
