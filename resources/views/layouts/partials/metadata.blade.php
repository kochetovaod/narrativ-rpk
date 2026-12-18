@if ($entity->seo)
    @php $entity->applySEO(url()->current()); @endphp
    {!! SEO::generate() !!}
@else
    <title>{{ $entity->title }}</title>
    <meta name="description" content="{{ strip_tags($entity->excerpt ?? '') }}">
@endif
