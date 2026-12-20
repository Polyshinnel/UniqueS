@extends('layouts.layout')
@section('title', 'Маркетинговая классификация — маржинальность')
@section('content')
<div class="container" style="max-width: 720px; margin: 30px auto;">
    <p><a href="/guide">Справочники</a></p>
    <h1>Маркетинговая классификация — маржинальность (M)</h1>
    @if(session('success')) <p>{{ session('success') }}</p> @endif
    @if($errors->any()) <div role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    <form method="POST" action="{{ route('margin-settings.update') }}">
        @csrf
        @method('PUT')
        @foreach(['m1' => 'M1', 'm2' => 'M2', 'm3' => 'M3', 'm4' => 'M4'] as $field => $level)
            <div style="margin: 16px 0;">
                <label for="{{ $field }}">Нижняя граница {{ $level }}, ₽</label>
                <input class="form-control" type="number" id="{{ $field }}" name="{{ $field }}" step="0.01" min="0" required value="{{ old($field, $settings->$field) }}">
            </div>
        @endforeach
        <p>M5 — ниже границы M4.</p>
        <button type="submit" class="btn btn-primary">Сохранить</button>
    </form>
</div>
@endsection
