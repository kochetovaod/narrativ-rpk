<section class="border rounded p-3 mb-4">
    <h3 class="h5">Текст и иконка</h3>
    <p>{{ $page === 'home' ? 'Преимущества рядом с формой расчёта.' : 'Дополнительный список перед подвалом страницы.' }} До 20 строк, по 300 символов. Порядок меняется стрелками.</p>
    <input type="hidden" name="rows_present" value="1">
    @foreach ($errors->get('pairs*') as $messages)
        @foreach ($messages as $message)<p class="text-danger">{{ $message }}</p>@endforeach
    @endforeach
    @php($list = old('rows_present') ? old('pairs', []) : $pairs)
    <div data-rows>
        @foreach (array_values($list) as $i => $pair)
            @include('platform.interface-row', ['index' => $i, 'value' => $pair])
        @endforeach
    </div>
    <template>@include('platform.interface-row', ['index' => 'INDEX', 'value' => []])</template>
    <button type="button" class="btn btn-outline-primary" data-next="{{ count($list) }}"
        onclick="const box=this.parentElement.querySelector('[data-rows]');
            if (box.children.length >= 20) return;
            const row=this.previousElementSibling.content.firstElementChild.cloneNode(true);
            const index=this.dataset.next++;
            row.querySelectorAll('[name]').forEach(el => el.name=el.name.replace('[INDEX]', '['+index+']'));
            box.append(row);
            row.querySelector('input').focus()">Добавить строку</button>
    <label class="ms-2"><input type="checkbox" name="reset_rows" value="1"> Вернуть исходный список при сохранении</label>
</section>
