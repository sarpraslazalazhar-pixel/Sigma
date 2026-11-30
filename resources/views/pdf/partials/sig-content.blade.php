@if (($box['status'] ?? 'none') === 'pending_confirmation')
    <div style="font-size: 6.5pt; font-weight: bold; color: #b45309; font-family: DejaVu Sans, sans-serif; {{ $pendingTop ?? 'padding-top: 12px;' }}">
        Menunggu TTD Pejabat
    </div>
    @if (! empty($box['sub_text']))
        <div style="font-size: 5.8pt; color: #64748b; margin-top: 2px;">{{ $box['sub_text'] }}</div>
    @endif
@elseif (($box['status'] ?? 'none') === 'signed')
    @if (! empty($box['image_uri']))
        <img
            src="{{ $box['image_uri'] }}"
            alt="Tanda tangan digital {{ $box['name'] ?? '' }}"
            style="max-height: {{ $imgMaxH ?? '44px' }}; max-width: {{ $imgMaxW ?? '66px' }}; width: auto; height: auto; display: inline-block; vertical-align: middle;"
        >
    @elseif (! empty($box['badge_text']))
        <div style="font-size: 7pt; font-weight: bold; color: #166534; font-family: DejaVu Sans, sans-serif; {{ $badgeTop ?? 'padding-top: 24px;' }}">
            {!! $box['badge_text'] !!}
        </div>
    @endif
@endif
