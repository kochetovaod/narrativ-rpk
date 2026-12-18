@props(['record'])

@foreach ($record->info_blocks ?? [] as $block)
    <section class="container section">
        <h2 class="section-title">{{ $block['key'] }}</h2>
        <p>{!! nl2br(e($block['value'])) !!}</p>
    </section>
@endforeach
