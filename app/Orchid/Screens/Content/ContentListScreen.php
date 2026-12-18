<?php

namespace App\Orchid\Screens\Content;

use App\Orchid\ContentSection;
use Illuminate\Http\Request;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Fields\Select;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

class ContentListScreen extends Screen
{
    public function permission(): array
    {
        $section = ContentSection::current();

        return [$section->route('view'), $section->route('edit')];
    }

    public function name(): string
    {
        return ContentSection::current()->title;
    }

    public function query(Request $request): array
    {
        $section = ContentSection::current();
        $query = $section->model::query();
        $sorts = ['id', $section->labelField(), 'created_at'];
        if ($section->hasMedia()) {
            $query->with('preview');
        }
        if ($section->hasSort()) {
            array_push($sorts, 'sort', 'active');
        }
        if (in_array($section->name, ['services', 'products'], true)) {
            $sorts[] = 'price_from';
        }
        if ($section->hasMedia() && array_key_exists((string) $request->string('filter.editorial_status'), ContentSection::STATUSES)) {
            $query->editorialStatus($request->input('filter.editorial_status'));
        }
        if ($section->name === 'knowledge' && $request->filled('filter.topic')) {
            $query->where('properties->topic', (string) $request->string('filter.topic'));
        }
        $title = $request->input('filter.'.$section->labelField());
        if (is_string($title) && $title !== '') {
            $query->where($section->labelField(), 'like', '%'.$title.'%');
        }
        if ($parent = $section->parent()) {
            if ($id = $request->integer('filter.'.$parent[0])) {
                $query->where($parent[0], $id);
            }
        }
        $sort = (string) $request->string('sort');
        $column = ltrim($sort, '-');
        if (in_array($column, $sorts, true)) {
            $query->orderBy($column, str_starts_with($sort, '-') ? 'desc' : 'asc');
        } elseif ($section->hasSort()) {
            $query->orderBy('sort');
        }

        return ['records' => $query->orderByDesc('id')->paginate(20)->withQueryString()];
    }

    public function commandBar(): array
    {
        $section = ContentSection::current();

        return [
            Button::make('Согласовать выбранные')->method('approve')->icon('bs.check2-all')
                ->confirm('Перевести выбранные черновики в статус «Согласовано»?')
                ->canSee($section->hasMedia() && auth()->user()->hasAccess($section->route('edit'))),
            Link::make('Создать')->icon('bs.plus-circle')->route($section->route('create'))
                ->canSee(auth()->user()->hasAccess($section->route('edit'))),
        ];
    }

    public function layout(): array
    {
        $section = ContentSection::current();
        $edit = auth()->user()->hasAccess($section->route('edit'));
        $columns = [TD::make('id', 'ID')->sort()];
        if ($section->name === 'knowledge') {
            $topics = \App\Models\KnowledgeArticle::TOPICS;
            $columns[] = TD::make('topic', 'Раздел')->filter(Select::make()->options($topics)->empty('Все'))
                ->render(fn ($row) => $topics[$row->topic] ?? '—');
            $columns[] = TD::make('read', 'Текст')->render(fn ($row) => Link::make('Читать')->route($section->route('preview'), $row->id));
        }
        if ($section->hasMedia()) {
            if ($edit) {
                array_unshift($columns, TD::make('selected', 'Выбор')->render(fn ($item) => $item->editorial_status === 'draft'
                    ? \Orchid\Screen\Fields\CheckBox::make('selected[]')->value($item->id)->checked(false)->id('select-'.$item->id)
                    : ''));
            }
            $columns[] = TD::make('editorial_status', 'Статус')->filter(Select::make()->options(ContentSection::STATUSES)->empty('Все'))
                ->render(fn ($item) => ContentSection::STATUSES[$item->editorial_status] ?? '—');
            $columns[] = TD::make('preview', 'Превью')->render(fn ($item) => $item->preview_id && $item->preview->url()
                ? '<img src="'.e($item->preview->url()).'" alt="" width="60">' : '—');
        }
        $field = $section->labelField();
        $columns[] = TD::make($field, $field === 'value' ? 'Значение' : 'Название')
            ->sort()->filter()->render(fn ($item) => $edit
                ? Link::make($item->$field)->route($section->route('edit'), $item->id)
                : e($item->$field));
        if ($parent = $section->parent()) {
            [$key, $class, $label] = $parent;
            $options = $class::orderBy('title')->pluck('title', 'id')->all();
            $columns[] = TD::make($key, $label)->filter(Select::make()->options($options)->empty('Все'))
                ->render(fn ($row) => e($options[$row->$key] ?? '—'));
        }
        if (! in_array($section->name, ['filter-values', 'knowledge'], true)) {
            $code = $section->name === 'product-filters' ? 'code' : 'slug';
            $columns[] = TD::make($code, $code === 'code' ? 'Код' : 'Slug')->render(fn ($item) => e($item->$code));
        }
        if (in_array($section->name, ['services', 'products'], true)) {
            $columns[] = TD::make('price_from', 'Цена от')->sort()->render(fn ($item) => $item->price_from === null
                ? '—' : number_format($item->price_from, 2, ',', ' ').' ₽');
        }
        if ($section->hasSort()) {
            $columns[] = TD::make('active', 'Активность')->sort()->render(fn ($item) => $item->active ? 'Да' : 'Нет');
            $columns[] = TD::make('sort', 'Порядок')->sort();
        }
        $columns[] = TD::make('created_at', 'Создано')->sort()->render(fn ($item) => $item->created_at?->format('d.m.Y'));
        if (auth()->user()->hasAccess($section->route('delete'))) {
            $columns[] = TD::make('actions', 'Действия')->render(fn ($item) => Button::make('Удалить')
                ->icon('bs.trash')->method('remove', ['id' => $item->id])->confirm('Удалить запись?')->novalidate());
        }

        return [Layout::table('records', $columns)];
    }

    public function approve(Request $request)
    {
        $section = ContentSection::current();
        abort_unless($section->hasMedia() && auth()->user()->hasAccess($section->route('edit')), 403);
        $data = $request->validate(['selected' => 'required|array|max:20', 'selected.*' => 'integer|distinct']);
        $count = $section->model::whereKey($data['selected'])->editorialStatus('draft')
            ->update(['properties->_editor->editorial_status' => 'approved', 'updated_by' => auth()->id()]);
        Toast::success("Согласовано записей — $count");

        return back();
    }

    public function remove(Request $request)
    {
        $section = ContentSection::current();
        $section->delete($section->model::findOrFail($request->integer('id')));
        Toast::success('Запись удалена.');

        return back();
    }
}
