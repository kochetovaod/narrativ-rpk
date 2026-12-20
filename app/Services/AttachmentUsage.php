<?php

namespace App\Services;

use App\Enums\SettingType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Orchid\Attachment\Models\Attachment;

/**
 * Освобождение вложений записи. Один файл может быть превью, подробным фото или частью
 * галереи нескольких записей, изображением SEO или настройки сайта. Вложение удаляется,
 * только если на него больше никто не ссылается, а файл — после фиксации транзакции.
 */
class AttachmentUsage
{
    /** Таблицы с колонками preview_id и detail_id. */
    public const MEDIA_TABLES = [
        'employees', 'clients', 'equipment', 'blogs', 'advantages', 'sliders', 'pages', 'product_categories',
        'products', 'services', 'portfolio', 'faq_categories', 'faqs', 'materials', 'technologies',
    ];

    public static function release(Model $owner, array $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        DB::table('attachmentable')->where('attachmentable_type', $owner->getMorphClass())
            ->where('attachmentable_id', $owner->getKey())->delete();
        foreach ($ids as $id) {
            if (! self::usedElsewhere($id, $owner)) {
                self::delete($id);
            }
        }
    }

    public static function usedElsewhere(int $id, Model $owner): bool
    {
        $other = fn ($query, string $type, string $key) => $query->where(fn ($q) => $q->where($type, '!=', $owner->getMorphClass())
            ->orWhere($key, '!=', $owner->getKey()));
        if ($other(DB::table('attachmentable')->where('attachment_id', $id), 'attachmentable_type', 'attachmentable_id')->exists()) {
            return true;
        }
        foreach (self::MEDIA_TABLES as $table) {
            $query = DB::table($table)->where(fn ($q) => $q->where('preview_id', $id)->orWhere('detail_id', $id));
            if ($table === $owner->getTable()) {
                $query->where('id', '!=', $owner->getKey());
            }
            if ($query->exists()) {
                return true;
            }
        }
        if ($other(DB::table('seo')->where('og_image_id', $id), 'seoable_type', 'seoable_id')->exists()) {
            return true;
        }

        return DB::table('settings')->where('type', SettingType::IMAGE->value)->where('value', (string) $id)->exists();
    }

    private static function delete(int $id): void
    {
        $attachment = Attachment::find($id);
        if (! $attachment) {
            return;
        }
        $disk = $attachment->disk;
        $path = $attachment->physicalPath();
        // Строка удаляется в транзакции, файл — только после её фиксации и если его не использует другая строка.
        Attachment::whereKey($id)->delete();
        DB::afterCommit(function () use ($disk, $path, $attachment) {
            $shared = Attachment::where('disk', $disk)->where('path', $attachment->path)
                ->where('name', $attachment->name)->where('extension', $attachment->extension)->exists();
            if ($path !== null && ! $shared) {
                Storage::disk($disk)->delete($path);
            }
        });
    }
}
