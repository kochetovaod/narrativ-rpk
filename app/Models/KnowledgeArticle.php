<?php

namespace App\Models;

use Orchid\Screen\AsSource;

class KnowledgeArticle extends InternalPage
{
    use AsSource;

    protected const KIND = 'knowledge';

    public function getTopicAttribute(): ?string
    {
        return $this->properties['topic'] ?? null;
    }

    public function setTopicAttribute(string $topic): void
    {
        $this->properties = ['topic' => $topic];
    }

    public const TOPICS = [
        'editorial' => 'Редакционный стандарт',
        'company' => 'Информация о компании',
        'equipment' => 'Производственное оборудование',
        'materials' => 'Материалы и технологии',
        'terms' => 'Техническая терминология',
        'seo' => 'SEO-стратегия',
        'examples' => 'Примеры согласованных текстов',
        'agents' => 'Правила работы ИИ-агентов',
    ];
}
