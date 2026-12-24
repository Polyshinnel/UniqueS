@php
    $classification = [
        $product?->company?->partnership_level,
        $marginLevel,
        $product?->liquidity_level,
    ];
@endphp
<div class="classification-badges" style="display: flex; flex-wrap: nowrap; gap: 4px; margin-top: 5px;">
    @foreach($classification as $level)
        @php($color = $level ? (\App\Support\PartnershipLevels::LEVELS['P'.substr($level, 1)]['color'] ?? null) : null)
        @if($color && in_array($level, ['P1','P2','P3','P4','P5','M1','M2','M3','M4','M5','L1','L2','L3','L4','L5'], true))
            <span style="display: inline-block; border: 1px solid {{ $color }}; background-color: {{ $color }}1a; border-radius: 999px; padding: 2px 6px; font-size: 12px; line-height: 1.2;">{{ $level }}</span>
        @endif
    @endforeach
</div>
