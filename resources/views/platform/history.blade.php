<section class="bg-white rounded p-4">
    <h3 class="h5">История текста</h3>
    <p class="text-muted">Откройте версию в редакторе и проверьте текст перед сохранением. Адрес, статус, связи и файлы останутся текущими.</p>
    @forelse ($versions as $version)
        <div class="d-flex flex-wrap justify-content-between gap-2 border-top py-2">
            <span>№ {{ $version->id }} · {{ $version->created_at->format('d.m.Y H:i:s') }} · {{ $version->author?->name ?? 'Система' }}</span>
            <a href="{{ request()->url() }}?revision={{ $version->id }}">Загрузить в редактор</a>
        </div>
    @empty
        <p>При следующем сохранении здесь появится предыдущая версия.</p>
    @endforelse
</section>
