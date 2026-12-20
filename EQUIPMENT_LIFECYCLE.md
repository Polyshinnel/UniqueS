# UNIQ-10.1. Жизненный цикл оборудования

Ручная активация в карточке объявления фиксирует начало продажи. Планировщик проверяет 30 дней продажи и 7 календарных дней актуализации по времени Europe/Moscow. Семь дней отсчитываются от фактического входа в актуализацию, в том числе при ручном переходе. Активация конкретного объявления и статус товара хранятся отдельно. Повторное сохранение и повтор запуска планировщика не меняют сроки и не дублируют задания.

На переходах в актуализацию и из актуализации, резерва или холда в ревизию создаётся открытое задание владельцу товара со сроком один день. При отсутствии владельца используется владелец компании, затем автор ручного перехода, если он есть. Отсутствие исполнителя у автоматического перехода записывается в журнал. Старые задания закрываются вручную по действующим правилам. Первичная ревизия регионала сохраняет свой текст и назначение.

Пример существующей записи XML во время актуализации. Идентификаторы зависят от справочников окружения.

```xml
<advertisement id="456">
    <status id="7">Актуализация</status>
    <product_status id="8">Актуализация</product_status>
    <manually_activated>1</manually_activated>
    <price>
        <adv_price>180000.00</adv_price>
        <show_price>1</show_price>
    </price>
</advertisement>
```

Импортёр подавляет показ числовой цены в актуализации и ревизии. Для старых объявлений с неизвестной историей элемент `manually_activated` отсутствует. При нескольких объявлениях одной единицы `catalog_primary` указывает объявление, которое используется для единственной карточки SKU. Экспорт сохраняет все записи.

## Инициализация на рабочей копии

1. Создать резервную копию. На её изолированной копии выполнить `php artisan equipment:lifecycle-audit`. Команда показывает распределение товаров и объявлений, наличие дат и число точных совпадений даты публикации с записью о ручной активации.
2. Для продажи проверить соответствие текущих статусов товара и объявления, последнего ручного перехода и журнала активации. Если несколько объявлений претендуют на единственный цикл, подтвердить источник даты вручную. Совпадение в сводном отчёте является кандидатом, а не разрешением на запись.
3. Для резерва и холда оставить исходный срок по `published_at` для старых записей, если нет подтверждённой даты перехода товара. У записей в ревизии не создавать задачи или даты задним числом.
4. Представить список подтверждённых и спорных записей, план групповой обработки кандидатов, количество уже истёкших сроков и ожидаемые задания. Согласовать конкретный набор до записи. Для записей без доказуемой даты оставить пустое поле и использовать ручную активацию при проверке менеджером.

## Развёртывание

1. Прогнать аудит на рабочей копии и оценить время генерации и импорта полного XML. Проверить доступ каталога к тому же файлу, включая прокси или кэш, если они настроены.
2. Применить миграцию каталога и развернуть совместимый со старым фидом импортёр. Затем применить миграцию Panel и развернуть производителя фида и команды переходов. Проверить по одному тестовому объявлению в актуализации, ревизии и терминальном статусе.
3. Убедиться, что Laravel Scheduler работает каждую минуту в обоих контурах. Проверка 30 и 7 дней запускается каждые пять минут. Экспорт и быстрый импорт существующих карточек запускаются каждую минуту. Новые карточки создаёт действующий полный импорт. Скрытие в публичном каталоге происходит после ближайшего успешного экспорта и импорта, поэтому этот канал не даёт гарантии нулевой задержки.
4. При откате сначала остановить проверки переходов и синхронизацию, затем откатить код, сохранив новые колонки и историю заданий. До удаления статуса «Актуализация» подготовить согласованное отображение записей, которые его используют. Для отката изменений данных использовать резервную копию или согласованные обратные операции.

## Изменённые файлы

Panel

- `app/Console/Commands/CheckActiveAdvertisements.php`
- `app/Console/Commands/CheckHoldAdv.php`
- `app/Console/Commands/CheckReservedAdvertisements.php`
- `app/Console/Commands/ExportAdvertisementsToXml.php`
- `app/Console/Kernel.php`
- `app/Http/Controllers/Advertisement/AdvertisementController.php`
- `app/Http/Controllers/Company/CompanyController.php`
- `app/Http/Controllers/Event/EventController.php`
- `app/Http/Controllers/Guides/GuidesImportExport.php`
- `app/Http/Controllers/Product/ProductController.php`
- `app/Models/Advertisement.php`
- `app/Models/Product.php`
- `resources/views/Advertisement/AdvertisementShowPage.blade.php`
- `resources/views/Events/ActiveEventsBlock.blade.php`
- `resources/views/Events/ExpiredEventsBlock.blade.php`
- `resources/views/Product/ProductItemPage.blade.php`
- `app/Console/Commands/AuditEquipmentLifecycle.php`
- `app/Services/EquipmentLifecycle.php`
- `database/migrations/2026_12_21_000000_add_equipment_lifecycle.php`
- `tests/Feature/EquipmentLifecycleTest.php`

Каталог

- `app/Domain/Catalog/Actions/BuildCatalogPageAction.php`
- `app/Domain/Catalog/Import/Data/AdvertisementData.php`
- `app/Domain/Catalog/Import/Services/Concerns/WritesProductFromAdvertisement.php`
- `app/Domain/Catalog/Import/Services/ExistingProductUpdater.php`
- `app/Domain/Catalog/Import/Services/FeedParser.php`
- `app/Domain/Catalog/Import/Services/ProductFeedImporter.php`
- `app/Domain/Catalog/Import/Services/RevisionProductUpdater.php`
- `app/Domain/Catalog/Models/Product.php`
- `app/Domain/Catalog/Support/CatalogQuery.php`
- `app/Http/Resources/Catalog/CatalogProductCardResource.php`
- `app/Http/Resources/Catalog/CatalogProductDetailResource.php`
- `routes/console.php`
- `app/Domain/Catalog/Import/Support/PanelLifecycle.php`
- `database/migrations/2026_12_21_000000_add_panel_lifecycle_to_products.php`
- `tests/Feature/Catalog/Import/PanelLifecycleTest.php`
