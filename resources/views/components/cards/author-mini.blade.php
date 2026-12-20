@props(['employee'])

<div class="article-author">
    @if ($employee && $employee->preview)
        <div class="article-author__avatar">
            @if ($imgSrc = $employee->preview->url)
            <img
                class="author-avatar_img"
                src="{{ $imgSrc }}"
                alt="{{ ui_text('фото') }} {{ $employee->title }}">
            @endif
        </div>
    @endif
    <div>
        <div class="article-author__name">{{ $employee->title ?? ui_text('Нарратив') }}</div>
        <div class="article-author__role">{{ $employee->excerpt ?? ui_text('Эксперт компании') }}</div>
    </div>
</div>
