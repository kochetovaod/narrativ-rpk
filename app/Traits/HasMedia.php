<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Orchid\Attachment\Models\Attachment;

/**
 * Trait HasMedia
 *
 * Предоставляет функциональность для работы с изображениями:
 * - preview_id - основное/превью изображение (one-to-one)
 * - detail_id - детальное изображение (one-to-one)
 * - attachments() - галерея изображений (many-to-many)
 */
trait HasMedia
{
    use EditorialContent;

    /**
     * Boot the trait
     */
    public static function bootHasMedia(): void
    {
        // При жестком удалении модели очищаем связи и файлы
        static::deleting(function ($model) {
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }

            // Удаляем файлы галереи (проверка ссылок происходит внутри delete)
            $model->attachments->each->delete();

            // Удаляем preview и detail, если они есть
            if ($model->preview) {
                $model->preview->delete();
            }

            if ($model->detail) {
                $model->detail->delete();
            }
        });
    }

    /**
     * Превью изображение
     */
    public function preview(): BelongsTo
    {
        return $this->belongsTo(Attachment::class, 'preview_id')->withDefault();
    }

    /**
     * Детальное изображение
     */
    public function detail(): BelongsTo
    {
        return $this->belongsTo(Attachment::class, 'detail_id')->withDefault();
    }

    /**
     * URL превью
     */
    public function getPreviewUrlAttribute(): ?string
    {
        return $this->preview?->url();
    }

    /**
     * URL детального изображения
     */
    public function getDetailUrlAttribute(): ?string
    {
        return $this->detail?->url();
    }

    /**
     * Первое доступное изображение из перечисленных слотов (preview, detail).
     * Связи возвращают пустую модель по умолчанию, поэтому проверяется сам файл.
     *
     * @return array{url: string, alt: string}|null
     */
    public function mainImage(string ...$slots): ?array
    {
        foreach ($slots ?: ['preview'] as $slot) {
            $file = $this->getRelationValue($slot);
            $url = $file?->exists ? $file->url() : null;
            if ($url) {
                return ['url' => $url, 'alt' => (string) ($this->getAttribute($slot.'_alt') ?: $this->getAttribute('title'))];
            }
        }

        return null;
    }

    /**
     * Изображения карточки: основное (подробное фото, затем превью), затем галерея
     * без повторов и без отсутствующих файлов.
     *
     * @return list<array{url: string, alt: string}>
     */
    public function galleryImages(int $limit = 5): array
    {
        $images = array_filter([$this->mainImage('detail', 'preview')]);
        foreach ($this->attachments as $file) {
            $url = $file->url();
            if ($url && ! in_array($url, array_column($images, 'url'), true)) {
                $images[] = ['url' => $url, 'alt' => (string) ($file->alt ?: $this->getAttribute('title'))];
            }
        }

        return array_slice(array_values($images), 0, $limit);
    }

    /**
     * Массив URL галереи
     */
    public function getGalleryUrlsAttribute(): array
    {
        return $this->attachments->map(fn ($attachment) => $attachment->url())->toArray();
    }

    /**
     * Проверить наличие изображений
     */
    public function hasImages(): bool
    {
        return $this->preview_id || $this->detail_id || $this->attachments()->exists();
    }

    /**
     * Синхронизировать галерею с массивом ID
     */
    public function syncGallery(array $attachmentIds, ?string $group = null): self
    {
        $syncData = [];
        foreach ($attachmentIds as $id) {
            $syncData[$id] = ['group' => $group ?? 'gallery'];
        }

        $this->attachments()->sync($syncData);

        return $this;
    }

    /**
     * Загрузить все изображения
     */
    public function scopeWithImages($query)
    {
        return $query->with(['preview', 'detail', 'attachments']);
    }

    /**
     * Только модели с превью
     */
    public function scopeHasPreview($query)
    {
        return $query->whereNotNull('preview_id');
    }

    /**
     * Только модели с детальным изображением
     */
    public function scopeHasDetail($query)
    {
        return $query->whereNotNull('detail_id');
    }

    /**
     * Только модели с галереей
     */
    public function scopeHasGallery($query)
    {
        return $query->whereHas('attachments');
    }
}
