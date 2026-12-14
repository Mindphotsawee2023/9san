{{-- Equipment and refreshments, shared by the course list and course detail pages. --}}
@php
    $equipment = $menu->get('equipment', collect());
    $refreshments = $menu->get('refreshment', collect())->where('key', '!=', 'courseRefreshments');
    $refreshHeader = $menu->get('refreshment', collect())->firstWhere('key', 'courseRefreshments');
@endphp
@if ($equipment->isNotEmpty() || $refreshments->isNotEmpty())
    <div class="menu-grid">
        @if ($equipment->isNotEmpty())
            <div class="menu-card">
                <h3>{{ __('อุปกรณ์การเรียน') }}</h3>
                <dl class="menu-list">
                    @foreach ($equipment->where('key', '!=', 'courseEquipment') as $item)
                        <div>
                            <dt>{{ $item->title }}</dt>
                            <dd>{{ filled($item->description) ? $item->description : __('จะแจ้งรายละเอียดก่อนวันเรียน') }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        @endif
        @if ($refreshments->isNotEmpty())
            <div class="menu-card">
                <h3>{{ $refreshHeader?->title ?? __('เครื่องดื่มและอาหารว่าง') }}</h3>
                <ul class="menu-chips">
                    @foreach ($refreshments as $item)
                        <li>
                            <span>{{ $item->title }}</span>
                            @if ((float) $item->price > 0)
                                <small>{{ number_format($item->price) }} {{ __('บาท') }}</small>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="hint">{{ __('จำหน่ายในราคาทั่วไป ชำระที่สวนในวันเรียน') }}</p>
            </div>
        @endif
    </div>
@endif
