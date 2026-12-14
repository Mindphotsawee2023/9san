<div class="field">
    <label class="field-label" for="name">{{ __('ชื่อผู้สมัคร') }}</label>
    <input class="input" id="name" name="name" value="{{ old('name') }}" required minlength="2" maxlength="90" autocomplete="name">
</div>
<div class="field">
    <label class="field-label" for="phone">{{ __('โทรศัพท์') }}</label>
    <input class="input" id="phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="25" autocomplete="tel" inputmode="tel" placeholder="08x-xxx-xxxx">
</div>
<div class="field">
    <label class="field-label" for="line_id">{{ __('LINE ID (ไม่บังคับ)') }}</label>
    <input class="input" id="line_id" name="line_id" value="{{ old('line_id') }}" maxlength="90">
</div>
<div class="field">
    <label class="field-label" for="note">{{ __('หมายเหตุ (ไม่บังคับ)') }}</label>
    <textarea class="input" id="note" name="note" rows="2" maxlength="400" @isset($notePlaceholder) placeholder="{{ $notePlaceholder }}" @endisset>{{ old('note') }}</textarea>
</div>
{{-- Honeypot: hidden from people, filled in by bots. --}}
<div class="hp-field" aria-hidden="true">
    <label>Website <input name="website" tabindex="-1" autocomplete="off"></label>
</div>
