<?php

namespace App\Orchid\Screens\Seo;

use App\Models\SEO as Seo;
use App\Orchid\ContentEditor;
use App\Orchid\ContentSection;
use App\Orchid\Layouts\Common\SeoTabLayout;
use App\Orchid\Layouts\Seo\SeoEntityInfoLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Fields\Select;
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Alert;
use Orchid\Support\Facades\Layout;

class SeoEditScreen extends Screen
{
    /**
     * @var Seo
     */
    public $seo;

    /**
     * Query data.
     */
    public function query(Seo $seo): array
    {
        // Загружаем связи
        $seo->load(['ogImage']);

        return [
            'seo' => $seo,
        ];
    }

    /**
     * Display header name.
     */
    public function name(): ?string
    {
        $entity = $this->seo->seoable;

        if ($entity) {
            $title = $entity->title ?? $entity->name ?? 'Без названия';

            return 'SEO: '.$title;
        }

        return $this->seo->exists ? 'Редактирование SEO' : 'Создание SEO';
    }

    /**
     * Display header description.
     */
    public function description(): ?string
    {
        return 'Редактирование SEO-данных';
    }

    /**
     * Button commands.
     *
     * @return \Orchid\Screen\Action[]
     */
    public function commandBar(): array
    {
        return [
            Button::make('Сохранить')
                ->icon('check')
                ->method('save')
                ->parameters(['redirect' => 'list'])
                ->class('btn btn-success me-2'),

            Button::make('Применить')
                ->icon('reload')
                ->method('save')
                ->parameters(['redirect' => 'edit'])
                ->class('btn btn-primary me-2'),

            Button::make('Удалить')->method('remove')->novalidate()->canSee($this->seo->exists)
                ->confirm('Удалить метаданные? Для страницы могут быть созданы значения по умолчанию.'),
            Button::make('Отмена')
                ->icon('close')
                ->method('cancel')->novalidate()
                ->confirm('Вы уверены? Несохранённые данные будут потеряны.')
                ->class('btn btn-secondary'),
        ];
    }

    /**
     * Views.
     *
     * @return \Orchid\Screen\Layout[]|string[]
     */
    public function layout(): array
    {
        return [
            $this->seo->exists ? new SeoEntityInfoLayout : Layout::rows([
                Select::make('target')->title('Запись без SEO')->options($this->targets())->empty('Выберите запись')->required(),
            ]),
            new SeoTabLayout,
        ];
    }

    /**
     * Сохранение SEO данных
     */
    public function save(Seo $seo, Request $request): RedirectResponse
    {
        $redirect = $request->get('redirect', 'list');

        $rules = ContentEditor::seoRules();
        if (! $seo->exists) {
            $rules['target'] = ['required', 'string', Rule::in(array_keys($this->targets()))];
        }
        $data = $request->validate($rules);
        if (! $seo->exists) {
            [$name,$id] = explode(':', $data['target'], 2);
            $model = (new ContentSection($name))->model;
            $seo->seoable()->associate($model::findOrFail($id));
        }
        $seo->fill($data['seo'] ?? [])->save();

        Alert::success('SEO данные успешно сохранены.');

        // Редирект в зависимости от кнопки
        if ($redirect === 'edit') {
            return redirect()->route('platform.seo.edit', $seo);
        }

        return redirect()->route('platform.seo.list');
    }

    /**
     * Отмена редактирования
     */
    public function cancel(): RedirectResponse
    {
        return redirect()->route('platform.seo.list');
    }

    private function targets(): array
    {
        $targets = [];
        foreach (array_keys(ContentSection::ALL) as $name) {
            $section = new ContentSection($name);
            if (! $section->hasSeo()) {
                continue;
            }
            foreach ($section->model::doesntHave('seo')->orderBy('title')->pluck('title', 'id') as $id => $title) {
                $targets["$name:$id"] = $section->title.' · '.$title.' (#'.$id.')';
            }
        }

        return $targets;
    }

    public function remove(Seo $seo)
    {
        abort_unless($seo->exists, 404);
        $seo->delete();
        Alert::success('SEO-запись удалена.');

        return redirect()->route('platform.seo.list');
    }

    public function permission(): ?array
    {
        return [
            'platform.settings.manage',
        ];
    }
}
