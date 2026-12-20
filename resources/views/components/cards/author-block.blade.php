@props(['employee'])

@if ($employee)
    <div class="author-block">
        <div class="author-block__avatar">
            @if ($imgSrc = $employee->preview->url)
            <img
                class="author-avatar_img"
                src="{{ $imgSrc }}"
                alt="{{ ui_text('фото') }} {{ $employee->title }}">
            @endif
        </div>
        <div>
            <div class="author-block__name">{{ $employee->title }}</div>
            <div class="author-block__role">{{ $employee->excerpt ?? ui_text('Эксперт компании') }}</div>
            @if ($employee->content)
                <p class="author-block__bio">{{ $employee->content }}</p>
            @endif
        </div>
    </div>
@endif
