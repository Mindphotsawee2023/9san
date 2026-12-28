{{-- Link icon of a copy-link button; it turns into a tick while the button says "Copied" (resources/js/engage.js). --}}
<span class="copy-icon" data-copy-icon aria-hidden="true">
    @include('partials.stat-icon', ['name' => 'link', 'size' => $size ?? 16])
    <svg class="stat-icon is-tick" viewBox="0 0 24 24" width="{{ $size ?? 16 }}" height="{{ $size ?? 16 }}" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
</span>
