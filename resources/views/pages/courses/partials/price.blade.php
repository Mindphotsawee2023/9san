{{-- A paid course's prices as tags: single (per person) and group (per group), with the
     saving a group makes when it pays less than everyone on the single price.
     $hero: on the dark page head. --}}
@php
    $single = $course->offer('single');
    $group = $course->offer('group');
    $save = $course->groupSavingPercent();
@endphp
<div @class(['price-tags', 'is-hero' => $hero ?? false, 'is-pair' => $single && $group])>
    @if ($single)
        <p class="price-tag">
            <span class="price-label">{{ __('ราคาเดี่ยว') }}</span>
            <span class="price-value"><strong>{{ money_text($single['amount']) }}</strong> {{ __('บาท/ท่าน') }}</span>
        </p>
    @endif
    @if ($group)
        <p class="price-tag is-group">
            @if ($save)
                <span class="price-save">{{ __('ประหยัด :percent%', ['percent' => $save]) }}</span>
            @endif
            <span class="price-label">{{ __('ราคากลุ่ม :count ท่าน', ['count' => $group['seats']]) }}</span>
            <span class="price-value"><strong>{{ money_text($group['amount']) }}</strong> {{ __('บาท/กลุ่ม') }}</span>
        </p>
    @endif
</div>
