<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $record->title }}</title>
    <style>
        body { margin: 3rem auto; max-width: 48rem; padding: 0 1.5rem; font: 18px/1.6 system-ui; color: #183137 }
        a { color: #086c67 } img { max-width: 100% } article { white-space: pre-wrap; overflow-wrap: anywhere }
    </style>
</head>
<body>
    <a href="{{ route($section->route('list')) }}">← {{ $section->title }}</a>
    <h1>{{ $record->h1 ?: $record->title }}</h1>
    @if ($section->name === 'knowledge')
        <p>{{ \App\Models\KnowledgeArticle::TOPICS[$record->topic] }}</p>
        <article>{{ $record->content }}</article>
    @else
        @if ($record->preview_id)
            <img src="{{ $record->preview->url }}" alt="{{ $record->preview_alt ?: $record->title }}">
        @endif
        <p>{{ strip_tags($record->excerpt ?? '') }}</p>
        <article>{{ strip_tags($record->content ?? '') }}</article>
        <x-blocks.info-blocks :record="$record" />
    @endif
</body>
</html>
