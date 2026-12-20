@extends('layouts.layout')

@section('title', 'Маркетинговая классификация')

@section('header-title')
    <h1 class="header-title">Маркетинговая классификация</h1>
@endsection

@section('content')
<div class="classification-container">
    <div class="breadcrumb">
        <a href="/">Главная</a> / <a href="/guide">Справочники</a> / Маркетинговая классификация
    </div>

    @if(session('success'))
        <div class="classification-alert classification-alert-success" role="status">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 7L10 17L5 12"></path></svg>
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="classification-alert classification-alert-error" role="alert">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M12 8v4m0 4h.01"></path></svg>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="classification-card" aria-labelledby="margin-title">
        <div class="classification-card-header">
            <div class="classification-icon" aria-hidden="true">
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"></path><path d="M7 16l4-4 3 3 6-7"></path><path d="M16 8h4v4"></path></svg>
            </div>
            <div>
                <h2 id="margin-title">Маржинальность (M)</h2>
                <p>Настройте нижние границы потенциальной маржи для каждого уровня.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('margin-settings.update') }}" class="classification-form">
            @csrf
            @method('PUT')
            <div class="classification-fields">
                @foreach(['m1' => 'M1', 'm2' => 'M2', 'm3' => 'M3', 'm4' => 'M4'] as $field => $level)
                    @php
                        $color = \App\Support\MarginLevels::color($level);
                    @endphp
                    <div class="classification-field">
                        <label for="{{ $field }}">
                            <span class="classification-level" style="border-color: {{ $color }}; background-color: {{ $color }}1a">{{ $level }}</span>
                            <span>{{ \App\Support\MarginLevels::NAMES[$level] }}<small>Нижняя граница, ₽</small></span>
                        </label>
                        <input type="number" id="{{ $field }}" name="{{ $field }}" step="0.01" min="0" required value="{{ old($field, $settings->$field) }}" @error($field) aria-invalid="true" @enderror>
                    </div>
                @endforeach
            </div>
            <div class="classification-note">
                <span class="classification-level" style="border-color: {{ \App\Support\MarginLevels::color('M5') }}; background-color: {{ \App\Support\MarginLevels::color('M5') }}1a">M5</span>
                <span>Низкая — маржа ниже границы M4. Границы должны строго убывать от M1 к M4.</span>
            </div>
            <div class="classification-actions">
                <button type="submit" class="btn btn-primary">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 7L10 17L5 12"></path></svg>
                    Сохранить изменения
                </button>
            </div>
        </form>
    </section>
</div>

<style>
.classification-container { max-width: 1200px; margin: 0 auto; padding: 20px; }
.classification-container .breadcrumb { margin-bottom: 24px; color: #666; font-size: 14px; }
.classification-container .breadcrumb a { color: #133E71; text-decoration: none; }
.classification-container .breadcrumb a:hover { color: #1C5BA4; text-decoration: underline; }
.classification-card { max-width: 860px; overflow: hidden; background: #fff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
.classification-card-header { display: flex; align-items: center; gap: 16px; padding: 25px 30px; border-bottom: 1px solid #e9ecef; }
.classification-icon { display: flex; flex-shrink: 0; align-items: center; justify-content: center; width: 52px; height: 52px; color: #fff; border-radius: 12px; background: linear-gradient(135deg, #133E71, #1C5BA4); }
.classification-card-header h2 { margin: 0 0 5px; color: #133E71; font-size: 20px; font-weight: 600; }
.classification-card-header p { margin: 0; color: #666; font-size: 14px; line-height: 1.5; }
.classification-form { padding: 25px 30px 30px; }
.classification-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.classification-field { padding: 16px; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 10px; }
.classification-field label { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; color: #333; font-size: 14px; font-weight: 600; }
.classification-field label small { display: block; margin-top: 3px; color: #6b7280; font-size: 12px; font-weight: 400; }
.classification-level { display: inline-flex; flex-shrink: 0; align-items: center; justify-content: center; min-width: 38px; padding: 4px 8px; border: 1px solid; border-radius: 999px; color: #333; font-size: 12px; font-weight: 600; }
.classification-field input { width: 100%; box-sizing: border-box; padding: 10px 12px; color: #333; font: inherit; background: white; border: 1px solid #d5dbe2; border-radius: 6px; }
.classification-field input:focus { outline: 2px solid rgba(28,91,164,.25); border-color: #1C5BA4; }
.classification-field input[aria-invalid="true"] { border-color: #c82e2e; }
.classification-note { display: flex; align-items: center; gap: 10px; margin-top: 20px; color: #666; font-size: 14px; line-height: 1.5; }
.classification-actions { display: flex; justify-content: flex-end; margin-top: 25px; padding-top: 20px; border-top: 1px solid #e9ecef; }
.classification-actions .btn { display: inline-flex; align-items: center; gap: 8px; }
.classification-alert { display: flex; align-items: flex-start; gap: 10px; max-width: 860px; box-sizing: border-box; margin-bottom: 20px; padding: 14px 18px; border: 1px solid; border-radius: 8px; font-size: 14px; }
.classification-alert svg { flex-shrink: 0; }
.classification-alert ul { margin: 0; padding-left: 18px; }
.classification-alert-success { color: #155724; background: #d4edda; border-color: #c3e6cb; }
.classification-alert-error { color: #721c24; background: #f8d7da; border-color: #f5c6cb; }
@media (max-width: 600px) {
    .classification-container { padding: 15px; }
    .classification-card-header, .classification-form { padding: 20px; }
    .classification-fields { grid-template-columns: 1fr; }
    .classification-actions .btn { width: 100%; justify-content: center; }
}
</style>
@endsection
