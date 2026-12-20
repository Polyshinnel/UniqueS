@extends('layouts.layout')

@section('title', 'Организации')

@section('header-title')
    <h1 class="header-title">Организации</h1>
@endsection

@section('header-action-btn')
    @if($canCreate)
        <a href="{{ route('companies.create') }}" class="btn btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            Создать компанию
        </a>
    @endif
@endsection

@section('content')
<div class="companies-container">
    @if($showFilters)
    <!-- Панель фильтров -->
    <div class="filters-panel">
        <div class="filters-header">
            <h3>Фильтры</h3>
            <button class="btn btn-secondary" onclick="toggleFilters()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="22,3 2,3 10,12.46 10,19 14,21 14,12.46"></polygon>
                </svg>
                Фильтр
            </button>
        </div>
        
        <div class="filters-content" id="filtersContent">
            <form method="GET" action="{{ route('companies.index') }}" class="filters-form">
                <div class="filters-grid">
                    <!-- Поиск -->
                    <div class="filter-group search-group">
                        <label for="search">Поиск:</label>
                        <div class="search-input-wrapper">
                            <input type="text" name="search" id="search" class="form-control" 
                                   placeholder="Название, артикул или телефон (от 3 цифр)"
                                   value="{{ request('search') }}">
                            <button type="submit" class="search-btn">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <path d="M21 21L16.65 16.65"></path>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Фильтр по статусу -->
                    <div class="filter-group">
                        <label for="status_id">Статус:</label>
                        <select name="status_id" id="status_id" class="form-select">
                            <option value="">Все статусы</option>
                            @foreach($filterData['statuses'] as $status)
                                <option value="{{ $status->id }}" {{ request('status_id') == $status->id ? 'selected' : '' }}>
                                    {{ $status->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Фильтр по региону -->
                    <div class="filter-group">
                        <label for="region_id">Регион:</label>
                        <select name="region_id" id="region_id" class="form-select">
                            <option value="">Все регионы</option>
                            @foreach($filterData['regions'] as $region)
                                <option value="{{ $region->id }}" {{ request('region_id') == $region->id ? 'selected' : '' }}>
                                    {{ $region->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Фильтр по источнику контакта -->
                    <div class="filter-group">
                        <label for="source_id">Источник контакта:</label>
                        <select name="source_id" id="source_id" class="form-select">
                            <option value="">Все источники</option>
                            @foreach($filterData['sources'] as $source)
                                <option value="{{ $source->id }}" {{ request('source_id') == $source->id ? 'selected' : '' }}>
                                    {{ $source->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Фильтр по региональному менеджеру -->
                    <div class="filter-group">
                        <label for="regional_id">Региональный менеджер:</label>
                        <select name="regional_id" id="regional_id" class="form-select">
                            <option value="">Все менеджеры</option>
                            @foreach($filterData['regionals'] as $regional)
                                <option value="{{ $regional->id }}" {{ request('regional_id') == $regional->id ? 'selected' : '' }}>
                                    {{ $regional->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Фильтр по менеджеру (только для администраторов) -->
                    @if($filterData['owners']->isNotEmpty())
                    <div class="filter-group">
                        <label for="owner_id">Менеджер:</label>
                        <select name="owner_id" id="owner_id" class="form-select">
                            <option value="">Все менеджеры</option>
                            @foreach($filterData['owners'] as $owner)
                                <option value="{{ $owner->id }}" {{ request('owner_id') == $owner->id ? 'selected' : '' }}>
                                    {{ $owner->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                </div>

                <div class="filters-actions">
                    <button type="submit" class="btn btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path d="M21 21L16.65 16.65"></path>
                        </svg>
                        Применить фильтры
                    </button>
                    <a href="{{ route('companies.index') }}" class="btn btn-outline-secondary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                        Сбросить
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Активные фильтры -->
    @if(request('status_id') || request('region_id') || request('source_id') || request('regional_id') || request('owner_id') || request('search'))
    <div class="active-filters">
        <div class="active-filters-header">
            <h4>Активные фильтры:</h4>
            <a href="{{ route('companies.index') }}" class="clear-all-filters">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
                Очистить все
            </a>
        </div>
        <div class="active-filters-list">
            @if(request('search'))
                <span class="filter-tag">
                    Поиск: "{{ request('search') }}"
                    <a href="{{ request()->fullUrlWithQuery(['search' => null]) }}" class="remove-filter">×</a>
                </span>
            @endif
            
            @if(request('status_id'))
                @php $status = $filterData['statuses']->firstWhere('id', request('status_id')); @endphp
                @if($status)
                <span class="filter-tag">
                    Статус: {{ $status->name }}
                    <a href="{{ request()->fullUrlWithQuery(['status_id' => null]) }}" class="remove-filter">×</a>
                </span>
                @endif
            @endif
            
            @if(request('region_id'))
                @php $region = $filterData['regions']->firstWhere('id', request('region_id')); @endphp
                @if($region)
                <span class="filter-tag">
                    Регион: {{ $region->name }}
                    <a href="{{ request()->fullUrlWithQuery(['region_id' => null]) }}" class="remove-filter">×</a>
                </span>
                @endif
            @endif
            
            @if(request('source_id'))
                @php $source = $filterData['sources']->firstWhere('id', request('source_id')); @endphp
                @if($source)
                <span class="filter-tag">
                    Источник: {{ $source->name }}
                    <a href="{{ request()->fullUrlWithQuery(['source_id' => null]) }}" class="remove-filter">×</a>
                </span>
                @endif
            @endif
            
            @if(request('regional_id'))
                @php $regional = $filterData['regionals']->firstWhere('id', request('regional_id')); @endphp
                @if($regional)
                <span class="filter-tag">
                    Региональный менеджер: {{ $regional->name }}
                    <a href="{{ request()->fullUrlWithQuery(['regional_id' => null]) }}" class="remove-filter">×</a>
                </span>
                @endif
            @endif
            
            @if(request('owner_id'))
                @php $owner = $filterData['owners']->firstWhere('id', request('owner_id')); @endphp
                @if($owner)
                <span class="filter-tag">
                    Менеджер: {{ $owner->name }}
                    <a href="{{ request()->fullUrlWithQuery(['owner_id' => null]) }}" class="remove-filter">×</a>
                </span>
                @endif
            @endif
        </div>
    </div>
    @endif

    <!-- Информация о результатах -->
    <div class="results-info">
        <div class="results-count">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 7L10 17L5 12"></path>
            </svg>
            Найдено компаний: <strong>{{ $companies->total() }}</strong>
        </div>
        @if(request('status_id') || request('region_id') || request('source_id') || request('regional_id') || request('owner_id') || request('search'))
        <div class="results-filters-info">
            с примененными фильтрами
        </div>
        @endif
    </div>
    @endif

    <div class="companies-table-wrapper">
        <table class="companies-table">
            <thead>
                <tr>
                    <th>Название</th>
                    <th>Контактное лицо</th>
                    <th>Ответственные</th>
                    <th>Адрес компании</th>
                    <th>Общая информация</th>
                    <th>Дата след.действия</th>
                    <th>Статус</th>
                </tr>
            </thead>
            <tbody>
                @forelse($companies as $company)
                <tr class="company-row">
                    <td class="company-info-cell">
                        <div class="company-info">
                            <div class="company-sku">{{ $company->sku }}</div>
                            @php
                                $partnership = \App\Support\PartnershipLevels::LEVELS[$company->partnership_level];
                            @endphp
                            <span class="company-partnership" tabindex="0" style="border-color: {{ $partnership['color'] }}; background-color: {{ $partnership['color'] }}1a" title="{{ $partnership['name'] }}: {{ $partnership['description'] }}" aria-label="Уровень {{ $company->partnership_level }} — {{ $partnership['name'] }}. {{ $partnership['description'] }}">Уровень {{ $company->partnership_level }}</span>
                            <div class="company-name">{{ $company->name }}</div>
                            <a href="{{ route('companies.show', $company) }}" class="company-link">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                Подробнее
                            </a>
                        </div>
                    </td>
                
                    <td class="contact-cell">
                        @if($company->contacts->isNotEmpty())
                        @php 
                            $mainContact = $company->contacts->where('main_contact', true)->first();
                            if (!$mainContact) {
                                $mainContact = $company->contacts->first();
                            }
                        @endphp
                        <div class="contact-info">
                            <div class="contact-details">
                                <div class="contact-position">{{ $mainContact->position }}</div>
                                <div class="contact-name">{{ $mainContact->name }}</div>
                                @foreach($mainContact->phones as $phone)
                                    <div class="contact-phone">{{ $phone->phone }}</div>
                                @endforeach
                            </div>
                        </div>
                        @else
                        <div class="no-contact">Контакт не указан</div>
                        @endif
                    </td>

                    <td class="responsible-cell">
                        <div class="responsible-list">
                            @if($company->regional)
                            <div class="responsible-item">
                                <div class="responsible-label">Регионал:</div>
                                <div class="responsible-name">{{ $company->regional->name }}</div>
                                <div class="responsible-actions">
                                    <button class="action-btn" title="Просмотр" onclick="showContactCard({{ $company->regional->id }}, '{{ $company->regional->name }}', '{{ $company->regional->email }}', '{{ $company->regional->phone }}', '{{ $company->regional->role->name ?? 'Роль не указана' }}', {{ $company->regional->has_telegram ? 'true' : 'false' }}, {{ $company->regional->has_whatsapp ? 'true' : 'false' }})">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </button>
                                    @if($company->regional->has_telegram)
                                    <a href="https://t.me/{{ $company->regional->phone }}" target="_blank" class="action-btn" title="Telegram">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M22 2L11 13"></path>
                                            <path d="M22 2L15 22L11 13L2 9L22 2Z"></path>
                                        </svg>
                                    </a>
                                    @endif
                                    @if($company->regional->has_whatsapp)
                                    <a href="https://wa.me/{{ $company->regional->phone }}" target="_blank" class="action-btn" title="WhatsApp">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                        </svg>
                                    </a>
                                    @endif
                                </div>
                            </div>
                            @endif
                            
                            @if($company->owner)
                            <div class="responsible-item">
                                <div class="responsible-label">Менеджер:</div>
                                <div class="responsible-name">{{ $company->owner->name }}</div>
                                <div class="responsible-actions">
                                    <button class="action-btn" title="Просмотр" onclick="showContactCard({{ $company->owner->id }}, '{{ $company->owner->name }}', '{{ $company->owner->email }}', '{{ $company->owner->phone }}', '{{ $company->owner->role->name ?? 'Роль не указана' }}', {{ $company->owner->has_telegram ? 'true' : 'false' }}, {{ $company->owner->has_whatsapp ? 'true' : 'false' }})">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </button>
                                    @if($company->owner->has_telegram)
                                    <a href="https://t.me/{{ $company->owner->phone }}" target="_blank" class="action-btn" title="Telegram">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M22 2L11 13"></path>
                                            <path d="M22 2L15 22L11 13L2 9L22 2Z"></path>
                                        </svg>
                                    </a>
                                    @endif
                                    @if($company->owner->has_whatsapp)
                                    <a href="https://wa.me/{{ $company->owner->phone }}" target="_blank" class="action-btn" title="WhatsApp">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                        </svg>
                                    </a>
                                    @endif
                                </div>
                            </div>
                            @endif
                        </div>
                    </td>

                    <td class="address-cell">
                        @if($company->addresses->isNotEmpty())
                            <div class="address-info">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                <span>{{ $company->addresses->first()->address }}</span>
                            </div>
                        @else
                            <div class="no-address">Адрес не указан</div>
                        @endif
                    </td>
                    
                    <td class="info-cell">
                        <div class="company-description">
                            <p>{{ trim($company->common_info) ?: 'Описание не указано' }}</p>
                        </div>
                    </td>

                    <td class="action-cell">
                        <div class="action-info">
                            @if($company->actions->isNotEmpty())
                                @php 
                                    $lastAction = $company->actions->first();
                                    $isOverdue = $lastAction->expired_at->isPast();
                                @endphp
                                <div class="action-date">{{ $lastAction->expired_at->format('d.m.Y') }}</div>
                                <div class="action-text">{{ $lastAction->action }}</div>
                                <div class="action-status">
                                    @if($isOverdue)
                                        <span class="status-indicator overdue">Просрочено</span>
                                    @else
                                        <span class="status-indicator pending">Ожидает выполнения</span>
                                    @endif
                                </div>
                            @else
                                <div class="action-date">{{ now()->format('d.m.Y') }}</div>
                                <div class="action-text">Нет активных действий</div>
                                <div class="action-status">
                                    <span class="status-indicator no-action">Действия не заданы</span>
                                </div>
                            @endif
                        </div>
                    </td>

                    <td class="status-cell">
                        @if($company->status)
                        <div class="status-badge status-{{ $company->status->id }}">
                            {{ $company->status->name }}
                        </div>
                        @else
                        <div class="status-badge status-unknown">Статус не указан</div>
                        @endif
                        @php
                            $productsCount = $company->products->count();
                        @endphp
                        <div class="products-count {{ $productsCount < 1 ? 'products-count-red' : 'products-count-blue' }}">
                            Товаров: {{ $productsCount }}
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="empty-state">
                        <div class="empty-content">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 7L10 17L5 12"></path>
                            </svg>
                            <p>Компании не найдены</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <!-- Пагинация -->
    @if($companies->total() > 0)
    <div class="pagination-wrapper">
        <div class="pagination-info">
            Показано {{ $companies->firstItem() ?? 0 }} - {{ $companies->lastItem() ?? 0 }} из {{ $companies->total() }} компаний
        </div>
        @if($companies->hasPages())
        <div class="pagination-links">
            <ul class="pagination">
                @php
                    $currentPage = $companies->currentPage();
                    $lastPage = $companies->lastPage();
                    $pagesToShow = [];
                    
                    if ($currentPage == 1) {
                        // Первая страница: следующие 4 страницы
                        $pagesToShow = range(1, min(5, $lastPage));
                    } elseif ($currentPage == $lastPage) {
                        // Последняя страница: предыдущие 4 страницы
                        $pagesToShow = range(max(1, $lastPage - 4), $lastPage);
                    } elseif ($currentPage == 2) {
                        // Вторая страница: предыдущая 1 + следующие 3
                        $pagesToShow = range(1, min(5, $lastPage));
                    } elseif ($currentPage == $lastPage - 1) {
                        // Предпоследняя страница: следующая 1 + предыдущие 3
                        $pagesToShow = range(max(1, $lastPage - 4), $lastPage);
                    } else {
                        // В ином случае: 2 предыдущие + текущая + 2 следующие
                        $pagesToShow = range(max(1, $currentPage - 2), min($lastPage, $currentPage + 2));
                    }
                @endphp

                {{-- Предыдущая страница --}}
                @if ($companies->onFirstPage())
                    <li class="page-item disabled">
                        <span class="page-link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="15,18 9,12 15,6"></polyline>
                            </svg>
                        </span>
                    </li>
                @else
                    <li class="page-item">
                        <a class="page-link" href="{{ $companies->previousPageUrl() }}" rel="prev">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="15,18 9,12 15,6"></polyline>
                            </svg>
                        </a>
                    </li>
                @endif

                {{-- Кнопка "В начало" для последней страницы --}}
                @if ($currentPage == $lastPage && $lastPage > 1)
                    <li class="page-item">
                        <a class="page-link" href="{{ $companies->appends(request()->except('page'))->url(1) }}" title="В начало">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="11,17 6,12 11,7"></polyline>
                                <polyline points="18,17 13,12 18,7"></polyline>
                            </svg>
                        </a>
                    </li>
                @endif

                {{-- Номера страниц --}}
                @foreach ($pagesToShow as $page)
                    @if ($page == $currentPage)
                        <li class="page-item active">
                            <span class="page-link">{{ $page }}</span>
                        </li>
                    @else
                        <li class="page-item">
                            <a class="page-link" href="{{ $companies->appends(request()->except('page'))->url($page) }}">{{ $page }}</a>
                        </li>
                    @endif
                @endforeach

                {{-- Следующая страница --}}
                @if ($companies->hasMorePages())
                    <li class="page-item">
                        <a class="page-link" href="{{ $companies->nextPageUrl() }}" rel="next">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="9,18 15,12 9,6"></polyline>
                            </svg>
                        </a>
                    </li>
                @else
                    <li class="page-item disabled">
                        <span class="page-link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="9,18 15,12 9,6"></polyline>
                            </svg>
                        </span>
                    </li>
                @endif
            </ul>
        </div>
        @endif
    </div>
    @endif
</div>

@endsection

@push('styles')
<style>
/* Стили для панели фильтров */
.filters-panel {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    margin-bottom: 20px;
    overflow: hidden;
}

.filters-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    border-bottom: 1px solid #e9ecef;
    background: linear-gradient(180deg, #f8f9fa 0%, #e9ecef 100%);
}

.filters-header h3 {
    margin: 0;
    color: #133E71;
    font-size: 18px;
    font-weight: 600;
}

.filters-content {
    padding: 25px;
    display: block;
}

.filters-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.filters-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.filter-group label {
    font-weight: 600;
    color: #495057;
    font-size: 14px;
}

.form-select {
    padding: 10px 12px;
    border: 1px solid #ced4da;
    border-radius: 6px;
    font-size: 14px;
    background-color: white;
    transition: all 0.3s ease;
}

.form-select:focus {
    outline: none;
    border-color: #133E71;
    box-shadow: 0 0 0 3px rgba(19, 62, 113, 0.1);
}

.filters-actions {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
}

.btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.3s ease;
    cursor: pointer;
}

.btn-primary {
    background: #133E71;
    color: white;
    box-shadow: 0 2px 8px rgba(19, 62, 113, 0.3);
}

.btn-primary:hover {
    background: #1C5BA4;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(19, 62, 113, 0.4);
}

.btn-secondary {
    background: #6c757d;
    color: white;
    box-shadow: 0 2px 8px rgba(108, 117, 125, 0.3);
}

.btn-secondary:hover {
    background: #5a6268;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(108, 117, 125, 0.4);
}

.btn-outline-secondary {
    background: transparent;
    color: #6c757d;
    border: 1px solid #6c757d;
}

.btn-outline-secondary:hover {
    background: #6c757d;
    color: white;
    transform: translateY(-2px);
}

.btn svg {
    width: 16px;
    height: 16px;
}

/* Стили для информации о результатах */
.results-info {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    margin-bottom: 20px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.results-count {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 16px;
    color: #495057;
}

.results-count svg {
    color: #28a745;
}

.results-count strong {
    color: #133E71;
    font-weight: 600;
}

.results-filters-info {
    font-size: 14px;
    color: #6c757d;
    font-style: italic;
}

/* Стили для активных фильтров */
.active-filters {
    background: #f8f9fa;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    margin-bottom: 20px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.active-filters-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 15px;
    border-bottom: 1px solid #e9ecef;
}

.active-filters-header h4 {
    margin: 0;
    color: #133E71;
    font-size: 16px;
    font-weight: 600;
}

.clear-all-filters {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #6c757d;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.clear-all-filters:hover {
    color: #133E71;
    transform: translateY(-1px);
}

.clear-all-filters svg {
    width: 14px;
    height: 14px;
}

.active-filters-list {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.filter-tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #e8f0fe;
    border: 1px solid #133E71;
    border-radius: 12px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 500;
    color: #133E71;
    white-space: nowrap;
}

.filter-tag .remove-filter {
    color: #dc3545;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.filter-tag .remove-filter:hover {
    color: #c82333;
    transform: scale(1.1);
}

/* Стили для поля поиска */
.search-group {
    grid-column: 1 / -1;
}

.search-input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.form-control {
    padding: 10px 12px;
    border: 1px solid #ced4da;
    border-radius: 6px;
    font-size: 14px;
    background-color: white;
    transition: all 0.3s ease;
    width: 100%;
}

.form-control:focus {
    outline: none;
    border-color: #133E71;
    box-shadow: 0 0 0 3px rgba(19, 62, 113, 0.1);
}

.search-btn {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    padding: 6px;
    border-radius: 4px;
    color: #6c757d;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.search-btn:hover {
    background-color: #f8f9fa;
    color: #133E71;
}

.search-btn svg {
    width: 16px;
    height: 16px;
}

/* Адаптивность для фильтров */
@media (max-width: 768px) {
    .filters-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .search-group {
        grid-column: 1;
    }
    
    .search-input-wrapper {
        flex-direction: column;
        gap: 10px;
    }
    
    .search-btn {
        position: static;
        transform: none;
        width: 100%;
        justify-content: center;
        padding: 10px;
        background-color: #133E71;
        color: white;
        border-radius: 6px;
    }
    
    .search-btn:hover {
        background-color: #1C5BA4;
        color: white;
    }
    
    .filters-header {
        padding: 15px 20px;
    }
    
    .filters-content {
        padding: 20px;
    }
    
    .filters-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .btn {
        justify-content: center;
    }
    
    .active-filters {
        padding: 15px;
    }
    
    .active-filters-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .clear-all-filters {
        width: 100%;
        justify-content: center;
    }
    
    .filter-tag {
        flex-wrap: wrap;
        padding: 6px 10px;
        font-size: 11px;
    }
    
    .filter-tag .remove-filter {
        font-size: 14px;
    }
    
    .results-info {
        padding: 15px;
    }
    
    .results-count {
        font-size: 14px;
    }
    
    .results-filters-info {
        font-size: 12px;
    }
}

.companies-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 20px;
}

.companies-table-wrapper {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    overflow: hidden;
    overflow-x: auto;
    max-width: 100%;
}

.companies-table {
    width: 100%;
    min-width: 1200px;
    border-collapse: collapse;
    font-size: 14px;
}

.companies-table th {
    background: linear-gradient(180deg, #ffff00 0%, #ffeb3b 100%);
    color: #333;
    padding: 16px 12px;
    text-align: left;
    font-weight: 600;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #f57f17;
}

.companies-table th:first-child {
    padding-left: 20px;
}

.companies-table th:last-child {
    padding-right: 20px;
}

.company-row {
    border-bottom: 1px solid #f1f3f4;
    transition: all 0.3s ease;
}

.company-row:hover {
    background-color: #f8f9fa;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.company-row:last-child {
    border-bottom: none;
}

.companies-table td {
    padding: 16px 12px;
    vertical-align: top;
}

.companies-table td:first-child {
    padding-left: 20px;
}

.companies-table td:last-child {
    padding-right: 20px;
}

/* Стили для ячейки с информацией о компании */
.company-info-cell {
    min-width: 200px;
}

.company-info {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.company-sku {
    font-size: 12px;
    color: #666;
    font-weight: 500;
    background: #f8f9fa;
    padding: 4px 8px;
    border-radius: 4px;
    display: inline-block;
    width: fit-content;
}

.company-name {
    font-size: 16px;
    font-weight: 600;
    color: #133E71;
    line-height: 1.3;
}

.company-partnership {
    width: fit-content;
    padding: 3px 10px;
    border: 1px solid;
    border-radius: 999px;
    color: #333;
    font-size: 12px;
    font-weight: 600;
    cursor: help;
}

.company-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #133E71;
    text-decoration: none;
    font-size: 12px;
    font-weight: 500;
    padding: 6px 12px;
    background: #e8f0fe;
    border-radius: 20px;
    transition: all 0.3s ease;
    width: fit-content;
}

.company-link:hover {
    background: #133E71;
    color: white;
    transform: translateY(-1px);
}

.company-link svg {
    width: 14px;
    height: 14px;
}

/* Стили для ячейки контактов */
.contact-cell {
    min-width: 180px;
}

.contact-info {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.contact-details {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.contact-position {
    font-size: 11px;
    color: #666;
    font-weight: 500;
}

.contact-name {
    font-size: 14px;
    font-weight: 600;
    color: #333;
}

.contact-phone {
    font-size: 13px;
    color: #133E71;
    font-weight: 500;
}

.contact-actions {
    display: flex;
    gap: 6px;
}

.action-btn {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #133E71;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
}

.action-btn:hover {
    background: #1C5BA4;
    transform: scale(1.1);
}

.action-btn svg {
    width: 14px;
    height: 14px;
}

.no-contact {
    color: #999;
    font-style: italic;
    font-size: 13px;
}



/* Стили для ячейки ответственных */
.responsible-cell {
    min-width: 200px;
}

.responsible-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.responsible-item {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 6px;
    border: 1px solid #e9ecef;
}

.responsible-label {
    font-size: 11px;
    color: #666;
    font-weight: 500;
}

.responsible-name {
    font-size: 13px;
    font-weight: 600;
    color: #333;
}

.responsible-actions {
    display: flex;
    gap: 4px;
}

.responsible-actions .action-btn {
    width: 24px;
    height: 24px;
}

.responsible-actions .action-btn svg {
    width: 12px;
    height: 12px;
}

/* Стили для ячейки адреса */
.address-cell {
    min-width: 200px;
}

.address-info {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 6px;
    border: 1px solid #e9ecef;
}

.address-info svg {
    color: #133E71;
    flex-shrink: 0;
    margin-top: 1px;
}

.address-info span {
    font-size: 13px;
    color: #333;
    line-height: 1.4;
}

.no-address {
    color: #999;
    font-style: italic;
    font-size: 13px;
}

/* Стили для ячейки информации */
.info-cell {
    min-width: 250px;
}

.company-description {
    font-size: 13px;
    color: #495057;
    line-height: 1.5;
    background: #f8f9fa;
    padding: 10px;
    border-radius: 6px;
    border: 1px solid #e9ecef;
    word-wrap: break-word;
    white-space: pre-wrap;
    text-align: left;
}

/* Стили для ячейки действий */
.action-cell {
    min-width: 180px;
}

.action-info {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.action-date {
    font-size: 12px;
    color: #666;
    font-weight: 500;
}

.action-text {
    font-size: 12px;
    color: #333;
    line-height: 1.4;
    background: #fff3cd;
    padding: 8px;
    border-radius: 4px;
    border: 1px solid #ffeaa7;
    margin-bottom: 6px;
}

.action-status {
    margin-top: 4px;
}

.status-indicator {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-indicator.pending {
    background-color: #ffc107;
    color: #212529;
}

.status-indicator.overdue {
    background-color: #dc3545;
    color: white;
}

.status-indicator.no-action {
    background-color: #6c757d;
    color: white;
}

/* Стили для ячейки статуса */
.status-cell {
    min-width: 120px;
}

.status-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: 600;
    text-align: center;
    font-size: 12px;
    color: white;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-1 { background-color: #e3f2fd !important; color: #1976d2 !important; }
.status-2 { background-color: #fff3e0 !important; color: #f57c00 !important; }
.status-3 { background-color: #e8f5e8 !important; color: #388e3c !important; }
.status-4 { background-color: #fce4ec !important; color: #c2185b !important; }
.status-unknown { background-color: #f5f5f5 !important; color: #666 !important; }

/* Стили для отображения количества товаров */
.products-count {
    margin-top: 6px;
    font-size: 11px;
    font-weight: 600;
    text-align: center;
    padding: 3px 8px;
    border-radius: 12px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.products-count-red {
    background-color: #ffebee;
    color: #c62828;
    border: 1px solid #ffcdd2;
}

.products-count-blue {
    background-color: #e3f2fd;
    color: #1565c0;
    border: 1px solid #bbdefb;
}

/* Стили для пустого состояния */
.empty-state {
    text-align: center;
    padding: 60px 20px !important;
}

.empty-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
    color: #666;
}

.empty-content svg {
    color: #ccc;
}

.empty-content p {
    font-size: 16px;
    margin: 0;
}

/* Адаптивность */
@media (max-width: 1600px) {
    .companies-table {
        font-size: 13px;
    }
    
    .companies-table th,
    .companies-table td {
        padding: 12px 8px;
    }
    
    .companies-table th:first-child,
    .companies-table td:first-child {
        padding-left: 15px;
    }
    
    .companies-table th:last-child,
    .companies-table td:last-child {
        padding-right: 15px;
    }
    
    .company-name {
        font-size: 15px;
    }
    
    .contact-name,
    .responsible-name {
        font-size: 13px;
    }
    
    .company-sku,
    .contact-position,
    .responsible-label,
    .status-label {
        font-size: 11px;
    }
    
    .contact-phone,
    .responsible-actions .action-btn {
        font-size: 12px;
    }
    
    .action-btn {
        width: 26px;
        height: 26px;
    }
    
    .action-btn svg {
        width: 13px;
        height: 13px;
    }
    
    .responsible-actions .action-btn {
        width: 22px;
        height: 22px;
    }
    
    .responsible-actions .action-btn svg {
        width: 11px;
        height: 11px;
    }
    
    .company-description p {
        font-size: 12px;
    }
    
    .action-text {
        font-size: 11px;
    }
    
    .status-badge {
        font-size: 11px;
        padding: 5px 10px;
    }
    
    .products-count {
        font-size: 10px;
        padding: 2px 6px;
    }
}

@media (max-width: 1200px) {
    .companies-table {
        font-size: 12px;
    }
    
    .companies-table th,
    .companies-table td {
        padding: 10px 6px;
    }
    
    .companies-table th:first-child,
    .companies-table td:first-child {
        padding-left: 12px;
    }
    
    .companies-table th:last-child,
    .companies-table td:last-child {
        padding-right: 12px;
    }
    
    .company-name {
        font-size: 14px;
    }
    
    .contact-name,
    .responsible-name {
        font-size: 12px;
    }
    
    .company-sku,
    .contact-position,
    .responsible-label,
    .status-label {
        font-size: 10px;
    }
    
    .contact-phone,
    .responsible-actions .action-btn {
        font-size: 11px;
    }
    
    .action-btn {
        width: 24px;
        height: 24px;
    }
    
    .action-btn svg {
        width: 12px;
        height: 12px;
    }
    
    .responsible-actions .action-btn {
        width: 20px;
        height: 20px;
    }
    
    .responsible-actions .action-btn svg {
        width: 10px;
        height: 10px;
    }
    
    .company-description p {
        font-size: 11px;
    }
    
    .action-text {
        font-size: 10px;
    }
    
    .status-badge {
        font-size: 10px;
        padding: 4px 8px;
    }
    
    .products-count {
        font-size: 9px;
        padding: 2px 5px;
    }
}

@media (max-width: 768px) {
    .companies-container {
        padding: 10px;
    }
    
    .companies-table-wrapper {
        border-radius: 8px;
    }
    
    .companies-table {
        font-size: 11px;
    }
    
    .companies-table th,
    .companies-table td {
        padding: 8px 4px;
    }
    
    .company-name {
        font-size: 13px;
    }
    
    .contact-name,
    .responsible-name {
        font-size: 11px;
    }
    
    .action-btn {
        width: 22px;
        height: 22px;
    }
    
    .action-btn svg {
        width: 11px;
        height: 11px;
    }
}

/* Анимации */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.company-row {
    animation: fadeIn 0.3s ease;
}

/* Улучшенные стили для кнопки создания */
.btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    background: #133E71;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(19, 62, 113, 0.3);
}

.btn-primary:hover {
    background: #1C5BA4;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(19, 62, 113, 0.4);
}

.btn-primary svg {
    width: 16px;
    height: 16px;
}

/* Стили для модального окна контакта */
.contact-modal {
    display: none;
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    align-items: center;
    justify-content: center;
}

.contact-modal-content {
    background-color: white;
    border-radius: 12px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    animation: modalSlideIn 0.3s ease;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: translateY(-50px) scale(0.9);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.contact-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    border-bottom: 1px solid #e9ecef;
}

.contact-modal-header h3 {
    margin: 0;
    color: #133E71;
    font-size: 18px;
    font-weight: 600;
}

.contact-modal-close {
    background: none;
    border: none;
    cursor: pointer;
    padding: 8px;
    border-radius: 50%;
    transition: background-color 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.contact-modal-close:hover {
    background-color: #f8f9fa;
}

.contact-modal-close svg {
    color: #666;
}

.contact-modal-body {
    padding: 25px;
}

.contact-info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f1f3f4;
}

.contact-info-item:last-child {
    border-bottom: none;
}

.contact-info-item label {
    font-weight: 600;
    color: #495057;
    min-width: 100px;
}

.contact-info-item span {
    color: #333;
    text-align: right;
    flex: 1;
}

.contact-messengers {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.messenger-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 12px;
    border-radius: 20px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.messenger-link.telegram {
    background-color: #0088cc;
    color: white;
}

.messenger-link.telegram:hover {
    background-color: #0077b3;
    transform: translateY(-1px);
}

.messenger-link.whatsapp {
    background-color: #25d366;
    color: white;
}

.messenger-link.whatsapp:hover {
    background-color: #20ba5a;
    transform: translateY(-1px);
}

.no-messengers {
    color: #999;
    font-style: italic;
    font-size: 13px;
}

/* Стили для пагинации */
.pagination-wrapper {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 30px;
    padding: 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.pagination-info {
    font-size: 14px;
    color: #666;
    font-weight: 500;
}

.pagination-links {
    display: flex;
    align-items: center;
    gap: 8px;
}

.pagination-links .pagination {
    display: flex;
    list-style: none;
    margin: 0;
    padding: 0;
    gap: 6px;
    align-items: center;
}

.pagination-links .page-item {
    margin: 0;
}

.pagination-links .page-link {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: #f8f9fa;
    color: #133E71;
    text-decoration: none;
    font-weight: 500;
    font-size: 14px;
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.pagination-links .page-link:hover {
    background: #133E71;
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(19, 62, 113, 0.3);
}

.pagination-links .page-item.active .page-link {
    background: #133E71;
    color: white;
    border-color: #133E71;
    box-shadow: 0 4px 8px rgba(19, 62, 113, 0.3);
}

.pagination-links .page-item.disabled .page-link {
    background: #f5f5f5;
    color: #999;
    cursor: not-allowed;
    border-color: #e9ecef;
    opacity: 0.6;
}

.pagination-links .page-item.disabled .page-link:hover {
    background: #f5f5f5;
    color: #999;
    transform: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

/* Стили для стрелок */
.pagination-links .page-link svg {
    width: 16px;
    height: 16px;
    color: inherit;
}

.pagination-links .page-item:first-child .page-link,
.pagination-links .page-item:last-child .page-link {
    background: #e8f0fe;
    border-color: #133E71;
    color: #133E71;
}

.pagination-links .page-item:first-child .page-link:hover,
.pagination-links .page-item:last-child .page-link:hover {
    background: #133E71;
    color: white;
}

.pagination-links .page-item:first-child.disabled .page-link,
.pagination-links .page-item:last-child.disabled .page-link {
    background: #f5f5f5;
    color: #999;
    border-color: #e9ecef;
}

.pagination-links .page-item:first-child.disabled .page-link:hover,
.pagination-links .page-item:last-child.disabled .page-link:hover {
    background: #f5f5f5;
    color: #999;
}

/* Адаптивность для пагинации */
@media (max-width: 768px) {
    .pagination-wrapper {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .pagination-links .page-link {
        width: 36px;
        height: 36px;
        font-size: 13px;
    }
    
    .pagination-links .page-link svg {
        width: 14px;
        height: 14px;
    }
}

/* Адаптивность для модального окна */
@media (max-width: 768px) {
    .contact-modal-content {
        width: 95%;
        margin: 20px;
    }
    
    .contact-modal-header {
        padding: 15px 20px;
    }
    
    .contact-modal-body {
        padding: 20px;
    }
    
    .contact-info-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .contact-info-item span {
        text-align: left;
    }
}

/* Стили для горизонтальной прокрутки */
.companies-table-wrapper::-webkit-scrollbar {
    height: 8px;
}

.companies-table-wrapper::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

.companies-table-wrapper::-webkit-scrollbar-thumb {
    background: #133E71;
    border-radius: 4px;
}

.companies-table-wrapper::-webkit-scrollbar-thumb:hover {
    background: #1C5BA4;
}

/* Адаптивность для горизонтальной прокрутки */
@media (max-width: 1600px) {
    .companies-table {
        min-width: 1100px;
    }
}

@media (max-width: 1200px) {
    .companies-table {
        min-width: 1000px;
    }
}

@media (max-width: 768px) {
    .companies-table {
        min-width: 900px;
    }
    
    .companies-table-wrapper::-webkit-scrollbar {
        height: 6px;
    }
}
</style>
@endpush

<!-- Всплывающее окно для карточки контакта -->
<div id="contactModal" class="contact-modal">
    <div class="contact-modal-content">
        <div class="contact-modal-header">
            <h3>Карточка контакта</h3>
            <button class="contact-modal-close" onclick="closeContactCard()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <div class="contact-modal-body">
            <div class="contact-info-item">
                <label>Имя:</label>
                <span id="contactName"></span>
            </div>
            <div class="contact-info-item">
                <label>Email:</label>
                <span id="contactEmail"></span>
            </div>
            <div class="contact-info-item">
                <label>Телефон:</label>
                <span id="contactPhone"></span>
            </div>
            <div class="contact-info-item">
                <label>Роль:</label>
                <span id="contactRole"></span>
            </div>
            <div class="contact-info-item">
                <label>Мессенджеры:</label>
                <div id="contactMessengers" class="contact-messengers"></div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Функция для переключения видимости фильтров
    window.toggleFilters = function() {
        const filtersContent = document.getElementById('filtersContent');
        const isVisible = filtersContent.style.display !== 'none';
        
        if (isVisible) {
            filtersContent.style.display = 'none';
        } else {
            filtersContent.style.display = 'block';
        }
    }

    // Поиск по нажатию Enter
    function setupSearchInput() {
        const searchInput = document.getElementById('search');

        if (searchInput) {
            // При нажатии Enter сразу отправляем форму (если есть минимум 3 символа)
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    if (searchInput.value.trim().length >= 3) {
                        searchInput.closest('form').submit();
                    }
                }
            });
        }
    }

    // Инициализация поиска при загрузке страницы
    setupSearchInput();
});

function showContactCard(id, name, email, phone, role, hasTelegram, hasWhatsapp) {
    document.getElementById('contactName').textContent = name;
    document.getElementById('contactEmail').textContent = email || 'Не указан';
    document.getElementById('contactPhone').textContent = phone || 'Не указан';
    document.getElementById('contactRole').textContent = role;
    
    const messengersDiv = document.getElementById('contactMessengers');
    messengersDiv.innerHTML = '';
    
    if (hasTelegram === 'true' || hasTelegram === true) {
        messengersDiv.innerHTML += '<a href="https://t.me/' + phone + '" target="_blank" class="messenger-link telegram">Telegram</a>';
    }
    
    if (hasWhatsapp === 'true' || hasWhatsapp === true) {
        messengersDiv.innerHTML += '<a href="https://wa.me/' + phone + '" target="_blank" class="messenger-link whatsapp">WhatsApp</a>';
    }
    
    if (!hasTelegram && !hasWhatsapp) {
        messengersDiv.innerHTML = '<span class="no-messengers">Мессенджеры не подключены</span>';
    }
    
    document.getElementById('contactModal').style.display = 'flex';
}

function closeContactCard() {
    document.getElementById('contactModal').style.display = 'none';
}

// Закрытие модального окна при клике вне его - ОТКЛЮЧЕНО
// window.onclick = function(event) {
//     const modal = document.getElementById('contactModal');
//     if (event.target === modal) {
//         closeContactCard();
//     }
// }
</script>
@endpush
