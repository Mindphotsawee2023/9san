{{-- One booking or course registration on "check my booking" (Ticket::track): four steps, what happens next, the code to copy. --}}
<li class="track-card" data-track-card data-code="{{ $card['code'] }}" @if ($card['cancelled']) data-cancelled @endif>
    <div class="track-top">
        <div class="track-head">
            <span class="track-kind">
                @if ($card['kind'] === 'course')
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5V5a2 2 0 0 1 2-2h13v16H6.5A2.5 2.5 0 0 0 4 21.5"/><path d="M8 7h7"/></svg>
                @else
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21v-8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v8"/><path d="M5 11V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v5M3 17h18"/></svg>
                @endif
                {{ $card['kind_label'] }}
            </span>
            <h3 class="track-title">{{ $card['title'] }}</h3>
            <p class="track-facts">
                @if ($card['date_text'])
                    <span><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>{{ $card['date_text'] }}</span>
                @endif
                @if ($card['time_text'])
                    <span><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>{{ $card['time_text'] }}</span>
                @endif
                @if ($card['guests'])
                    <span><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/></svg>{{ $card['guests'] }} {{ __('คน') }}</span>
                @endif
            </p>
        </div>
        <span class="status-chip" data-state="{{ $card['status_state'] }}">{{ $card['status_label'] }}</span>
    </div>

    <ol class="track-steps" aria-label="{{ __('ขั้นตอนการจอง') }}">
        @foreach ($card['steps'] as $step)
            <li data-step="{{ $step['state'] }}" @if ($step['state'] === 'now') aria-current="step" @endif>
                <span class="track-dot" aria-hidden="true">
                    @if ($step['state'] === 'done')
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                    @else
                        {{ $loop->iteration }}
                    @endif
                </span>
                <b>{{ $step['label'] }}</b>
                <small>{{ $step['note'] }}</small>
            </li>
        @endforeach
    </ol>

    <div class="track-foot">
        <p class="track-next">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            {{ $card['next'] }}
        </p>
        <span class="track-code">
            <span class="track-code-value" data-copy-text>{{ $card['code'] }}</span>
            @include('partials.copy-button', ['value' => $card['code']])
        </span>
    </div>
    <p class="track-who">{{ __('ผู้จอง') }}: {{ $card['name'] }} @if ($card['phone_masked']) · {{ $card['phone_masked'] }} @endif</p>
</li>
