<div class="bg-white rounded p-4">
    <div class="d-flex gap-3 align-items-center flex-wrap mb-3">
        <a class="btn btn-primary" href="{{ route('platform.sliders.create') }}" target="_blank" rel="noopener">Создать слайд ↗</a>
        <a href="{{ route('platform.cover') }}" data-turbo="false">Обновить список после создания</a>
    </div>
    <p>Отметьте слайды главной и расставьте их стрелками сверху вниз. Сохраните изменения перед обновлением списка. Выбранные записи исчезнут из показателей компании.</p>
    <input type="hidden" name="slides_present" value="1">
    @error('settings.hero_slides')<p class="text-danger">{{ $message }}</p>@enderror
    <div>
        @forelse ($slides as $slide)
            @php($photo = $slide->detail->url ?: $slide->preview->url)
            <div class="border-bottom d-flex align-items-center gap-3 py-3 flex-wrap">
                <label class="d-flex gap-3 flex-grow-1 align-items-center mb-0">
                    <input type="checkbox" class="form-check-input" name="settings[hero_slides][]" value="{{ $slide->id }}" @checked(in_array($slide->id, $selected, true))>
                    @if ($photo)<img src="{{ $photo }}" width="96" height="60" style="object-fit:cover" class="rounded" alt="">@endif
                    <span>{{ $slide->title }}
                        <small class="d-block text-muted">{{ Str::limit(strip_tags($slide->excerpt ?? ''), 90) }}</small>
                        @if (!in_array($slide->id, $published, true) || !$photo)
                            <small class="text-danger">{{ $photo ? 'Не опубликован' : 'Добавьте изображение' }}</small>
                        @endif
                    </span>
                </label>
                <a href="{{ route('platform.sliders.edit', $slide) }}" target="_blank" rel="noopener">Изменить ↗</a>
                <button type="button" class="btn btn-light" aria-label="Поднять слайд" onclick="const row=this.parentElement; row.previousElementSibling?.before(row)">↑</button>
                <button type="button" class="btn btn-light" aria-label="Опустить слайд" onclick="const row=this.parentElement; row.nextElementSibling?.after(row)">↓</button>
            </div>
        @empty
            <p>Добавьте слайд с изображением и опубликуйте его.</p>
        @endforelse
    </div>
</div>
