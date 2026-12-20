@props(['item', 'i'])
<div class="equipment-card">
    <div class="equipment-card__image photo-frame">
        @if ($imgSrc = $item->detail->url ?: $item->preview->url)
        <img src="{{ $imgSrc }}"
            alt="{{ ($item->detail->url ? $item->detail_alt : $item->preview_alt) ?: $item->title }}"
            loading="lazy">
        @endif
        <span class="equipment-card__badge">{{ $item->category->badge() }}</span>
    </div>
    <div class="equipment-card__body">
        <div class="equipment-card__num">
            {{ str_pad($i, 2, '0', STR_PAD_LEFT) }} /
            {{ $item->category->label() }}
        </div>
        <h3 class="equipment-card__title">{{ $item->title }}</h3>
        @if ($item->manufacturer)
            <div class="equipment-card__maker">{{ ui_text('Производитель —') }} {{ $item->manufacturer }}</div>
        @endif
        <p class="equipment-card__desc">{{ strip_tags($item->content ?? $item->excerpt ?? '') }}</p>
        <div class="equipment-card__specs">
            @foreach ($item->properties ?? [] as $property)
                <div class="spec-item">
                    <div class="spec-item__label">{{ $property['label'] }}</div>
                    <div class="spec-item__value">{{ $property['value'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
