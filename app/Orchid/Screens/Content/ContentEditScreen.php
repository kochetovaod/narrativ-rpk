<?php

namespace App\Orchid\Screens\Content;

use App\Orchid\ContentEditor;
use App\Orchid\ContentSection;
use App\Orchid\Layouts\Common\DetailTabLayout;
use App\Orchid\Layouts\Common\GalleryTabLayout;
use App\Orchid\Layouts\Common\MainFieldsLayout;
use App\Orchid\Layouts\Common\PreviewTabLayout;
use App\Orchid\Layouts\Common\SeoTabLayout;
use App\Orchid\Layouts\Common\TechnicalInfoLayout;
use App\Orchid\Layouts\ContentFields;
use Illuminate\Http\Request;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

class ContentEditScreen extends Screen
{
    public bool $editing = false;

    public function permission(): array
    {
        return [ContentSection::current()->route('edit')];
    }

    public function name(): string
    {
        if (request()->filled('revision')) {
            return 'Предыдущая версия · для восстановления нажмите «Сохранить»';
        }

        return ContentSection::current()->title.($this->editing ? ' — редактирование' : ' — создание');
    }

    public function query(): array
    {
        $section = ContentSection::current();
        $record = $section->record();

        return ['record' => $record, 'editing' => $record->exists] + (new ContentEditor($section))->data($record);
    }

    public function commandBar(): array
    {
        $section = ContentSection::current();

        return [
            Button::make('Сохранить')->icon('bs.check-circle')->method('save')->class('btn btn-success'),
            Button::make('Применить')->icon('bs.arrow-repeat')->method('save', ['redirect' => 'edit']),
            Link::make('Предпросмотр сохранённой версии')->icon('bs.eye')
                ->href($this->editing && $section->hasMedia() ? route($section->route('preview'), request()->route()->originalParameter($section->parameter())) : '#')
                ->target('_blank')->canSee($this->editing && $section->hasMedia()),
            Link::make('Отмена')->route($section->route('list')),
            Button::make('Удалить')->icon('bs.trash')->method('remove')->confirm('Удалить запись?')->novalidate()
                ->canSee($this->editing && auth()->user()->hasAccess($section->route('delete'))),
        ];
    }

    public function layout(): array
    {
        $section = ContentSection::current();
        $fields = new ContentFields($section);
        if (! $section->hasMedia()) {
            return $this->editing && $section->name === 'knowledge'
                ? [$fields, Layout::view('platform.history')] : [$fields];
        }

        $key = $section->key;
        $tabs = [
            'Основная информация' => [
                (new TechnicalInfoLayout('record'))->canSee($this->editing),
                new MainFieldsLayout($key),
                $fields,
            ],
            'Анонс' => [new PreviewTabLayout($key)],
            'Подробно' => [new DetailTabLayout($key)],
            'Галерея' => [new GalleryTabLayout($key)],
        ];
        if ($section->hasSeo()) {
            $tabs['SEO'] = [new SeoTabLayout];
        }

        if ($this->editing) {
            $tabs['История версий'] = [Layout::view('platform.history')];
        }

        return [Layout::tabs($tabs)];
    }

    public function save(Request $request)
    {
        $section = ContentSection::current();
        $record = $section->record();
        (new ContentEditor($section))->save($record, $request);
        Toast::success('Изменения сохранены.');

        return $request->input('redirect') === 'edit'
            ? redirect()->route($section->route('edit'), $record->id)
            : redirect()->route($section->route('list'));
    }

    public function remove()
    {
        $section = ContentSection::current();
        $section->delete($section->record());
        Toast::success('Запись удалена.');

        return redirect()->route($section->route('list'));
    }
}
