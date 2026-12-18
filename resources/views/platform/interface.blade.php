<section class="bg-white rounded p-4">
    <nav class="nav nav-pills gap-1 mb-4" aria-label="Разделы сайта">
        @foreach ($pages as $id => $title)
            <a class="nav-link {{ $page === $id ? 'active bg-dark text-white' : '' }}" href="{{ route('platform.interface', ['section' => $id]) }}"
                @if($page === $id) aria-current="page" @endif>{{ $title }}</a>
        @endforeach
    </nav>
    <h2 class="h4 mb-2">{{ $pages[$page] }}</h2>
    @if ($page === 'all')
        <p>Общие значения действуют на всех страницах без собственной замены. Для изменения одного раздела выберите его вкладку.</p>
    @else
        <p>Изменения действуют на все страницы этого типа. Очистите поле замены, чтобы вернуть общее значение. Сохраните правки перед переходом на другую вкладку.</p>
        @include('platform.interface-rows')
    @endif
    <p class="text-muted">Заголовки и описания записей редактируются в разделах контента, контакты и подписи разделов — в настройках сайта.</p>
    <label class="form-label w-100">Поиск по тексту, странице или имени SVG
        <input type="search" class="form-control" placeholder="Например, Продукция или social_max"
            oninput="for (const el of this.closest('section').querySelectorAll('details')) el.hidden = !el.textContent.toLowerCase().includes(this.value.toLowerCase())">
    </label>
    @foreach (['ui_text_' => 'Надписи', 'ui_svg_' => 'Иконки SVG'] as $prefix => $title)
        <h3 class="h5 my-3">{{ $title }}</h3>
        @if ($prefix === 'ui_svg_')
            <p>Вставьте код SVG с xmlns, до 60 КБ. Анимация SVG поддерживается. Скрипты и ссылки на внешние ресурсы запрещены.</p>
        @endif
        @foreach ($items as $key => $item)
            @continue(!str_starts_with($key, $prefix))
            <details class="border-bottom py-2" @if ($errors->has('ui.'.$key)) open @endif>
                <summary style="cursor:pointer;overflow-wrap:anywhere">
                    @if ($prefix === 'ui_svg_' && (isset($values[$key]) || isset($item['preview'])))
                        <img width="38" height="38" class="rounded bg-light p-1 me-2" alt=""
                            src="{{ ($values[$key] ?? $defaults[$key] ?? null) ? \App\Services\SvgImage::url($values[$key] ?? $defaults[$key]) : $item['preview'] }}">
                    @endif
                    @if (isset($values[$key]))<span class="badge bg-success">Изменено</span>@endif
                    {{ $item['label'] }}
                    @if ($prefix === 'ui_text_' && ($values[$key] ?? $defaults[$key] ?? null))
                        <span class="ms-2 text-success">→ {{ Str::limit($values[$key] ?? $defaults[$key], 90) }}</span>
                    @endif
                    <small class="text-muted">{{ implode(' · ', $item['locations']) }}</small>
                </summary>
                <textarea class="form-control my-2" rows="3" name="ui[{{ $key }}]" aria-label="{{ $item['label'] }}"
                    placeholder="{{ $prefix === 'ui_svg_' ? 'Код SVG' : ($defaults[$key] ?? $item['label']) }}">{{ old('ui.'.$key, $values[$key] ?? '') }}</textarea>
                @error('ui.'.$key)<p class="text-danger">{{ $message }}</p>@enderror
            </details>
        @endforeach
    @endforeach
</section>
