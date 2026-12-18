@php
    $poster = $settings->getImageUrl('hero_image');
    $media = match ($mode) {
        'image' => $poster,
        'video' => $settings->getImageUrl('hero_video'),
        'frame' => $settings->get('hero_frame'),
        'svg' => $settings->get('hero_svg'),
        default => null,
    };
    $description = $settings->get('hero_alt') ?: $settings->get('site_name') ?: ui_text('Нарратив');
@endphp
@if ($media)
    <section class="site-cover">
        <h1 class="visually-hidden">{{ $description }}</h1>
        @switch($mode)
            @case('video')
                <video src="{{ $media }}" @if ($poster) poster="{{ $poster }}" @endif controls playsinline preload="metadata" aria-label="{{ $description }}"></video>
                @break
            @case('frame')
                <iframe src="{{ $media }}" title="{{ $description }}" sandbox="allow-scripts allow-presentation" referrerpolicy="no-referrer" allowfullscreen></iframe>
                @break
            @default
                <img src="{{ $mode === 'svg' ? \App\Services\SvgImage::url($media) : $media }}" alt="{{ $description }}" fetchpriority="high">
        @endswitch
    </section>
@else
    @include('components.blocks.hero.bridge-wrapper')
@endif
