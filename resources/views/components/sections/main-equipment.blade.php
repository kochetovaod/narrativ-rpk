@props(['items'])

<section class="section section--gray">
    <div class="container">
        <x-sections.header :label="setting('equipment.main.label')" :title="setting('equipment.main.title')" />
        <div class="photo-grid">
            @foreach ($items as $item)
                <x-cards.equipment :item="$item" :i="$loop->iteration" />
            @endforeach
        </div>
    </div>
</section>
