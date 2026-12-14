{{-- Phones only: the display settings as a morphing FAB, like the public site. Each button saves at once. --}}
@php
    use App\Support\AdminDisplay;

    $current = auth()->user()->displayPreferences();
    $groups = [
        'size' => ['ขนาดตัวอักษร', AdminDisplay::SIZES],
        'mode' => ['โหมด', AdminDisplay::MODES],
        'contrast' => ['ความคมชัด', AdminDisplay::CONTRASTS],
    ];
    $toneDots = ['a' => ['#3a2419', '#2d5845'], 'b' => ['#1c1c1a', '#56644a'], 'c' => ['#1f8a7e', '#17766b']];
@endphp
<div class="mo-fab" x-data="{ open: false }" x-bind:data-open="open ? 'true' : 'false'" data-open="false"
     x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
    <form class="mo-fab-panel" id="mo-fab-panel" method="POST" action="{{ route('admin.display.update') }}"
          role="group" aria-labelledby="mo-fab-title" x-bind:inert="! open" inert>
        @csrf
        <div class="mo-fab-title" id="mo-fab-title">การแสดงผล</div>

        @foreach ($groups as $key => [$label, $options])
            <div>
                <div class="mo-fab-label">{{ $label }}</div>
                <div class="mo-fab-segment" style="grid-template-columns: repeat({{ count($options) }}, minmax(0, 1fr))">
                    @foreach ($options as $value => $text)
                        <button type="submit" name="{{ $key }}" value="{{ $value }}" aria-pressed="{{ $current[$key] === $value ? 'true' : 'false' }}">{{ $text }}</button>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div>
            <div class="mo-fab-label">โทนสี</div>
            <div class="mo-fab-tones">
                @foreach (AdminDisplay::TONES as $value => $text)
                    <button type="submit" name="tone" value="{{ $value }}" aria-pressed="{{ $current['tone'] === $value ? 'true' : 'false' }}">
                        <span class="mo-tone-dot" style="background: linear-gradient(135deg, {{ $toneDots[$value][0] }} 50%, {{ $toneDots[$value][1] }} 50%)" aria-hidden="true"></span>
                        {{ $text }}
                    </button>
                @endforeach
            </div>
        </div>

        <a class="mo-fab-more" href="{{ \App\Filament\Pages\DisplaySettings::getUrl() }}">ตั้งค่าเพิ่มเติม</a>
    </form>

    <button class="mo-fab-trigger" type="button" x-on:click="open = ! open"
            aria-controls="mo-fab-panel" x-bind:aria-expanded="open ? 'true' : 'false'" aria-expanded="false"
            x-bind:aria-label="open ? 'ปิดการตั้งค่าการแสดงผล' : 'ตั้งค่าการแสดงผล'" aria-label="ตั้งค่าการแสดงผล">
        <span class="mo-fab-aa" aria-hidden="true">Aa</span>
        <svg class="mo-fab-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
</div>
