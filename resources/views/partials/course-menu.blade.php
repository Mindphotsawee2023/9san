{{-- Amenities by group, free first then paid; shared by the course list and course detail pages. --}}
@if ($menuGroups->isNotEmpty())
    <div class="menu-grid">
        @foreach ($menuGroups as $group)
            <div class="menu-card">
                <h3 id="menu-group-{{ $group->id }}">{{ $group->title }}</h3>
                {{-- A card past 510px scrolls here, under its title (pages.js marks it). --}}
                <div class="menu-scroll" data-menu-scroll aria-labelledby="menu-group-{{ $group->id }}">
                @foreach ([true, false] as $free)
                    @php
                        $items = $group->items->where('is_free', $free);
                        $detailed = $items->filter(fn ($item) => filled($item->description));
                        $plain = $items->reject(fn ($item) => filled($item->description));
                    @endphp
                    @if ($items->isNotEmpty())
                        <section class="menu-part" data-kind="{{ $free ? 'free' : 'paid' }}">
                            <h4 class="menu-part-title">{{ $free ? __('ไม่มีค่าใช้จ่าย') : __('มีค่าใช้จ่าย') }}</h4>
                            @if ($detailed->isNotEmpty())
                                <dl class="menu-list">
                                    @foreach ($detailed as $item)
                                        <div>
                                            <dt>
                                                {{ $item->title }}
                                                @if (! $free && (float) $item->price > 0)
                                                    <small>{{ number_format($item->price) }} {{ __('บาท') }}</small>
                                                @endif
                                            </dt>
                                            <dd>{{ $item->description }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif
                            @if ($plain->isNotEmpty())
                                <ul class="menu-chips">
                                    @foreach ($plain as $item)
                                        <li>
                                            <span>{{ $item->title }}</span>
                                            @if (! $free && (float) $item->price > 0)
                                                <small>{{ number_format($item->price) }} {{ __('บาท') }}</small>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            @unless ($free)
                                <p class="hint">{{ $items->contains(fn ($item) => (float) $item->price <= 0) ? __('จำหน่ายในราคาทั่วไป ชำระที่สวนในวันเรียน') : __('ชำระที่สวนในวันเรียน') }}</p>
                            @endunless
                        </section>
                    @endif
                @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endif
