<details style="margin-top: 6px;">
    <summary>Пояснения к уровням</summary>
    @if($kind === 'L')<p>Субъективная оценка менеджера</p>@endif
    @foreach($levels as $level => $details)
        <p style="border-left: 5px solid {{ $details['color'] }}; padding-left: 8px;"><strong>{{ $level }} — {{ $details['name'] }}.</strong> {{ $details['description'] }}</p>
    @endforeach
</details>
