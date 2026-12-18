<div class="d-flex gap-2 flex-wrap mb-2">
    <input class="form-control flex-grow-1 w-auto" name="pairs[{{ $index }}][text]" aria-label="Текст строки"
        maxlength="300" placeholder="Текст" value="{{ $value['text'] ?? '' }}">
    <select class="form-select w-auto" name="pairs[{{ $index }}][icon]" aria-label="Значок">
        <option value="">Без иконки</option>
        @foreach ($icons as $icon)
            <option value="{{ $icon }}" @selected(($value['icon'] ?? '') === $icon)>{{ $icon }}</option>
        @endforeach
    </select>
    <button type="button" class="btn btn-light" aria-label="Поднять" onclick="const row=this.parentElement; row.previousElementSibling?.before(row)">↑</button>
    <button type="button" class="btn btn-light" aria-label="Опустить" onclick="const row=this.parentElement; row.nextElementSibling?.after(row)">↓</button>
    <button type="button" class="btn btn-light text-danger" onclick="this.parentElement.remove()">Удалить</button>
</div>
