<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentRevision extends InternalPage
{
    private const TEXT_FIELDS = [
        'title', 'h1', 'excerpt', 'content', 'properties', 'info_blocks', 'process_steps',
        'guarantee', 'preview_alt', 'detail_alt', 'editor_comment', 'topic',
    ];

    protected const KIND = 'revision';

    protected $fillable = ['title', 'content', 'properties'];

    public function getSnapshotAttribute(): array
    {
        return json_decode($this->content, true, 512, JSON_THROW_ON_ERROR);
    }

    public static function history(string $section, Model $record)
    {
        return self::where('properties->section', $section)->where('properties->record_id', $record->getKey())->latest('id');
    }

    public static function capture(string $section, Model $record): void
    {
        $snapshot = $record instanceof KnowledgeArticle
            ? $record->only(['title', 'topic', 'content'])
            : $record->only(array_intersect([...array_keys($record->getAttributes()), ...$record::EDITOR_FIELDS], self::TEXT_FIELDS));
        if (method_exists($record, 'seo')) {
            $snapshot['seo'] = $record->seo?->storedValues(['title', 'description', 'keywords', 'og_title', 'og_description']);
        }
        self::create([
            'title' => $record->title,
            'properties' => ['section' => $section, 'record_id' => $record->id],
            'content' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
