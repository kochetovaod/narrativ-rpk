<?php

namespace App\Models;

use App\Traits\HasAuthor;
use App\Traits\HasContent;
use App\Traits\HasMedia;
use App\Traits\HasProperties;
use App\Traits\HasSEO;
use App\Traits\Sluggable;
use App\Traits\SortableActivePublishable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Orchid\Attachment\Attachable;
use Orchid\Filters\Filterable;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;

class Page extends Model
{
    use AsSource,
        Attachable,
        Filterable,
        HasAuthor,
        HasContent,
        HasFactory,
        HasMedia,
        HasProperties,
        HasSEO,
        Sluggable,
        SoftDeletes,
        Sortable,
        SortableActivePublishable;

    protected static function booted(): void
    {
        static::addGlobalScope('sitePages', fn ($query) => $query->whereNull('pages.properties->_internal'));
        // Меню и поиск скрывают ссылки на снятые с публикации системные страницы.
        static::saved(fn () => \App\Helpers\NavigationHelper::clearCache());
        static::deleted(fn () => \App\Helpers\NavigationHelper::clearCache());
    }

    protected $fillable = [
        'id',
        'title',
        'slug',
        'detail_id',
        'preview_id',
        'excerpt',
        'properties',
    ];

    protected $casts = [
        'properties' => 'array',
        'published_at' => 'datetime',
        'sort' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];
}
