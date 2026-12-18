<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// Служебные документы хранятся в pages без публичного адреса и без SEO.
abstract class InternalPage extends Model
{
    use SoftDeletes;

    protected $table = 'pages';

    protected $casts = ['properties' => 'array'];

    protected static function booted(): void
    {
        static::addGlobalScope('document', fn (Builder $query) => $query
            ->where('properties->_internal', static::KIND)->where('active', false)->whereNull('slug'));
        static::saving(function (self $page) {
            $page->properties = ['_internal' => static::KIND] + ($page->properties ?? []);
            $page->slug = null;
            $page->active = false;
            $page->updated_by = auth()->id();
            if (! $page->exists) {
                $page->created_by = auth()->id();
            }
        });
    }
}
