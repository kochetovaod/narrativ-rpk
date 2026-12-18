@extends('layouts.app')

@section('meta')
    @include('layouts.partials.metadata', ['entity' => $project])
@endsection

@section('title', $project->title . ' — Портфолио — Нарратив')

@section('content')
    @push('info-blocks')
        <x-blocks.info-blocks :record="$project" />
    @endpush
    <x-sections.hero
        :current="$project->title"
        :breadcrumbItems="[
            [
                'url' => route('portfolio.index'),
                'title' => ui_text('Портфолио'),
            ],
        ]"
        itemtype="PortfolioPage"
        :alt="$project->preview_alt ?: $project->title"
        :image="$project->preview->url"
        :label="trim(
            $project->city .
                ' ' .
                ($project->completed_at ? \Carbon\Carbon::parse($project->completed_at)->format('Y') : ''),
        )"
        :title="$project->h1 ?: $project->title"
        :subtitle="$project->excerpt" />

    <!-- Main content -->
    <section class="section section--dark">
        <div class="container">
            <!-- Основной контент -->
            <article class="project-body">
                {!! $project->content !!}
                <!-- Галерея изображений -->
                @if ($project->attachments && $project->attachments->count() > 0)
                    <div class="project-gallery">
                        <h3 class="project-gallery__title">{{ ui_text('Фотогалерея проекта') }}</h3>
                        <div class="project-gallery__grid photo-grid">
                            @foreach ($project->attachments as $index => $attachment)
                                <button type="button" class="project-gallery__item photo-frame" onclick="zoomImg(this)">
                                    <img src="{{ $attachment->url }}"
                                        alt="{{ $project->title }} - {{ ui_text('фото') }} {{ $index + 1 }}"
                                        loading="lazy"
                                        onerror="this.parentElement.style.background='#1a1a1a'">
                                    @if ($attachment->description)
                                        <span class="project-gallery__caption">{{ $attachment->description }}</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Услуги и продукция проекта -->
                @if ($project->services->isNotEmpty())
                    <div class="project-services">
                        <div class="project-tags">
                            @foreach ($project->services as $service)
                                <span class="project-tag">{{ $service->title }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($project->products->isNotEmpty())
                    <div class="project-products">
                        <div class="project-tags">
                            @foreach ($project->products as $product)
                                <span class="project-tag">{{ $product->title }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </article>
        </div>
    </section>

    <!-- Modal для увеличения изображений -->
    <div class="zoom-modal" id="zoomModal" onclick="closeZoom()">
        <button class="zoom-modal__close" aria-label="{{ ui_text('Закрыть') }}" onclick="closeZoom(event)">×</button>
        <img id="zoomImg" src="" alt="">
        <button class="zoom-modal__prev" aria-label="{{ ui_text('Предыдущее фото') }}" onclick="prevImage(event)">‹</button>
        <button class="zoom-modal__next" aria-label="{{ ui_text('Следующее фото') }}" onclick="nextImage(event)">›</button>
        <div class="zoom-modal__counter" id="zoomCounter"></div>
    </div>

    @push('scripts')
        <script>
            const galleryImages = [...document.querySelectorAll('.project-gallery__item img')];
            let currentImageIndex = 0;

            function zoomImg(element) {
                currentImageIndex = galleryImages.indexOf(element.querySelector('img'));
                if (currentImageIndex < 0) return;
                updateZoomImage();
                document.getElementById('zoomModal').classList.add('open');
                document.body.style.overflow = 'hidden';
            }

            function updateZoomImage() {
                const img = document.getElementById('zoomImg');
                const counter = document.getElementById('zoomCounter');

                if (galleryImages.length > 0) {
                    img.src = galleryImages[currentImageIndex].src;
                    img.alt = galleryImages[currentImageIndex].alt;
                    if (counter) {
                        counter.textContent = (currentImageIndex + 1) + ' / ' + galleryImages.length;
                    }
                }
            }

            function prevImage(event) {
                if (event) event.stopPropagation();
                if (galleryImages.length > 1) {
                    currentImageIndex = (currentImageIndex - 1 + galleryImages.length) % galleryImages.length;
                    updateZoomImage();
                }
            }

            function nextImage(event) {
                if (event) event.stopPropagation();
                if (galleryImages.length > 1) {
                    currentImageIndex = (currentImageIndex + 1) % galleryImages.length;
                    updateZoomImage();
                }
            }

            function closeZoom(event) {
                if (event) event.stopPropagation();
                document.getElementById('zoomModal').classList.remove('open');
                document.body.style.overflow = '';
            }

            // Клавиатурная навигация
            document.addEventListener('keydown', function(e) {
                if (!document.getElementById('zoomModal').classList.contains('open')) return;

                if (e.key === 'Escape') {
                    closeZoom();
                } else if (e.key === 'ArrowLeft') {
                    prevImage();
                } else if (e.key === 'ArrowRight') {
                    nextImage();
                }
            });
        </script>
    @endpush
@endsection
