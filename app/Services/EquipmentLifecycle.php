<?php

namespace App\Services;

use App\Models\Advertisement;
use App\Models\AdvertisementStatus;
use App\Models\AdvLog;
use App\Models\LogType;
use App\Models\Product;
use App\Models\ProductAction;
use App\Models\ProductLog;
use App\Models\ProductStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class EquipmentLifecycle
{
    public const SALE = 'В продаже';
    public const ACTUALIZATION = 'Актуализация';
    public const REVIEW = 'Ревизия';

    public function activate(Advertisement $advertisement, ?string $comment): ?AdvLog
    {
        return DB::transaction(function () use ($advertisement, $comment) {
            $product = Product::with('status')->lockForUpdate()->findOrFail($advertisement->product_id);
            $advertisement = Advertisement::with('status')->lockForUpdate()->findOrFail($advertisement->id);
            if (! $advertisement->canActivate($product)) {
                return null;
            }

            if ($product->purchase_price === null || $advertisement->adv_price === null || $advertisement->adv_price === '') {
                throw ValidationException::withMessages([
                    'adv_price' => 'Для публикации укажите закупочную и продажную цены.',
                ]);
            }

            $now = now();
            $oldStatus = $advertisement->status_name;
            $saleStatusId = AdvertisementStatus::where('name', self::SALE)->firstOrFail()->id;
            $returningToSale = $product->status->name !== self::SALE;
            $product->update([
                'status_id' => ProductStatus::where('name', self::SALE)->firstOrFail()->id,
                'sale_cycle_started_at' => $now,
                'actualization_started_at' => null,
            ]);
            if ($returningToSale) {
                $siblings = $product->advertisements()->whereKeyNot($advertisement->id);
                (clone $siblings)->where('status_id', $saleStatusId)->update([
                    'status_id' => AdvertisementStatus::where('name', self::REVIEW)->firstOrFail()->id,
                ]);
                $siblings->update(['manually_activated' => false]);
            }

            $advertisement->update([
                'status_id' => $saleStatusId,
                'published_at' => $now,
                'manually_activated' => true,
            ]);

            return AdvLog::create([
                'advertisement_id' => $advertisement->id,
                'type_id' => LogType::where('name', 'Системный')->value('id'),
                'user_id' => auth()->id(),
                'log' => "Пользователь ".auth()->user()->name." активировал объявление, переведя его из статуса '{$oldStatus}' в статус 'В продаже'.".($comment ? " Комментарий: {$comment}" : ''),
            ]);
        }, 3);
    }

    public function expireSales(): void
    {
        foreach ([self::SALE => ['sale_cycle_started_at', 30, self::ACTUALIZATION], self::ACTUALIZATION => ['actualization_started_at', 7, self::REVIEW]] as $from => [$column, $days, $to]) {
            $cutoff = now()->subDays($days);
            Product::whereHas('status', fn ($query) => $query->where('name', $from))
                ->where($column, '<=', $cutoff)
                ->chunkById(100, function ($products) use ($from, $to, $column, $cutoff) {
                    foreach ($products as $candidate) {
                        DB::transaction(function () use ($candidate, $from, $to, $column, $cutoff) {
                            $product = Product::with('status')->lockForUpdate()->find($candidate->id);
                            if ($product?->status?->name === $from && $product->{$column}?->lte($cutoff)) {
                                $this->transition($product, $to);
                            }
                        }, 3);
                    }
                });
        }
    }

    public function expireLegacyStatus(string $from, int $days): void
    {
        $cutoff = now()->subDays($days);
        $statusId = AdvertisementStatus::where('name', $from)->firstOrFail()->id;
        $matches = fn ($query) => $query->where('status_id', $statusId)->where('published_at', '<=', $cutoff);

        $productStatusId = ProductStatus::where('name', $from)->firstOrFail()->id;
        Product::where(function ($query) use ($productStatusId, $cutoff, $matches) {
            $query->where(fn ($dated) => $dated->where('status_id', $productStatusId)->where('status_entered_at', '<=', $cutoff))
                ->orWhereHas('advertisements', $matches);
        })->chunkById(100, function ($products) use ($from, $matches, $cutoff) {
            foreach ($products as $candidate) {
                DB::transaction(function () use ($candidate, $from, $matches, $cutoff) {
                    $product = Product::with('status')->lockForUpdate()->find($candidate->id);
                    if (! $product) {
                        return;
                    }

                    $status = $product->status?->name;
                    $due = $status === $from && $product->status_entered_at
                        ? $product->status_entered_at->lte($cutoff)
                        : in_array($status, [$from, self::SALE], true) && $matches($product->advertisements())->exists();

                    if ($due) {
                        $this->transition($product, self::REVIEW);
                    }
                }, 3);
            }
        });
    }

    private function transition(Product $product, string $to): void
    {
        $from = $product->status->name;
        $product->update([
            'status_id' => ProductStatus::where('name', $to)->firstOrFail()->id,
            'sale_cycle_started_at' => null,
            'actualization_started_at' => $to === self::ACTUALIZATION ? now() : null,
        ]);

        $typeId = LogType::where('name', 'Системный')->value('id');
        ProductLog::create([
            'product_id' => $product->id,
            'type_id' => $typeId,
            'log' => "Статус автоматически изменён: {$from} → {$to}.",
        ]);

        $this->syncAdvertisements($product, $to, $typeId);
        $this->createTask($product, $to);
    }

    public function syncAdvertisements(Product $product, string $to, ?int $typeId): void
    {
        $statusId = AdvertisementStatus::where('name', $to)->firstOrFail()->id;
        foreach ($product->advertisements()->with('status')->lockForUpdate()->get() as $advertisement) {
            $from = $advertisement->status_name;
            if ($from === $to || in_array($from, ['Продано', 'Архив'], true)) {
                continue;
            }

            $attributes = ['status_id' => $statusId];
            if ($to === self::REVIEW || ($to === self::ACTUALIZATION && $from !== self::SALE)) {
                $attributes['manually_activated'] = false;
            }
            $advertisement->update($attributes);
            AdvLog::create([
                'advertisement_id' => $advertisement->id,
                'type_id' => $typeId,
                'log' => "Статус объявления изменён: {$from} → {$to}.",
            ]);
        }
    }

    public function createTask(Product $product, string $type): void
    {
        $ownerId = $product->owner_id ?? $product->company?->owner_user_id ?? auth()->id();
        if (! $ownerId) {
            Log::warning('Не создано задание жизненного цикла: отсутствует владелец товара', ['product_id' => $product->id, 'type' => $type]);
            return;
        }

        $action = $type === self::ACTUALIZATION
            ? 'С поставщиком сделать Актуализацию товара: проверить наличие, подтвердить цену — принять решение о дальнейшей продаже (ОБЪЯВЛ. "По запросу" на 7д.)'
            : 'С поставщиком провести Ревизию статуса товара (выпал из статуса: Резерв / Холд / Актуализация) — срочно присвоить корректный статус (ОБЪЯВЛ. СКРЫТО!)';

        ProductAction::create([
            'product_id' => $product->id,
            'user_id' => $ownerId,
            'title' => $type,
            'lifecycle_type' => $type,
            'action' => $action,
            'expired_at' => now()->addDay(),
            'status' => false,
        ]);
    }
}
