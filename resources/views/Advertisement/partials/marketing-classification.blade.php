@php
    $partnershipLevel = $advertisement->product?->company?->partnership_level;
    $partnership = \App\Support\PartnershipLevels::LEVELS[$partnershipLevel] ?? null;
    $liquidityLevel = $advertisement->liquidity_level;
    $liquidityLevels = \App\Support\LiquidityLevels::LEVELS;
    $liquidity = $liquidityLevels[$liquidityLevel] ?? null;
@endphp
<section class="marketing-classification" aria-label="Маркетинговая классификация P/M/L">
    <h4>Маркетинговая классификация P/M/L</h4>
    <div class="marketing-classification-item">
        <strong>P — партнёрство</strong>
        @if($partnership)
            <span class="marketing-classification-value" style="border-color: {{ $partnership['color'] }}">{{ $partnershipLevel }} — {{ $partnership['name'] }}</span>
            <p>{{ $partnership['description'] }}</p>
        @else
            <span>Классификация поставщика не указана</span>
        @endif
    </div>
    <div class="marketing-classification-item" data-margin-level>
        <strong>M — маржа</strong>
        <span class="marketing-classification-value" data-margin-label style="border-color: {{ $margin['color'] ?? '#9ca3af' }}; background-color: {{ $margin['color'] ? $margin['color'].'1a' : '#f3f4f6' }}">{{ $margin['label'] }}</span>
        <p data-margin-description>{{ $margin['description'] }}</p>
    </div>
    <div class="marketing-classification-item">
        <strong>L — ликвидность</strong>
        @if(\App\Helpers\AdvertisementHelper::canEditAdvertisement($advertisement))
            <select name="liquidity_level" id="liquidity-level" aria-label="Ликвидность (L)" style="border: 2px solid {{ $liquidity ? \App\Support\LiquidityLevels::color($liquidityLevel) : '#ccc' }}; border-radius: 4px; padding: 5px;" onchange="updateLiquidityLevel(this)">
                <option value="">Не оценено</option>
                @foreach($liquidityLevels as $level => $details)
                    <option value="{{ $level }}" @selected($liquidityLevel === $level)>{{ $level }} — {{ $details['name'] }}</option>
                @endforeach
            </select>
        @elseif($liquidity)
            <span class="marketing-classification-value" style="border-color: {{ \App\Support\LiquidityLevels::color($liquidityLevel) }}">{{ $liquidityLevel }} — {{ $liquidity['name'] }}</span>
        @else
            <span>Не оценено</span>
        @endif
        <p id="liquidity-description">{{ $liquidity['description'] ?? 'Оценка ликвидности не назначена.' }}</p>
    </div>
</section>
<style>
.marketing-classification { border: 1px solid #d5dce5; border-radius: 8px; padding: 14px; background: #f8fafc; }
.marketing-classification h4 { margin: 0 0 12px; color: #133e71; }
.marketing-classification-item + .marketing-classification-item { border-top: 1px solid #e3e8ee; margin-top: 10px; padding-top: 10px; }
.marketing-classification-item > strong { display: block; margin-bottom: 5px; }
.marketing-classification-value { display: inline-block; border-left: 5px solid; padding: 4px 8px; }
.marketing-classification-item p { margin: 5px 0 0; color: #555; font-size: 13px; }
</style>
