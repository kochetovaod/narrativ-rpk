<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

trait EditorialContent
{
    public const EDITOR_FIELDS = ['h1', 'preview_alt', 'detail_alt', 'info_blocks', 'editor_comment', 'editorial_status'];

    /** Ключ записи, открытой в предпросмотре: видна на публичной странице вместе с опубликованными. */
    private static mixed $previewKey = null;

    public static function bootEditorialContent(): void
    {
        static::addGlobalScope('publication', function (Builder $query) {
            if (request()->route() && ! request()->routeIs('platform.*')) {
                $key = static::$previewKey;
                $key === null
                    ? $query->forSite()
                    : $query->where(fn (Builder $q) => $q->forSite()->orWhere($q->qualifyColumn($q->getModel()->getKeyName()), $key));
            }
        });
    }

    public static function allowPreviewOf(?Model $record): void
    {
        static::$previewKey = $record?->getKey();
    }

    public function scopeEditorialStatus(Builder $query, string $status): Builder
    {
        $path = $query->qualifyColumn('properties').'->_editor->editorial_status';

        return $query->where(function (Builder $q) use ($path, $status) {
            $q->where($path, $status);
            if ($status === 'published') {
                $q->orWhereNull($path);
            }
        });
    }

    public function scopeForSite(Builder $query): Builder
    {
        return $query->editorialStatus('published')
            ->where($query->qualifyColumn('active'), true)
            ->where(fn (Builder $q) => $q->whereNull($q->qualifyColumn('published_at'))
                ->orWhere($q->qualifyColumn('published_at'), '<=', now()));
    }

    // Сохраняем исходную форму характеристик для Blade и API, включая старые JSON-строки.
    private function unpackProperties(): array
    {
        $value = json_decode($this->attributes['properties'] ?? 'null', true);
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return isset($value['_editor'], $value['_data']) && is_array($value['_editor'])
            ? $value : ['_editor' => [], '_data' => is_array($value) ? $value : []];
    }

    public function getPropertiesAttribute(): array
    {
        return $this->unpackProperties()['_data'];
    }

    public function setPropertiesAttribute($value): void
    {
        $parts = $this->unpackProperties();
        if (is_string($value)) {
            $value = json_decode($value, true);
        }
        $parts['_data'] = is_array($value) ? $value : [];
        $this->attributes['properties'] = $this->asJson($parts['_editor'] ? $parts : $parts['_data']);
    }

    // Eloquent распознаёт тип Attribute только у аксессоров без аргументов.
    private function editorialField(string $name, mixed $default = null)
    {
        return Attribute::make(
            get: fn () => $this->unpackProperties()['_editor'][$name] ?? $default,
            set: function ($value) use ($name) {
                $parts = $this->unpackProperties();
                $parts['_editor'][$name] = $value;

                return ['properties' => $this->asJson($parts)];
            },
        );
    }

    protected function h1(): Attribute
    {
        return $this->editorialField('h1');
    }

    protected function previewAlt(): Attribute
    {
        return $this->editorialField('preview_alt');
    }

    protected function detailAlt(): Attribute
    {
        return $this->editorialField('detail_alt');
    }

    protected function infoBlocks(): Attribute
    {
        return $this->editorialField('info_blocks', []);
    }

    protected function editorComment(): Attribute
    {
        return $this->editorialField('editor_comment');
    }

    protected function editorialStatus(): Attribute
    {
        return $this->editorialField('editorial_status', 'published');
    }
}
