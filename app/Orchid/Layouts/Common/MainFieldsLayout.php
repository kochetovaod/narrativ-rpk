<?php

namespace App\Orchid\Layouts\Common;

use Orchid\Screen\Fields\CheckBox;
use Orchid\Screen\Fields\DateTimer;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Layouts\Rows;

/**
 * Переиспользуемый слой для основных полей сущности
 */
class MainFieldsLayout extends Rows
{
    /**
     * @var string Префикс для имён полей
     */
    protected string $prefix;

    /**
     * @var string Заголовок для поля title
     */
    protected string $titleLabel;

    public function __construct(string $prefix = 'entity', string $titleLabel = 'Название')
    {
        $this->prefix = $prefix;
        $this->titleLabel = $titleLabel;
    }

    /**
     * Используемые виды полей.
     */
    protected function fields(): array
    {
        return [
            Input::make("{$this->prefix}.title")
                ->title($this->titleLabel)
                ->placeholder('Введите название')
                ->required()
                ->help('Основное название, которое будет отображаться на сайте'),

            Input::make("{$this->prefix}.slug")
                ->title('URL (slug)')
                ->placeholder('Оставьте пустым для автогенерации')
                ->help('Оставьте поле пустым, и slug будет сгенерирован автоматически из названия'),

            Input::make("{$this->prefix}.h1")->title('Основной заголовок (H1)')->maxlength(255),
            \Orchid\Screen\Fields\Select::make("{$this->prefix}.editorial_status")
                ->title('Статус')->options(\App\Orchid\ContentSection::STATUSES)
                ->help('На сайте доступны только активные опубликованные записи с наступившей датой публикации.'),
            \Orchid\Screen\Fields\TextArea::make("{$this->prefix}.editor_comment")
                ->title('Комментарий редактора')->rows(2)->help('Виден только в панели управления.'),
            CheckBox::make("{$this->prefix}.active")
                ->title('Активность')
                ->placeholder('Активна')
                ->sendTrueOrFalse()
                ->help('Отображать ли запись на сайте'),

            Input::make("{$this->prefix}.sort")
                ->title('Порядок сортировки')
                ->type('number')
                ->min(0)
                ->help('Чем меньше значение, тем выше в списке'),

            DateTimer::make("{$this->prefix}.published_at")
                ->title('Дата публикации')
                ->enableTime()
                ->allowInput()
                ->format('Y-m-d H:i:s')
                ->help('Дата и время, когда запись станет доступна на сайте'),
        ];
    }
}
